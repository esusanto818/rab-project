<?php
require_once __DIR__ . '/../php-func/user.valid.php';
require_once dirname(__DIR__) . '/php-func/app.url.php';
/**
 * project.progressCRD.php
 * ============================================================
 * Backend Progress Proyek (level proyek) -- project.progress.js?v=20261222c
 * Pola sama dengan poCRD.php: PDO (class crud), dispatch lewat $_REQUEST['task'], respons JSON {success, message, data}.
 *
 * Tujuan: progress proyek (projects.progress) TIDAK lagi bisa diketik bebas. Alurnya:
 *   lapangan mengajukan klaim (persen + bukti) -> orang LAIN memverifikasi / menolak -> baru projects.progress berubah.
 *
 * Pembanding otomatis (Earned Value sederhana, semua dalam mata uang dasar):
 *   Nilai hasil  = Budget (x kurs anggaran) x progress terverifikasi
 *   Biaya aktual = pemakaian material (issue PROJECT, posted) + biaya non-material (financial_expenses)
 *   Indeks biaya = Nilai hasil / Biaya aktual   (< PROG_CPI_YELLOW kuning, < PROG_CPI_RED merah)
 *
 * Aturan:
 *  1. Lapor progress   : akses >= PROG_ACCESS_REPORT; proyek harus berstatus Berjalan / Tertunda.
 *  2. Klaim            : persen harus LEBIH BESAR dari progress terverifikasi, maks 100; bukti wajib (PROG_REQUIRE_EVIDENCE);
 *                        hanya satu klaim yang boleh menunggu verifikasi per proyek.
 *  3. Verifikasi/tolak : akses >= PROG_ACCESS_VERIFY; pemverifikasi tidak boleh pelapor sendiri (PROG_ALLOW_SELF_VERIFY = false);
 *                        tolak wajib catatan; setujui saat indeks biaya MERAH wajib catatan. Saat disetujui, posisi
 *                        budget / biaya / indeks disimpan sebagai jejak audit (snap_*).
 *  4. Batal            : pelapor (atau akses verifikasi) dapat membatalkan klaim yang masih Diajukan.
 *  5. Bukti          : boleh berupa file unggahan (foto / PDF, maks 5 file x 5 MB -> /rab-project/uploads/progress/) dan/atau teks (no. BAP).
 *                      Beberapa bukti disimpan satu per baris di evidence_ref (butuh kolom text: sql/2026-10-13.progress_evidence.sql).
 *  Butuh sql/2026-10-12.project_progress.sql.
 * ============================================================
 */

ini_set('display_errors', '0');
ob_start();

require_once __DIR__ . '/../php-func/function.all.php';
require_once __DIR__ . '/../php-class/crudClass.php';
if (file_exists(__DIR__ . '/../php-func/ai_client.php')) { require_once __DIR__ . '/../php-func/ai_client.php'; }

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json');

$db = new crud();

const PROG_ACCESS_REPORT    = 2;
const PROG_ACCESS_VERIFY    = 3;
const PROG_ACCESS_RESET     = 4;
const PROG_CPI_YELLOW       = 0.90;     // indeks biaya di bawah ini -> KUNING
const PROG_CPI_RED          = 0.80;     // indeks biaya di bawah ini -> MERAH
const PROG_REQUIRE_EVIDENCE = true;     // bukti (no. foto / BAP / link) wajib pada klaim
const PROG_ALLOW_SELF_VERIFY = false;   // false = pelapor tidak boleh memverifikasi klaimnya sendiri
const PROG_COST_LAG_WARN    = 25;       // progress mendahului realisasi biaya >= gap ini -> PERINGATAN (lunak, tidak memblokir)

class ProgBusinessError extends Exception {}

function prog_ensure_task_cols($db) {
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        $db->exec("ALTER TABLE public.project_progress_log ADD COLUMN IF NOT EXISTS task_id integer NULL");
        $db->exec("ALTER TABLE public.project_progress_log ADD COLUMN IF NOT EXISTS task_percent_claimed numeric(6,2) NULL");
        $db->exec("ALTER TABLE public.project_progress_log ADD COLUMN IF NOT EXISTS subcon_progress_id integer NULL");
        $db->exec("ALTER TABLE public.project_tasks ADD COLUMN IF NOT EXISTS progress numeric(6,2) DEFAULT 0");
    } catch (Throwable $e) {
        error_log('[prog_ensure_task_cols] ' . $e->getMessage());
    }
}

function prog_calc_project_pct($db, int $pid, int $overrideTaskId = 0, float $overrideTaskPct = 0.0, int $fallbackCurPct = 0): int {
    $st = $db->prepare("SELECT pt.id, COALESCE(pt.progress, 0) AS progress, 0 AS w_pct, COALESCE(NULLIF((SELECT SUM(sct.task_value) FROM public.subcon_contract_tasks sct JOIN public.subcon_contracts sc ON sc.id = sct.contract_id WHERE sct.task_id = pt.id AND sc.status <> 'Dibatalkan'), 0), NULLIF((SELECT SUM(COALESCE(tm.qty_budget,0)) FROM public.task_materials tm WHERE tm.task_id = pt.id) * 10000, 0), 1000000) AS b_amt FROM public.project_tasks pt WHERE pt.project_id = :p");
    $st->execute([':p' => $pid]);
    $tasks = $st->fetchAll(PDO::FETCH_ASSOC);
    if (!$tasks) return $fallbackCurPct;
    $sumW = 0.0; $sumWP = 0.0;
    foreach ($tasks as $t) {
        $tid = (int)$t['id'];
        $w = (float)$t['w_pct'] > 0 ? (float)$t['w_pct'] : ((float)$t['b_amt'] > 0 ? (float)$t['b_amt'] : 1.0);
        $tp = ($tid === $overrideTaskId) ? $overrideTaskPct : (float)$t['progress'];
        $sumW += $w;
        $sumWP += ($w * $tp);
    }
    $calc = $sumW > 0 ? (int)round($sumWP / $sumW) : $fallbackCurPct;
    if ($overrideTaskId > 0 && $overrideTaskPct > 0 && $calc <= $fallbackCurPct && $fallbackCurPct < 100) { $calc = $fallbackCurPct + 1; }
    return min(100, max($fallbackCurPct, $calc));
}

function prog_ai_verify_photo($db, string $evidenceRef, string $taskName): array {
    if (!function_exists('ai_vision_extract') || trim($taskName) === '') {
        return ['checked' => false, 'match' => true, 'reason' => ''];
    }
    $imgPath = '';
    foreach (preg_split('/[\r\n|]+/', $evidenceRef) as $line) {
        $line = trim($line);
        if (preg_match('/([a-zA-Z0-9._-]+\.(jpg|jpeg|png|webp))/i', $line, $m)) {
            $cand = __DIR__ . '/../uploads/progress/' . basename($m[1]);
            if (is_file($cand)) { $imgPath = $cand; break; }
        }
    }
    if ($imgPath === '') {
        return ['checked' => false, 'match' => true, 'reason' => 'Tidak ada file foto gambar untuk dianalisis AI.'];
    }
    $prompt = "Anda adalah auditor lapangan proyek konstruksi. Tugas Anda memverifikasi apakah foto bukti lapangan ini SESUAI dengan pekerjaan pada Task Proyek berikut:\n"
            . "Task Proyek yang dilaporkan: \"{$taskName}\"\n"
            . "Periksa visual foto dengan teliti. Jika foto menampilkan pekerjaan yang berbeda/tidak relevan (misalnya task pengecatan tapi foto galian tanah/pondasi, atau foto bukan pekerjaan konstruksi terkait), tandai match = false.\n"
            . "Balas HANYA dalam format JSON valid tanpa markdown:\n"
            . "{\"match\": true/false, \"confidence\": 0-100, \"detected_activity\": \"deskripsi singkat aktivitas di foto\", \"reason\": \"alasan singkat dalam Bahasa Indonesia\"}";
    $res = ai_vision_extract($db, $imgPath, $prompt, ['temperature' => 0.1, 'max_tokens' => 450]);
    if (empty($res['success']) || empty($res['response'])) {
        return ['checked' => false, 'match' => true, 'reason' => 'AI Vision dilewati: ' . ($res['error'] ?? 'tidak merespons')];
    }
    $raw = trim((string)$res['response']);
    $clean = preg_replace('/^```(?:json)?\s*|\s*```$/im', '', $raw);
    $json = json_decode(trim($clean), true);
    if (!is_array($json) && preg_match('/\{[\s\S]*\}/', $clean, $jm)) {
        $json = json_decode($jm[0], true);
    }
    if (!is_array($json) || !array_key_exists('match', $json)) {
        error_log('[prog_ai_verify_photo] Unparsed AI response: ' . $raw);
        $snippet = preg_replace('/\s+/', ' ', strip_tags($clean));
        $snippet = mb_substr($snippet, 0, 180, 'UTF-8');
        $inferredMatch = !preg_match('/("match"\s*:\s*false|tidak\s+sesuai|tidak\s+relevan|bukan\s+pekerjaan)/i', $clean);
        return ['checked' => true, 'match' => $inferredMatch, 'reason' => $snippet !== '' ? $snippet : 'Respons AI tidak terstruktur.'];
    }
    $isMatch = (bool)$json['match'];
    $act = trim((string)($json['detected_activity'] ?? ''));
    $rsn = trim((string)($json['reason'] ?? ''));
    $summary = ($act !== '' ? "Terdeteksi: {$act}. " : '') . $rsn;
    return ['checked' => true, 'match' => $isMatch, 'reason' => $summary];
}

function prog_sync_subcon_progress($db, int $taskId, float $taskPct, string $reportDate, string $evidenceRef, string $note, int $verifierId): ?array {
    if ($taskId <= 0) return null;
    $st = $db->prepare("SELECT sct.id AS ctid, sct.contract_id AS cid, sc.spk_no, sc.status, sc.contract_value, sc.ppn_rate, sc.pph_rate, sc.retention_pct, sc.dp_pct, sb.name AS sb_name FROM public.subcon_contract_tasks sct JOIN public.subcon_contracts sc ON sc.id = sct.contract_id JOIN public.subcontractors sb ON sb.id = sc.subcontractor_id WHERE sct.task_id = :tid AND sc.status <> 'Dibatalkan' ORDER BY (sc.status = 'Disetujui') DESC, sc.id DESC LIMIT 1");
    $st->execute([':tid' => $taskId]); $sc = $st->fetch(PDO::FETCH_ASSOC);
    if (!$sc) return null;
    if ($sc['status'] !== 'Disetujui') throw new ProgBusinessError("Kontrak Subkon {$sc['spk_no']} belum Disetujui.");
    $cid = (int)$sc['cid']; $ctid = (int)$sc['ctid'];
    $db->prepare("SELECT id FROM public.subcon_contracts WHERE id = :id FOR UPDATE")->execute([':id' => $cid]);
    $stT = $db->prepare("SELECT id, task_value FROM public.subcon_contract_tasks WHERE contract_id = :c ORDER BY id"); $stT->execute([':c' => $cid]);
    $stP = $db->prepare("SELECT d.contract_task_id, MAX(d.cum_pct) AS m FROM public.subcon_progress_dtl d JOIN public.subcon_progress p ON p.id = d.progress_id WHERE p.contract_id = :c AND p.status = 'Disetujui' GROUP BY d.contract_task_id"); $stP->execute([':c' => $cid]);
    $pm = []; foreach ($stP->fetchAll(PDO::FETCH_ASSOC) as $r) $pm[(int)$r['contract_task_id']] = (float)$r['m'];
    if ($taskPct <= ($pm[$ctid] ?? 0.0) + 0.0005) return null;
    $gross = 0.0; $w = 0.0; $dtls = [];
    foreach ($stT->fetchAll(PDO::FETCH_ASSOC) as $t) {
        $id = (int)$t['id']; $v = (float)$t['task_value']; $pv = $pm[$id] ?? 0.0; $cum = ($id === $ctid) ? min(100.0, round($taskPct, 3)) : $pv;
        $amt = ($cum > $pv + 0.0005) ? round($v * ($cum - $pv) / 100, 2) : 0.0;
        $gross += $amt; $w += ($v * $cum / 100); $dtls[] = [$id, $pv, $cum, $amt];
    }
    $gross = round($gross, 2); if ($gross <= 0.004) return null;
    $cp = (float)$sc['contract_value'] > 0 ? round($w / (float)$sc['contract_value'] * 100, 3) : 0.0;
    $stR = $db->prepare("SELECT COALESCE(SUM(dp_recovery),0) FROM public.subcon_progress WHERE contract_id=:c AND status='Disetujui'"); $stR->execute([':c'=>$cid]);
    $stD = $db->prepare("SELECT COALESCE(SUM(amount),0) FROM public.subcon_payments WHERE contract_id=:c AND pay_type='DP' AND status='Posted'"); $stD->execute([':c'=>$cid]);
    $dpB = max(0.0, round((float)$stD->fetchColumn() - (float)$stR->fetchColumn(), 2));
    $ppn = round($gross*(float)$sc['ppn_rate']/100,2); $pph = round($gross*(float)$sc['pph_rate']/100,2); $ret = round($gross*(float)$sc['retention_pct']/100,2);
    $dp = max(0.0, round(($cp >= 99.999) ? $dpB : min($dpB, round($gross*(float)$sc['dp_pct']/100,2)), 2));
    $net = round($gross + $ppn - $pph - $ret - $dp, 2);
    if ($net < 0) { $dp = max(0.0, round($dp + $net, 2)); $net = round($gross + $ppn - $pph - $ret - $dp, 2); }
    $ref = CreateRefNo('subcon_progress', 'ref_no', 'SKP');
    $stI = $db->prepare("INSERT INTO public.subcon_progress (ref_no,contract_id,progress_date,status,gross_amount,ppn_amount,pph_amount,retention_amount,dp_recovery,net_payable,cum_pct,evidence_ref,remark,created_by,approved_by,approved_at) VALUES (:no,:cid,CAST(:dt AS date),'Disetujui',:g,:ppn,:pph,:ret,:dp,:net,:cp,:ev,:rm,:uid,:uid,NOW()) RETURNING id");
    $stI->execute([':no'=>$ref,':cid'=>$cid,':dt'=>$reportDate,':g'=>$gross,':ppn'=>$ppn,':pph'=>$pph,':ret'=>$ret,':dp'=>$dp,':net'=>$net,':cp'=>$cp,':ev'=>prog_text(str_replace(["\r","\n"],' | ',$evidenceRef),250)?:null,':rm'=>trim('[Auto Verifikasi Progress] '.$note),':uid'=>$verifierId]);
    $spId = (int)$stI->fetchColumn();
    $stDl = $db->prepare("INSERT INTO public.subcon_progress_dtl (progress_id,contract_task_id,prev_pct,cum_pct,amount) VALUES (:p,:t,:pv,:c,:a)");
    foreach ($dtls as $d) $stDl->execute([':p'=>$spId,':t'=>$d[0],':pv'=>$d[1],':c'=>$d[2],':a'=>$d[3]]);
    if (function_exists('AutoPostJournal')) {
        $d0 = " {$ref} - {$sc['spk_no']}";
        foreach ([['SUBCON_WORK',$gross,'Prestasi subkon'.$d0],['SUBCON_PPN',$ppn,'PPN Masukan prestasi'.$d0],['SUBCON_PPH',$pph,'PPh final dipotong'.$d0],['SUBCON_RETENTION',$ret,'Retensi ditahan'.$d0],['SUBCON_DP_RECOVERY',$dp,'Potongan uang muka'.$d0]] as $j) {
            if ($j[1] > 0.004) { $jr = AutoPostJournal($db, ['rule_code'=>$j[0],'reference_type'=>'subcon_progress','reference_id'=>$spId,'journal_date'=>$reportDate,'amount'=>$j[1],'description'=>$j[2]]); if (empty($jr['success'])) throw new ProgBusinessError('Gagal jurnal subkon: '.($jr['message']??'')); }
        }
    }
    return ['subcon_progress_id'=>$spId,'ref_no'=>$ref,'spk_no'=>$sc['spk_no'],'subcontractor_name'=>$sc['sb_name'],'net_payable'=>$net];
}

function sendJsonResponse($success, $data = [], $message = '', $extra = []) {
    $response = array_merge(['success' => $success, 'message' => $message], $extra);
    if ($success) {
        if (is_array($data) && isset($data['data'])) {
            $response['data'] = $data['data'];
            if (isset($data['totalCount'])) $response['totalCount'] = $data['totalCount'];
        } else {
            $response['data'] = $data;
        }
    }
    if (ob_get_length()) { ob_clean(); }
    echo json_encode($response, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function prog_fmt($n): string { return number_format((float)$n, 2, ',', '.'); }

function prog_text($s, int $len): string {
    $s = trim((string)$s);
    if (function_exists('mb_substr')) return mb_substr($s, 0, $len, 'UTF-8');
    $chars = preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY);
    return $chars === false ? substr($s, 0, $len) : implode('', array_slice($chars, 0, $len));
}

function prog_need_access(int $min, string $what) {
    if (intval($_SESSION['FormAccess'] ?? 0) < $min) {
        throw new ProgBusinessError("Anda tidak memiliki hak akses untuk {$what}.");
    }
}

/** Status indikator dari indeks biaya. */
function prog_status(float $budgetBase, float $actual, ?float $cpi): string {
    if ($budgetBase <= 0) return 'NO BUDGET';
    if ($actual <= 0 || $cpi === null) return '-';
    if ($cpi < PROG_CPI_RED) return 'MERAH';
    if ($cpi < PROG_CPI_YELLOW) return 'KUNING';
    return 'OK';
}

/**
 * Metrik per proyek (satu proyek bila $projectId > 0). $progressOverride = hitung seolah-olah progress sebesar itu
 * (dipakai saat verifikasi untuk menghitung indeks pada progress yang diklaim).
 * [F-1.2 2026-11-16] Realisasi biaya TIDAK dihitung ulang di sini: satu rumus = view public.v_project_actual_cost
 * (via ProjectActualCost() di function.all.php). cost_actual = material + expense + prestasi subkon tersertifikasi.
 */
function prog_metrics($db, int $projectId = 0, string $query = '', ?int $progressOverride = null): array {
    $where = []; $params = [];
    if ($projectId > 0) { $where[] = 'p.id = :id'; $params[':id'] = $projectId; }
    if ($query !== '') { $where[] = 'p.name ILIKE :q'; $params[':q'] = '%' . $query . '%'; }
    $w = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    $st = $db->prepare("
        SELECT p.id, p.name, p.status, COALESCE(p.progress, 0) AS progress,
               COALESCE(p.contract_value, 0) AS contract_value,
               COALESCE(pend.n, 0) AS pending_count
          FROM projects p
          LEFT JOIN (SELECT project_id, COUNT(*) AS n FROM project_progress_log WHERE status = 'Diajukan' GROUP BY project_id) pend ON pend.project_id = p.id
          {$w}
         ORDER BY p.id DESC");
    $st->execute($params);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$r) {
        $pid = (int)$r['id'];
        $r['id'] = $pid;
        $ov = $progressOverride !== null ? (float)$progressOverride : null;
        $ac = ProjectActualCost($db, $pid, $ov);                     // [F-1.2] satu rumus terpadu
        $curProgress = (int)($progressOverride !== null ? $progressOverride : (int)$r['progress']);
        $r['progress'] = $curProgress;
        $r['pending_count'] = (int)$r['pending_count'];
        if ($ac === null) {
            // fallback defensif bila view belum dimigrasi: angka 0 + status NO BUDGET, jangan gagalkan daftar proyek
            $bb = 0.0; $cm = 0.0; $co = 0.0; $cs = 0.0; $actual = 0.0; $ev = 0.0; $cpi = null;
        } else {
            $bb = $ac['budget_base'];
            $cm = $ac['cost_material'];
            $co = $ac['cost_expense'];
            $cs = $ac['cost_subcon'];
            $actual = $ac['cost_total'];
            $ev = $ac['earned_value'];
            $cpi = $ac['cpi'];
        }
        $r['budget_base'] = round($bb, 2); $r['contract_value'] = (float)$r['contract_value'];
        $r['cost_material'] = round($cm, 2); $r['cost_other'] = round($co, 2); $r['cost_subcon'] = round($cs, 2);
        $r['cost_actual'] = round($actual, 2);
        $r['earned_value'] = round($ev, 2);
        $r['cost_pct'] = $bb > 0 ? round($actual / $bb * 100, 2) : null;
        $r['cpi'] = $cpi;
        $r['cpi_status'] = prog_status($bb, $actual, $cpi);
    }
    return $rows;
}

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    sendJsonResponse(false, [], 'Sesi berakhir, silakan login ulang.');
}
$userId = (int)$_SESSION['user_id'];
$task = $_REQUEST['task'] ?? '';
if ((int)($_SESSION['FormAccess'] ?? 0) < 1) sendJsonResponse(false, [], 'Hak baca progres proyek tidak tersedia.');
if (in_array($task, ['check_photo_ai', 'upload_evidence', 'submit_claim', 'edit_claim', 'verify', 'cancel_claim', 'reset_progress'], true)
    && ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    sendJsonResponse(false, [], 'Metode harus POST untuk perubahan progres proyek.');
}

try {
    switch ($task) {

        /* ------------------------------------------------------------------
         * Daftar proyek + indikator progress vs biaya
         * ------------------------------------------------------------------ */
        case 'photo': {
            $raw = trim((string)($_REQUEST['file'] ?? ''));
            $base = basename(str_replace('\\', '/', $raw));
            if ($base === '' || !preg_match('/^[a-zA-Z0-9._-]+\.(jpg|jpeg|png|gif|webp|pdf)$/i', $base)) {
                http_response_code(400);
                exit('Nama file bukti tidak valid.');
            }
            $full = __DIR__ . '/../uploads/progress/' . $base;
            if (!is_file($full)) {
                http_response_code(404);
                exit('File bukti tidak ditemukan.');
            }
            $ext = strtolower(pathinfo($base, PATHINFO_EXTENSION));
            $mimes = [
                'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
                'png' => 'image/png', 'gif' => 'image/gif',
                'webp' => 'image/webp', 'pdf' => 'application/pdf'
            ];
            header('Content-Type: ' . ($mimes[$ext] ?? 'application/octet-stream'));
            header('Content-Disposition: inline; filename="' . $base . '"');
            header('Content-Length: ' . filesize($full));
            readfile($full);
            exit;
        }

        case 'list_tasks': {
            prog_ensure_task_cols($db);
            $pid = (int)($_REQUEST['project_id'] ?? 0);
            if ($pid <= 0) sendJsonResponse(true, []);
            $st = $db->prepare("
                SELECT pt.id, pt.task_name,
                       COALESCE(pt.progress, 0) AS progress,
                       COALESCE(pt.status, 'Belum Mulai') AS status,
                       sc.id AS subcon_contract_id,
                       sc.spk_no AS contract_no,
                       sc.status AS contract_status,
                       sb.name AS subcontractor_name
                  FROM public.project_tasks pt
                  LEFT JOIN public.subcon_contract_tasks sct ON sct.task_id = pt.id
                  LEFT JOIN public.subcon_contracts sc ON sc.id = sct.contract_id AND sc.status <> 'Dibatalkan'
                  LEFT JOIN public.subcontractors sb ON sb.id = sc.subcontractor_id
                 WHERE pt.project_id = :p
                 ORDER BY pt.start_date NULLS LAST, pt.id ASC
            ");
            $st->execute([':p' => $pid]);
            $trows = $st->fetchAll(PDO::FETCH_ASSOC);
            foreach ($trows as &$tr) {
                $tr['id'] = (int)$tr['id'];
                $tr['progress'] = (float)$tr['progress'];
                $tr['subcon_contract_id'] = $tr['subcon_contract_id'] ? (int)$tr['subcon_contract_id'] : null;
                $execTag = $tr['subcon_contract_id']
                    ? " [Subkon: {$tr['subcontractor_name']} - {$tr['contract_no']}]"
                    : " [Kerja Sendiri]";
                $tr['task_label'] = $tr['task_name'] . $execTag . " (Progres: {$tr['progress']}%)";
            }
            sendJsonResponse(true, $trows);
            break;
        }

        case 'list_projects':
            $rows = prog_metrics($db, 0, trim((string)($_REQUEST['query'] ?? '')));
            sendJsonResponse(true, ['data' => $rows, 'totalCount' => count($rows)], '',
                             ['thresholds' => ['yellow' => PROG_CPI_YELLOW, 'red' => PROG_CPI_RED]]);
            break;

        /* ------------------------------------------------------------------
         * Riwayat klaim satu proyek
         * ------------------------------------------------------------------ */
        case 'list_log':
            prog_ensure_task_cols($db);
            $pid = (int)($_REQUEST['project_id'] ?? 0);
            if ($pid <= 0) throw new ProgBusinessError('Proyek tidak valid.');
            $st = $db->prepare("
                SELECT l.id, l.project_id, l.task_id, pt.task_name, l.task_percent_claimed, l.subcon_progress_id, sp.ref_no AS subcon_progress_ref, sc.spk_no AS subcon_contract_no, sb.name AS subcontractor_name,
                       COALESCE(espk.employee_name, uspk.login_name, esc.employee_name, usc.login_name, er.employee_name, ur.login_name) AS req_by_name,
                       l.report_date, l.percent_claimed, l.prev_percent, l.reported_by,
                       COALESCE(er.employee_name, ur.login_name) AS reporter_name,
                       l.evidence_ref, l.note, l.status, l.verified_by,
                       COALESCE(ev.employee_name, uv.login_name) AS verifier_name,
                       l.verified_at, l.verify_note, l.snap_cost_base, l.snap_cpi, l.created_at
                  FROM project_progress_log l
                  LEFT JOIN public.project_tasks pt ON pt.id = l.task_id
                  LEFT JOIN public.subcon_contract_tasks sct ON sct.task_id = l.task_id
                  LEFT JOIN public.subcon_contracts sc ON sc.id = sct.contract_id AND sc.status <> 'Dibatalkan'
                  LEFT JOIN public.subcontractors sb ON sb.id = sc.subcontractor_id
                  LEFT JOIN public.subcon_progress sp ON sp.id = l.subcon_progress_id
                  LEFT JOIN public.spk_tasks st_spk ON st_spk.task_id = l.task_id
                  LEFT JOIN public.spk spk_hdr ON spk_hdr.id = COALESCE(sc.spk_id, st_spk.spk_id) AND spk_hdr.status <> 'Dibatalkan'
                  LEFT JOIN m_user_system uspk ON uspk.id = COALESCE(spk_hdr.issued_by, spk_hdr.created_by)
                  LEFT JOIN m_employee espk ON espk.id = uspk.employee_id
                  LEFT JOIN m_user_system usc ON usc.id = sc.created_by
                  LEFT JOIN m_employee esc ON esc.id = usc.employee_id
                  LEFT JOIN m_user_system ur ON ur.id = l.reported_by
                  LEFT JOIN m_employee er ON er.id = ur.employee_id
                  LEFT JOIN m_user_system uv ON uv.id = l.verified_by
                  LEFT JOIN m_employee ev ON ev.id = uv.employee_id
                 WHERE l.project_id = :p
                 ORDER BY l.report_date DESC, l.id DESC");
            $st->execute([':p' => $pid]);
            $rows = $st->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as &$r) {
                $r['id'] = (int)$r['id'];
                $r['percent_claimed'] = (int)$r['percent_claimed'];
                $r['prev_percent'] = (int)$r['prev_percent'];
                $r['reported_by'] = $r['reported_by'] !== null ? (int)$r['reported_by'] : null;
                $r['snap_cost_base'] = $r['snap_cost_base'] !== null ? (float)$r['snap_cost_base'] : null;
                $r['snap_cpi'] = $r['snap_cpi'] !== null ? (float)$r['snap_cpi'] : null;
            }
            sendJsonResponse(true, $rows, '', ['user_id' => $userId, 'allow_self_verify' => PROG_ALLOW_SELF_VERIFY]);      // [CHANGED] + flag untuk tampilan tombol
            break;

        /* ------------------------------------------------------------------
         * [NEW] Unggah bukti progress (foto / PDF, maks 5 MB) -> /rab-project/uploads/progress/, kembalikan URL.
         *       Pola sama dengan upload bukti pengiriman di warehouse.issuingCRD.php.
         * ------------------------------------------------------------------ */
        case 'upload_evidence':
            prog_need_access(PROG_ACCESS_REPORT, 'mengunggah bukti progress');
            if (empty($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
                $code = isset($_FILES['file']['error']) ? (int)$_FILES['file']['error'] : -1;
                throw new ProgBusinessError('File gagal diunggah (kode ' . $code . '). Cek batas upload_max_filesize / post_max_size di php.ini.');
            }
            $f = $_FILES['file'];
            if ($f['size'] > 5 * 1024 * 1024) throw new ProgBusinessError('Ukuran file maksimal 5 MB.');
            $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
                        'webp' => 'image/webp', 'gif' => 'image/gif', 'pdf' => 'application/pdf'];
            $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
            if (!isset($allowed[$ext])) throw new ProgBusinessError('Tipe file tidak diizinkan. Gunakan JPG, PNG, WEBP, GIF atau PDF.');
            if (function_exists('finfo_open')) {                 // cek isi file, bukan hanya ekstensi
                $fi = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($fi, $f['tmp_name']);
                finfo_close($fi);
                if ($mime !== $allowed[$ext]) throw new ProgBusinessError('Isi file tidak sesuai dengan ekstensinya.');
            }
            $dir = dirname(__DIR__) . '/uploads/progress';
            if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
                throw new ProgBusinessError('Folder uploads/progress tidak bisa dibuat. Buat manual dan beri izin tulis untuk user web server.');
            }
            $ht = $dir . '/.htaccess';                           // larang eksekusi script di folder upload
            if (!file_exists($ht)) {
                @file_put_contents($ht, "<FilesMatch \"\\.(php|phtml|phar|pl|cgi)$\">\n    Require all denied\n</FilesMatch>\n");
            }
            $name = 'prg_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) {
                throw new ProgBusinessError('Gagal menyimpan file. Cek izin tulis folder uploads/progress.');
            }
            /*$destination = $dir . '/' . $name;

            $moveResult = move_uploaded_file($f['tmp_name'], $destination);

            if (!$moveResult) {
                $lastError = error_get_last();

                error_log('PROGRESS UPLOAD DIAGNOSTIC: ' . json_encode([
                    'tmp_name' => $f['tmp_name'],
                    'tmp_exists' => file_exists($f['tmp_name']),
                    'tmp_readable' => is_readable($f['tmp_name']),
                    'tmp_size' => file_exists($f['tmp_name'])
                        ? filesize($f['tmp_name']) : null,
                    'destination' => $destination,
                    'destination_dir_exists' => is_dir($dir),
                    'destination_dir_writable' => is_writable($dir),
                    'disk_free' => @disk_free_space($dir),
                    'last_error' => $lastError
                ]));

                throw new ProgBusinessError(
                    'Gagal menyimpan foto. Silakan hubungi administrator.'
                );
            }*/

            sendJsonResponse(true, ['url' => rtrim(BASE_URL, '/') . '/uploads/progress/' . rawurlencode($name), 'name' => $name]);
            break;

        /* ------------------------------------------------------------------
         * Ajukan klaim progress
         * ------------------------------------------------------------------ */
        case 'submit_claim':
            prog_ensure_task_cols($db);
            prog_need_access(PROG_ACCESS_REPORT, 'melaporkan progress');
            $pid     = (int)($_POST['project_id'] ?? 0);
            $taskId  = (int)($_POST['task_id'] ?? 0);
            $date    = (string)($_POST['report_date'] ?? '');
            $taskPct = round((float)($_POST['task_percent_claimed'] ?? ($_POST['percent_claimed'] ?? -1)), 2);
            $note    = prog_text($_POST['note'] ?? '', 1000);
            $evid    = prog_text($_POST['evidence_ref'] ?? '', 2000);

            $d = DateTime::createFromFormat('Y-m-d', $date);
            if (!$d || $d->format('Y-m-d') !== $date) throw new ProgBusinessError('Tanggal laporan tidak valid.');
            if ($date > date('Y-m-d')) throw new ProgBusinessError('Tanggal laporan tidak boleh di masa depan.');
            if ($taskId <= 0) throw new ProgBusinessError('Pilih Task Proyek terlebih dahulu.');
            if ($taskPct <= 0 || $taskPct > 100) throw new ProgBusinessError('Persen progress task harus antara 1 - 100.');
            if (PROG_REQUIRE_EVIDENCE && $evid === '') throw new ProgBusinessError('Bukti foto / PDF wajib diunggah.');

            $stT = $db->prepare("SELECT id, task_name, COALESCE(progress, 0) AS progress FROM public.project_tasks WHERE id = :tid AND project_id = :pid");
            $stT->execute([':tid' => $taskId, ':pid' => $pid]);
            $taskRow = $stT->fetch(PDO::FETCH_ASSOC);
            if (!$taskRow) throw new ProgBusinessError('Task proyek tidak ditemukan.');
            if ($taskPct <= (float)$taskRow['progress']) {
                throw new ProgBusinessError("Progress task {$taskPct}% harus lebih besar dari progres task saat ini ({$taskRow['progress']}%).");
            }

            $aiCheck = prog_ai_verify_photo($db, $evid, (string)$taskRow['task_name']);

            $db->beginTransaction();
            try {
                $st = $db->prepare("SELECT name, status, COALESCE(progress, 0) AS progress FROM projects WHERE id = :id FOR UPDATE");
                $st->execute([':id' => $pid]);
                $pj = $st->fetch(PDO::FETCH_ASSOC);
                if (!$pj) throw new ProgBusinessError('Proyek tidak ditemukan.');
                if (!in_array($pj['status'], ['Belum Mulai', 'Berjalan', 'Tertunda'], true)) {
                    throw new ProgBusinessError("Progress hanya bisa dilaporkan untuk proyek berstatus Berjalan / Tertunda.");
                }
                $cur = (int)$pj['progress'];
                $st = $db->prepare("SELECT 1 FROM project_progress_log WHERE project_id = :p AND status IN ('Diajukan', 'Dikembalikan')");
                $st->execute([':p' => $pid]);
                if ($st->fetchColumn()) throw new ProgBusinessError('Masih ada klaim progress yang menunggu verifikasi atau perlu direvisi (status Diajukan / Dikembalikan).');

                if ($aiCheck['checked'] && !$aiCheck['match']) {
                    $aiReason = prog_text('[AI AUDIT 0% - FOTO TIDAK SESUAI TASK: ' . $taskRow['task_name'] . '] ' . $aiCheck['reason'], 950);
                    $st = $db->prepare("INSERT INTO project_progress_log (project_id, task_id, task_percent_claimed, report_date, percent_claimed, prev_percent, reported_by, note, evidence_ref, status, verified_by, verified_at, verify_note) VALUES (:p, :tid, 0, CAST(:d AS date), :cur, :cur, :u, :n, :e, 'Ditolak AI (0%)', :u, NOW(), :vn) RETURNING id");
                    $st->execute([':p' => $pid, ':tid' => $taskId, ':d' => $date, ':cur' => $cur, ':u' => $userId, ':n' => $note !== '' ? $note : null, ':e' => $evid, ':vn' => $aiReason]);
                    $id = (int)$st->fetchColumn();
                    $db->commit();
                    sendJsonResponse(true, ['id' => $id, 'ai_rejected' => true, 'ai_match' => false, 'ai_task' => $taskRow['task_name'], 'ai_reason' => $aiCheck['reason']], "PERINGATAN AUDIT AI: Foto bukti TIDAK SESUAI task \"{$taskRow['task_name']}\" ({$aiCheck['reason']}). Foto tetap disimpan, progress dicatat 0%.");
                }

                $pct = prog_calc_project_pct($db, $pid, $taskId, $taskPct, $cur);
                $fullNote = $note;
                if ($aiCheck['checked'] && $aiCheck['match'] && $aiCheck['reason'] !== '') {
                    $fullNote = prog_text(($fullNote !== '' ? $fullNote . ' ' : '') . '[AI Verified: ' . $aiCheck['reason'] . ']', 1000);
                }
                $st = $db->prepare("INSERT INTO project_progress_log (project_id, task_id, task_percent_claimed, report_date, percent_claimed, prev_percent, reported_by, note, evidence_ref, status) VALUES (:p, :tid, :tpct, CAST(:d AS date), :pct, :prev, :u, :n, :e, 'Diajukan') RETURNING id");
                $st->execute([':p' => $pid, ':tid' => $taskId, ':tpct' => $taskPct, ':d' => $date, ':pct' => $pct, ':prev' => $cur, ':u' => $userId, ':n' => $fullNote !== '' ? $fullNote : null, ':e' => $evid]);
                $id = (int)$st->fetchColumn();
                $db->commit();
                sendJsonResponse(true, ['id' => $id, 'ai_rejected' => false, 'ai_match' => true, 'ai_task' => $taskRow['task_name'], 'ai_reason' => $aiCheck['reason']], "Klaim task \"{$taskRow['task_name']}\" ({$taskPct}%) diajukan (estimasi proyek {$pct}%), menunggu verifikasi.");
            } catch (Throwable $e) {
                if ($db->inTransaction()) { $db->rollBack(); }
                throw $e;
            }
            break;

        case 'edit_claim':
            prog_ensure_task_cols($db); prog_need_access(PROG_ACCESS_REPORT, 'mengubah klaim progress');
            $id = (int)($_POST['id'] ?? 0); $pid = (int)($_POST['project_id'] ?? 0); $taskId = (int)($_POST['task_id'] ?? 0);
            $date = (string)($_POST['report_date'] ?? ''); $taskPct = round((float)($_POST['task_percent_claimed'] ?? -1), 2);
            $note = prog_text($_POST['note'] ?? '', 1000); $evid = prog_text($_POST['evidence_ref'] ?? '', 2000);
            if ($id <= 0 || $taskId <= 0 || $taskPct <= 0 || $taskPct > 100 || $evid === '') throw new ProgBusinessError('Lengkapi task, persen (1-100), dan bukti.');
            $stT = $db->prepare("SELECT id, task_name, COALESCE(progress, 0) AS progress FROM public.project_tasks WHERE id = :tid AND project_id = :pid");
            $stT->execute([':tid' => $taskId, ':pid' => $pid]); $taskRow = $stT->fetch(PDO::FETCH_ASSOC);
            if (!$taskRow || $taskPct <= (float)$taskRow['progress']) throw new ProgBusinessError('Task tidak valid atau persen tidak naik.');
            $aiCheck = prog_ai_verify_photo($db, $evid, (string)$taskRow['task_name']);
            $db->beginTransaction();
            try {
                $st = $db->prepare("SELECT * FROM project_progress_log WHERE id = :id FOR UPDATE"); $st->execute([':id' => $id]); $cl = $st->fetch(PDO::FETCH_ASSOC);
                if (!$cl || !in_array($cl['status'], ['Diajukan', 'Dikembalikan'], true)) throw new ProgBusinessError('Hanya klaim Diajukan / Dikembalikan yang bisa diedit.');
                $cur = (int)$cl['prev_percent'];
                if ($aiCheck['checked'] && !$aiCheck['match']) {
                    $aiReason = prog_text('[AI AUDIT 0% - TIDAK SESUAI TASK] ' . $aiCheck['reason'], 950);
                    $db->prepare("UPDATE project_progress_log SET task_id=:tid, task_percent_claimed=0, report_date=CAST(:d AS date), percent_claimed=:cur, note=:n, evidence_ref=:e, status='Ditolak AI (0%)', verified_by=:u, verified_at=NOW(), verify_note=:vn WHERE id=:id")
                       ->execute([':tid'=>$taskId, ':d'=>$date, ':cur'=>$cur, ':n'=>$note ?: null, ':e'=>$evid, ':u'=>$userId, ':vn'=>$aiReason, ':id'=>$id]);
                    $db->commit();
                    sendJsonResponse(true, ['id' => $id, 'ai_rejected' => true, 'ai_task' => $taskRow['task_name'], 'ai_reason' => $aiCheck['reason']], 'Audit AI: Foto tidak sesuai task (0%).');
                }
                $pct = prog_calc_project_pct($db, $pid, $taskId, $taskPct, $cur);
                $cleanNote = preg_replace('/\s*\[AI Verified:.*?\]$/', '', $note);
                $fullNote = ($aiCheck['checked'] && $aiCheck['match'] && $aiCheck['reason'] !== '') ? prog_text(($cleanNote ? $cleanNote . ' ' : '') . '[AI Verified: ' . $aiCheck['reason'] . ']', 1000) : $cleanNote;
                $db->prepare("UPDATE project_progress_log SET task_id=:tid, task_percent_claimed=:tpct, report_date=CAST(:d AS date), percent_claimed=:pct, note=:n, evidence_ref=:e, status='Diajukan' WHERE id=:id")
                   ->execute([':tid'=>$taskId, ':tpct'=>$taskPct, ':d'=>$date, ':pct'=>$pct, ':n'=>$fullNote ?: null, ':e'=>$evid, ':id'=>$id]);
                $db->commit();
                sendJsonResponse(true, ['id' => $id, 'ai_rejected' => false, 'ai_task' => $taskRow['task_name'], 'ai_reason' => $aiCheck['reason']], "Klaim task {$taskRow['task_name']} ({$taskPct}%) diperbarui & diajukan ulang.");
            } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
            break;

        case 'verify':
            prog_need_access(PROG_ACCESS_VERIFY, 'memverifikasi progress');
            $id       = (int)($_POST['id'] ?? 0);
            $decision = (string)($_POST['decision'] ?? '');
            $vnote    = prog_text($_POST['verify_note'] ?? '', 1000);
            if (!in_array($decision, ['Diverifikasi', 'Dikembalikan', 'Ditolak'], true)) throw new ProgBusinessError('Keputusan tidak valid.');

            $db->beginTransaction();
            try {
                $st = $db->prepare("SELECT * FROM project_progress_log WHERE id = :id FOR UPDATE");
                $st->execute([':id' => $id]);
                $cl = $st->fetch(PDO::FETCH_ASSOC);
                if (!$cl) throw new ProgBusinessError('Klaim tidak ditemukan.');
                if (!in_array($cl['status'], ['Diajukan', 'Dikembalikan'], true)) throw new ProgBusinessError("Klaim ini sudah berstatus {$cl['status']}.");
                if (!PROG_ALLOW_SELF_VERIFY && (int)$cl['reported_by'] === $userId) {
                    throw new ProgBusinessError('Klaim tidak boleh diverifikasi oleh pelapornya sendiri. Minta PM / QS lain memverifikasi.');
                }
                $pid = (int)$cl['project_id'];
                $pct = (int)$cl['percent_claimed'];

                $st = $db->prepare("SELECT name, COALESCE(progress, 0) AS progress FROM projects WHERE id = :id FOR UPDATE");
                $st->execute([':id' => $pid]);
                $pj = $st->fetch(PDO::FETCH_ASSOC);
                if (!$pj) throw new ProgBusinessError('Proyek tidak ditemukan.');

                if ($decision === 'Dikembalikan') {
                    if ($vnote === '') throw new ProgBusinessError('Catatan revisi untuk pelapor wajib diisi.');
                    $db->prepare("UPDATE project_progress_log SET status = 'Dikembalikan', verified_by = :u, verified_at = NOW(), verify_note = :n WHERE id = :id")->execute([':u' => $userId, ':n' => $vnote, ':id' => $id]);
                    $db->commit(); sendJsonResponse(true, [], "Klaim {$pct}% dikembalikan ke pelapor untuk direvisi.");
                }
                if ($decision === 'Ditolak') {
                    if ($vnote === '') throw new ProgBusinessError('Alasan penolakan wajib diisi.');
                    $st = $db->prepare("UPDATE project_progress_log SET status = 'Ditolak', verified_by = :u, verified_at = NOW(), verify_note = :n WHERE id = :id");
                    $st->execute([':u' => $userId, ':n' => $vnote, ':id' => $id]);
                    $db->commit();
                    sendJsonResponse(true, [], "Klaim {$pct}% ditolak.");
                }

                // Setujui: hitung posisi biaya pada progress yang diklaim, simpan sebagai jejak audit
                if ($pct <= (int)$pj['progress']) {
                    throw new ProgBusinessError("Klaim {$pct}% tidak lebih besar dari progress terverifikasi sekarang ({$pj['progress']}%). Tolak atau batalkan klaim ini.");
                }
                // [F-1.1 2026-11-16] Hard-block yang sama seperti submit_claim, ditegakkan ulang saat verifikasi:
                // bila antara pengajuan dan verifikasi belum ada issue material, klaim 100% tetap ditolak (audit A1).
                $acV = ProjectActualCost($db, $pid);
                if ($acV !== null && $pct >= 100 && $acV['cost_material'] <= 0) {
                    throw new ProgBusinessError(
                        'Klaim 100% DITOLAK: belum ada realisasi pemakaian material (issue material Rp 0) untuk proyek ini. ' .
                        'Catat issue material di modul Warehouse Issuing terlebih dahulu.');
                }
                $m = prog_metrics($db, $pid, '', $pct)[0] ?? null;
                if (!$m) throw new ProgBusinessError('Data proyek tidak ditemukan.');
                if ($m['cpi'] !== null && $m['cpi'] < PROG_CPI_RED && $vnote === '') {
                    throw new ProgBusinessError('Indeks biaya pada progress ' . $pct . '% adalah ' . number_format($m['cpi'], 2, ',', '.') .
                        ' (di bawah ' . number_format(PROG_CPI_RED, 2, ',', '.') . '): biaya terpakai ' . prog_fmt($m['cost_actual']) .
                        ' jauh melebihi nilai pekerjaan ' . prog_fmt($m['earned_value']) . '. Isi catatan verifikasi bila tetap disetujui.');
                }
                $st = $db->prepare("
                    UPDATE project_progress_log
                       SET status = 'Diverifikasi', verified_by = :u, verified_at = NOW(), verify_note = :n,
                           snap_budget_base = :sb, snap_cost_base = :sc, snap_cpi = :cpi
                     WHERE id = :id");
                $st->execute([':u' => $userId, ':n' => $vnote !== '' ? $vnote : null, ':sb' => $m['budget_base'],
                              ':sc' => $m['cost_actual'], ':cpi' => $m['cpi'], ':id' => $id]);
                if (!empty($cl['task_id']) && $cl['task_percent_claimed'] !== null) {
                    $tpNew = (float)$cl['task_percent_claimed'];
                    $tSt = $tpNew >= 100 ? 'Selesai' : 'Berjalan';
                    $db->prepare("UPDATE public.project_tasks SET progress = :tp, status = :ts WHERE id = :tid")
                       ->execute([':tp' => $tpNew, ':ts' => $tSt, ':tid' => (int)$cl['task_id']]);
                    $pct = prog_calc_project_pct($db, $pid, (int)$cl['task_id'], $tpNew, (int)$pj['progress']);
                    $scSync = prog_sync_subcon_progress($db, (int)$cl['task_id'], $tpNew, (string)$cl['report_date'], (string)($cl['evidence_ref'] ?? ''), (string)($cl['note'] ?? ''), $userId);
                    if ($scSync) { $db->prepare("UPDATE project_progress_log SET subcon_progress_id = :sp WHERE id = :id")->execute([':sp' => $scSync['subcon_progress_id'], ':id' => $id]); }
                }
                $newProjSt = ($pct >= 100) ? 'Selesai' : 'Berjalan';
                $st = $db->prepare("UPDATE projects SET progress = :p, status = CASE WHEN status IN ('Belum Mulai', 'Berjalan') THEN :st ELSE status END, updated_at = NOW() WHERE id = :id");
                $st->execute([':p' => $pct, ':st' => $newProjSt, ':id' => $pid]);

                // [F-1.1] Jika progress disetujui, update status invoice yang belum released
                $stInv = $db->prepare("UPDATE project_invoices SET release_status = 'released', release_date = CURRENT_DATE WHERE project_id = :pid AND release_status = 'draft'");
                $stInv->execute([':pid' => $pid]);
                $db->commit();
                sendJsonResponse(true, [], "Progress {$pj['name']} terverifikasi {$pct}%." .
                    ($m['cpi'] !== null ? ' Indeks biaya ' . number_format($m['cpi'], 2, ',', '.') . ' (' . $m['cpi_status'] . ').' : ''));
            } catch (Throwable $e) {
                if ($db->inTransaction()) { $db->rollBack(); }
                throw $e;
            }
            break;

        /* ------------------------------------------------------------------
         * Batalkan klaim yang masih Diajukan
         * ------------------------------------------------------------------ */
        case 'cancel_claim':
            prog_need_access(PROG_ACCESS_REPORT, 'membatalkan klaim progress');
            $id = (int)($_POST['id'] ?? 0);
            $db->beginTransaction();
            try {
                $st = $db->prepare("SELECT status, reported_by, percent_claimed FROM project_progress_log WHERE id = :id FOR UPDATE");
                $st->execute([':id' => $id]);
                $cl = $st->fetch(PDO::FETCH_ASSOC);
                if (!$cl) throw new ProgBusinessError('Klaim tidak ditemukan.');
                if (!in_array($cl['status'], ['Diajukan', 'Dikembalikan'], true)) throw new ProgBusinessError("Klaim berstatus {$cl['status']} tidak dapat dibatalkan.");
                if ((int)$cl['reported_by'] !== $userId && intval($_SESSION['FormAccess'] ?? 0) < PROG_ACCESS_VERIFY) {
                    throw new ProgBusinessError('Hanya pelapor (atau pemverifikasi) yang dapat membatalkan klaim ini.');
                }
                $st = $db->prepare("UPDATE project_progress_log SET status = 'Dibatalkan', verified_by = :u, verified_at = NOW() WHERE id = :id");
                $st->execute([':u' => $userId, ':id' => $id]);
                $db->commit();
                sendJsonResponse(true, [], 'Klaim ' . (int)$cl['percent_claimed'] . '% dibatalkan.');
            } catch (Throwable $e) {
                if ($db->inTransaction()) { $db->rollBack(); }
                throw $e;
            }
            break;

        case 'reset_progress':
            prog_ensure_task_cols($db); prog_need_access(PROG_ACCESS_RESET, 'mereset progress ke 0%');
            $pid = (int)($_POST['project_id'] ?? 0); $reason = prog_text($_POST['reason'] ?? '', 500);
            if ($pid <= 0 || strlen($reason) < 5) throw new ProgBusinessError('Proyek tidak valid atau alasan minimal 5 karakter.');
            $db->beginTransaction();
            try {
                $st = $db->prepare("SELECT id, name FROM public.projects WHERE id = :id FOR UPDATE"); $st->execute([':id' => $pid]); $pj = $st->fetch(PDO::FETCH_ASSOC);
                if (!$pj) throw new ProgBusinessError('Proyek tidak ditemukan.');
                $stJ = $db->prepare("SELECT DISTINCT je.id FROM public.journal_entries je WHERE (je.reference_type::text = 'subcon_progress' AND je.reference_id IN (SELECT sp.id FROM public.subcon_progress sp JOIN public.subcon_contracts sc ON sc.id = sp.contract_id WHERE sc.project_id = :pid)) OR (je.reference_type::text = 'subcon_invoice' AND je.reference_id IN (SELECT si.id FROM public.subcon_invoices si JOIN public.subcon_contracts sc ON sc.id = si.contract_id WHERE sc.project_id = :pid)) OR (je.reference_type::text = 'subcon_invoice_pay' AND je.reference_id IN (SELECT sip.id FROM public.subcon_invoice_payments sip JOIN public.subcon_contracts sc ON sc.id = sip.contract_id WHERE sc.project_id = :pid)) OR (je.reference_type::text = 'project_wip_release' AND je.reference_id IN (SELECT id FROM public.project_wip_release WHERE project_id = :pid))");
                $stJ->execute([':pid' => $pid]); $jids = $stJ->fetchAll(PDO::FETCH_COLUMN); $delJ = count($jids);
                if ($delJ > 0) {
                    $inL = implode(',', array_map('intval', $jids));
                    $db->exec("DELETE FROM public.general_ledger WHERE journal_line_id IN (SELECT id FROM public.journal_lines WHERE journal_id IN ({$inL}))");
                    $db->exec("DELETE FROM public.journal_lines WHERE journal_id IN ({$inL})");
                    $db->exec("DELETE FROM public.journal_entries WHERE id IN ({$inL})");
                    $db->exec("WITH calc AS (SELECT gl.id, SUM(gl.debit - gl.credit) OVER (PARTITION BY gl.account_id ORDER BY gl.transaction_date ASC, gl.id ASC) AS nb FROM public.general_ledger gl) UPDATE public.general_ledger gl SET running_balance = calc.nb FROM calc WHERE gl.id = calc.id AND gl.running_balance IS DISTINCT FROM calc.nb");
                }
                $glDiff = (float)$db->query("SELECT COALESCE(SUM(debit - credit), 0) FROM public.general_ledger")->fetchColumn();
                if (abs($glDiff) > 0.01) throw new ProgBusinessError('Validasi audit gagal: selisih GL ' . prog_fmt($glDiff));
                $db->prepare("DELETE FROM public.project_wip_release WHERE project_id = :pid")->execute([':pid' => $pid]);
                $db->prepare("DELETE FROM public.subcon_invoice_payments WHERE contract_id IN (SELECT id FROM public.subcon_contracts WHERE project_id = :pid)")->execute([':pid' => $pid]);
                $db->prepare("DELETE FROM public.subcon_invoices WHERE contract_id IN (SELECT id FROM public.subcon_contracts WHERE project_id = :pid)")->execute([':pid' => $pid]);
                $db->prepare("DELETE FROM public.subcon_progress_dtl WHERE progress_id IN (SELECT sp.id FROM public.subcon_progress sp JOIN public.subcon_contracts sc ON sc.id = sp.contract_id WHERE sc.project_id = :pid)")->execute([':pid' => $pid]);
                $db->prepare("DELETE FROM public.subcon_progress WHERE contract_id IN (SELECT id FROM public.subcon_contracts WHERE project_id = :pid)")->execute([':pid' => $pid]);
                $db->prepare("DELETE FROM public.project_progress_log WHERE project_id = :pid")->execute([':pid' => $pid]);
                $db->prepare("UPDATE public.project_tasks SET progress = 0, status = 'Belum Mulai' WHERE project_id = :pid")->execute([':pid' => $pid]);
                $db->prepare("UPDATE public.projects SET progress = 0, updated_at = NOW() WHERE id = :pid")->execute([':pid' => $pid]);
                $db->commit();
                sendJsonResponse(true, ['deleted_journals' => $delJ], "Progress \"{$pj['name']}\" direset ke 0% ({$delJ} jurnal dihapus, Neraca Saldo valid 0,00).");
            } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
            break;

        case 'check_photo_ai':
            prog_need_access(PROG_ACCESS_REPORT, 'menganalisa foto AI');
            $tid = (int)($_POST['task_id'] ?? 0);
            if ($tid <= 0) throw new ProgBusinessError('Pilih Task Proyek terlebih dahulu.');
            if (empty($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) throw new ProgBusinessError('Pilih foto terlebih dahulu.');
            $stT = $db->prepare("SELECT task_name FROM public.project_tasks WHERE id = :tid");
            $stT->execute([':tid' => $tid]);
            $tName = (string)$stT->fetchColumn();
            if ($tName === '') throw new ProgBusinessError('Task proyek tidak ditemukan.');
            $tmpDir = dirname(__DIR__) . '/uploads/progress';
            if (!is_dir($tmpDir)) @mkdir($tmpDir, 0755, true);
            $tmpName = 'tmp_ai_' . bin2hex(random_bytes(4)) . '.jpg';
            $tmpPath = $tmpDir . '/' . $tmpName;
            if (!move_uploaded_file($_FILES['file']['tmp_name'], $tmpPath)) throw new ProgBusinessError('Gagal memproses foto sementara.');
            $ai = prog_ai_verify_photo($db, $tmpName, $tName);
            @unlink($tmpPath);
            sendJsonResponse(true, ['match' => (bool)$ai['match'], 'checked' => (bool)$ai['checked'], 'task_name' => $tName, 'reason' => $ai['reason']], $ai['match'] ? 'Foto sesuai dengan task.' : 'Foto TIDAK sesuai dengan task!');
            break;

        default:
            sendJsonResponse(false, [], 'Aksi/Task tidak dikenal.');
            break;
    }
} catch (ProgBusinessError $e) {
    sendJsonResponse(false, [], $e->getMessage());
} catch (PDOException $e) {
    error_log('[project.progressCRD] ' . $e->getMessage());
    sendJsonResponse(false, [], 'Database Error: ' . $e->getMessage());
} catch (Throwable $e) {
    error_log('[project.progressCRD] ' . $e->getMessage());
    sendJsonResponse(false, [], 'System Error: ' . $e->getMessage());
}