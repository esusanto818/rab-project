<?php
require_once __DIR__ . '/../php-func/user.valid.php';
/**
 * m.proyekCRD.php
 * ============================================================
 * Backend Controller untuk Master Proyek (public.projects)
 * Beserta Integrasi AI Task Breakdown & Validasi Rentang Tanggal.
 * [AUTO-INV] + Penerbitan tagihan otomatis (DP / Termin 1-3 = 30-20-20-30) berdasar breakdown task.
 * ============================================================
 */

ini_set('display_errors', '0');
ob_start();

require_once __DIR__ . '/../php-func/function.all.php';
require_once __DIR__ . '/../php-class/crudClass.php';
require_once __DIR__ . '/../php-func/ai_client.php';


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json');

$task = $_REQUEST['task'] ?? '';

/* Perlindungan mandiri: wajib login dan memiliki hak minimal baca modul proyek. */
if (empty($_SESSION['user_id']) || !is_numeric($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
    http_response_code(401);
    mpJson(['success' => false, 'message' => 'Sesi berakhir, silakan login ulang.']);
}
$access = (int)($_SESSION['FormAccess'] ?? 0);
if ($access < 1) {
    http_response_code(403);
    mpJson(['success' => false, 'message' => 'Anda tidak memiliki hak akses untuk membaca data proyek.']);
}

/* Operasi yang mengubah data proyek/RAB/tagihan hanya boleh dipanggil melalui POST. */
if (in_array($task, ['upload_attachment','delete_attachment','import_boq_csv','auto_invoice', 'save_ai_task_plan', 'create', 'update', 'delete'], true)
    && ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    mpJson(['success' => false, 'message' => 'Metode harus POST untuk operasi perubahan data proyek.']);
}

$db   = new crud();

function mpJson(array $payload) {
    if (ob_get_length()) { ob_clean(); }
    echo json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function PrepOrFailMP($stmt, $context = '') {
    if ($stmt === false) {
        throw new Exception(($context ? "[{$context}] " : '') . 'Query gagal dijalankan.');
    }
    return $stmt;
}
function mpFetchAll($db, $sql, array $params = [], $ctx = '') {
    $stmt = $db->prepare($sql);
    PrepOrFailMP($stmt, $ctx);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
function mpFetchOne($db, $sql, array $params = [], $ctx = '') {
    $stmt = $db->prepare($sql);
    PrepOrFailMP($stmt, $ctx);
    $stmt->execute($params);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row === false ? null : $row;
}
function mpExec($db, $sql, array $params = [], $ctx = '') {
    $stmt = $db->prepare($sql);
    PrepOrFailMP($stmt, $ctx);
    $stmt->execute($params);
    return $stmt;
}


/* ============================================================
 * [AUTO-INV][NEW] Penerbitan tagihan (invoice) otomatis berdasarkan breakdown task AI
 * ------------------------------------------------------------
 * Aturan:
 *  - 4 slot: Down Payment, Termin 1, Termin 2, Pelunasan Proyek = 30-20-20-30 dari Nilai Kontrak
 *    (DP mengikuti projects.dp_min_pct bila diisi; sisanya dibagi proporsional 20:20:30).
 *  - Tgl invoice = tgl mulai task pemicu - 7 hari ; Jatuh tempo = tgl mulai task pemicu - 1 hari.
 *  - DP dipicu task pertama; Termin 1-3 dipicu task yang dipilih AI (fallback: titik 25% / 50% / 75% durasi kerja).
 *  - Analisis data tagihan & pembayaran: belum ada tagihan -> mulai dari DP; sudah ada n tagihan -> lanjut slot ke n+1.
 *  - Slot terakhir menyerap sisa agar total tagihan = Nilai Kontrak (tidak ada selisih pembulatan).
 *  - Tagihan otomatis yang belum dibayar ikut disesuaikan tanggalnya bila task di-breakdown ulang.
 *  - [PPN] Nilai slot = DPP dari Nilai Kontrak (bila ppn_inclusive, DPP = kontrak / (1 + tarif)); PPN Keluaran = DPP x projects.ppn_rate;
 *    amount = DPP + PPN, sama dengan project_invoiceCRD.php.
 *  - [JURNAL] Tiap tagihan diposting lewat AutoPostJournal (PROJECT_INVOICE + PROJECT_INVOICE_PPN) dalam transaksi yang sama; gagal posting = batal semua.
 *    Sinkron tanggal tagihan otomatis = reverse jurnal lama lalu posting ulang di tanggal baru.
 * Butuh migrasi: sql/2026-10-28.project_invoices_auto.sql
 * ============================================================ */
const MP_INV_LEAD_DAYS    = 7;                                    /* tgl invoice = mulai task - 7 hari */
const MP_INV_REST_WEIGHTS = [20, 20, 30];                         /* bobot Termin 1..3 (DP dihitung terpisah) */
const MP_INV_NAMES        = ['Down Payment', 'Termin 1', 'Termin 2', 'Pelunasan Proyek'];

const MP_JOURNAL_REF = 'project_invoice';          /* sama dengan project_invoiceCRD.php (TI_JOURNAL_REF) */
const MP_PPN_RULE    = 'PROJECT_INVOICE_PPN';      /* Dr Piutang Usaha / Cr PPN Keluaran */

function mpBool($v) { return $v === true || $v === 't' || $v === '1' || $v === 1; }

/* [AUTO-INV][REFACTOR] panggilan Gemini dipakai bersama oleh breakdown task & analisis tagihan */
if (!function_exists("mpCallGemini")) {
    function mpCallGemini($prompt, $timeout = 45) {
        global $db;
        $res = ai_request_with_failover($db, "M_PROYEK", (string)$prompt, ["timeout" => $timeout, "max_tokens" => 16384], (int)($_SESSION["user_id"] ?? 0));
        if (empty($res["success"])) {
            throw new Exception($res["error"] ?: "Semua provider AI gagal dihubungi.");
        }
        $GLOBALS["mp_last_ai_meta"] = $res;
        return $res["response"];
    }
}

/* [JURNAL] jurnal penagihan: DPP -> pendapatan, PPN -> PPN Keluaran (sama dengan ti_post_journal) */
function mpPostInvoiceJournal($db, $invId, $invNo, $date, $dpp, $ppn, $projectName) {
    $jr = AutoPostJournal($db, [
        'rule_code' => 'PROJECT_INVOICE', 'reference_type' => MP_JOURNAL_REF, 'reference_id' => $invId,
        'journal_date' => $date, 'amount' => $dpp, 'description' => "Tagihan termin {$invNo} - {$projectName}",
    ]);
    if (!$jr['success']) throw new Exception('Gagal posting jurnal penagihan: ' . $jr['message']);
    if ($ppn > 0.01) {
        $jr = AutoPostJournal($db, [
            'rule_code' => MP_PPN_RULE, 'reference_type' => MP_JOURNAL_REF, 'reference_id' => $invId,
            'journal_date' => $date, 'amount' => $ppn, 'description' => "PPN Keluaran termin {$invNo} - {$projectName}",
        ]);
        if (!$jr['success']) throw new Exception('Gagal posting jurnal PPN Keluaran: ' . $jr['message']);
    }
}
function mpHasJournal($db, $invId) {
    return (bool)mpFetchOne($db, "SELECT 1 AS x FROM public.journal_entries WHERE reference_type::text = :t AND reference_id = :id LIMIT 1",
                            ['t' => MP_JOURNAL_REF, 'id' => $invId], 'cek jurnal');
}

/* Persentase per slot: DP = dp_min_pct (default 30), sisanya proporsional 20:20:30 -> default 30-20-20-30 */
function mpSlotPcts($dpPct) {
    $dp   = ($dpPct > 0 && $dpPct < 100) ? (float)$dpPct : 30.0;
    $rest = 100 - $dp;
    $sw   = array_sum(MP_INV_REST_WEIGHTS);
    $p    = [$dp];
    foreach (MP_INV_REST_WEIGHTS as $w) $p[] = round($rest * $w / $sw, 2);
    return $p;
}

/* Titik pemicu default (index task): DP = task 1; Termin 1-3 = task pertama yang dimulai setelah 25% / 50% / 75% total durasi */
function mpDefaultAnchors(array $tasks) {
    $n = count($tasks); $cumBefore = []; $cum = 0;
    foreach ($tasks as $i => $t) {
        $d = max(1, (int)floor((strtotime($t['end_date']) - strtotime($t['start_date'])) / 86400) + 1);
        $cumBefore[$i] = $cum; $cum += $d;
    }
    $idx = [0];
    foreach ([0.25, 0.50, 0.75] as $target) {
        $prev = end($idx); $pick = $n - 1;
        for ($i = $prev + 1; $i < $n; $i++) {
            if ($cum > 0 && $cumBefore[$i] / $cum >= $target - 1e-9) { $pick = $i; break; }
        }
        $idx[] = $pick;
    }
    return $idx;
}

/* Nomor invoice berurutan dari satu nomor awal (CreateRefNo membaca data ter-commit, jadi tidak aman dipanggil berulang dalam 1 transaksi) */
function mpRefPlus($ref, $n) {
    if ($n === 0) return $ref;
    if (preg_match('/^(.*?)(\d+)$/', $ref, $m)) {
        return $m[1] . str_pad((string)((int)$m[2] + $n), strlen($m[2]), '0', STR_PAD_LEFT);
    }
    return $ref . '-' . $n;
}

function mpMinusDays($ymd, $days) { return date('Y-m-d', strtotime($ymd . " -{$days} days")); }

/* Analisis data proyek + tagihan + pembayaran klien -> rencana tagihan (belum menyimpan apa pun) */
function mpBuildInvoicePlan($db, $projectId, $useAi = true) {
    $proj = mpFetchOne($db, "SELECT id, name, client_id, contract_value, dp_min_pct, ppn_rate, ppn_inclusive FROM projects WHERE id = :id", ['id' => $projectId], 'plan_proj');
    if (!$proj) throw new Exception('Proyek tidak ditemukan.');
    $cv = round((float)$proj['contract_value'], 2);
    if ($cv <= 0) throw new Exception('Nilai Kontrak (Plafon) proyek belum diisi, tagihan tidak dapat dihitung.');

    /* [PPN] basis DPP: nilai kontrak sudah termasuk PPN -> DPP = kontrak / (1 + tarif) */
    $ppnRate = round((float)$proj['ppn_rate'], 2);
    $base    = (mpBool($proj['ppn_inclusive']) && $ppnRate > 0) ? round($cv / (1 + $ppnRate / 100), 2) : $cv;

    $tasks = mpFetchAll($db, "SELECT id, task_name, start_date, end_date FROM public.project_tasks WHERE project_id = :p ORDER BY start_date ASC, id ASC", ['p' => $projectId], 'plan_tasks');
    if (!count($tasks)) throw new Exception('Breakdown task proyek belum ada. Jalankan ANALISIS & BAGI TASK (AI) terlebih dahulu.');

    $existing = mpFetchAll($db,
        "SELECT id, inv_no, termin_name, invoice_date, due_date, amount, CASE WHEN dpp_amount > 0 THEN dpp_amount ELSE amount END AS dpp,
                paid_amount, task_id, COALESCE(auto_generated, false) AS auto_generated
           FROM project_invoices WHERE project_id = :p ORDER BY invoice_date ASC, id ASC", ['p' => $projectId], 'plan_existing');
    $k = count($existing);
    $invoiced = 0.0; $invoicedDpp = 0.0; $paid = 0.0;
    foreach ($existing as $e) { $invoiced += (float)$e['amount']; $invoicedDpp += (float)$e['dpp']; $paid += (float)$e['paid_amount']; }

    /* riwayat pembayaran klien (seluruh proyek klien yang sama) sebagai bahan analisis AI */
    $cli = ['inv_count' => 0, 'invoiced' => 0, 'paid' => 0];
    if ($proj['client_id']) {
        $cli = mpFetchOne($db,
            "SELECT COUNT(*) AS inv_count, COALESCE(SUM(i.amount),0) AS invoiced, COALESCE(SUM(i.paid_amount),0) AS paid
               FROM project_invoices i JOIN projects p ON p.id = i.project_id WHERE p.client_id = :c",
            ['c' => (int)$proj['client_id']], 'plan_client') ?: $cli;
    }

    /* slot yang bisa disinkronkan = tagihan otomatis yang belum ada pembayaran */
    $syncable = [];
    for ($j = 0; $j < min($k, 4); $j++) {
        if (mpBool($existing[$j]['auto_generated']) && (float)$existing[$j]['paid_amount'] <= 0) $syncable[] = $j;
    }

    $rows = []; $analysis = ''; $aiUsed = false;
    $pcts = mpSlotPcts((float)$proj['dp_min_pct']);

    if ($k < 4 || count($syncable)) {
        /* --- titik pemicu: default deterministik, lalu coba disempurnakan AI --- */
        $anchors = mpDefaultAnchors($tasks);
        $n = count($tasks);
        if ($useAi && $n >= 4) {
            try {
                $tl = [];
                foreach ($tasks as $t) $tl[] = ['task_id' => (int)$t['id'], 'task_name' => $t['task_name'], 'start_date' => $t['start_date'], 'end_date' => $t['end_date']];
                $prompt = "Anda adalah Project Controller konstruksi. Tentukan task pemicu penerbitan tagihan termin ke klien.\n" .
                    "Data proyek: nama={$proj['name']}; nilai kontrak={$cv}; sudah ditagih={$invoiced}; sudah dibayar={$paid}; jumlah tagihan existing={$k}.\n" .
                    "Riwayat klien (semua proyek): jumlah tagihan={$cli['inv_count']}; total ditagih={$cli['invoiced']}; total dibayar={$cli['paid']}.\n" .
                    "Skema penagihan: Down Payment " . $pcts[0] . "% (dipicu task pertama), Termin 1 " . $pcts[1] . "%, Termin 2 " . $pcts[2] . "%, Pelunasan Proyek " . $pcts[3] . "%.\n" .
                    "Daftar task (urut tanggal mulai): " . json_encode($tl, JSON_UNESCAPED_UNICODE) . "\n" .
                    "Aturan: pilih 3 task BERBEDA dan berurutan (sesuai urutan tanggal mulai), bukan task pertama, sebagai pemicu Termin 1, 2, 3. " .
                    "Tagihan terbit sebelum task tersebut dimulai, jadi pilih task yang awal tahap kerjanya selaras dengan akumulasi persentase tagihan. " .
                    "Jika klien punya riwayat bayar lambat/outstanding besar, jelaskan itu di analysis.\n" .
                    "Jawab JSON MURNI: {\"termin1_task_id\":int,\"termin2_task_id\":int,\"termin3_task_id\":int,\"analysis\":\"2-3 kalimat Bahasa Indonesia\"}";
                $ai = json_decode(mpCallGemini($prompt), true);
                if (is_array($ai)) {
                    $byId = [];
                    foreach ($tasks as $i => $t) $byId[(int)$t['id']] = $i;
                    $ids = [(int)($ai['termin1_task_id'] ?? 0), (int)($ai['termin2_task_id'] ?? 0), (int)($ai['termin3_task_id'] ?? 0)];
                    $ok = true; $prev = 0; $cand = [0];
                    foreach ($ids as $tid) {
                        if (!isset($byId[$tid]) || $byId[$tid] <= $prev) { $ok = false; break; }   /* wajib ada, berbeda, berurutan, bukan task pertama */
                        $prev = $byId[$tid]; $cand[] = $prev;
                    }
                    if ($ok) { $anchors = $cand; $aiUsed = true; }
                    $analysis = trim((string)($ai['analysis'] ?? ''));
                }
            } catch (Throwable $e) {
                error_log('[m.proyekCRD][auto_invoice AI] ' . $e->getMessage());   /* AI gagal -> tetap jalan dengan titik default */
            }
        }
        if ($analysis === '') {
            $analysis = "Tagihan sudah {$k} dari 4 termin; ditagih " . number_format($invoiced, 2) . ", dibayar " . number_format($paid, 2) .
                        " dari nilai kontrak " . number_format($cv, 2) . ". Titik penagihan dihitung dari porsi durasi task.";
        }

        /* --- susun baris per slot --- */
        $remaining = round($base - $invoicedDpp, 2);     /* [PPN] sisa dihitung atas DPP */
        for ($j = 0; $j < 4; $j++) {
            $t = $tasks[min($anchors[$j], $n - 1)];
            $invDate = mpMinusDays($t['start_date'], MP_INV_LEAD_DAYS);        /* [FIX] persis mulai task - 7 hari (tanpa dibatasi hari ini) */
            $dueDate = mpMinusDays($t['start_date'], 1);                       /* jatuh tempo = mulai task - 1 hari */
            $row = ['slot' => $j, 'termin_name' => MP_INV_NAMES[$j], 'pct' => $pcts[$j], 'task_id' => (int)$t['id'],
                    'task_name' => $t['task_name'], 'task_start' => $t['start_date'],
                    'invoice_date' => $invDate, 'due_date' => $dueDate];
            if ($j < $k) {
                $e = $existing[$j];
                $row['termin_name'] = $e['termin_name']; $row['inv_no'] = $e['inv_no']; $row['invoice_id'] = (int)$e['id'];
                $row['amount'] = (float)$e['amount']; $row['dpp'] = (float)$e['dpp']; $row['pct'] = $base > 0 ? round($row['dpp'] / $base * 100, 2) : 0;
                $same = in_array($j, $syncable, true)
                    ? ((string)$e['invoice_date'] === $invDate && (string)$e['due_date'] === $dueDate && (int)$e['task_id'] === (int)$t['id']) : true;
                $row['action'] = (in_array($j, $syncable, true) && !$same) ? 'sync' : 'exists';
                if ($row['action'] === 'exists') { $row['invoice_date'] = $e['invoice_date']; $row['due_date'] = $e['due_date']; }
            } else {
                $planned = round($base * $pcts[$j] / 100, 2);
                $amt = ($j === 3) ? $remaining : min($planned, $remaining);   /* slot terakhir menyerap sisa */
                if ($amt <= 0) { $row['amount'] = 0; $row['dpp'] = 0; $row['ppn'] = 0; $row['action'] = 'skip'; }
                else {
                    $amt = round($amt, 2); $ppnAmt = ($ppnRate > 0) ? round($amt * $ppnRate / 100, 2) : 0.0;     /* [PPN] */
                    $row['dpp'] = $amt; $row['ppn'] = $ppnAmt; $row['amount'] = round($amt + $ppnAmt, 2);       /* amount = total tagihan */
                    $row['pct'] = round($amt / $base * 100, 2); $row['action'] = 'new'; $remaining = round($remaining - $amt, 2);
                }
            }
            $rows[] = $row;
        }
    } else {
        $analysis = 'Seluruh 4 termin sudah terbit untuk proyek ini.';
        foreach ($existing as $j => $e) {
            $rows[] = ['slot' => $j, 'termin_name' => $e['termin_name'], 'inv_no' => $e['inv_no'], 'invoice_id' => (int)$e['id'],
                       'amount' => (float)$e['amount'], 'dpp' => (float)$e['dpp'], 'pct' => round((float)$e['dpp'] / $base * 100, 2), 'invoice_date' => $e['invoice_date'],
                       'due_date' => $e['due_date'], 'task_id' => $e['task_id'], 'task_name' => '', 'task_start' => '', 'action' => 'exists'];
        }
    }

    $cnt = ['new' => 0, 'sync' => 0];
    foreach ($rows as $r) { if (isset($cnt[$r['action']])) $cnt[$r['action']]++; }
    return ['project' => $proj, 'k' => $k, 'rows' => $rows, 'analysis' => $analysis, 'ai_used' => $aiUsed,
            'new_count' => $cnt['new'], 'sync_count' => $cnt['sync'],
            'ppn_rate' => $ppnRate, 'summary' => ['contract_value' => $cv, 'dpp_base' => $base, 'invoiced' => round($invoiced, 2), 'paid' => round($paid, 2),
                          'client_invoiced' => (float)$cli['invoiced'], 'client_paid' => (float)$cli['paid']]];
}

/* Simpan rencana: INSERT tagihan baru + jurnal, dan sinkron tanggal tagihan otomatis yang belum dibayar (satu transaksi) */
function mpApplyInvoicePlan($db, array $plan) {
    $pid = (int)$plan['project']['id'];
    $db->beginTransaction();
    try {
        mpExec($db, "SELECT id FROM projects WHERE id = :id FOR UPDATE", ['id' => $pid], 'lock proyek');      /* cegah klik ganda / proses paralel */
        $cnt = (int)mpFetchOne($db, "SELECT COUNT(*) AS n FROM project_invoices WHERE project_id = :p", ['p' => $pid], 'recount')['n'];
        if ($cnt !== (int)$plan['k']) throw new Exception('Data tagihan proyek berubah saat diproses, silakan ulangi.');
        $pName = (string)$plan['project']['name'];

        $firstRef = null; $seq = 0; $made = 0; $synced = 0;
        foreach ($plan['rows'] as $r) {
            if ($r['action'] === 'new') {
                if ($firstRef === null) {
                    if (!function_exists('CreateRefNo')) throw new Exception('CreateRefNo() tidak tersedia.');
                    $firstRef = CreateRefNo('project_invoices', 'inv_no', 'INV');
                }
                $invNo  = mpRefPlus($firstRef, $seq++);
                $remark = "Tagihan otomatis {$r['termin_name']} ({$r['pct']}%): terbit " . MP_INV_LEAD_DAYS .
                          " hari sebelum task '{$r['task_name']}' dimulai ({$r['task_start']}).";
                /* [PPN] kolom sama dengan project_invoiceCRD.php: amount = DPP + PPN */
                $newId = (int)mpFetchOne($db,
                    "INSERT INTO project_invoices
                        (inv_no, project_id, termin_name, invoice_date, due_date, percentage, amount, paid_amount,
                         dpp_amount, ppn_rate, ppn_amount, remark, task_id, auto_generated, ai_note)
                     VALUES (:no, :p, :tn, CAST(:idt AS date), CAST(:ddt AS date), :pct, :amt, 0,
                             :dpp, :pr, :ppn, :rm, :tid, 't', :ai)
                     RETURNING id",
                    ['no' => $invNo, 'p' => $pid, 'tn' => $r['termin_name'], 'idt' => $r['invoice_date'], 'ddt' => $r['due_date'],
                     'pct' => $r['pct'], 'amt' => $r['amount'], 'dpp' => $r['dpp'], 'pr' => $plan['ppn_rate'], 'ppn' => $r['ppn'],
                     'rm' => $remark, 'tid' => $r['task_id'], 'ai' => $plan['analysis']],
                    'insert invoice otomatis')['id'];
                /* [RELEASE-LAYER] jurnal penagihan TIDAK diposting di sini (tagihan otomatis = DRAFT); */
                /* diposting saat release dari menu Tagihan ke Klien (project.invoiceCRD.php). */
                /* mpPostInvoiceJournal($db, $newId, $invNo, $r['invoice_date'], (float)$r['dpp'], (float)$r['ppn'], $pName); */
                $made++;
            } elseif ($r['action'] === 'sync') {
                $cur = mpFetchOne($db,
                    "SELECT inv_no, paid_amount, dpp_amount, ppn_amount, amount, release_status FROM project_invoices
                      WHERE id = :id AND auto_generated = true FOR UPDATE", ['id' => $r['invoice_id']], 'lock invoice sync');   /* [RELEASE-LAYER] */
                if (!$cur || (float)$cur['paid_amount'] > 0) continue;
                $pay = mpFetchOne($db, "SELECT COUNT(*) AS n FROM public.project_payment_items WHERE invoice_id = :id", ['id' => $r['invoice_id']], 'cek bayar');
                if ((int)$pay['n'] > 0) continue;                                   /* sudah ada alokasi pembayaran -> jangan diubah */
                mpExec($db,
                    "UPDATE project_invoices SET invoice_date = CAST(:idt AS date), due_date = CAST(:ddt AS date), task_id = :tid, ai_note = :ai
                      WHERE id = :id",
                    ['idt' => $r['invoice_date'], 'ddt' => $r['due_date'], 'tid' => $r['task_id'], 'ai' => $plan['analysis'], 'id' => $r['invoice_id']],
                    'sync invoice otomatis');
                /* [JURNAL] tanggal berubah -> reverse jurnal lama, posting ulang di tanggal baru (sama dengan edit invoice manual). */
                /* [RELEASE-LAYER] hanya untuk yang sudah diterbitkan; DRAFT belum punya jurnal. */
                if ((string)$cur['release_status'] === 'released') {
                    if (mpHasJournal($db, (int)$r['invoice_id'])) ReverseJournalByReference($db, MP_JOURNAL_REF, (int)$r['invoice_id']);
                    $dpp = (float)$cur['dpp_amount'] > 0 ? (float)$cur['dpp_amount'] : (float)$cur['amount'];
                    mpPostInvoiceJournal($db, (int)$r['invoice_id'], $cur['inv_no'], $r['invoice_date'], $dpp, (float)$cur['ppn_amount'], $pName);
                }
                $synced++;
            }
        }
        $db->commit();
        return ['made' => $made, 'synced' => $synced];
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}

/* ============================================================
 * [AI-BOQ] Helper analisis proyek -> BoQ (task + material + EXPENSE + harga min/max) -> master material -> RAB
 * ------------------------------------------------------------
 *  - AI memecah proyek menjadi paket pekerjaan (task). Tiap task berisi:
 *      materials : bahan (nama, spesifikasi, satuan, qty, harga MIN dan MAX)
 *      expenses  : biaya non-material (kategori RAB: Upah, Peralatan, Transport, Konsumsi, Lain-lain; master = expense_master) - wajib bila task tanpa material
 *  - Harga MIN dan MAX milik MASTER (materials.estimated_price_min/estimated_price; expense_master.default_price_min/default_price).
 *    Harga satuan RAB = MAX (budget_items.unit_price_plan); di modul RAB user boleh mengubahnya selama masih di antara min-max master.
 *  - Saat SIMPAN (satu transaksi): material baru dibuat di master -> semua material & expense masuk RAB (budget_items)
 *    -> task + alokasi (project_tasks, task_materials) disimpan. Total RAB tidak boleh melebihi nilai kontrak (plafon).
 *  - Butuh migrasi: sql/2026-11-06.budget_items_price_range.sql
 * ============================================================ */
const MP_EPS = 0.00005;
const MP_EXPENSE_CATEGORIES = ['Upah', 'Peralatan', 'Transport', 'Konsumsi', 'Lain-lain'];   /* [AI-BOQ] = RAB_CATEGORIES (rabCRD.php) selain Material */
/* [PATCH 2026-11-15 F-5.3] normalisasi CASE-INSENSITIVE; kategori kosong/tak dikenal -> Exception */
/* (dulu demote diam-diam ke 'Lain-lain'). Daftar kini sama dengan CHECK DB budget_items_category_check. */
function mpExpCategory($c) {
    $c = trim((string)$c);
    $lc = strtolower($c);
    if ($lc === '') return 'Lain-lain';
    foreach (MP_EXPENSE_CATEGORIES as $valid) {
        if (strtolower($valid) === $lc) { return $valid; }
    }
    $aliases = ['peralatn' => 'Peralatan', 'alat' => 'Peralatan', 'sewa alat' => 'Peralatan', 'equipment' => 'Peralatan', 'upah' => 'Upah', 'jasa' => 'Upah', 'tenaga' => 'Upah', 'subkon' => 'Upah', 'transport' => 'Transport', 'transportasi' => 'Transport', 'mobilisasi' => 'Transport', 'konsumsi' => 'Konsumsi', 'makan' => 'Konsumsi', 'lain' => 'Lain-lain', 'lainnya' => 'Lain-lain', 'overhead' => 'Lain-lain', 'perizinan' => 'Lain-lain'];
    if (isset($aliases[$lc])) return $aliases[$lc];
    foreach ($aliases as $k => $v) { if ($lc !== '' && strpos($lc, $k) !== false) return $v; }
    throw new Exception('Kategori biaya RAB tidak valid: "' . $c . '". Kategori yang diterima: ' . implode(', ', MP_EXPENSE_CATEGORIES) . '.');
}

function mpNorm($s) {                                   /* kunci pencocokan nama */
    $s = strtolower(trim((string)$s));
    return trim(preg_replace('/[^a-z0-9]+/', ' ', $s));
}
function mpNum($v) {                                    /* angka dari AI / klien (toleran terhadap string) */
    if (is_numeric($v)) return (float)$v;
    return (float)preg_replace('/[^0-9.\-]/', '', str_replace(',', '', (string)$v));
}
function mpIdr($v) { return number_format((float)$v, 0, ',', '.'); }

/* Normalisasi pasangan harga: tidak negatif, min <= max, salah satu kosong -> samakan */
function mpNormPrice($pMin, $pMax) {
    $pMin = max(0, round((float)$pMin, 2)); $pMax = max(0, round((float)$pMax, 2));
    if ($pMax <= 0 && $pMin > 0) $pMax = $pMin;
    if ($pMin > $pMax) { $t = $pMin; $pMin = $pMax; $pMax = $t; }
    if ($pMin <= 0) $pMin = $pMax;
    return [$pMin, $pMax];
}

/* Kolom harga min master (materials.estimated_price_min, expense_master.default_price_min) sudah dimigrasi? Bila belum, halaman tetap terbaca; hanya SIMPAN yang ditolak. */
function mpHasPriceRange($db) {
    static $has = null;
    if ($has === null) {
        $r = mpFetchOne($db, "SELECT (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = ANY (current_schemas(false)) AND table_name = 'materials' AND column_name = 'estimated_price_min')
                                   + (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = ANY (current_schemas(false)) AND table_name = 'expense_master' AND column_name = 'default_price_min') AS n", [], 'has_price_range');
        $has = ((int)$r['n'] === 2);
    }
    return $has;
}

/* Peta RAB proyek: material (category Material) & expense (MP_EXPENSE_CATEGORY) + master material (untuk cocokkan nama) */
/* [AI-BOQ] Task lama yang AMAN diganti saat analisis ulang: status 'Belum Mulai' dan tidak punya tagihan yang sudah dibayar */
function mpTaskReplaceInfo($db, $projectId) {
    $rows = mpFetchAll($db, "SELECT t.id, t.status, COALESCE((SELECT SUM(i.paid_amount) FROM project_invoices i WHERE i.task_id = t.id), 0) AS paid
                               FROM public.project_tasks t WHERE t.project_id = :p", ['p' => $projectId], 'task_replace_info');
    $ids = [];
    foreach ($rows as $r) { if ($r['status'] === 'Belum Mulai' && (float)$r['paid'] <= 0) $ids[] = (int)$r['id']; }
    return ['total' => count($rows), 'replaceable_ids' => $ids];
}
function mpMode($v) { return ((string)$v === 'append') ? 'append' : 'replace'; }   /* [DEDUP] tidak dipakai lagi (simpan selalu cek 'hampir sama'); dibiarkan agar pemanggil lama aman */

/* ============================================================
 * [DEDUP][NEW] Cek 'HAMPIR SAMA' sebelum simpan (task, material, biaya)
 *  - nama dinormalisasi (huruf kecil, tanpa tanda baca, tanpa kata umum: pekerjaan/pemasangan/dan/...), token diurutkan
 *  - angka (dimensi / mutu: 300, K350, 50) HARUS sama persis -> 'Baja WF 200' tidak digabung dengan 'Baja WF 300'
 *  - skor = max(Dice token, similar_text) ; item (material/biaya) >= MP_SIM_ITEM, task >= MP_SIM_TASK
 *  - mirip dengan data lama -> data lama DITIMPA/dipakai ulang ; tidak ada yang mirip -> simpan baru
 * ============================================================ */
const MP_SIM_ITEM = 0.85;     /* ambang kemiripan material / biaya (0-1) */
const MP_SIM_TASK = 0.75;     /* ambang kemiripan nama task (kalimat lebih longgar) */
function mpTokens($s) {
    static $cache = [];
    $k = (string)$s;
    if (isset($cache[$k])) return $cache[$k];
    $stop = ['pekerjaan' => 1, 'pemasangan' => 1, 'pasang' => 1, 'pengadaan' => 1, 'dan' => 1, 'untuk' => 1, 'yang' => 1, 'dengan' => 1, 'dgn' => 1, 'material' => 1, 'bahan' => 1];
    $t = [];
    foreach (explode(' ', mpNorm($k)) as $w) { if ($w !== '' && !isset($stop[$w])) $t[$w] = true; }
    $t = array_keys($t); sort($t);
    return $cache[$k] = $t;
}
function mpSimilarity($a, $b) {
    $ta = mpTokens($a); $tb = mpTokens($b);
    if (!$ta || !$tb) return (mpNorm($a) !== '' && mpNorm($a) === mpNorm($b)) ? 1.0 : 0.0;
    preg_match_all('/\d+/', implode(' ', $ta), $ma);
    preg_match_all('/\d+/', implode(' ', $tb), $mb);
    $na = $ma[0]; $nb = $mb[0]; sort($na); sort($nb);
    if ($na !== $nb) return 0.0;                                  /* angka berbeda = barang / mutu berbeda */
    $dice = 2 * count(array_intersect($ta, $tb)) / (count($ta) + count($tb));
    similar_text(implode(' ', $ta), implode(' ', $tb), $pct);     /* toleran salah ketik */
    return max($dice, $pct / 100);
}
/* Cari baris paling mirip pada peta ctx (nilai: array baris); $field = kolom nama pada baris */
function mpFuzzy($name, array $map, $field, $th = MP_SIM_ITEM) {
    $best = null; $bs = 0.0;
    foreach ($map as $row) {
        $sc = mpSimilarity($name, isset($row[$field]) ? $row[$field] : '');
        if ($sc >= $th && $sc > $bs) { $bs = $sc; $best = $row; }
    }
    return $best;
}
/* Nama baris baru yang hampir sama dalam SATU rencana disatukan (agar tidak membuat 2 material / biaya baru yang kembar) */
function mpCanonName(array &$seen, $kind, $name) {
    if (!isset($seen[$kind])) $seen[$kind] = [];
    foreach ($seen[$kind] as $n) { if (mpSimilarity($name, $n) >= MP_SIM_ITEM) return $n; }
    $seen[$kind][] = $name;
    return $name;
}
/* Pasangkan task hasil analisis (indeks => ['id','name']) dengan task lama proyek yang namanya hampir sama (satu-satu) */
function mpMatchTasks($db, $projectId, array $planTasks) {
    $existing = mpFetchAll($db, "SELECT id, task_name FROM public.project_tasks WHERE project_id = :p ORDER BY id", ['p' => $projectId], 'match_tasks');
    $pairs = [];
    foreach (array_values($planTasks) as $i => $t) {
        $nm = trim((string)(isset($t['task_name']) ? $t['task_name'] : ''));
        if ($nm === '') continue;
        foreach ($existing as $e) {
            $sc = mpSimilarity($nm, $e['task_name']);
            if ($sc >= MP_SIM_TASK) $pairs[] = ['s' => $sc, 'i' => $i, 'id' => (int)$e['id'], 'n' => $e['task_name']];
        }
    }
    usort($pairs, function ($a, $b) { return $b['s'] <=> $a['s']; });
    $out = []; $usedId = [];
    foreach ($pairs as $pr) {
        if (isset($out[$pr['i']]) || isset($usedId[$pr['id']])) continue;
        $out[$pr['i']] = ['id' => $pr['id'], 'name' => $pr['n'], 'score' => round($pr['s'], 2)];
        $usedId[$pr['id']] = true;
    }
    return $out;
}
function mpMatchIds(array $m) { $ids = []; foreach ($m as $x) $ids[] = (int)$x['id']; return $ids; }
/* ============================================================
 * [EDIT-SAVED][NEW] Edit task / material yang SUDAH TERSIMPAN tanpa analisis ulang AI.
 * Aturan hapus: penghapusan DITOLAK (seluruh simpan dibatalkan) bila data sudah dipakai
 *   - alokasi (task_materials)  : dipakai SPK
 *   - task                      : dipakai SPK / kontrak subkon / tagihannya sudah ada pembayaran
 *   - item RAB (yatim, tak lagi dialokasikan ke task mana pun) : dipakai PO / SPK / kontrak subkon / sudah di-issue dari gudang
 * Pengecekan tabel opsional memakai to_regclass agar tidak error bila tabel belum ada di database.
 * ============================================================ */
function mpTableExists($db, $t) {
    static $c = [];
    if (!isset($c[$t])) {
        $r = mpFetchOne($db, "SELECT to_regclass(:t) AS x", ['t' => 'public.' . $t], 'tbl_exists');
        $c[$t] = is_array($r) && !empty($r['x']);
    }
    return $c[$t];
}
function mpCount($db, $sql, array $params, $tag) {
    $r = mpFetchOne($db, $sql, $params, $tag);
    return is_array($r) ? (int)$r['n'] : 0;
}
/* Alasan alokasi (task_materials.id) tidak boleh dilepas; '' = boleh */
function mpAllocLock($db, $tmId, $taskId, $bid) {
    if (mpTableExists($db, 'spk_task_materials')) {
        $r = mpFetchOne($db, "SELECT s.spk_no, s.status FROM public.spk_task_materials stm JOIN public.spk_tasks st ON st.id = stm.spk_task_id JOIN public.spk s ON s.id = st.spk_id WHERE stm.task_material_id = :id AND s.status <> 'Dibatalkan' ORDER BY s.id LIMIT 1", ['id' => $tmId], 'lk_spk_mat');
        if (is_array($r) && !empty($r['spk_no'])) return 'sudah ada SPK no. ' . $r['spk_no'] . ' (' . $r['status'] . ')';
    }
    if (mpTableExists($db, 'task_expenses') && mpTableExists($db, 'spk_task_expenses')) {
        $r = mpFetchOne($db, "SELECT s.spk_no, s.status FROM public.spk_task_expenses ste JOIN public.task_expenses te ON te.id = ste.task_expense_id JOIN public.spk_tasks st ON st.id = ste.spk_task_id JOIN public.spk s ON s.id = st.spk_id WHERE te.task_id = :t AND te.budget_item_id = :b AND s.status <> 'Dibatalkan' ORDER BY s.id LIMIT 1", ['t' => $taskId, 'b' => $bid], 'lk_spk_exp');
        if (is_array($r) && !empty($r['spk_no'])) return 'sudah ada SPK (biaya) no. ' . $r['spk_no'] . ' (' . $r['status'] . ')';
    }
    return '';
}
/* Alasan item RAB tidak boleh dihapus; '' = boleh */
function mpItemBlock($db, $projectId, $bid) {
    $r = mpFetchOne($db, "SELECT po.po_number FROM public.po_items i JOIN public.purchase_orders po ON po.id = i.po_id WHERE i.budget_item_id = :b AND COALESCE(po.status,'') <> 'Dibatalkan' ORDER BY po.id LIMIT 1", ['b' => $bid], 'lk_po');
    if (is_array($r) && !empty($r['po_number'])) return 'sudah ada PO no. ' . $r['po_number'];
    if (mpTableExists($db, 'spk_work_items')) {
        $r = mpFetchOne($db, "SELECT s.spk_no FROM public.spk_work_items swi JOIN public.spk s ON s.id = swi.spk_id WHERE swi.budget_item_id = :b AND s.status <> 'Dibatalkan' ORDER BY s.id LIMIT 1", ['b' => $bid], 'lk_swi');
        if (is_array($r) && !empty($r['spk_no'])) return 'sudah ada SPK no. ' . $r['spk_no'];
    }
    if (mpTableExists($db, 'subcon_contracts')) {
        $r = mpFetchOne($db, "SELECT spk_no FROM public.subcon_contracts WHERE budget_item_id = :b AND status <> 'Dibatalkan' ORDER BY id LIMIT 1", ['b' => $bid], 'lk_subcon');
        if (is_array($r) && !empty($r['spk_no'])) return 'sudah ada Kontrak Subkon no. ' . $r['spk_no'];
    }
    if (mpTableExists($db, 'material_out_items') && mpTableExists($db, 'material_out_header')) {
        $bi = mpFetchOne($db, "SELECT material_id FROM public.budget_items WHERE id = :b", ['b' => $bid], 'lk_bi');
        $mid = (is_array($bi) && $bi['material_id'] !== null) ? (int)$bi['material_id'] : 0;
        if ($mid > 0) {
            $r = mpFetchOne($db, "SELECT h.ref_no FROM public.material_out_items i JOIN public.material_out_header h ON h.id = i.material_out_id WHERE h.project_id = :p AND i.material_id = :m AND h.status = 'posted' ORDER BY h.id LIMIT 1", ['p' => $projectId, 'm' => $mid], 'lk_issue');
            if (is_array($r) && !empty($r['ref_no'])) return 'sudah ada Pengeluaran Gudang no. ' . $r['ref_no'];
        }
    }
    return '';
}
/* Alasan task tidak boleh dihapus; '' = boleh */
function mpTaskBlock($db, $taskId) {
    if (mpTableExists($db, 'spk_tasks')) {
        $r = mpFetchOne($db, "SELECT s.spk_no, s.status FROM public.spk_tasks st JOIN public.spk s ON s.id = st.spk_id WHERE st.task_id = :t AND s.status <> 'Dibatalkan' ORDER BY s.id LIMIT 1", ['t' => $taskId], 'lk_spk_task');
        if (is_array($r) && !empty($r['spk_no'])) return 'sudah ada SPK no. ' . $r['spk_no'] . ' (' . $r['status'] . ')';
    }
    if (mpTableExists($db, 'spk_work_items')) {
        $r = mpFetchOne($db, "SELECT s.spk_no, s.status FROM public.spk_work_items swi JOIN public.spk s ON s.id = swi.spk_id WHERE swi.project_task_id = :t AND s.status <> 'Dibatalkan' ORDER BY s.id LIMIT 1", ['t' => $taskId], 'lk_swi_task');
        if (is_array($r) && !empty($r['spk_no'])) return 'sudah ada SPK no. ' . $r['spk_no'] . ' (' . $r['status'] . ')';
    }
    if (mpTableExists($db, 'subcon_contract_tasks')) {
        $r = mpFetchOne($db, "SELECT sc.spk_no, sc.status FROM public.subcon_contract_tasks sct JOIN public.subcon_contracts sc ON sc.id = sct.contract_id WHERE sct.task_id = :t AND sc.status <> 'Dibatalkan' ORDER BY sc.id LIMIT 1", ['t' => $taskId], 'lk_subcon_task');
        if (is_array($r) && !empty($r['spk_no'])) return 'sudah ada Kontrak Subkon no. ' . $r['spk_no'] . ' (' . $r['status'] . ')';
    }
    $r = mpFetchOne($db, "SELECT inv_no FROM public.project_invoices WHERE task_id = :t AND COALESCE(paid_amount,0) > 0 ORDER BY id LIMIT 1", ['t' => $taskId], 'lk_inv_paid');
    if (is_array($r) && !empty($r['inv_no'])) return 'sudah ada pembayaran pada Invoice no. ' . $r['inv_no'];
    return '';
}
function mpItemName($db, $bid) {
    $r = mpFetchOne($db, "SELECT item_name FROM public.budget_items WHERE id = :b", ['b' => $bid], 'item_name');
    return is_array($r) ? (string)$r['item_name'] : ('#' . $bid);
}
/* [FORM-LIVE][NEW] Nilai yang sedang diisi di FORM proyek (belum disimpan) menimpa data proyek di database */
/* untuk analisis AI, hitung ulang, cek plafon dan simpan rencana -> user tidak perlu Simpan proyek dulu / keluar-masuk form. */
function mpApplyFormOverrides(array $proj) {
    $r = $_REQUEST;
    if (isset($r['ovr_name']) && trim((string)$r['ovr_name']) !== '') $proj['name'] = trim((string)$r['ovr_name']);
    if (array_key_exists('ovr_project_scope', $r)) $proj['project_scope'] = trim((string)$r['ovr_project_scope']);
    if (isset($r['ovr_status']) && in_array((string)$r['ovr_status'], ['Belum Mulai', 'Berjalan', 'Tertunda', 'Selesai'], true)) $proj['status'] = (string)$r['ovr_status'];
    foreach (['ovr_start_date' => 'start_date', 'ovr_end_date' => 'end_date'] as $rk => $col) {
        if (!empty($r[$rk])) {
            $d = DateTime::createFromFormat('!Y-m-d', (string)$r[$rk]);
            if ($d && $d->format('Y-m-d') === (string)$r[$rk]) $proj[$col] = (string)$r[$rk];
        }
    }
    foreach (['ovr_budget' => 'budget', 'ovr_contract_value' => 'contract_value'] as $rk => $col) {
        if (isset($r[$rk]) && trim((string)$r[$rk]) !== '') $proj[$col] = (float)str_replace(',', '', (string)$r[$rk]);
    }
    return $proj;
}
/* id task yang dimuat saat jendela edit dibuka (dikirim balik oleh UI) */
function mpLoadedIds() {
    $ids = [];
    $raw = json_decode((string)($_REQUEST['loaded_ids'] ?? '[]'), true);
    foreach ((is_array($raw) ? $raw : []) as $x) { if ((int)$x > 0) $ids[(int)$x] = true; }
    return array_keys($ids);
}

/* Ringkasan untuk UI: daftar task yang akan menimpa task lama */
function mpMatchInfo(array $m, array $planTasks) {
    $pt = array_values($planTasks); $rows = [];
    foreach ($m as $i => $x) $rows[] = ['index' => $i, 'task_name' => (string)($pt[$i]['task_name'] ?? ''), 'match_task_id' => $x['id'], 'match_task_name' => $x['name'], 'score' => $x['score']];
    return ['task_matches' => $rows, 'overwrite_task_count' => count($m), 'new_task_count' => max(0, count($pt) - count($m))];
}

/* $ignoreTaskIds: task yang akan diganti -> alokasinya tidak dihitung (agar analisis ulang tidak menggandakan qty RAB) */
function mpLoadMaterialContext($db, $projectId, array $ignoreTaskIds = []) {
    $ign = $ignoreTaskIds ? ' AND tm.task_id NOT IN (' . implode(',', array_map('intval', $ignoreTaskIds)) . ')' : '';
    $ignE = $ignoreTaskIds ? ' AND te.task_id NOT IN (' . implode(',', array_map('intval', $ignoreTaskIds)) . ')' : '';
    $has = mpHasPriceRange($db);
    $mnSel = $has ? "CASE WHEN COALESCE(bi.category,'Material') = 'Material' THEN m.estimated_price_min ELSE em.default_price_min END" : 'NULL';
    $mxSel = "CASE WHEN COALESCE(bi.category,'Material') = 'Material' THEN m.estimated_price ELSE em.default_price END";
    $rows = mpFetchAll($db, "
        SELECT bi.id AS budget_item_id, bi.material_id, bi.expense_id, COALESCE(bi.category,'Material') AS category,
               COALESCE(m.material_name, bi.item_name) AS material_name,
               COALESCE(NULLIF(bi.unit,''), m.unit, '') AS unit,
               COALESCE(bi.qty_plan,0) AS qty_plan,
               COALESCE(bi.unit_price_plan,0) AS unit_price_plan,
               COALESCE({$mnSel}, 0) AS master_min, COALESCE({$mxSel}, 0) AS master_max,       -- rentang harga dari MASTER (mata uang dasar)
               CASE WHEN COALESCE(bi.category,'Material') = 'Material' THEN COALESCE((SELECT SUM(tm.qty_budget) FROM public.task_materials tm WHERE tm.budget_item_id = bi.id{$ign}),0) ELSE COALESCE((SELECT SUM(te.amount_budget) FROM public.task_expenses te WHERE te.budget_item_id = bi.id{$ignE}),0) / NULLIF(bi.unit_price_plan, 0) END AS qty_allocated
          FROM public.budget_items bi
          LEFT JOIN public.materials m ON m.id = bi.material_id
          LEFT JOIN expense_master em ON em.id = bi.expense_id
         WHERE bi.project_id = :pid
         ORDER BY bi.id", ['pid' => $projectId], 'ctx_rab');
    $master = mpFetchAll($db, "SELECT id, material_code, material_name, COALESCE(unit,'') AS unit, COALESCE(estimated_price,0) AS estimated_price,
                                      " . ($has ? 'COALESCE(estimated_price_min,0)' : '0') . " AS estimated_price_min
                                 FROM public.materials ORDER BY id", [], 'ctx_master');
    $expMaster = mpFetchAll($db, "SELECT id, expense_code, expense_name, COALESCE(category,'Lain-lain') AS category, COALESCE(unit,'') AS unit,
                                         COALESCE(default_price,0) AS default_price, " . ($has ? 'COALESCE(default_price_min,0)' : '0') . " AS default_price_min
                                    FROM expense_master WHERE active = true ORDER BY id", [], 'ctx_exp_master');
    $ctx = ['rab' => [], 'exp' => [], 'rabById' => [], 'rabByName' => [], 'rabByMid' => [],
            'expById' => [], 'expByName' => [], 'expByEid' => [], 'expMasterByName' => [], 'masterByName' => [], 'total_plan' => 0.0];
    foreach ($rows as $r) {
        $r['budget_item_id'] = (int)$r['budget_item_id'];
        $r['material_id'] = $r['material_id'] !== null ? (int)$r['material_id'] : 0;
        $r['expense_id'] = $r['expense_id'] !== null ? (int)$r['expense_id'] : 0;
        foreach (['qty_plan','qty_allocated','unit_price_plan','master_min','master_max'] as $f) $r[$f] = (float)$r[$f];
        $isReplacedOnly = false;
        if ($ignoreTaskIds && $r['qty_allocated'] <= MP_EPS) {
            $biId = (int)$r['budget_item_id'];
            $ignStr = implode(',', array_map('intval', $ignoreTaskIds));
            $inIgn = mpCount($db, "SELECT COUNT(*) AS n FROM public.task_materials WHERE budget_item_id = :b AND task_id IN ({$ignStr})", ['b' => $biId], 'ign_m')
                   + mpCount($db, "SELECT COUNT(*) AS n FROM public.task_expenses WHERE budget_item_id = :b AND task_id IN ({$ignStr})", ['b' => $biId], 'ign_e');
            if ($inIgn > 0 && mpItemBlock($db, $projectId, $biId) === '') {
                $isReplacedOnly = true;
            }
        }
        if (!$isReplacedOnly) {
            $ctx['total_plan'] += $r['qty_plan'] * $r['unit_price_plan'];
        }
        $k = mpNorm($r['material_name']);
        if ($r['category'] !== 'Material') {                                   /* semua kategori non-material = biaya (Upah, Peralatan, ...) */
            $ctx['exp'][] = $r; $ctx['expById'][$r['budget_item_id']] = $r;
            if ($k !== '' && !isset($ctx['expByName'][$k])) $ctx['expByName'][$k] = $r;
            if ($r['expense_id'] > 0 && !isset($ctx['expByEid'][$r['expense_id']])) $ctx['expByEid'][$r['expense_id']] = $r;
        } elseif ($r['category'] === 'Material' && $r['material_id'] > 0) {
            $ctx['rab'][] = $r; $ctx['rabById'][$r['budget_item_id']] = $r;
            if ($k !== '' && !isset($ctx['rabByName'][$k])) $ctx['rabByName'][$k] = $r;
            if (!isset($ctx['rabByMid'][$r['material_id']])) $ctx['rabByMid'][$r['material_id']] = $r;
        }
    }
    foreach ($expMaster as $e) {
        $k = mpNorm($e['expense_name']);
        if ($k !== '' && !isset($ctx['expMasterByName'][$k])) $ctx['expMasterByName'][$k] = $e;
    }
    foreach ($master as $m) {
        $k = mpNorm($m['material_name']);
        if ($k !== '' && !isset($ctx['masterByName'][$k])) $ctx['masterByName'][$k] = $m;
    }
    return $ctx;
}

/* type: rab (sudah di RAB proyek) | master (material ada di master, belum di RAB) | new (belum ada) */
/* [DEDUP] urutan: id RAB -> nama sama persis (RAB, master) -> nama HAMPIR SAMA (RAB, master) -> baru */
function mpResolveLine($ctx, $bid, $name, $kind = 'materials') {
    $k = mpNorm($name);
    if ($kind === 'expenses') {
        if ($bid > 0 && isset($ctx['expById'][$bid])) return ['type' => 'rab', 'rab' => $ctx['expById'][$bid], 'master' => null];
        if ($k !== '' && isset($ctx['expByName'][$k])) return ['type' => 'rab', 'rab' => $ctx['expByName'][$k], 'master' => null];
        $e = ($k !== '' && isset($ctx['expMasterByName'][$k])) ? $ctx['expMasterByName'][$k] : null;
        if (!$e) {
            $f = mpFuzzy($name, $ctx['expByName'], 'material_name');                         /* [DEDUP] hampir sama dgn biaya di RAB */
            if ($f) return ['type' => 'rab', 'rab' => $f, 'master' => null];
            $e = mpFuzzy($name, $ctx['expMasterByName'], 'expense_name');                    /* [DEDUP] hampir sama dgn expense_master */
        }
        if ($e) {
            if (isset($ctx['expByEid'][(int)$e['id']])) return ['type' => 'rab', 'rab' => $ctx['expByEid'][(int)$e['id']], 'master' => null];
            return ['type' => 'master', 'rab' => null, 'master' => $e];
        }
        return ['type' => 'new', 'rab' => null, 'master' => null];
    }
    if ($bid > 0 && isset($ctx['rabById'][$bid])) return ['type' => 'rab', 'rab' => $ctx['rabById'][$bid], 'master' => null];
    if ($k !== '' && isset($ctx['rabByName'][$k])) return ['type' => 'rab', 'rab' => $ctx['rabByName'][$k], 'master' => null];
    $m = ($k !== '' && isset($ctx['masterByName'][$k])) ? $ctx['masterByName'][$k] : null;
    if (!$m) {
        $f = mpFuzzy($name, $ctx['rabByName'], 'material_name');                             /* [DEDUP] hampir sama dgn material di RAB */
        if ($f) return ['type' => 'rab', 'rab' => $f, 'master' => null];
        $m = mpFuzzy($name, $ctx['masterByName'], 'material_name');                          /* [DEDUP] hampir sama dgn master material */
    }
    if ($m) {
        if (isset($ctx['rabByMid'][(int)$m['id']])) return ['type' => 'rab', 'rab' => $ctx['rabByMid'][(int)$m['id']], 'master' => null];
        return ['type' => 'master', 'rab' => null, 'master' => $m];
    }
    return ['type' => 'new', 'rab' => null, 'master' => null];
}
function mpLineKey($res, $name, $kind = 'materials') {
    if ($res['type'] === 'rab') return 'b' . $res['rab']['budget_item_id'];
    if ($res['type'] === 'master') return ($kind === 'expenses' ? 'xm' : 'nm') . (int)$res['master']['id'];   /* [DEDUP] nama berbeda tapi master sama -> satu baris RAB */
    return ($kind === 'expenses' ? 'x' : 'n') . mpNorm($name);
}

/* Kode biaya otomatis EXP-00001 dst (expense_master) */
function mpNextExpenseCode($db) {
    $r = mpFetchOne($db, "SELECT COALESCE(MAX(CAST(substring(expense_code from '^EXP-([0-9]+)$') AS integer)),0) + 1 AS n FROM expense_master", [], 'next_exp_code');
    return 'EXP-' . str_pad((string)$r['n'], 5, '0', STR_PAD_LEFT);
}

/* Kode material otomatis MAT-00001 dst (dipanggil di dalam transaksi yang sudah mengunci) */
function mpNextMaterialCode($db) {
    $r = mpFetchOne($db, "SELECT COALESCE(MAX(CAST(substring(material_code from '^MAT-([0-9]+)$') AS integer)),0) + 1 AS n FROM public.materials", [], 'next_mat_code');
    return 'MAT-' . str_pad((string)$r['n'], 5, '0', STR_PAD_LEFT);
}

/* Anotasi semua baris (materials + expenses) per task: cocokkan ke RAB/master, set status, harga min/max, total.
 * $tasks diubah in-place. Mengembalikan total (mata uang Rupiah):
 *   max/min = total BoQ, mat/exp = pecahan max, add = tambahan nilai RAB bila disimpan, newNames = material baru unik. */
function mpAnnotateTasks(array &$tasks, $ctx, $rate, $dropEmptyQty = false) {
    $running = []; $seenNew = [];                                              /* [DEDUP] $seenNew: nama baris baru dalam rencana ini */
    $tot = ['max' => 0.0, 'min' => 0.0, 'mat' => 0.0, 'exp' => 0.0, 'add' => 0.0, 'newNames' => []];
    foreach ($tasks as &$t) {
        foreach (['materials', 'expenses'] as $kind) {
            $in = (isset($t[$kind]) && is_array($t[$kind])) ? $t[$kind] : [];
            $out = [];
            foreach ($in as $m) {
                if (!is_array($m)) continue;
                $name = trim((string)($m['material_name'] ?? ($m['expense_name'] ?? ($m['item_name'] ?? ($m['name'] ?? '')))));
                $bidIn = (int)($m['budget_item_id'] ?? 0);
                $qty = round(mpNum($m['qty_estimate'] ?? 0), 3);
                if ($name === '' && $bidIn <= 0) continue;
                if ($dropEmptyQty && $qty <= 0) continue;
                list($pMin, $pMax) = mpNormPrice(
                    mpNum($m['price_min'] ?? ($m['unit_price_min'] ?? 0)),
                    mpNum($m['price_max'] ?? ($m['unit_price_max'] ?? ($m['unit_price'] ?? ($m['unit_price_estimate'] ?? 0))))
                );
                list($aiMin, $aiMax) = mpNormPrice(                                          /* harga asli AI (dipakai mengisi rentang master yang masih kosong) */
                    mpNum($m['ai_min'] ?? ($m['price_min'] ?? ($m['unit_price_min'] ?? 0))),
                    mpNum($m['ai_max'] ?? ($m['price_max'] ?? ($m['unit_price_max'] ?? ($m['unit_price'] ?? ($m['unit_price_estimate'] ?? 0)))))
                );
                $unit = trim((string)($m['unit'] ?? ''));
                $res = mpResolveLine($ctx, $bidIn, $name, $kind);
                $key = mpLineKey($res, ($res['type'] === 'rab') ? $name : mpCanonName($seenNew, $kind, $name), $kind);   /* [DEDUP] */
                $before = $running[$key] ?? 0.0;
                $running[$key] = $before + $qty;

                $status = $res['type']; $bid = null; $mid = null; $cat = '';
                if ($res['type'] === 'rab') {
                    $r = $res['rab'];
                    $bid = (int)$r['budget_item_id']; $mid = $r['material_id'] > 0 ? (int)$r['material_id'] : null;
                    $name = $r['material_name']; if ($r['unit'] !== '') $unit = $r['unit'];
                    if ($kind === 'expenses') $cat = mpExpCategory($r['category']);
                    $pMaxR = $r['unit_price_plan'] * $rate;                                  /* harga satuan RAB (Rupiah) = harga yang dipakai */
                    $mnR = (float)$r['master_min'];                                           /* batas bawah dari master */
                    list($pMin, $pMax) = mpNormPrice(($mnR > 0 && $mnR < $pMaxR) ? $mnR : $pMaxR, $pMaxR);
                    $over = $r['qty_allocated'] + $running[$key];
                    $status = ($over <= $r['qty_plan'] + MP_EPS) ? 'rab' : 'rab_topup';
                    $shortBefore = max(0, $r['qty_allocated'] + $before - $r['qty_plan']);
                    $tot['add'] += (max(0, $over - $r['qty_plan']) - $shortBefore) * $pMax;                 /* hanya selisih yang menambah RAB */
                } else {
                    if ($res['type'] === 'master' && $kind === 'materials') {
                        $mid = (int)$res['master']['id']; $name = $res['master']['material_name'];
                        if ($unit === '') $unit = $res['master']['unit'];
                        if ((float)$res['master']['estimated_price'] > 0) list($pMin, $pMax) = mpNormPrice((float)$res['master']['estimated_price_min'] ?: (float)$res['master']['estimated_price'], (float)$res['master']['estimated_price']);   /* rentang = milik master */
                    } elseif ($res['type'] === 'master') {                                   /* biaya yang sudah ada di expense_master */
                        $name = $res['master']['expense_name']; $cat = mpExpCategory($res['master']['category']);
                        if ($unit === '') $unit = $res['master']['unit'];
                        if ((float)$res['master']['default_price'] > 0) list($pMin, $pMax) = mpNormPrice((float)$res['master']['default_price_min'] ?: (float)$res['master']['default_price'], (float)$res['master']['default_price']);   /* rentang = milik master */
                    } elseif ($kind === 'materials') {
                        $tot['newNames'][$key] = true;
                    } else {
                        $cat = mpExpCategory($m['category'] ?? '');                          /* biaya baru -> dibuat di expense_master */
                    }
                    $tot['add'] += $qty * $pMax;
                }
                if ($unit === '') $unit = ($kind === 'expenses') ? 'ls' : 'unit';
                $tot['max'] += $qty * $pMax; $tot['min'] += $qty * $pMin;
                $tot[$kind === 'expenses' ? 'exp' : 'mat'] += $qty * $pMax;
                $out[] = [
                    'budget_item_id' => $bid, 'material_id' => $mid, 'material_name' => $name,
                    'spec' => trim((string)($m['spec'] ?? '')), 'unit' => $unit, 'qty_estimate' => $qty,
                    'price_min' => $pMin, 'price_max' => $pMax, 'unit_price' => $pMax, 'status' => $status,
                    'reason' => trim((string)($m['reason'] ?? '')), 'category' => $cat, 'ai_min' => $aiMin, 'ai_max' => $aiMax,
                    'task_material_id' => (int)($m['task_material_id'] ?? 0), 'lock_reason' => trim((string)($m['lock_reason'] ?? ''))   /* [EDIT-SAVED] */
                ];
            }
            $t[$kind] = $out;
        }
    }
    unset($t);
    return $tot;
}

/* Penilaian plafon (Rupiah) - MENIRU aturan modul RAB (rabCRD.php plafonCheck): */
/* total RAB > nilai kontrak            -> DITOLAK (blokir) */
/* proyek 'Belum Mulai' & total > budget -> RAB menolak simpan ulang (tandai MERAH, simpan di sini tetap boleh) */
/* proyek berjalan & total > budget      -> memakai cadangan (tandai KUNING; item ditandai addendum) */
function mpPlafonFlags($proj, $rate, $existingIdr, $addIdr) {
    $after = $existingIdr + $addIdr;
    $budgetIdr = (float)($proj['budget'] ?? 0) * $rate;
    $contractIdr = (float)($proj['contract_value'] ?? 0) * $rate;
    $planning = (($proj['status'] ?? '') === 'Belum Mulai');
    $w = []; $sev = 0; $overContract = false; $overBudget = false; $usesReserve = false;
    if ($contractIdr <= 0) {
        $w[] = ['level' => 'danger', 'text' => 'Nilai kontrak (plafon) proyek belum diisi. Modul RAB tidak bisa menyimpan RAB sebelum nilai kontrak diisi.']; $sev = 2;
    } elseif ($after > $contractIdr + 0.01) {
        $overContract = true; $sev = 2;
        $w[] = ['level' => 'danger', 'text' => 'Hasil analisis LEBIH BESAR dari nilai kontrak: total RAB Rp ' . mpIdr($after) . ' vs kontrak Rp ' . mpIdr($contractIdr) .
                ' (lebih Rp ' . mpIdr($after - $contractIdr) . '). Tidak dapat disimpan; kurangi qty / harga / item.'];
    }
    if ($budgetIdr > 0 && $after > $budgetIdr + 0.01) {
        $overBudget = true;
        $diff = $after - $budgetIdr; $pct = round($diff / $budgetIdr * 100, 1);
        if ($planning) {
            $sev = 2;
            $w[] = ['level' => 'danger', 'text' => 'Hasil analisis LEBIH BESAR dari budget: total RAB Rp ' . mpIdr($after) . ' vs budget Rp ' . mpIdr($budgetIdr) .
                    ' (lebih Rp ' . mpIdr($diff) . ', ' . $pct . '%). Proyek masih Belum Mulai: modul RAB menolak total di atas budget, sehingga RAB tidak bisa disimpan ulang sampai total <= budget.'];
        } else {
            $usesReserve = true; $sev = max($sev, 1);
            $cad = $contractIdr > 0 ? max($contractIdr - $budgetIdr, 0) : 0;
            $w[] = ['level' => 'warning', 'text' => 'Hasil analisis LEBIH BESAR dari budget: total RAB Rp ' . mpIdr($after) . ' vs budget Rp ' . mpIdr($budgetIdr) .
                    ' (lebih Rp ' . mpIdr($diff) . ', ' . $pct . '%). Memakai cadangan Rp ' . mpIdr($diff) . ' dari Rp ' . mpIdr($cad) . '; item yang ditambah ditandai addendum.'];
        }
    }
    return [
        'rab_existing_idr' => round($existingIdr, 2), 'rab_after_idr' => round($after, 2),
        'budget_idr' => round($budgetIdr, 2), 'contract_idr' => round($contractIdr, 2),
        'over_contract' => $overContract, 'over_budget' => $overBudget, 'uses_reserve' => $usesReserve, 'planning' => $planning,
        'severity' => ($sev >= 2 ? 'danger' : ($sev === 1 ? 'warning' : 'ok')), 'warnings' => $w
    ];
}

/* Ringkasan angka + peringatan untuk UI review (semua dalam Rupiah) */
function mpPlanMeta($proj, $ctx, $rate, $tot, array $tasks) {
    $m = mpPlafonFlags($proj, $rate, $ctx['total_plan'] * $rate, $tot['add']);
    $m['form_live'] = isset($_REQUEST['ovr_budget']) || isset($_REQUEST['ovr_contract_value']);   /* [FORM-LIVE] true = angka budget / kontrak dari form dipakai */
    foreach ($tasks as $t) {
        if (empty($t['materials']) && empty($t['expenses'])) {
            $m['warnings'][] = ['level' => 'warning', 'text' => "Task '" . ($t['task_name'] ?? '') . "' belum punya material maupun biaya."];
            if ($m['severity'] === 'ok') $m['severity'] = 'warning';
        }
    }
    return $m;
}


$access = intval($_SESSION['FormAccess'] ?? 0);

try {
    switch ($task) {

        case 'read':
            $qStr = trim((string)($_REQUEST['query'] ?? ''));
            $whereSql = '';
            $readParams = [];
            if ($qStr !== '') {
                $whereSql = "WHERE (p.name ILIKE :q OR COALESCE(c.name,'') ILIKE :q OR COALESCE(e.employee_name,'') ILIKE :q OR COALESCE(loc.name, p.location, '') ILIKE :q OR COALESCE(p.status,'') ILIKE :q)";
                $readParams[':q'] = '%' . $qStr . '%';
            }
            $sql = "SELECT p.id, p.name, p.client_id, c.name AS client_name,
                           p.pic_id, e.employee_name AS pic_name,
                           p.location_id, loc.name AS location_name, p.location,
                           p.start_date, p.end_date, p.budget, p.contract_value,
                           COALESCE((SELECT SUM(bi.qty_plan * bi.unit_price_plan) FROM public.budget_items bi WHERE bi.project_id = p.id), 0) AS total_rab,
                           p.spent, p.progress,
                           p.status, p.notes, p.project_scope
                    FROM projects p
                    LEFT JOIN clients c ON c.id = p.client_id
                    LEFT JOIN m_employee e ON e.id = p.pic_id
                    LEFT JOIN m_location loc ON loc.id = p.location_id
                    {$whereSql}
                    ORDER BY p.id DESC";
            $data = mpFetchAll($db, $sql, $readParams, 'read');
            mpJson(['success' => true, 'totalCount' => count($data), 'data' => $data]);
            break;

        case 'read_one':
            $id  = (int)($_REQUEST['id'] ?? 0);
            $row = mpFetchOne($db, "SELECT * FROM projects WHERE id = :id", ['id' => $id], 'read_one');
            if (!$row) throw new Exception('Data proyek tidak ditemukan.');
            mpJson(['success' => true, 'data' => $row]);
            break;

        case 'read_clients':
            mpJson(['success' => true, 'data' => mpFetchAll($db,
                "SELECT id, name FROM clients ORDER BY name", [], 'read_clients')]);
            break;

        case 'read_pics':
            mpJson(['success' => true, 'data' => mpFetchAll($db,
                "SELECT id, employee_name AS name
                   FROM m_employee
                  WHERE employee_name IS NOT NULL
                    AND (active IS NOT FALSE OR id IN (SELECT pic_id FROM projects WHERE pic_id IS NOT NULL))
                  ORDER BY employee_name", [], 'read_pics')]);
            break;

        case 'read_locations':
            mpJson(['success' => true, 'data' => mpFetchAll($db,
                "SELECT id, name FROM m_location ORDER BY name", [], 'read_locations')]);
            break;

        case 'read_tasks':
            $projectId = (int)($_REQUEST['project_id'] ?? 0);
            /* [AI-BOQ] material & biaya (expense) dipisah; items = rincian JSON utk panel detail (harga min/max); total_* memakai harga MAX */
            $hasRange = mpHasPriceRange($db);
            $pj0 = mpFetchOne($db, "SELECT COALESCE(NULLIF(budget_exch_rate, 0), 1) AS r FROM projects WHERE id = :id", ['id' => $projectId], 'read_tasks_rate');
            $rateLit = sprintf('%.6F', ($pj0 && (float)$pj0['r'] > 0) ? (float)$pj0['r'] : 1.0);
            /* harga satuan = unit_price_plan (= MAX); batas bawah dari master (mata uang dasar -> mata uang anggaran) */
            $mnRaw = $hasRange ? "CASE WHEN COALESCE(bi.category,'Material') = 'Material' THEN m.estimated_price_min ELSE em.default_price_min END" : 'NULL';
            $pMaxSql = 'COALESCE(bi.unit_price_plan, 0)';
            $pMinSql = "LEAST(COALESCE(NULLIF({$mnRaw}, 0) / {$rateLit}, COALESCE(bi.unit_price_plan, 0)), COALESCE(bi.unit_price_plan, 0))";
            $joins = "JOIN public.budget_items bi ON bi.id = tm.budget_item_id
                             LEFT JOIN public.materials m ON m.id = bi.material_id
                             LEFT JOIN expense_master em ON em.id = bi.expense_id";
            $tasks = mpFetchAll($db, "
                SELECT t.*,
                       COALESCE((
                           SELECT string_agg(bi.item_name || ': ' || tm.qty_budget::text || ' ' || COALESCE(bi.unit,''), ', ' ORDER BY bi.item_name)
                             FROM public.task_materials tm
                             {$joins}
                            WHERE tm.task_id = t.id AND COALESCE(bi.category,'Material') = 'Material'
                       ), '') AS materials,
                       COALESCE((
                           SELECT string_agg(bi.item_name || ': ' || ROUND(te.amount_budget / NULLIF(bi.unit_price_plan,0), 2)::text || ' ' || COALESCE(bi.unit,''), ', ' ORDER BY bi.item_name)
                             FROM public.task_expenses te
                             JOIN public.budget_items bi ON bi.id = te.budget_item_id
                            WHERE te.task_id = t.id
                       ), '') AS expenses,
                       COALESCE((
                           SELECT json_agg(row_to_json(x) ORDER BY (x.kind = 'M') DESC, x.name) FROM (
                                SELECT 'M' AS kind, bi.item_name AS name, COALESCE(bi.unit,'') AS unit, tm.qty_budget AS qty, {$pMinSql} AS pmin, {$pMaxSql} AS pmax
                                FROM public.task_materials tm {$joins} WHERE tm.task_id = t.id
                                UNION ALL
                                SELECT 'E' AS kind, bi.item_name AS name, COALESCE(bi.unit,'') AS unit, ROUND(te.amount_budget / NULLIF(bi.unit_price_plan,0), 3) AS qty, {$pMinSql} AS pmin, {$pMaxSql} AS pmax
                                FROM public.task_expenses te JOIN public.budget_items bi ON bi.id = te.budget_item_id LEFT JOIN public.materials m ON m.id = bi.material_id LEFT JOIN expense_master em ON em.id = bi.expense_id WHERE te.task_id = t.id
                            ) x
                       ), '[]') AS items_json,
                       COALESCE((SELECT SUM(tm.qty_budget * {$pMaxSql}) FROM public.task_materials tm {$joins} WHERE tm.task_id = t.id), 0) + COALESCE((SELECT SUM(te.amount_budget) FROM public.task_expenses te WHERE te.task_id = t.id), 0) AS total_max,
                       COALESCE((SELECT SUM(tm.qty_budget * {$pMinSql}) FROM public.task_materials tm {$joins} WHERE tm.task_id = t.id), 0) + COALESCE((SELECT SUM(te.amount_budget) FROM public.task_expenses te WHERE te.task_id = t.id), 0) AS total_min
                  FROM public.project_tasks t
                 WHERE t.project_id = :pid
                 ORDER BY t.start_date ASC, t.id ASC
            ", ['pid' => $projectId], 'read_tasks');
            foreach ($tasks as &$tk) {
                $tk['items'] = json_decode($tk['items_json'], true) ?: [];
                unset($tk['items_json']);
                $tk['total_max'] = (float)$tk['total_max']; $tk['total_min'] = (float)$tk['total_min'];
            }
            unset($tk);
            /* [AI-BOQ] penanda plafon: total RAB proyek vs budget / nilai kontrak (aturan sama dengan modul RAB) */
            $summary = null;
            $pj = mpFetchOne($db, "SELECT status, budget, contract_value, budget_exch_rate FROM projects WHERE id = :id", ['id' => $projectId], 'read_tasks_proj');
            if ($pj) {
                $rt = mpFetchOne($db, "SELECT COALESCE(SUM(qty_plan * unit_price_plan), 0) AS s FROM public.budget_items WHERE project_id = :p", ['p' => $projectId], 'read_tasks_rab');
                $rt0 = (float)($pj['budget_exch_rate'] ?? 1); if ($rt0 <= 0) $rt0 = 1;
                $summary = mpPlafonFlags($pj, $rt0, (float)$rt['s'] * $rt0, 0.0);
                $tm = 0.0; foreach ($tasks as $tk2) $tm += $tk2['total_max'];
                $summary['task_total_max_idr'] = round($tm * $rt0, 2);
            }
            mpJson(['success' => true, 'data' => $tasks, 'summary' => $summary]);
            break;

        /* [AUTO-INV][NEW] daftar tagihan proyek untuk panel detail */
        case 'read_invoices':
            $projectId = (int)($_REQUEST['project_id'] ?? 0);
            $inv = mpFetchAll($db,
                "SELECT i.id, i.inv_no, i.termin_name, i.invoice_date, i.due_date, i.percentage, i.amount, i.paid_amount, i.remark,
                        COALESCE(i.auto_generated, false) AS auto_generated, t.task_name
                   FROM project_invoices i LEFT JOIN public.project_tasks t ON t.id = i.task_id
                  WHERE i.project_id = :pid ORDER BY i.invoice_date ASC, i.id ASC", ['pid' => $projectId], 'read_invoices');
            foreach ($inv as &$iv) { $iv['auto_generated'] = mpBool($iv['auto_generated']); }
            unset($iv);
            mpJson(['success' => true, 'data' => $inv]);
            break;

        /* [AUTO-INV][NEW] mode=preview: hanya analisis & rencana ; mode=issue: simpan tagihan */
        case 'auto_invoice':
            if ($access < 3) {
                mpJson(['success' => false, 'message' => 'Anda tidak memiliki hak akses untuk menerbitkan tagihan.']);
            }
            $projectId = (int)($_REQUEST['project_id'] ?? 0);
            if ($projectId <= 0) throw new Exception('ID Proyek tidak valid.');
            $mode = ($_REQUEST['mode'] ?? 'preview') === 'issue' ? 'issue' : 'preview';

            $plan = mpBuildInvoicePlan($db, $projectId, true);
            if ($mode === 'preview') {
                mpJson(['success' => true, 'data' => $plan['rows'], 'analysis' => $plan['analysis'], 'ai_used' => $plan['ai_used'],
                        'summary' => $plan['summary'], 'new_count' => $plan['new_count'], 'sync_count' => $plan['sync_count'],
                        'message' => 'Rencana tagihan siap.']);
            }
            if ($plan['new_count'] + $plan['sync_count'] === 0) {
                mpJson(['success' => true, 'data' => $plan['rows'], 'made' => 0, 'synced' => 0, 'message' => 'Tidak ada tagihan baru yang perlu diterbitkan.']);
            }
            $res = mpApplyInvoicePlan($db, $plan);
            mpJson(['success' => true, 'data' => $plan['rows'], 'analysis' => $plan['analysis'], 'made' => $res['made'], 'synced' => $res['synced'],
                    'message' => "{$res['made']} tagihan diterbitkan, {$res['synced']} tagihan disesuaikan tanggalnya."]);
            break;

        /* [AI-BOQ][REWORK] Analisis & pecah task + material + expense. Hanya DRAFT: belum ada yang ditulis ke database. */
        case 'ai_generate_tasks':
            if ($access < 2) mpJson(['success' => false, 'message' => 'Akses ditolak.']);
            set_time_limit(200);                                           /* [AI-BOQ] output BoQ panjang -> panggilan AI lebih lama */
            $projectId = (int)($_REQUEST['project_id'] ?? 0);
            if ($projectId <= 0) throw new Exception('ID Proyek tidak valid.');

            $proj = mpFetchOne($db, "SELECT * FROM projects WHERE id = :id", ['id' => $projectId], 'ai_fetch_proj');
            if (!$proj) throw new Exception('Proyek tidak ditemukan.');
            $proj = mpApplyFormOverrides($proj);                           /* [FORM-LIVE] pakai isian form terbaru (budget, kontrak, tanggal, lingkup) walau belum disimpan */
            $rate = (float)($proj['budget_exch_rate'] ?? 1);               /* kurs mata uang RAB ke Rupiah */
            if ($rate <= 0) $rate = 1;

            /* RAB yang sudah ada: dikirim ke AI agar nama yang sama dipakai ulang; sisa kuota dipakai untuk "tambah dari RAB" */
            $tri = mpTaskReplaceInfo($db, $projectId);                       /* [AI-BOQ] task lama yang akan diganti tidak dihitung sebagai alokasi */
            $ctx = mpLoadMaterialContext($db, $projectId, $tri['replaceable_ids']);
            $existingForAi = []; $candMat = []; $candExp = [];
            foreach (['materials' => $ctx['rab'], 'expenses' => $ctx['exp']] as $kind => $list) {
                foreach ($list as $r) {
                    $existingForAi[] = ['jenis' => ($kind === 'expenses' ? 'expense' : 'material'), 'nama' => $r['material_name'], 'unit' => $r['unit'], 'qty_plan' => $r['qty_plan']];
                    $remaining = max(0, $r['qty_plan'] - $r['qty_allocated']);
                    if ($remaining <= MP_EPS) continue;
                    $cMaxR = $r['unit_price_plan'] * $rate; $cMn = (float)$r['master_min'];
                    list($cMin, $cMax) = mpNormPrice(($cMn > 0 && $cMn < $cMaxR) ? $cMn : $cMaxR, $cMaxR);   /* harga satuan RAB = max; min dari master */
                    $cand = [
                        'budget_item_id' => $r['budget_item_id'], 'material_id' => $r['material_id'],
                        'material_name' => $r['material_name'], 'unit' => $r['unit'], 'qty_plan' => $r['qty_plan'],
                        'qty_already_allocated' => $r['qty_allocated'], 'qty_remaining' => $remaining,
                        'price_min' => $cMin, 'price_max' => $cMax, 'unit_price' => $cMax,
                        'category' => ($kind === 'expenses' ? mpExpCategory($r['category']) : '')
                    ];
                    if ($kind === 'expenses') $candExp[] = $cand; else $candMat[] = $cand;
                }
            }

            $pName  = $proj['name'];
            $pScope = $proj['project_scope'] ?: 'Tidak ada spesifikasi khusus';
            $pStart = $proj['start_date'] ?: date('Y-m-d');
            $pEnd   = $proj['end_date'] ?: date('Y-m-d', strtotime('+30 days'));
            $pBudget = $proj['budget'];
            $pYear  = date('Y');
            $existingJson = json_encode($existingForAi, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

            $prompt = <<<PROMPT
Anda adalah Construction Project Planner sekaligus Quantity Surveyor (estimator) di Indonesia.
Susun WBS proyek dan Bill of Quantities (BoQ) kasar: setiap Task adalah satu paket pekerjaan, berisi daftar MATERIAL
(lengkap dengan spesifikasi standar, satuan, estimasi volume) dan daftar EXPENSE (biaya non-material), keduanya dengan
kisaran harga pasar {$pYear} (Rupiah): harga MINIMUM dan harga MAKSIMUM per satuan.

DATA PROYEK:
Nama: {$pName}
Lingkup / spesifikasi: {$pScope}
Tanggal mulai: {$pStart}
Tanggal selesai: {$pEnd}
Budget: {$pBudget}

CATATAN PERENCANAAN:
Susun kebutuhan material dan biaya/jasa secara LENGKAP dan MANDIRI berdasarkan lingkup proyek di atas (jangan membatasi diri hanya pada item yang sudah ada). Setiap item baru akan otomatis didaftarkan ke Master Barang/Biaya beserta harga min-max-nya lalu dimasukkan ke RAB.

ATURAN:
1. Buat 5 sampai 9 Task berurutan logis sesuai lingkup (contoh gudang baja: Persiapan & Pekerjaan Tanah; Pondasi/Sipil/Lantai; Struktur Baja & Atap; Dinding & Finishing Arsitektural; MEP/Fasilitas Pelengkap; Pembersihan & Serah Terima). Sesuaikan dengan jenis proyek sebenarnya.
2. Setiap Task: task_name, description, assumption (asumsi perhitungan volume, contoh "baja 40 kg/m2, luas 3.750 m2"), start_date, end_date (YYYY-MM-DD, wajib di dalam rentang proyek).
3. Hitung volume dari dimensi pada lingkup. Bila dimensi tidak disebut, buat asumsi wajar dan tuliskan pada assumption.
4. materials = bahan fisik. Task pekerjaan fisik utama WAJIB memuat material selengkap yang dibutuhkan di lapangan (utama + pendukung + aksesori), umumnya 4 sampai 10 material per Task. Contoh: struktur baja = baja WF, besi CNP/gording, atap spandek, baut & anchor bolt, cat anti karat, insulasi; sipil = ready mix beton (mutu K sesuai fungsi), wiremesh, besi beton, batu belah & semen, floor hardener; dinding = bata ringan, semen mortar, cladding, rolling door, pintu darurat.
5. expenses = biaya NON-material (setiap expense WAJIB punya category: Upah, Peralatan, Transport, Konsumsi, atau Lain-lain; upah/jasa tenaga/subkon = Upah, sewa alat = Peralatan, angkut/mobilisasi = Transport, makan-minum pekerja = Konsumsi, perizinan/overhead/lainnya = Lain-lain): upah/jasa tenaga kerja, jasa fabrikasi & ereksi, sewa alat berat, subkontraktor, mobilisasi/demobilisasi, perizinan, pekerjaan tanah (cut & fill, pemadatan), MEP berbasis jasa, K3, pembersihan, serah terima, overhead lapangan.
6. WAJIB MUTLAK: SETIAP Task HARUS memiliki rincian item pada materials DAN/ATAU expenses (minimal 2-6 item per Task); DILARANG KERAS mengembalikan Task dengan materials kosong dan expenses kosong. Task tanpa material (persiapan lahan, pekerjaan tanah, mobilisasi, perizinan, pembersihan, serah terima) WAJIB diisi expenses yang rinci. Task fisik sebaiknya memuat materials DAN expenses (jasa pasang/ereksi/sewa alat).
7. Setiap item: nama (material_name atau expense_name, tanpa spesifikasi panjang), spec (spesifikasi/keterangan singkat), unit (satuan baku: kg, m2, m3, m1, batang, lembar, sak, set, pail, roll, unit, truk untuk material; ls, hari, OH, bulan, m2, m3, kg, unit untuk expense), qty_estimate (angka > 0), unit_price_min dan unit_price_max (angka Rupiah per satuan; min <= max, ikuti kisaran harga pasar), reason (singkat).
8. Gunakan angka murni pada JSON (tanpa titik pemisah ribuan, tanpa teks "Rp").
9. Item yang sama boleh muncul di beberapa Task dengan qty terbagi; jangan menggandakan kebutuhan. Jangan memasukkan upah/jasa sebagai material; jangan memasukkan bahan sebagai expense.
10. Berikan analysis: 2-3 kalimat ringkasan estimasi biaya kasar (material dan expense) dan catatan hal yang belum tercakup.

KELUARKAN JSON MURNI berbentuk object:
{
  "analysis": "string",
  "tasks": [
    {
      "task_name": "string",
      "description": "string",
      "assumption": "string",
      "start_date": "YYYY-MM-DD",
      "end_date": "YYYY-MM-DD",
      "materials": [
        { "material_name": "string", "spec": "string", "unit": "string", "qty_estimate": 10, "unit_price_min": 90000, "unit_price_max": 110000, "reason": "string" }
      ],
      "expenses": [
        { "expense_name": "string", "category": "Upah", "spec": "string", "unit": "string", "qty_estimate": 1, "unit_price_min": 15000, "unit_price_max": 30000, "reason": "string" }
      ]
    }
  ]
}
PROMPT;

            $aiRawText = mpCallGemini($prompt, 120) ?: '{}';
            $plan = json_decode($aiRawText, true);
            if (is_array($plan) && isset($plan[0]['task_name'])) $plan = ['tasks' => $plan];   /* toleransi: AI mengembalikan array saja */
            if (!is_array($plan) || empty($plan['tasks']) || !is_array($plan['tasks'])) {
                $m = $GLOBALS['mp_last_ai_meta'] ?? [];
                $prov = trim(($m['provider'] ?? 'unknown') . ' / ' . ($m['model'] ?? '-'));
                $jErr = json_last_error() !== JSON_ERROR_NONE ? json_last_error_msg() : 'Struktur JSON tidak memiliki array tasks';
                $snip = mb_substr(trim((string)$aiRawText), 0, 220);
                $fb = !empty($m['fallback_notes']) ? ' | Failover: ' . implode('; ', $m['fallback_notes']) : '';
                throw new Exception("AI gagal menghasilkan JSON Task yang valid [{$prov}]: {$jErr}{$fb}. Cuplikan respons: {$snip}");
            }

            $validDate = function($v) {
                $d = DateTime::createFromFormat('!Y-m-d', $v);
                return $d && $d->format('Y-m-d') === $v;
            };
            $covered = true; $coverageNotes = []; $normalizedTasks = [];
            foreach ($plan['tasks'] as $idx => $t) {
                $tName  = trim((string)($t['task_name'] ?? ''));
                $tStart = (string)($t['start_date'] ?? '');
                $tEnd   = (string)($t['end_date'] ?? '');
                if ($tName === '') throw new Exception('Nama Task ke-' . ($idx + 1) . ' kosong.');
                if (!$validDate($tStart) || !$validDate($tEnd) || $tStart > $tEnd) {
                    throw new Exception('Tanggal Task "' . $tName . '" tidak valid.');
                }
                if ($tStart < $pStart || $tEnd > $pEnd) {
                    $covered = false;
                    $coverageNotes[] = "Task '{$tName}' berada di luar rentang tanggal proyek.";
                }
                $normalizedTasks[] = [
                    'task_name' => $tName, 'description' => trim((string)($t['description'] ?? '')),
                    'assumption' => trim((string)($t['assumption'] ?? '')), 'start_date' => $tStart, 'end_date' => $tEnd,
                    'materials' => is_array($t['materials'] ?? null) ? $t['materials'] : [],
                    'expenses'  => is_array($t['expenses'] ?? null) ? $t['expenses'] : []
                ];
            }
            /* [DEDUP] task hasil analisis yang namanya hampir sama dengan task lama akan MENIMPA task lama saat disimpan */
            /* -> alokasi task lama itu tidak dihitung (qty RAB tidak dobel); konteks dimuat ulang dengan pengecualian tsb */
            $taskMatch = mpMatchTasks($db, $projectId, $normalizedTasks);
            $triPrev = mpTaskReplaceInfo($db, $projectId); $ctx = mpLoadMaterialContext($db, $projectId, array_values(array_unique(array_merge(mpMatchIds($taskMatch), $triPrev['replaceable_ids']))));
            $tot = mpAnnotateTasks($normalizedTasks, $ctx, $rate, true);            /* cocokkan RAB/master, harga min/max, total */
            $meta = mpPlanMeta($proj, $ctx, $rate, $tot, $normalizedTasks);
            $meta = array_merge($meta, mpMatchInfo($taskMatch, $normalizedTasks));
            $cnt = ['m' => 0, 'e' => 0];
            foreach ($normalizedTasks as $nt) { $cnt['m'] += count($nt['materials']); $cnt['e'] += count($nt['expenses']); }

            mpJson(array_merge([
                'success' => true,
                'message' => 'Draft Task, material dan biaya (expense) berhasil dibuat. Periksa dan ubah sebelum menyimpan; total memakai harga MAKSIMUM.',
                'coverage_valid' => $covered,
                'notes' => $coverageNotes,
                'analysis' => trim((string)($plan['analysis'] ?? '')) . (!empty($GLOBALS['mp_last_ai_meta']['provider']) ? " [AI: " . strtoupper($GLOBALS['mp_last_ai_meta']['provider']) . " / " . $GLOBALS['mp_last_ai_meta']['model'] . (!empty($GLOBALS['mp_last_ai_meta']['fallback_notes']) ? " — Failover dari: " . implode("; ", $GLOBALS['mp_last_ai_meta']['fallback_notes']) : "") . "]" : ""),
                'boq_total' => round($tot['max'], 2), 'boq_total_min' => round($tot['min'], 2),
                'mat_total' => round($tot['mat'], 2), 'exp_total' => round($tot['exp'], 2),
                'data' => ['project_id' => $projectId, 'tasks' => $normalizedTasks],
                'available_materials' => $candMat, 'available_expenses' => $candExp,
                'project_range' => ['start' => $pStart, 'end' => $pEnd],
                'existing_tasks' => ['total' => $tri['total'], 'replaceable' => count($tri['replaceable_ids']), 'kept' => $tri['total'] - count($tri['replaceable_ids'])],
                'material_count' => $cnt['m'], 'expense_count' => $cnt['e'], 'new_material_count' => count($tot['newNames'])
            ], $meta));
            break;

        /* [EDIT-SAVED][NEW] Muat task + alokasi (material & biaya) yang SUDAH TERSIMPAN ke format draft agar bisa diedit tanpa AI */
        case 'load_task_plan':
            if ($access < 3) mpJson(['success' => false, 'message' => 'Anda tidak memiliki hak akses untuk mengedit task tersimpan.']);
            $projectId = (int)($_REQUEST['project_id'] ?? 0);
            if ($projectId <= 0) throw new Exception('Proyek tidak valid.');
            $proj = mpFetchOne($db, "SELECT * FROM projects WHERE id = :id", ['id' => $projectId], 'load_plan_proj');
            if (!$proj) throw new Exception('Proyek tidak ditemukan.');
            $proj = mpApplyFormOverrides($proj);                           /* [FORM-LIVE] */
            $rate = (float)($proj['budget_exch_rate'] ?? 1);
            if ($rate <= 0) $rate = 1;
            $trows = mpFetchAll($db, "SELECT id, task_name, COALESCE(description,'') AS description, start_date, end_date, status
                                        FROM public.project_tasks WHERE project_id = :p ORDER BY start_date ASC NULLS LAST, id ASC", ['p' => $projectId], 'load_plan_tasks');
            if (!$trows) mpJson(['success' => false, 'message' => 'Proyek ini belum punya task tersimpan. Gunakan ANALISIS & BAGI TASK (AI) terlebih dahulu.']);
            $ids = [];
            foreach ($trows as $tr) $ids[] = (int)$tr['id'];
            $ctx = mpLoadMaterialContext($db, $projectId, $ids);                    /* semua task dimuat = diganti draft -> alokasinya tidak dihitung */
            $allocs = mpFetchAll($db, "SELECT id, task_id, budget_item_id, qty_budget, 'M' AS kind FROM public.task_materials WHERE task_id IN (" . implode(',', $ids) . ")
                UNION ALL SELECT te.id, te.task_id, te.budget_item_id, ROUND(te.amount_budget / NULLIF(bi.unit_price_plan, 0), 3) AS qty_budget, 'E' AS kind FROM public.task_expenses te JOIN public.budget_items bi ON bi.id = te.budget_item_id WHERE te.task_id IN (" . implode(',', $ids) . ") ORDER BY id", [], 'load_plan_alloc');
            $tasks = []; $byId = [];
            foreach ($trows as $tr) {
                $tasks[] = ['task_id' => (int)$tr['id'], 'task_name' => $tr['task_name'], 'description' => $tr['description'], 'assumption' => '',
                            'start_date' => (string)($tr['start_date'] ?: ($proj['start_date'] ?? '')), 'end_date' => (string)($tr['end_date'] ?: ($proj['end_date'] ?? '')),
                            'task_status' => $tr['status'], 'lock_reason' => mpTaskBlock($db, (int)$tr['id']), 'loaded_alloc_ids' => [],
                            'materials' => [], 'expenses' => []];
                $byId[(int)$tr['id']] = count($tasks) - 1;
            }
            $unmanaged = [];
            foreach ($allocs as $al) {
                $bid = (int)$al['budget_item_id']; $ti0 = $byId[(int)$al['task_id']];
                if (isset($ctx['rabById'][$bid])) { $kind = 'materials'; $nm = $ctx['rabById'][$bid]['material_name']; }
                elseif (isset($ctx['expById'][$bid])) { $kind = 'expenses'; $nm = $ctx['expById'][$bid]['material_name']; }
                else { $unmanaged[] = mpItemName($db, $bid); continue; }
                $lock = mpAllocLock($db, (int)$al['id'], (int)$al['task_id'], $bid);
                if ($lock === '' && mpCount($db, "SELECT COUNT(*) AS n FROM public.task_materials WHERE budget_item_id = :b AND id <> :i", ['b' => $bid, 'i' => (int)$al['id']], 'load_plan_others') === 0) {
                    $lock = mpItemBlock($db, $projectId, $bid);                     /* item hanya dipakai task ini -> menghapus baris = menghapus item RAB */
                }
                $tasks[$ti0][$kind][] = ['budget_item_id' => $bid, 'material_name' => $nm, 'qty_estimate' => (float)$al['qty_budget'],
                                         'task_material_id' => (int)$al['id'], 'lock_reason' => $lock];
                $tasks[$ti0]['loaded_alloc_ids'][] = (int)$al['id'];
            }
            if ($unmanaged) {
                mpJson(['success' => false, 'message' => count($unmanaged) . ' alokasi memakai item RAB yang tidak terhubung ke master (' . implode(', ', array_slice($unmanaged, 0, 3)) .
                        '). Item seperti ini harus diubah lewat modul RAB.']);
            }
            foreach ($tasks as &$tk) {                                              /* task terkunci juga bila salah satu barisnya terkunci */
                if ($tk['lock_reason'] === '') {
                    foreach (['materials', 'expenses'] as $kd) foreach ($tk[$kd] as $ln) { if ($ln['lock_reason'] !== '' && $tk['lock_reason'] === '') $tk['lock_reason'] = '"' . $ln['material_name'] . '" ' . $ln['lock_reason']; }
                }
            }
            unset($tk);
            $tot = mpAnnotateTasks($tasks, $ctx, $rate, false);
            $meta = mpPlanMeta($proj, $ctx, $rate, $tot, $tasks);
            $candMat = []; $candExp = [];                                           /* pilihan "Tambah dari RAB": seluruh item RAB proyek (draft menggantikan alokasi lama) */
            foreach (['materials' => $ctx['rab'], 'expenses' => $ctx['exp']] as $kind => $list) {
                foreach ($list as $r) {
                    $cMaxR = $r['unit_price_plan'] * $rate; $cMn = (float)$r['master_min'];
                    list($cMin, $cMax) = mpNormPrice(($cMn > 0 && $cMn < $cMaxR) ? $cMn : $cMaxR, $cMaxR);
                    $cand = ['budget_item_id' => $r['budget_item_id'], 'material_id' => $r['material_id'], 'material_name' => $r['material_name'], 'unit' => $r['unit'],
                             'qty_plan' => $r['qty_plan'], 'qty_already_allocated' => 0, 'qty_remaining' => $r['qty_plan'],
                             'price_min' => $cMin, 'price_max' => $cMax, 'unit_price' => $cMax, 'category' => ($kind === 'expenses' ? mpExpCategory($r['category']) : '')];
                    if ($kind === 'expenses') $candExp[] = $cand; else $candMat[] = $cand;
                }
            }
            mpJson(array_merge([
                'success' => true, 'message' => 'Task tersimpan dimuat untuk diedit.', 'edit_mode' => true, 'loaded_task_ids' => $ids,
                'coverage_valid' => true, 'notes' => [], 'analysis' => '',
                'boq_total' => round($tot['max'], 2), 'boq_total_min' => round($tot['min'], 2), 'mat_total' => round($tot['mat'], 2), 'exp_total' => round($tot['exp'], 2),
                'data' => ['project_id' => $projectId, 'tasks' => $tasks],
                'available_materials' => $candMat, 'available_expenses' => $candExp,
                'project_range' => ['start' => $proj['start_date'] ?? '', 'end' => $proj['end_date'] ?? ''],
                'existing_tasks' => ['total' => count($trows), 'replaceable' => 0, 'kept' => count($trows)],
                'new_material_count' => count($tot['newNames'])
            ], $meta));
            break;

        /* [AI-BOQ][NEW] Hitung ulang draft yang diedit user (tanpa AI, tanpa tulis DB): status RAB/master/baru, total, plafon */
        case 'resolve_plan':
            if ($access < 2) mpJson(['success' => false, 'message' => 'Akses ditolak.']);
            $projectId = (int)($_REQUEST['project_id'] ?? 0);
            $plan = json_decode($_REQUEST['plan_json'] ?? '', true);
            if ($projectId <= 0 || !is_array($plan) || !isset($plan['tasks']) || !is_array($plan['tasks'])) throw new Exception('Data draft tidak valid.');
            $proj = mpFetchOne($db, "SELECT * FROM projects WHERE id = :id", ['id' => $projectId], 'resolve_proj');
            if (!$proj) throw new Exception('Proyek tidak ditemukan.');
            $proj = mpApplyFormOverrides($proj);                           /* [FORM-LIVE] */
            $rate = (float)($proj['budget_exch_rate'] ?? 1);
            if ($rate <= 0) $rate = 1;
            $tasksIn = $plan['tasks'];
            $editMode = !empty($_REQUEST['edit_mode']);                       /* [EDIT-SAVED] mode edit data tersimpan: semua task yang dimuat dianggap diganti oleh draft */
            if ($editMode) {
                $taskMatch = [];
                $ctx = mpLoadMaterialContext($db, $projectId, mpLoadedIds());
            } else {
                $taskMatch = mpMatchTasks($db, $projectId, $tasksIn);         /* [DEDUP] task hampir sama dgn task lama -> akan ditimpa saat simpan */
                $triPrev = mpTaskReplaceInfo($db, $projectId); $ctx = mpLoadMaterialContext($db, $projectId, array_values(array_unique(array_merge(mpMatchIds($taskMatch), $triPrev['replaceable_ids']))));
            }
            $tot = mpAnnotateTasks($tasksIn, $ctx, $rate, false);                   /* qty 0 dipertahankan agar baris yang sedang diedit tidak hilang */
            $meta = mpPlanMeta($proj, $ctx, $rate, $tot, $tasksIn);
            if (!$editMode) $meta = array_merge($meta, mpMatchInfo($taskMatch, $tasksIn));
            mpJson(array_merge([
                'success' => true, 'message' => 'OK',
                'boq_total' => round($tot['max'], 2), 'boq_total_min' => round($tot['min'], 2),
                'mat_total' => round($tot['mat'], 2), 'exp_total' => round($tot['exp'], 2),
                'new_material_count' => count($tot['newNames']),
                'data' => ['project_id' => $projectId, 'tasks' => $tasksIn]
            ], $meta));
            break;

        /* [AI-BOQ][REWORK] Simpan: (1) buat material master yang belum ada -> (2) material & expense masuk RAB -> (3) task + alokasi. */
        case 'save_ai_task_plan':
            if ($access < 2) mpJson(['success' => false, 'message' => 'Akses ditolak.']);
            $projectId = (int)($_REQUEST['project_id'] ?? 0);
            $planRaw = $_REQUEST['plan_json'] ?? '';
            if ($projectId <= 0 || $planRaw === '') throw new Exception('Data rencana Task tidak lengkap.');
            $plan = json_decode($planRaw, true);
            if (!is_array($plan) || empty($plan['tasks']) || !is_array($plan['tasks'])) {
                throw new Exception('Format rencana Task tidak valid. Minimal satu Task.');
            }
            if (!mpHasPriceRange($db)) throw new Exception('Kolom harga min master (materials.estimated_price_min / expense_master.default_price_min) belum ada. Jalankan migrasi sql/2026-11-06.budget_items_price_range.sql terlebih dahulu.');
            $proj = mpFetchOne($db, "SELECT id, status, start_date, end_date, budget, budget_exch_rate, contract_value FROM projects WHERE id = :id", ['id' => $projectId], 'save_ai_plan_project');
            if (!$proj) throw new Exception('Proyek tidak ditemukan.');
            /* [FORM-LIVE] plafon dicek terhadap isian form terbaru; bila budget / nilai kontrak di form berbeda dari database, */
            /* keduanya ikut disimpan pada transaksi yang sama agar RAB yang disimpan tidak melanggar plafon di database. */
            $projDb = $proj;
            $proj = mpApplyFormOverrides($proj);
            $persistBC = ($access >= 3) && (abs((float)$proj['budget'] - (float)$projDb['budget']) > 0.004 || abs((float)$proj['contract_value'] - (float)$projDb['contract_value']) > 0.004);
            $rate = (float)($proj['budget_exch_rate'] ?? 1);
            if ($rate <= 0) $rate = 1;
            $editMode = !empty($_REQUEST['edit_mode']);                       /* [EDIT-SAVED] simpan perubahan task tersimpan (tanpa AI) */
            $loadedIds = $editMode ? mpLoadedIds() : [];
            if ($editMode && $access < 3) mpJson(['success' => false, 'message' => 'Anda tidak memiliki hak akses untuk mengubah / menghapus task tersimpan.']);
            if ($editMode && !$loadedIds) throw new Exception('Data edit tidak lengkap (daftar task asal kosong). Tutup jendela lalu buka ulang EDIT TASK & MATERIAL.');

            $db->beginTransaction();
            try {
                mpExec($db, "SELECT id FROM projects WHERE id = :id FOR UPDATE", ['id' => $projectId], 'lock_proyek');   /* cegah simpan ganda paralel */
                $db->query("SELECT pg_advisory_xact_lock(771001)");                                                       /* serialisasi kode material otomatis */
                if ($persistBC) {                                                                                         /* [FORM-LIVE] budget & nilai kontrak dari form ikut tersimpan */
                    mpExec($db, "UPDATE public.projects SET budget = :b, contract_value = :c, updated_at = NOW() WHERE id = :id",
                           ['b' => $proj['budget'], 'c' => $proj['contract_value'], 'id' => $projectId], 'persist_budget_contract');
                }
                /* [DEDUP] Tidak ada lagi hapus massal task lama. Setiap task hasil analisis dicek: nama HAMPIR SAMA dengan task lama */
                /* -> task lama ditimpa (id tetap, tagihan & SPK yang terkait tidak putus); belum ada -> task baru. */
                /* Pengecekan ada di dalam transaksi setelah proyek di-lock, jadi klik / simpan berulang tidak lagi menggandakan data. */
                if ($editMode) {
                    /* [EDIT-SAVED] task dikenali lewat task_id (bukan kemiripan nama): ganti nama aman, tidak menggandakan data */
                    $taskMatch = []; $own = [];
                    foreach (mpFetchAll($db, "SELECT id, task_name FROM public.project_tasks WHERE project_id = :p", ['p' => $projectId], 'edit_own') as $o) $own[(int)$o['id']] = $o['task_name'];
                    $usedTid = [];
                    foreach (array_values($plan['tasks']) as $i0 => $pt0) {
                        $tid0 = (int)($pt0['task_id'] ?? 0);
                        if ($tid0 <= 0) continue;                                            /* task baru yang ditambah user */
                        if (!isset($own[$tid0])) throw new Exception('Task ID ' . $tid0 . ' sudah tidak ada / bukan milik proyek ini. Tutup jendela lalu buka ulang EDIT TASK & MATERIAL.');
                        if (isset($usedTid[$tid0])) throw new Exception('Task yang sama muncul dua kali pada draft.');
                        $usedTid[$tid0] = true;
                        $taskMatch[$i0] = ['id' => $tid0, 'name' => $own[$tid0], 'score' => 1];
                    }
                    $ctx = mpLoadMaterialContext($db, $projectId, $loadedIds);               /* semua task asal diganti draft -> alokasinya tidak dihitung */
                } else {
                    $taskMatch = mpMatchTasks($db, $projectId, array_values($plan['tasks']));
                    $ctx = mpLoadMaterialContext($db, $projectId, mpMatchIds($taskMatch));   /* alokasi task yang akan ditimpa tidak dihitung (qty RAB tidak dobel) */
                }
                $seenNew = [];

                /* ---- Pass 1: validasi baris, kelompokkan per item lintas task ---- */
                $tasksClean = []; $agg = [];
                $ti = -1;
                foreach (array_values($plan['tasks']) as $t) {
                    $ti++;                                                           /* [DEDUP] indeks task = kunci $taskMatch */
                    $tName  = trim((string)($t['task_name'] ?? ''));
                    $tDesc  = trim((string)($t['description'] ?? ''));
                    $tStart = (string)($t['start_date'] ?? '');
                    $tEnd   = (string)($t['end_date'] ?? '');
                    $d1 = DateTime::createFromFormat('!Y-m-d', $tStart);
                    $d2 = DateTime::createFromFormat('!Y-m-d', $tEnd);
                    if ($tName === '' || !$d1 || $d1->format('Y-m-d') !== $tStart || !$d2 || $d2->format('Y-m-d') !== $tEnd || $tStart > $tEnd) {
                        throw new Exception('Data Task "' . $tName . '" tidak valid (nama / tanggal). Simpan dibatalkan.');
                    }
                    $lines = [];
                    foreach (['materials', 'expenses'] as $kind) {
                        $label = ($kind === 'expenses') ? 'Biaya' : 'Material';
                        foreach ((is_array($t[$kind] ?? null) ? $t[$kind] : []) as $m) {
                            $name = trim((string)($m['material_name'] ?? ($m['expense_name'] ?? '')));
                            $qty  = round(mpNum($m['qty_estimate'] ?? 0), 3);
                            $unit = trim((string)($m['unit'] ?? ''));
                            $bid  = (int)($m['budget_item_id'] ?? 0);
                            if ($qty <= 0 || ($name === '' && $bid <= 0)) throw new Exception("{$label} pada Task \"{$tName}\" tidak valid (nama / qty).");
                            if (strlen($name) > 255) $name = substr($name, 0, 255);
                            list($pMin, $pMax) = mpNormPrice(mpNum($m['price_min'] ?? 0), mpNum($m['price_max'] ?? ($m['unit_price'] ?? 0)));
                            list($aiMin, $aiMax) = mpNormPrice(mpNum($m['ai_min'] ?? 0), mpNum($m['ai_max'] ?? 0));
                            $res = mpResolveLine($ctx, $bid, $name, $kind);          /* server menentukan sendiri: rab / master / new */
                            if ($res['type'] !== 'rab' && $pMax <= 0 && !($res['type'] === 'master' && (float)($kind === 'expenses' ? $res['master']['default_price'] : $res['master']['estimated_price']) > 0)) {
                                throw new Exception("Harga {$label} \"{$name}\" belum diisi (Task \"{$tName}\").");
                            }
                            $key = mpLineKey($res, ($res['type'] === 'rab') ? $name : mpCanonName($seenNew, $kind, $name), $kind);   /* [DEDUP] nama hampir sama dlm satu rencana = satu item */
                            if (!isset($agg[$key])) {
                                $agg[$key] = ['kind' => $kind, 'res' => $res, 'name' => $name, 'unit' => $unit, 'pmin' => $pMin, 'pmax' => $pMax,
                                              'qty' => 0.0, 'spec' => trim((string)($m['spec'] ?? '')), 'category' => mb_substr($tName, 0, 100), 'aimin' => $aiMin, 'aimax' => $aiMax,
                                              'cat' => mpExpCategory($m['category'] ?? '')];     /* kategori RAB utk biaya baru */
                            }
                            if ($agg[$key]['spec'] === '') $agg[$key]['spec'] = trim((string)($m['spec'] ?? ''));
                            $agg[$key]['pmax'] = max($agg[$key]['pmax'], $pMax);
                            if ($pMin > 0 && ($agg[$key]['pmin'] <= 0 || $pMin < $agg[$key]['pmin'])) $agg[$key]['pmin'] = $pMin;
                            $agg[$key]['qty'] = round($agg[$key]['qty'] + $qty, 3);
                            $lines[] = ['key' => $key, 'qty' => $qty];
                        }
                    }
                    $tasksClean[] = ['name' => $tName, 'desc' => $tDesc, 'start' => $tStart, 'end' => $tEnd, 'lines' => $lines,
                                     'match_id' => isset($taskMatch[$ti]) ? (int)$taskMatch[$ti]['id'] : 0,   /* [DEDUP] >0 = timpa task lama */
                                     'loaded_alloc' => array_map('intval', is_array($t['loaded_alloc_ids'] ?? null) ? $t['loaded_alloc_ids'] : [])];   /* [EDIT-SAVED] alokasi asal */
                }

                /* Level 2 hanya boleh menambahkan data baru. Simpan AI dapat menimpa task lama, */
                /* menambah qty item RAB yang sudah ada, atau melengkapi rentang harga master. */
                /* Perubahan terhadap data yang sudah ada wajib level 3. */
                if ($access < 3) {
                    foreach ($tasksClean as $tc) {
                        if ((int)$tc['match_id'] > 0) {
                            throw new Exception('Hasil AI cocok dengan task yang sudah tersimpan. Hak ubah (level 3) diperlukan agar task lama tidak tertimpa.');
                        }
                    }
                    foreach ($agg as $a) {
                        $res = $a['res'];
                        if ($res['type'] === 'rab') {
                            $r0 = $res['rab'];
                            $need = round((float)$r0['qty_allocated'] + (float)$a['qty'], 3);
                            if ($need > (float)$r0['qty_plan'] + MP_EPS) {
                                throw new Exception('Item RAB "' . $a['name'] . '" perlu penambahan qty. Hak ubah (level 3) diperlukan.');
                            }
                            $masterMax = (float)$r0['master_max'];
                            $masterMin = (float)$r0['master_min'];
                        } elseif ($res['type'] === 'master') {
                            $masterMax = (float)($a['kind'] === 'expenses' ? $res['master']['default_price'] : $res['master']['estimated_price']);
                            $masterMin = (float)($a['kind'] === 'expenses' ? $res['master']['default_price_min'] : $res['master']['estimated_price_min']);
                        } else {
                            $masterMax = 0.0;
                            $masterMin = 0.0;
                        }
                        if ($res['type'] !== 'new' && ($masterMax <= 0 || $masterMin <= 0)
                            && ((float)$a['aimax'] > 0 || (float)$a['aimin'] > 0)) {
                            throw new Exception('Master "' . $a['name'] . '" perlu dilengkapi rentang harga. Hak ubah (level 3) diperlukan.');
                        }
                    }
                }

                /* ---- Pass 2: master (material / expense_master) bila belum ada -> RAB proyek ---- */
                $stMatIns = $db->prepare("
                    INSERT INTO public.materials (material_code, material_name, unit, category, active, estimated_price, estimated_price_min)
                    VALUES (:code, :name, :unit, :cat, true, :pmax, :pmin) RETURNING id");
                $stExpIns = $db->prepare("
                    INSERT INTO expense_master (expense_code, expense_name, category, unit, default_price, default_price_min, active)
                    VALUES (:code, :name, :cat, :unit, :price, :pmin, true) RETURNING id");
                $stRabIns = $db->prepare("
                    INSERT INTO public.budget_items (project_id, category, material_id, expense_id, item_name, unit, qty_plan,
                                                     unit_price_plan, tolerance_pct, notes)
                    VALUES (:pid, :cat, :mid, :eid, :iname, :unit, :qty, :pplan, 0, :notes) RETURNING id");   /* harga satuan RAB = MAX; rentang min-max ada di master */
                $newMaterials = 0; $newExpMaster = 0; $newRabMat = 0; $newRabExp = 0; $topups = 0; $touched = []; $filledRange = 0;
                foreach ($agg as $key => &$a) {
                    $res = $a['res'];
                    /* [AI-BOQ] Master yang rentang harganya masih kosong diisi dari estimasi AI (hanya mengisi yang kosong, tidak menimpa nilai yang sudah ada) */
                    $mtype = null; $mid0 = 0; $curMax = 0.0; $curMin = 0.0;
                    if ($res['type'] === 'rab') {
                        $r0 = $res['rab'];
                        if ($r0['material_id'] > 0) { $mtype = 'M'; $mid0 = $r0['material_id']; } elseif ($r0['expense_id'] > 0) { $mtype = 'E'; $mid0 = $r0['expense_id']; }
                        $curMax = (float)$r0['master_max']; $curMin = (float)$r0['master_min'];
                    } elseif ($res['type'] === 'master') {
                        $mtype = ($a['kind'] === 'expenses') ? 'E' : 'M'; $mid0 = (int)$res['master']['id'];
                        $curMax = (float)($mtype === 'E' ? $res['master']['default_price'] : $res['master']['estimated_price']);
                        $curMin = (float)($mtype === 'E' ? $res['master']['default_price_min'] : $res['master']['estimated_price_min']);
                    }
                    if ($mtype && $mid0 > 0 && ($curMax <= 0 || $curMin <= 0)) {
                        $nMax = $curMax > 0 ? $curMax : (float)$a['aimax'];
                        $nMin = $curMin > 0 ? $curMin : (((float)$a['aimin'] > 0 && (float)$a['aimin'] < $nMax) ? (float)$a['aimin'] : 0.0);
                        if ($nMax > 0 && ($nMax != $curMax || $nMin != $curMin)) {
                            if ($mtype === 'M') mpExec($db, "UPDATE public.materials SET estimated_price = CAST(:mx AS numeric), estimated_price_min = CASE WHEN CAST(:mn AS numeric) > 0 THEN CAST(:mn AS numeric) ELSE estimated_price_min END WHERE id = :id", ['mx' => $nMax, 'mn' => $nMin, 'id' => $mid0], 'fill_master_range');
                            else                mpExec($db, "UPDATE expense_master SET default_price = CAST(:mx AS numeric), default_price_min = CASE WHEN CAST(:mn AS numeric) > 0 THEN CAST(:mn AS numeric) ELSE default_price_min END WHERE id = :id", ['mx' => $nMax, 'mn' => $nMin, 'id' => $mid0], 'fill_master_range_exp');
                            $filledRange++;
                        }
                    }
                    if ($res['type'] === 'rab') {
                        $r = $res['rab'];
                        $a['bid'] = (int)$r['budget_item_id'];
                        $need = round($r['qty_allocated'] + $a['qty'], 3);          /* RAB harus menampung seluruh alokasi task */
                        if ($need > $r['qty_plan'] + MP_EPS) {
                            mpExec($db, "UPDATE public.budget_items SET qty_plan = :q WHERE id = :id", ['q' => $need, 'id' => $a['bid']], 'topup_rab');
                            $topups++; $touched[$a['bid']] = true;
                        } elseif (abs($need - $r['qty_plan']) > MP_EPS && $need > 0 && mpItemBlock($db, $projectId, $a['bid']) === '') {
                            mpExec($db, "UPDATE public.budget_items SET qty_plan = :q WHERE id = :id", ['q' => $need, 'id' => $a['bid']], 'sync_rab_qty');
                            $touched[$a['bid']] = true;
                        }
                        continue;
                    }
                    $mid = null; $eid = null; $isExp = ($a['kind'] === 'expenses'); $cat = 'Material';
                    if (!$isExp) {
                        if ($res['type'] === 'master') {
                            $mid = (int)$res['master']['id'];
                            if ($a['unit'] === '') $a['unit'] = $res['master']['unit'];
                            if ((float)$res['master']['estimated_price'] > 0) list($a['pmin'], $a['pmax']) = mpNormPrice((float)$res['master']['estimated_price_min'] ?: (float)$res['master']['estimated_price'], (float)$res['master']['estimated_price']);   /* pakai rentang master */
                            $a['name'] = $res['master']['material_name'];
                        } else {                                                      /* material baru -> buat dulu di master */
                            if ($a['unit'] === '') $a['unit'] = 'unit';
                            $stMatIns->execute([':code' => mpNextMaterialCode($db), ':name' => $a['name'], ':unit' => mb_substr($a['unit'], 0, 30),
                                                ':cat' => $a['category'], ':pmax' => $a['pmax'], ':pmin' => $a['pmin']]);
                            $mid = (int)$stMatIns->fetchColumn();
                            if ($mid <= 0) throw new Exception('Gagal membuat material baru "' . $a['name'] . '".');
                            $newMaterials++;
                        }
                    } else {
                        if ($res['type'] === 'master') {                              /* biaya sudah ada di expense_master, belum di RAB */
                            $eid = (int)$res['master']['id']; $cat = mpExpCategory($res['master']['category']);
                            if ($a['unit'] === '') $a['unit'] = $res['master']['unit'];
                            if ((float)$res['master']['default_price'] > 0) list($a['pmin'], $a['pmax']) = mpNormPrice((float)$res['master']['default_price_min'] ?: (float)$res['master']['default_price'], (float)$res['master']['default_price']);   /* pakai rentang master */
                            $a['name'] = $res['master']['expense_name'];
                        } else {                                                      /* biaya baru -> buat dulu di expense_master */
                            if ($a['unit'] === '') $a['unit'] = 'ls';
                            $cat = mpExpCategory($a['cat']);
                            $stExpIns->execute([':code' => mpNextExpenseCode($db), ':name' => mb_substr($a['name'], 0, 150), ':cat' => $cat,
                                                ':unit' => mb_substr($a['unit'], 0, 30), ':price' => $a['pmax'], ':pmin' => $a['pmin']]);
                            $eid = (int)$stExpIns->fetchColumn();
                            if ($eid <= 0) throw new Exception('Gagal membuat biaya baru "' . $a['name'] . '" di master biaya.');
                            $newExpMaster++;
                        }
                    }
                    $notes = trim(($a['spec'] !== '' ? ($isExp ? 'Keterangan: ' : 'Spesifikasi: ') . $a['spec'] . '. ' : '') .
                                  ($isExp ? 'Biaya non-material dari analisis AI.' : 'Dibuat dari analisis AI.'));
                    $stRabIns->execute([
                        ':pid' => $projectId, ':cat' => $cat, ':mid' => $mid, ':eid' => $eid,
                        ':iname' => $a['name'], ':unit' => mb_substr($a['unit'], 0, 30), ':qty' => $a['qty'],
                        ':pplan' => round($a['pmax'] / $rate, 2),                    /* harga satuan RAB = MAX (mata uang anggaran) */
                        ':notes' => $notes
                    ]);
                    $a['bid'] = (int)$stRabIns->fetchColumn();
                    if ($a['bid'] <= 0) throw new Exception('Gagal memasukkan "' . $a['name'] . '" ke RAB proyek.');
                    $touched[$a['bid']] = true;
                    if ($isExp) $newRabExp++; else $newRabMat++;
                }
                unset($a);

                /* Plafon: total RAB (qty x harga RAB, mata uang anggaran) tidak boleh melebihi nilai kontrak; budget hanya diperingatkan */
                $rt = mpFetchOne($db, "SELECT COALESCE(SUM(qty_plan * unit_price_plan), 0) AS s FROM public.budget_items WHERE project_id = :p", ['p' => $projectId], 'rab_total_after');
                $rabAfter = (float)$rt['s'];
                $contract = (float)($proj['contract_value'] ?? 0); $budget = (float)($proj['budget'] ?? 0);
                if ($contract > 0 && $rabAfter > $contract + 0.01 && (!$editMode || $rabAfter > $ctx['total_plan'] + 0.01)) {   /* [EDIT-SAVED] mode edit: hanya ditolak bila edit MENAMBAH total RAB */
                    throw new Exception('Total RAB Rp ' . mpIdr($rabAfter * $rate) . ' melebihi nilai kontrak (plafon) Rp ' . mpIdr($contract * $rate) .
                                        '. Kurangi qty / harga / item lalu simpan lagi. Tidak ada data yang tersimpan.');
                }
                /* Proyek berjalan & total > budget = memakai cadangan: item yang ditambah ditandai addendum (sama seperti RAB) */
                $usesReserve = (($proj['status'] ?? '') !== 'Belum Mulai') && $budget > 0 && $rabAfter > $budget + 0.01;
                if ($usesReserve && $touched) {
                    $uid = (int)($_SESSION['user_id'] ?? 0);
                    $stAdd = $db->prepare("UPDATE public.budget_items SET is_addendum = true, addendum_reason = :r, addendum_by = :by, addendum_at = NOW() WHERE id = :id");
                    foreach (array_keys($touched) as $tid) {
                        $stAdd->execute([':r' => 'Analisis AI: memakai cadangan anggaran', ':by' => $uid > 0 ? $uid : null, ':id' => $tid]);
                    }
                }

                /* ---- Pass 3: task + alokasi (material & expense memakai task_materials -> budget_items) ---- */
                $stTask = $db->prepare("
                    INSERT INTO public.project_tasks (project_id, task_name, description, start_date, end_date, status)
                    VALUES (:pid, :tname, :tdesc, :tsd, :ted, 'Belum Mulai')
                    RETURNING id");
                $stMaterial = $db->prepare("
                    INSERT INTO public.task_materials (task_id, budget_item_id, qty_budget)
                    VALUES (:tid, :bid, :qty)");
                $taskCount = 0; $allocCount = 0; $taskNew = 0; $taskOver = 0; $allocRemoved = 0;
                $taskDeleted = 0; $itemDeleted = 0; $orphan = []; $newTaskIds = [];  /* [FIX-RAB-KOSONG] */                      /* [EDIT-SAVED] */
                $stTaskUpdEdit = $db->prepare("
                    UPDATE public.project_tasks SET task_name = :tname, description = :tdesc,
                           start_date = CAST(:tsd AS date), end_date = CAST(:ted AS date)
                     WHERE id = :id AND project_id = :pid");                             /* mode edit: nama / tanggal / deskripsi selalu ditimpa */
                $stAllocDelEdit = $db->prepare("DELETE FROM public.task_materials WHERE id = :id");
                /* [DEDUP] task lama yang hampir sama: nama/tanggal hanya ditimpa bila masih 'Belum Mulai' (task berjalan hanya diperbarui deskripsinya) */
                $stTaskUpd = $db->prepare("
                    UPDATE public.project_tasks SET
                        task_name   = CASE WHEN status = 'Belum Mulai' THEN :tname ELSE task_name END,
                        description = :tdesc,
                        start_date  = CASE WHEN status = 'Belum Mulai' THEN CAST(:tsd AS date) ELSE start_date END,
                        end_date    = CASE WHEN status = 'Belum Mulai' THEN CAST(:ted AS date) ELSE end_date END
                     WHERE id = :id AND project_id = :pid");
                $stAllocSel = $db->prepare("SELECT id, budget_item_id FROM public.task_materials WHERE task_id = :tid");
                $stAllocUpd = $db->prepare("UPDATE public.task_materials SET qty_budget = :qty WHERE id = :id");     /* id baris tetap -> FK spk_task_materials aman */
                $stAllocDel = $db->prepare("DELETE FROM public.task_materials tm WHERE tm.id = :id
                                               AND NOT EXISTS (SELECT 1 FROM public.spk_task_materials s WHERE s.task_material_id = tm.id)");   /* yang sudah dipakai SPK dipertahankan */
                foreach ($tasksClean as $tc) {
                    $existingAlloc = [];
                    if ($tc['match_id'] > 0) {                                        /* [DEDUP] TIMPA task lama */
                        $taskId = (int)$tc['match_id'];
                        ($editMode ? $stTaskUpdEdit : $stTaskUpd)->execute([':tname' => $tc['name'], ':tdesc' => $tc['desc'], ':tsd' => $tc['start'], ':ted' => $tc['end'], ':id' => $taskId, ':pid' => $projectId]);
                        $stAllocSel->execute([':tid' => $taskId]);
                        foreach ($stAllocSel->fetchAll(PDO::FETCH_ASSOC) as $ar) $existingAlloc[(int)$ar['budget_item_id']] = (int)$ar['id'];
                        $taskOver++;
                    } else {                                                          /* [DEDUP] belum ada -> SIMPAN BARU */
                        $stTask->execute([':pid' => $projectId, ':tname' => $tc['name'], ':tdesc' => $tc['desc'], ':tsd' => $tc['start'], ':ted' => $tc['end']]);
                        $taskId = (int)$stTask->fetchColumn();
                        if ($taskId <= 0) throw new Exception('Gagal mendapatkan ID Task baru.');
                        $taskNew++; $newTaskIds[$taskId] = true;
                    }
                    $perTaskMat = []; $perTaskExp = [];
                    foreach ($tc["lines"] as $ln) {
                        $it = $agg[$ln["key"]]; $bid = $it["bid"];
                        if ($it["kind"] === "expenses") {
                            $amt = round(($ln["qty"] * $it["pmax"]) / $rate, 2);
                            $perTaskExp[$bid] = round(($perTaskExp[$bid] ?? 0) + $amt, 2);
                        } else {
                            $perTaskMat[$bid] = round(($perTaskMat[$bid] ?? 0) + $ln["qty"], 3);
                        }
                    }
                    foreach ($perTaskMat as $bid => $qty) {
                        if (isset($existingAlloc[$bid])) {
                            $stAllocUpd->execute([":qty" => $qty, ":id" => $existingAlloc[$bid]]);
                            unset($existingAlloc[$bid]);
                        } else {
                            $stMaterial->execute([":tid" => $taskId, ":bid" => $bid, ":qty" => $qty]);
                        }
                        $allocCount++;
                    }
                    $exExp = [];
                    foreach (mpFetchAll($db, "SELECT id, budget_item_id FROM public.task_expenses WHERE task_id = :t", [":t" => $taskId], "sel_te") as $er) $exExp[(int)$er["budget_item_id"]] = (int)$er["id"];
                    foreach ($perTaskExp as $bid => $amt) {
                        if (isset($exExp[$bid])) {
                            mpExec($db, "UPDATE public.task_expenses SET amount_budget = :a, updated_at = NOW() WHERE id = :id", [":a" => $amt, ":id" => $exExp[$bid]], "upd_te");
                            unset($exExp[$bid]);
                        } else {
                            mpExec($db, "INSERT INTO public.task_expenses (task_id, budget_item_id, amount_budget, created_at, updated_at) VALUES (:t, :b, :a, NOW(), NOW())", [":t" => $taskId, ":b" => $bid, ":a" => $amt], "ins_te");
                        }
                        $allocCount++;
                    }
                    foreach ($exExp as $xbid => $teid) {
                        mpExec($db, "DELETE FROM public.task_expenses WHERE id = :id", [":id" => $teid], "del_te");
                        $orphan[(int)$xbid] = true;
                    }
                    foreach ($existingAlloc as $xbid => $aid) {
                        if ($editMode) {
                            if (!in_array($aid, $tc['loaded_alloc'], true)) continue;
                            $why = mpAllocLock($db, $aid, $taskId, (int)$xbid);
                            if ($why !== '') throw new Exception('"' . mpItemName($db, (int)$xbid) . '" tidak dapat dihapus dari Task "' . $tc['name'] . '": ' . $why . '. Tidak ada data yang tersimpan.');
                            $stAllocDelEdit->execute([':id' => $aid]);
                            $allocRemoved++; $orphan[(int)$xbid] = true;
                        } else {
                            $stAllocDel->execute([':id' => $aid]);
                            if ($stAllocDel->rowCount() > 0) { $allocRemoved += $stAllocDel->rowCount(); $orphan[(int)$xbid] = true; }
                        }
                    }
                    $taskCount++;
                }
                $keepIds = []; $keepIds = $newTaskIds;
                foreach ($tasksClean as $tc) { if ($tc['match_id'] > 0) $keepIds[(int)$tc['match_id']] = true; }
                $candidateDelIds = $editMode ? $loadedIds : mpTaskReplaceInfo($db, $projectId)['replaceable_ids'];
                foreach ($candidateDelIds as $lid) {
                    if (isset($keepIds[$lid])) continue;
                    $tr = mpFetchOne($db, "SELECT id, task_name FROM public.project_tasks WHERE id = :id AND project_id = :p", ['id' => $lid, 'p' => $projectId], 'del_task_chk');
                    if (!is_array($tr)) continue;
                    $why = mpTaskBlock($db, $lid);
                    $als = mpFetchAll($db, "SELECT id, budget_item_id FROM public.task_materials WHERE task_id = :t", ['t' => $lid], 'del_task_allocs');
                    $exAls = mpFetchAll($db, "SELECT id, budget_item_id FROM public.task_expenses WHERE task_id = :t", ['t' => $lid], 'del_task_exp_allocs');
                    if ($why === '') {
                        foreach ($als as $al) {
                            $why = mpAllocLock($db, (int)$al['id'], $lid, (int)$al['budget_item_id']);
                            if ($why !== '') { $why = '"' . mpItemName($db, (int)$al['budget_item_id']) . '" ' . $why; break; }
                        }
                    }
                    if ($why !== '') {
                        if ($editMode) throw new Exception('Task "' . $tr['task_name'] . '" tidak dapat dihapus: ' . $why . '. Tidak ada data yang tersimpan.');
                        continue;
                    }
                    foreach ($als as $al) $orphan[(int)$al['budget_item_id']] = true;
                    foreach ($exAls as $eal) $orphan[(int)$eal['budget_item_id']] = true;
                    mpExec($db, "DELETE FROM public.task_materials WHERE task_id = :t", ['t' => $lid], 'del_alloc_rows');
                    mpExec($db, "DELETE FROM public.task_expenses WHERE task_id = :t", ['t' => $lid], 'del_exp_alloc_rows');
                    mpExec($db, "UPDATE public.project_invoices SET task_id = NULL WHERE task_id = :t", ['t' => $lid], 'del_inv_unlink');
                    mpExec($db, "DELETE FROM public.project_tasks WHERE id = :id AND project_id = :p", ['id' => $lid, 'p' => $projectId], 'del_task_row');
                    $taskDeleted++;
                }
                $allOrphans = array_keys($orphan);
                foreach (mpFetchAll($db, "SELECT id FROM public.budget_items WHERE project_id = :p", ['p' => $projectId], 'all_bi_chk') as $biRow) {
                    $allOrphans[] = (int)$biRow['id'];
                }
                $allOrphans = array_values(array_unique($allOrphans));
                foreach ($allOrphans as $obid) {
                    $usedM = mpCount($db, "SELECT COUNT(*) AS n FROM public.task_materials WHERE budget_item_id = :b", ['b' => $obid], 'orphan_left_m');
                    $usedE = mpCount($db, "SELECT COUNT(*) AS n FROM public.task_expenses WHERE budget_item_id = :b", ['b' => $obid], 'orphan_left_e');
                    if ($usedM + $usedE > 0) continue;
                    $bi = mpFetchOne($db, "SELECT item_name FROM public.budget_items WHERE id = :b AND project_id = :p", ['b' => $obid, 'p' => $projectId], 'orphan_item');
                    if (!is_array($bi)) continue;
                    $why = mpItemBlock($db, $projectId, $obid);
                    if ($why !== '') {
                        if ($editMode && isset($orphan[$obid])) throw new Exception('Item "' . $bi['item_name'] . '" tidak dapat dihapus dari RAB: ' . $why . '. Tidak ada data yang tersimpan.');
                        continue;
                    }
                    mpExec($db, "DELETE FROM public.budget_items WHERE id = :b AND project_id = :p", ['b' => $obid, 'p' => $projectId], 'orphan_del');
                    $itemDeleted++;
                }
                $db->commit();

                $warn = ($budget > 0 && $rabAfter > $budget + 0.01)
                    ? ' PERHATIAN: total RAB Rp ' . mpIdr($rabAfter * $rate) . ' LEBIH BESAR dari budget proyek Rp ' . mpIdr($budget * $rate) .
                      ($usesReserve ? ' (memakai cadangan; item ditandai addendum).' : ' (proyek Belum Mulai: RAB tidak bisa disimpan ulang sampai total <= budget).') : '';

                $invResult = null; $invError = '';
                if ($access >= 3) {
                    try {
                        $invoicePlan = mpBuildInvoicePlan($db, $projectId, true);
                        $invoiceApplied = mpApplyInvoicePlan($db, $invoicePlan);
                        $invResult = ['made' => $invoiceApplied['made'], 'synced' => $invoiceApplied['synced']];
                    } catch (Throwable $ie) {
                        error_log('[m.proyekCRD][auto_invoice_after_ai_plan] ' . $ie->getMessage());
                        $invError = $ie->getMessage();
                    }
                }
                mpJson([
                    'success' => true,
                    'message' => "{$taskCount} Task dan {$allocCount} alokasi (material + biaya) disimpan. Master baru: {$newMaterials} material, {$newExpMaster} biaya; item RAB baru: {$newRabMat} material, {$newRabExp} biaya; RAB ditambah qty: {$topups}. " . " Task: {$taskNew} baru, {$taskOver} ditimpa (nama hampir sama dengan task lama)." . ($allocRemoved > 0 ? " {$allocRemoved} alokasi lama yang tidak ada di hasil baru dilepas." : '') . (($taskDeleted > 0 || $itemDeleted > 0) ? " Dihapus: {$taskDeleted} task, {$itemDeleted} item RAB yang tidak lagi dipakai." : '') . ($filledRange > 0 ? " Rentang harga master diisi untuk {$filledRange} item." : '') .
                                 ($persistBC ? " Budget (" . mpIdr((float)$proj['budget']) . ") dan nilai kontrak (" . mpIdr((float)$proj['contract_value']) . ") dari form ikut disimpan ke proyek." : '') . $warn,
                    'project_budget_saved' => (bool)$persistBC, 'task_count' => $taskCount, 'allocation_count' => $allocCount, 'task_new' => $taskNew, 'task_overwritten' => $taskOver, 'task_deleted' => $taskDeleted, 'rab_item_deleted' => $itemDeleted,
                    'new_material_count' => $newMaterials, 'new_expense_master_count' => $newExpMaster, 'new_rab_count' => $newRabMat + $newRabExp,
                    'invoice' => $invResult, 'invoice_error' => $invError
                ]);
            } catch (Throwable $ex) {
                if ($db->inTransaction()) $db->rollBack();
                throw $ex;
            }
            break;

        case 'create':
        case 'update':
            if ($task === 'create' && $access < 2) {
                mpJson(['success' => false, 'message' => 'Anda tidak memiliki hak akses untuk menambah proyek.']);
            }
            if ($task === 'update' && $access < 3) {
                mpJson(['success' => false, 'message' => 'Anda tidak memiliki hak akses untuk mengubah proyek.']);
            }

            $id             = (int)($_REQUEST['id'] ?? 0);
            $name           = trim($_REQUEST['name'] ?? '');
            $client_id      = ($_REQUEST['client_id'] ?? '') !== '' ? (int)$_REQUEST['client_id'] : null;
            $pic_id         = ($_REQUEST['pic_id'] ?? '') !== '' ? (int)$_REQUEST['pic_id'] : null;
            $location_id    = ($_REQUEST['location_id'] ?? '') !== '' ? (int)$_REQUEST['location_id'] : null;
            $start_date     = ($_REQUEST['start_date'] ?? '') ?: null;
            $end_date       = ($_REQUEST['end_date'] ?? '') ?: null;
            $status         = $_REQUEST['status'] ?? 'Berjalan';
            $notes          = $_REQUEST['notes'] ?? '';
            $project_scope  = $_REQUEST['project_scope'] ?? '';

            /* [PPN][NEW] pengaturan penagihan: tarif PPN, nilai kontrak termasuk PPN, retensi, DP minimum. */
            /* Tidak dikirim (UI lama) -> null: saat update nilai lama dipertahankan, saat tambah memakai default kolom. */
            $numOrNull = function ($k) { return (isset($_REQUEST[$k]) && $_REQUEST[$k] !== '') ? (float)str_replace(',', '', $_REQUEST[$k]) : null; };
            $ppn_rate      = $numOrNull('ppn_rate');
            $retention_pct = $numOrNull('retention_pct');
            $dp_min_pct    = $numOrNull('dp_min_pct');
            $ppn_inclusive = isset($_REQUEST['ppn_inclusive']) && $_REQUEST['ppn_inclusive'] !== ''
                             ? (in_array((string)$_REQUEST['ppn_inclusive'], ['1', 'true', 't'], true) ? 't' : 'f') : null;   /* boolean PDO pgsql: 't' / 'f' */
            foreach (['Tarif PPN' => $ppn_rate, 'Retensi' => $retention_pct, 'DP Minimum' => $dp_min_pct] as $lbl => $v) {
                if ($v !== null && ($v < 0 || $v > 100)) throw new Exception("{$lbl} harus antara 0 - 100%.");
            }

            $budget_raw     = $_REQUEST['budget'] ?? '';
            $cv_raw         = $_REQUEST['contract_value'] ?? '';
            
            $budget         = ($budget_raw !== '') ? (float)str_replace(',', '', $budget_raw) : null;
            $contract_value = ($cv_raw !== '') ? (float)str_replace(',', '', $cv_raw) : null;
            $progress       = (isset($_REQUEST['progress']) && $_REQUEST['progress'] !== '') ? (int)$_REQUEST['progress'] : null;

            if ($name === '') throw new Exception('Nama Proyek wajib diisi.');
            if (!in_array($status, ['Belum Mulai', 'Berjalan', 'Tertunda', 'Selesai'], true)) {
                throw new Exception('Status proyek tidak valid.');
            }
            if ($progress !== null && ($progress < 0 || $progress > 100)) throw new Exception('Progress harus antara 0-100.');
            /* [F-1.1 2026-11-16] Progress hanya boleh BERUBAH oleh admin (FormAccess >= 4); non-admin harus */
            /* lewat modul Project Progress (klaim -> verifikasi). Nilai yang TIDAK berubah tetap boleh dikirim */
            /* (UI lama mengirim ulang nilai yang sama); yang ditolak hanyalah nilai yang menyimpang dari DB. */
            if ($progress !== null && $access < 4 && $task === 'update' && $id > 0) {
                $curProg = mpFetchOne($db, "SELECT COALESCE(progress, 0) AS progress FROM projects WHERE id = :id",
                    ['id' => $id], 'cek progress proyek');
                if ($curProg !== null && (int)$curProg['progress'] !== $progress) {
                    throw new Exception('Set progress manual hanya untuk admin (akses 4). Gunakan modul Project Progress untuk klaim & verifikasi progress.');
                }
            }
            if ($progress !== null && $progress > 0 && $task === 'create' && $access < 4) {
                /* Proyek baru non-admin selalu mulai dari 0%; progress diisi lewat klaim terverifikasi. */
                $progress = 0;
            }
            if ($end_date && $start_date && $end_date < $start_date) {
                throw new Exception('Tanggal Selesai tidak boleh sebelum Tanggal Mulai.');
            }

            if ($task === 'create') {
                $newId = (int)mpFetchOne($db,
                    "INSERT INTO projects
                        (name, client_id, pic_id, location_id, start_date, end_date, budget, contract_value, progress, status, notes, project_scope,
                         ppn_rate, ppn_inclusive, retention_pct, dp_min_pct, created_at, updated_at)
                     VALUES (:name, :cid, :pid, :lid, :sd, :ed, :budget, :cv, :progress, :status, :notes, :scope,
                         COALESCE(CAST(:ppn AS numeric), 0), COALESCE(CAST(:ppninc AS boolean), false), COALESCE(CAST(:ret AS numeric), 0), COALESCE(CAST(:dpmin AS numeric), 30), NOW(), NOW())
                     RETURNING id",
                    ['name' => $name, 'cid' => $client_id, 'pid' => $pic_id, 'lid' => $location_id,
                     'sd' => $start_date, 'ed' => $end_date,
                     'budget' => $budget ?? 0, 'cv' => $contract_value ?? 0,
                     'progress' => $progress ?? 0, 'status' => $status, 'notes' => $notes, 'scope' => $project_scope,
                     'ppn' => $ppn_rate, 'ppninc' => $ppn_inclusive, 'ret' => $retention_pct, 'dpmin' => $dp_min_pct],
                    'insert projects')['id'];
                mpJson(['success' => true, 'id' => $newId, 'message' => "Proyek '{$name}' berhasil ditambahkan."]);
            } else {
                if (!$id) throw new Exception('ID proyek tidak valid.');
                mpExec($db,
                    "UPDATE projects SET
                        name = :name, client_id = :cid, pic_id = :pid, location_id = :lid,
                        start_date = :sd, end_date = :ed,
                        budget = COALESCE(CAST(:budget AS numeric), budget),
                        contract_value = COALESCE(CAST(:cv AS numeric), contract_value),
                        progress = COALESCE(CAST(:progress AS smallint), progress),
                        status = :status, notes = :notes, project_scope = :scope,
                        ppn_rate = COALESCE(CAST(:ppn AS numeric), ppn_rate),
                        ppn_inclusive = COALESCE(CAST(:ppninc AS boolean), ppn_inclusive),
                        retention_pct = COALESCE(CAST(:ret AS numeric), retention_pct),
                        dp_min_pct = COALESCE(CAST(:dpmin AS numeric), dp_min_pct),
                        updated_at = NOW()
                     WHERE id = :id",
                    ['name' => $name, 'cid' => $client_id, 'pid' => $pic_id, 'lid' => $location_id,
                     'sd' => $start_date, 'ed' => $end_date,
                     'budget' => $budget, 'cv' => $contract_value, 'progress' => $progress,
                     'status' => $status, 'notes' => $notes, 'scope' => $project_scope, 'id' => $id,
                     'ppn' => $ppn_rate, 'ppninc' => $ppn_inclusive, 'ret' => $retention_pct, 'dpmin' => $dp_min_pct],
                    'update projects');
                mpJson(['success' => true, 'message' => "Proyek '{$name}' berhasil diperbarui."]);
            }
            break;

        case 'delete':
            if ($access < 4) {
                mpJson(['success' => false, 'message' => 'Anda tidak memiliki hak akses untuk menghapus proyek.']);
            }
            $id = (int)($_REQUEST['id'] ?? 0);
            if (!$id) throw new Exception('ID proyek tidak valid.');

            $refs = mpFetchOne($db,
                "SELECT
                    (SELECT COUNT(*) FROM purchase_orders WHERE project_id = :id1) AS po_count,
                    (SELECT COUNT(*) FROM project_invoices WHERE project_id = :id2) AS termin_count,
                    (SELECT COUNT(*) FROM material_out_header WHERE project_id = :id3) AS mout_count",
                ['id1' => $id, 'id2' => $id, 'id3' => $id], 'cek referensi proyek');
            $refCount = (int)$refs['po_count'] + (int)$refs['termin_count'] + (int)$refs['mout_count'];
            if ($refCount > 0) {
                throw new Exception("Proyek ini tidak bisa dihapus karena sudah punya transaksi terkait.");
            }

            mpExec($db, "DELETE FROM projects WHERE id = :id", ['id' => $id], 'delete projects');
            mpJson(['success' => true, 'message' => 'Proyek berhasil dihapus.']);
            break;

        case 'list_attachments':
            $pid = (int)($_REQUEST['project_id'] ?? 0);
            mpJson(['success' => true, 'data' => $pid > 0 ? mpFetchAll($db, "SELECT * FROM public.project_attachments WHERE project_id = :p ORDER BY id DESC", ['p' => $pid], 'list_att') : []]);
            break;
        case 'upload_attachment':
            if ($access < 2) mpJson(['success' => false, 'message' => 'Akses ditolak.']);
            $pid = (int)($_POST['project_id'] ?? 0);
            if ($pid <= 0 || empty($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) throw new Exception('Proyek atau file tidak valid.');
            $fl = $_FILES['file']; $ext = strtolower(pathinfo($fl['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg','jpeg','png','webp','pdf','dwg','dxf','xlsx','xls','csv','ifc','glb','gltf','obj'], true)) throw new Exception('Format file tidak didukung.');
            $dir = dirname(__DIR__) . '/uploads/project_refs'; if (!is_dir($dir)) @mkdir($dir, 0755, true);
            $sname = 'prj_' . $pid . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
            if (!move_uploaded_file($fl['tmp_name'], $dir . '/' . $sname)) throw new Exception('Gagal menyimpan file.');
            mpExec($db, "INSERT INTO public.project_attachments (project_id, doc_category, file_name, stored_name, file_ext, file_size, remark, uploaded_by) VALUES (:p, :c, :fn, :sn, :ex, :sz, :rm, :u)",
                ['p' => $pid, 'c' => strtoupper(trim((string)($_POST['doc_category'] ?? 'REFERENSI'))), 'fn' => $fl['name'], 'sn' => $sname, 'ex' => $ext, 'sz' => $fl['size'], 'rm' => trim((string)($_POST['remark'] ?? '')), 'u' => $_SESSION['user_id']], 'ins_att');
            mpJson(['success' => true, 'message' => 'File referensi berhasil diunggah.']);
            break;
        case 'delete_attachment':
            if ($access < 3) mpJson(['success' => false, 'message' => 'Akses ditolak.']);
            $aid = (int)($_POST['id'] ?? 0);
            $row = mpFetchOne($db, "SELECT stored_name FROM public.project_attachments WHERE id = :id", ['id' => $aid], 'sel_att');
            if ($row) { @unlink(dirname(__DIR__) . '/uploads/project_refs/' . basename($row['stored_name'])); mpExec($db, "DELETE FROM public.project_attachments WHERE id = :id", ['id' => $aid], 'del_att'); }
            mpJson(['success' => true, 'message' => 'Lampiran dihapus.']);
            break;
        case 'import_boq_csv':
            if ($access < 2) mpJson(['success' => false, 'message' => 'Akses ditolak.']);
            $pid = (int)($_POST['project_id'] ?? 0);
            if ($pid <= 0 || empty($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) throw new Exception('Pilih file CSV BOQ/RAB terlebih dahulu.');
            $fh = fopen($_FILES['file']['tmp_name'], 'r'); $ins = 0;
            while (($cols = fgetcsv($fh, 2000, ",")) !== false) {
                if (count($cols) < 4) continue;
                $nm = trim((string)$cols[0]); $un = trim((string)$cols[1]) ?: 'unit'; $qty = (float)str_replace([',',' '], '', $cols[2]); $pr = (float)str_replace([',',' '], '', $cols[3]);
                if ($nm === '' || stripos($nm, 'nama') === 0 || $qty <= 0) continue;
                mpExec($db, "INSERT INTO public.budget_items (project_id, category, item_name, unit, qty_plan, unit_price_plan, tolerance_pct, notes) VALUES (:p, 'Material', :nm, :un, :qt, :pr, 0, 'Impor BOQ CSV')", ['p' => $pid, 'nm' => $nm, 'un' => $un, 'qt' => $qty, 'pr' => $pr], 'imp_boq');
                $ins++;
            }
            fclose($fh); mpJson(['success' => true, 'message' => "{$ins} item BOQ berhasil diimpor ke RAB proyek."]);
            break;
        default:
            mpJson(['success' => false, 'message' => 'Task tidak dikenali.']);
            break;
    }
} catch (Throwable $e) {
    error_log('[m.proyekCRD] ' . $e->getMessage());
    mpJson(['success' => false, 'message' => $e->getMessage() !== '' ? $e->getMessage() : 'Terjadi kesalahan pada server.']);
}