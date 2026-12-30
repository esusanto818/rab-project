<?php
require_once __DIR__ . '/../php-func/user.valid.php';
require_once __DIR__ . '/../php-func/function.all.php';
require_once __DIR__ . '/../php-class/crudClass.php';
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json');
$db = new crud();

function pcJson($ok, $data = [], $msg = '', $extra = []) {
    $res = array_merge(['success' => $ok, 'message' => $msg], $extra);
    if ($ok) {
        if (is_array($data) && isset($data['data'])) {
            $res['data'] = $data['data'];
            if (isset($data['totalCount'])) $res['totalCount'] = $data['totalCount'];
        } else { $res['data'] = $data; }
    }
    echo json_encode($res, JSON_INVALID_UTF8_SUBSTITUTE); exit;
}
if (empty($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) { http_response_code(401); pcJson(false, [], 'Sesi berakhir.'); }
$userId = (int)$_SESSION['user_id'];
$task = $_REQUEST['task'] ?? '';

try {
    function pcPostJournalIfNeeded($db, int $id, string $voucherNo, string $trxDate, float $amount, string $paidTo, int $projectId) {
    if ($amount <= 0) return null;
    $chk = $db->prepare("SELECT id, ref_no FROM public.journal_entries WHERE reference_type = 'project_petty_cash' AND reference_id = :id LIMIT 1");
    $chk->execute([':id' => $id]);
    $ex = $chk->fetch(PDO::FETCH_ASSOC);
    if ($ex) return $ex['ref_no'];

    $stP = $db->prepare("SELECT name FROM public.projects WHERE id = :p");
    $stP->execute([':p' => $projectId]);
    $pName = (string)($stP->fetchColumn() ?: ('Proyek #' . $projectId));

    // [FIX-SALDO] tolak bila saldo akun kas/bank sumber tidak cukup (akun dikunci sampai commit)
    $stA = $db->prepare("SELECT c.id, c.account_code, c.account_name FROM public.fiscal_config f
                           JOIN public.chart_of_accounts c ON c.id = f.credit_account_id
                          WHERE f.rule_code = 'PETTY_CASH_PROJECT' AND f.is_active = true
                            AND c.account_type::text IN ('cash','bank')
                            FOR UPDATE OF c");
    $stA->execute();
    if ($acc = $stA->fetch(PDO::FETCH_ASSOC)) {
        $stB = $db->prepare("SELECT COALESCE(SUM(l.debit - l.credit),0) FROM public.journal_lines l
                               JOIN public.journal_entries j ON j.id = l.journal_id
                              WHERE l.account_id = :a AND j.status::text IN ('posted','reversed')");
        $stB->execute([':a' => $acc['id']]);
        $saldo = (float)$stB->fetchColumn();
        if (round($saldo - $amount, 2) < 0) {
            throw new Exception("Saldo {$acc['account_code']} {$acc['account_name']} tidak cukup. Saldo: Rp "
                . number_format($saldo, 0, ',', '.') . ", dibutuhkan: Rp " . number_format($amount, 0, ',', '.') . ". Isi kas dulu.");
        }
    }

    $res = AutoPostJournal($db, [
        'rule_code'      => 'PETTY_CASH_PROJECT',
        'reference_type' => 'project_petty_cash',
        'reference_id'   => $id,
        'journal_date'   => $trxDate,
        'amount'         => $amount,
        'description'    => "Petty Cash {$voucherNo} - {$pName} ({$paidTo})"
    ]);
    if (empty($res['success'])) {
        throw new Exception('Auto-posting jurnal gagal: ' . ($res['message'] ?? 'Unknown error'));
    }
    $stRef = $db->prepare("SELECT ref_no FROM public.journal_entries WHERE id = :jid");
    $stRef->execute([':jid' => (int)$res['journal_id']]);
    return (string)$stRef->fetchColumn();
}

    // [FIX-AKSES] level mengikuti modul lain: 2 tambah, 3 ubah/setujui, 4 batalkan
    $need = 0;
    if ($task === 'save') $need = ((int)($_POST['approve_now'] ?? 0) === 1 || (int)($_POST['id'] ?? 0) > 0) ? 3 : 2;
    if ($task === 'approve') $need = 3;
    if ($task === 'cancel') $need = 4;
    if ((int)($_SESSION['FormAccess'] ?? 0) < $need) pcJson(false, [], 'Anda tidak memiliki hak akses untuk aksi ini.');

switch ($task) {
        case 'read':
            $start = (int)($_REQUEST['start'] ?? 0); $limit = (int)($_REQUEST['limit'] ?? 100);
            $q = trim($_REQUEST['query'] ?? ''); $pid = (int)($_REQUEST['project_id'] ?? 0);
            $where = []; $params = [];
            if ($pid > 0) { $where[] = "pc.project_id = :pid"; $params[':pid'] = $pid; }
            if ($q !== '') { $where[] = "(pc.voucher_no ILIKE :q OR pc.paid_to ILIKE :q OR p.name ILIKE :q)"; $params[':q'] = "%{$q}%"; }
            $wSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
            $cnt = $db->prepare("SELECT COUNT(*) FROM public.project_petty_cash pc JOIN public.projects p ON p.id = pc.project_id {$wSql}");
            $cnt->execute($params); $total = (int)$cnt->fetchColumn();
            $st = $db->prepare("SELECT pc.id, pc.voucher_no, pc.trx_date, pc.project_id, p.name AS project_name, pc.task_id, pt.task_name, pc.paid_to, pc.payment_method, COALESCE(pc.total_amount,0) AS total_amount, pc.notes, pc.status FROM public.project_petty_cash pc JOIN public.projects p ON p.id = pc.project_id LEFT JOIN public.project_tasks pt ON pt.id = pc.task_id {$wSql} ORDER BY pc.id DESC LIMIT :limit OFFSET :start");
            foreach ($params as $k => $v) $st->bindValue($k, $v);
            $st->bindValue(':limit', $limit, PDO::PARAM_INT); $st->bindValue(':start', $start, PDO::PARAM_INT);
            $st->execute(); $rows = $st->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as &$r) { $r['id'] = (int)$r['id']; $r['project_id'] = (int)$r['project_id']; $r['task_id'] = $r['task_id'] ? (int)$r['task_id'] : null; $r['total_amount'] = (float)$r['total_amount']; }
            pcJson(true, ['data' => $rows, 'totalCount' => $total]);
            break;

        case 'list_projects':
            $rows = $db->query("SELECT id, name, status FROM public.projects ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as &$r) $r['id'] = (int)$r['id'];
            pcJson(true, $rows);
            break;

        case 'list_project_tasks':
            $pid = (int)($_REQUEST['project_id'] ?? 0);
            if ($pid <= 0) pcJson(true, []);
            $st = $db->prepare("SELECT id, task_name FROM public.project_tasks WHERE project_id = :p ORDER BY id ASC");
            $st->execute([':p' => $pid]); $rows = $st->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as &$r) $r['id'] = (int)$r['id'];
            pcJson(true, $rows);
            break;

        case 'list_rab_expenses':
            $pid = (int)($_REQUEST['project_id'] ?? 0);
            $tid = (int)($_REQUEST['task_id'] ?? 0);
            if ($pid <= 0 || $tid <= 0) pcJson(true, []);
            $st = $db->prepare("
                SELECT bi.id, bi.category, bi.item_name, COALESCE(bi.unit,'Unit') AS unit,
                       COALESCE(bi.unit_price_plan,0) AS unit_price_plan,
                       COALESCE(te.amount_budget,0) AS budget_amount,
                       COALESCE((SELECT SUM(i.subtotal) FROM public.project_petty_cash_items i
                                 JOIN public.project_petty_cash h ON h.id = i.petty_cash_id
                                 WHERE i.budget_item_id = bi.id AND h.task_id = :t AND h.status = 'Approved'),0) AS used_amount
                FROM public.task_expenses te
                JOIN public.budget_items bi ON bi.id = te.budget_item_id
                WHERE te.task_id = :t AND bi.project_id = :p AND bi.category <> 'Material'
                ORDER BY bi.category, bi.item_name
            ");
            $st->execute([':p' => $pid, ':t' => $tid]); $rows = $st->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as &$r) {
                $r['id'] = (int)$r['id']; $r['unit_price_plan'] = (float)$r['unit_price_plan'];
                $r['remaining_amount'] = (float)$r['budget_amount'] - (float)$r['used_amount'];
                $r['label'] = '[' . $r['category'] . '] ' . $r['item_name'] . ' (Sisa Task: Rp ' . number_format($r['remaining_amount'], 0, ',', '.') . ')';
            }
            pcJson(true, $rows);
            break;

        case 'load_items':
            $id = (int)($_REQUEST['id'] ?? 0);
            if ($id <= 0) pcJson(true, []);
            $st = $db->prepare("SELECT i.id, i.budget_item_id, bi.category, bi.item_name, bi.unit, i.description, i.qty, i.unit_price, i.subtotal FROM public.project_petty_cash_items i JOIN public.budget_items bi ON bi.id = i.budget_item_id WHERE i.petty_cash_id = :id ORDER BY i.id ASC");
            $st->execute([':id' => $id]); $rows = $st->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as &$r) { $r['id'] = (int)$r['id']; $r['budget_item_id'] = (int)$r['budget_item_id']; $r['qty'] = (float)$r['qty']; $r['unit_price'] = (float)$r['unit_price']; $r['subtotal'] = (float)$r['subtotal']; }
            pcJson(true, $rows);
            break;

        case 'save':
            $id = (int)($_POST['id'] ?? 0); $projectId = (int)($_POST['project_id'] ?? 0);
            $taskId = (int)($_POST['task_id'] ?? 0); $trxDate = trim($_POST['trx_date'] ?? ''); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $trxDate)) $trxDate = date('Y-m-d');
            $paidTo = trim($_POST['paid_to'] ?? ''); $payMethod = trim($_POST['payment_method'] ?? 'Tunai');
            $notes = trim($_POST['notes'] ?? ''); $approveNow = ((int)($_POST['approve_now'] ?? 0) === 1);
            $items = json_decode($_POST['items'] ?? '[]', true);
            if ($projectId <= 0 || $taskId <= 0 || $paidTo === '' || !is_array($items) || !$items) pcJson(false, [], 'Lengkapi Proyek, Task WBS, Penerima, dan minimal 1 rincian biaya.');
            $stAllowed = $db->prepare("SELECT budget_item_id FROM public.task_expenses WHERE task_id = :t");
            $stAllowed->execute([':t' => $taskId]);
            $allowedBids = array_map('intval', $stAllowed->fetchAll(PDO::FETCH_COLUMN));

            $db->beginTransaction();
            try {
                if (function_exists('ensure_period_open')) {
                    $chk = ensure_period_open($db, $trxDate);
                    if (is_array($chk) && empty($chk['success'])) throw new Exception('Periode tutup buku: ' . ($chk['message'] ?? ''));
                }
                $totalAmount = 0.0; $clean = [];
                foreach ($items as $it) {
                    $bid = (int)($it['budget_item_id'] ?? 0); $qty = (float)($it['qty'] ?? 0); $pr = (float)($it['unit_price'] ?? 0);
                    if ($bid <= 0 || $qty <= 0 || $pr < 0) continue;
                    if (!in_array($bid, $allowedBids, true)) throw new Exception('Pos biaya RAB yang dipilih tidak berada di dalam lingkup Task WBS terpilih.');
                    $sub = round($qty * $pr, 2); $totalAmount += $sub;
                    $clean[] = ['bid' => $bid, 'desc' => trim((string)($it['description'] ?? '')), 'qty' => $qty, 'pr' => $pr, 'sub' => $sub];
                }
                if (!$clean) throw new Exception('Rincian biaya tidak valid.');
                $status = $approveNow ? 'Approved' : 'Draft';
                if ($id > 0) {
                    $stOld = $db->prepare("SELECT status, voucher_no FROM public.project_petty_cash WHERE id = :id FOR UPDATE");
                    $stOld->execute([':id' => $id]); $old = $stOld->fetch(PDO::FETCH_ASSOC);
                    if (!$old || $old['status'] !== 'Draft') throw new Exception('Hanya transaksi Draft yang dapat diubah.');
                    $voucherNo = $old['voucher_no'];
                    $db->prepare("UPDATE public.project_petty_cash SET trx_date=:d, project_id=:p, task_id=:t, paid_to=:pt, payment_method=:pm, total_amount=:tot, notes=:n, status=:st, approved_by=:ub, approved_at=:uat WHERE id=:id")
                       ->execute([':d'=>$trxDate, ':p'=>$projectId, ':t'=>$taskId?:null, ':pt'=>$paidTo, ':pm'=>$payMethod, ':tot'=>$totalAmount, ':n'=>$notes, ':st'=>$status, ':ub'=>$approveNow?$userId:null, ':uat'=>$approveNow?date('Y-m-d H:i:s'):null, ':id'=>$id]);
                    $db->prepare("DELETE FROM public.project_petty_cash_items WHERE petty_cash_id = :id")->execute([':id' => $id]);
                } else {
                    $prefix = 'PC-' . date('Ym', strtotime($trxDate)) . '-';
                    $stSeq = $db->prepare("SELECT COUNT(*) FROM public.project_petty_cash WHERE voucher_no LIKE :pf");
                    $stSeq->execute([':pf' => $prefix . '%']);
                    $voucherNo = $prefix . str_pad((string)((int)$stSeq->fetchColumn() + 1), 4, '0', STR_PAD_LEFT);
                    $stIns = $db->prepare("INSERT INTO public.project_petty_cash (voucher_no, trx_date, project_id, task_id, paid_to, payment_method, total_amount, notes, status, created_by, approved_by, approved_at) VALUES (:vn,:d,:p,:t,:pt,:pm,:tot,:n,:st,:cb,:ab,:uat) RETURNING id");
                    $stIns->execute([':vn'=>$voucherNo, ':d'=>$trxDate, ':p'=>$projectId, ':t'=>$taskId?:null, ':pt'=>$paidTo, ':pm'=>$payMethod, ':tot'=>$totalAmount, ':n'=>$notes, ':st'=>$status, ':cb'=>$userId, ':ab'=>$approveNow?$userId:null, ':uat'=>$approveNow?date('Y-m-d H:i:s'):null]);
                    $id = (int)$stIns->fetchColumn();
                }
                $stI = $db->prepare("INSERT INTO public.project_petty_cash_items (petty_cash_id, budget_item_id, description, qty, unit_price, subtotal) VALUES (:pid,:bid,:desc,:qty,:pr,:sub)");
                foreach ($clean as $c) $stI->execute([':pid'=>$id, ':bid'=>$c['bid'], ':desc'=>$c['desc'], ':qty'=>$c['qty'], ':pr'=>$c['pr'], ':sub'=>$c['sub']]);
                $jvNo = null;
                if ($approveNow) {
                    $jvNo = pcPostJournalIfNeeded($db, $id, $voucherNo, $trxDate, $totalAmount, $paidTo, $projectId);
                }
                $db->commit();
                $msg = "Petty Cash {$voucherNo} tersimpan ({$status})" . ($jvNo ? " & Jurnal {$jvNo} ter-posting." : ".");
                pcJson(true, ['id' => $id, 'voucher_no' => $voucherNo, 'journal_ref' => $jvNo], $msg);
            } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); pcJson(false, [], $e->getMessage()); }
            break;

        case 'approve':
            $id = (int)($_POST['id'] ?? 0);
            $db->beginTransaction();
            try {
                $st = $db->prepare("SELECT id, voucher_no, trx_date, project_id, paid_to, total_amount, status FROM public.project_petty_cash WHERE id = :id FOR UPDATE");
                $st->execute([':id' => $id]);
                $row = $st->fetch(PDO::FETCH_ASSOC);
                if (!$row || $row['status'] !== 'Draft') throw new Exception('Hanya transaksi berstatus Draft yang dapat disetujui.');
                $db->prepare("UPDATE public.project_petty_cash SET status='Approved', approved_by=:u, approved_at=NOW() WHERE id=:id")
                   ->execute([':u' => $userId, ':id' => $id]);
                $jvNo = pcPostJournalIfNeeded($db, $id, $row['voucher_no'], $row['trx_date'], (float)$row['total_amount'], $row['paid_to'], (int)$row['project_id']);
                $db->commit();
                pcJson(true, ['journal_ref' => $jvNo], "Disetujui! Masuk Terpakai Biaya RAB & Jurnal {$jvNo} ter-posting.");
            } catch (Throwable $e) {
                if ($db->inTransaction()) $db->rollBack();
                pcJson(false, [], $e->getMessage());
            }
            break;

        case 'cancel':
            $id = (int)($_POST['id'] ?? 0);
            $db->beginTransaction();
            try {
                $st = $db->prepare("SELECT id, voucher_no, trx_date, status FROM public.project_petty_cash WHERE id = :id FOR UPDATE");
                $st->execute([':id' => $id]);
                $row = $st->fetch(PDO::FETCH_ASSOC);
                if (!$row || $row['status'] === 'Dibatalkan') throw new Exception('Transaksi sudah dibatalkan atau tidak ditemukan.');
                if ($row['status'] === 'Approved') {
                    if (function_exists('ensure_period_open')) {
                        $chk = ensure_period_open($db, $row['trx_date']);
                        if (is_array($chk) && empty($chk['success'])) throw new Exception('Tidak bisa membatalkan: ' . ($chk['message'] ?? 'Periode sudah tutup buku.'));
                    }
                    if (function_exists('ReverseJournalByReference')) {
                        ReverseJournalByReference($db, 'project_petty_cash', $id);
                    }
                }
                $db->prepare("UPDATE public.project_petty_cash SET status='Dibatalkan' WHERE id=:id")->execute([':id' => $id]);
                $db->commit();
                pcJson(true, [], 'Transaksi dibatalkan' . ($row['status'] === 'Approved' ? ' & jurnal terkait telah dibersihkan.' : '.'));
            } catch (Throwable $e) {
                if ($db->inTransaction()) $db->rollBack();
                pcJson(false, [], $e->getMessage());
            }
            break;

        default: pcJson(false, [], 'Task tidak dikenal.');
    }
} catch (Throwable $e) { pcJson(false, [], $e->getMessage()); }



