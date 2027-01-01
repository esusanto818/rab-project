<?php
require_once __DIR__ . '/../php-func/user.valid.php';
require_once __DIR__ . '/../php-func/function.all.php';
require_once __DIR__ . '/../php-class/crudClass.php';
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json');
if (empty($_SESSION['user_id'])) { echo json_encode(['success' => false, 'message' => 'Sesi berakhir.']); exit; }

$db = new crud();
$task = $_REQUEST['task'] ?? '';
function add_json($ok, $data = [], $msg = '', $extra = []) {
    echo json_encode(array_merge(['success' => $ok, 'message' => $msg, 'data' => $data], $extra), JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if ($task === 'list_projects') {
    $rows = $db->query("SELECT p.id, p.name, p.status, COALESCE(p.contract_value,0) AS contract_value, COALESCE(p.budget,0) AS budget, p.end_date,
        (SELECT COUNT(*) FROM public.project_addendums a WHERE a.project_id = p.id) AS vo_count,
        COALESCE((SELECT SUM(retention_amount) FROM public.project_invoices i WHERE i.project_id = p.id AND COALESCE(retention_amount,0) > 0 AND COALESCE(release_no,'') NOT LIKE 'REL-%'), 0) AS ret_held
        FROM public.projects p ORDER BY p.id DESC")->fetchAll(PDO::FETCH_ASSOC);
    add_json(true, $rows, '', ['totalCount' => count($rows)]);
} elseif ($task === 'get_detail') {
    $pid = (int)($_REQUEST['project_id'] ?? 0);
    $stP = $db->prepare("SELECT id, name, status, start_date, end_date, COALESCE(contract_value,0) AS contract_value, COALESCE(budget,0) AS budget, COALESCE(retention_pct,0) AS retention_pct FROM public.projects WHERE id = :p");
    $stP->execute([':p' => $pid]);
    $stA = $db->prepare("SELECT * FROM public.project_addendums WHERE project_id = :p ORDER BY id DESC");
    $stA->execute([':p' => $pid]);
    $stR = $db->prepare("SELECT id, inv_no, termin_name, invoice_date, COALESCE(amount,0) AS amount, COALESCE(retention_pct,0) AS retention_pct, COALESCE(retention_amount,0) AS retention_amount,
        CASE WHEN COALESCE(release_no,'') LIKE 'REL-%' THEN 'RELEASED' ELSE 'HELD' END AS ret_status, release_no, release_date, release_note
        FROM public.project_invoices WHERE project_id = :p ORDER BY invoice_date ASC, id ASC");
    $stR->execute([':p' => $pid]);
    add_json(true, ['project' => $stP->fetch(PDO::FETCH_ASSOC), 'addendums' => $stA->fetchAll(PDO::FETCH_ASSOC), 'retentions' => $stR->fetchAll(PDO::FETCH_ASSOC)]);
} elseif ($task === 'save_addendum') {
    $pid = (int)($_POST['project_id'] ?? 0);
    $voType = strtoupper(trim((string)($_POST['vo_type'] ?? 'TAMBAH')));
    $desc = trim((string)($_POST['description'] ?? ''));
    $amt = (float)($_POST['amount_delta'] ?? 0);
    $days = (int)($_POST['days_delta'] ?? 0);
    if ($pid <= 0 || $desc === '') add_json(false, [], 'Proyek dan deskripsi pekerjaan VO wajib diisi.');
    if ($voType === 'KURANG' && $amt > 0) $amt = -$amt;
    $pfx = 'ADD-' . date('ym') . '-';
    $stN = $db->prepare("SELECT COALESCE(MAX(CAST(RIGHT(addendum_no, 5) AS int)), 0) + 1 FROM public.project_addendums WHERE addendum_no ~ :pat");
    $stN->execute([':pat' => '^' . $pfx . '[0-9]{5}$']);
    $no = $pfx . str_pad((string)(int)$stN->fetchColumn(), 5, '0', STR_PAD_LEFT);
    $db->prepare("INSERT INTO public.project_addendums (addendum_no, project_id, addendum_date, vo_type, description, amount_delta, days_delta, status, created_by) VALUES (:no, :p, :dt, :vt, :ds, :am, :dy, 'DRAFT', :u)")
       ->execute([':no' => $no, ':p' => $pid, ':dt' => $_POST['addendum_date'] ?: date('Y-m-d'), ':vt' => $voType, ':ds' => $desc, ':am' => $amt, ':dy' => $days, ':u' => $_SESSION['user_id']]);
    add_json(true, [], "Adendum {$no} tersimpan sebagai DRAFT.");
} elseif ($task === 'approve_addendum') {
    $id = (int)($_POST['id'] ?? 0);
    $st = $db->prepare("SELECT * FROM public.project_addendums WHERE id = :id"); $st->execute([':id' => $id]);
    $vo = $st->fetch(PDO::FETCH_ASSOC);
    if (!$vo || $vo['status'] !== 'DRAFT') add_json(false, [], 'Adendum tidak ditemukan atau sudah diproses.');
    $db->beginTransaction();
    try {
        $db->prepare("UPDATE public.project_addendums SET status='APPROVED', approved_by=:u, approved_at=NOW() WHERE id=:id")->execute([':u' => $_SESSION['user_id'], ':id' => $id]);
        $db->prepare("UPDATE public.projects SET contract_value = COALESCE(contract_value,0) + :am, budget = COALESCE(budget,0) + :am, end_date = CASE WHEN end_date IS NOT NULL AND :dy <> 0 THEN (end_date + (:dy || ' days')::interval)::date ELSE end_date END, updated_at = NOW() WHERE id = :p")
           ->execute([':am' => (float)$vo['amount_delta'], ':dy' => (int)$vo['days_delta'], ':p' => $vo['project_id']]);
        $db->commit();
        add_json(true, [], "Adendum {$vo['addendum_no']} disetujui & kontrak diperbarui.");
    } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); add_json(false, [], $e->getMessage()); }
} elseif ($task === 'release_retention') {
    $invId = (int)($_POST['invoice_id'] ?? 0);
    $note = trim((string)($_POST['release_note'] ?? 'Pelepasan retensi masa pemeliharaan'));
    $st = $db->prepare("SELECT * FROM public.project_invoices WHERE id = :id"); $st->execute([':id' => $invId]);
    $inv = $st->fetch(PDO::FETCH_ASSOC);
    $retAmt = (float)($inv['retention_amount'] ?? 0);
    if (!$inv || $retAmt <= 0 || strpos((string)($inv['release_no'] ?? ''), 'REL-') === 0) add_json(false, [], 'Retensi tidak valid atau sudah dilepas.');
    $db->beginTransaction();
    try {
        $relNo = 'REL-' . date('ym') . '-' . str_pad((string)$invId, 5, '0', STR_PAD_LEFT);
        $newInvNo = CreateRefNoDb($db, 'project_invoices', 'inv_no', 'INV');
        $db->prepare("UPDATE public.project_invoices SET release_status='released', release_no=:rn, release_date=CURRENT_DATE, released_by=:u, release_note=:nt WHERE id=:id")
           ->execute([':rn' => $relNo, ':u' => $_SESSION['user_id'], ':nt' => $note, ':id' => $invId]);
        $stNew = $db->prepare("INSERT INTO public.project_invoices (inv_no, project_id, termin_name, invoice_date, percentage, amount, dpp_amount, ppn_rate, ppn_amount, release_status, release_no, release_date, remark) VALUES (:no, :p, :tn, CURRENT_DATE, :pct, :amt, :amt, 0, 0, 'released', :rn, CURRENT_DATE, :rm) RETURNING id");
        $stNew->execute([':no' => $newInvNo, ':p' => $inv['project_id'], ':tn' => 'Pelepasan Retensi (' . $inv['inv_no'] . ')', ':pct' => $inv['retention_pct'], ':amt' => $retAmt, ':rn' => $relNo, ':rm' => $note]);
        $newInvId = (int)$stNew->fetchColumn();
        $arAccId = (int)$db->query("SELECT debit_account_id FROM public.fiscal_config WHERE rule_code='PROJECT_INVOICE' AND is_active=true LIMIT 1")->fetchColumn();
        $retAccId = (int)$db->query("SELECT debit_account_id FROM public.fiscal_config WHERE rule_code='PROJECT_RETENTION' AND is_active=true LIMIT 1")->fetchColumn();
        if ($arAccId <= 0 || $retAccId <= 0) throw new Exception("Rule PROJECT_INVOICE / PROJECT_RETENTION tidak aktif.");
        $stPer = $db->query("SELECT id, is_closed FROM public.accounting_periods WHERE CURRENT_DATE BETWEEN start_date AND end_date LIMIT 1");
        $per = $stPer->fetch(PDO::FETCH_ASSOC);
        if (!$per || (bool)$per['is_closed']) throw new Exception("Periode akuntansi tanggal hari ini tidak valid/tutup.");
        $jRef = function_exists('JournalNextRefNo') ? JournalNextRefNo($db) : CreateRefNoDb($db, 'journal_entries', 'ref_no', 'JRN');
        $stJe = $db->prepare("INSERT INTO public.journal_entries (ref_no,journal_date,period_id,reference_type,reference_id,description,status,posted_by,posted_at) VALUES (:r,CURRENT_DATE,:p,'project_invoice_retention',:rid,:d,'posted',:u,NOW()) RETURNING id");
        $stJe->execute([':r'=>$jRef,':p'=>$per['id'],':rid'=>$newInvId,':d'=>"Pelepasan Retensi {$inv['inv_no']} ({$newInvNo})",':u'=>$_SESSION['user_id']??null]);
        $jId = (int)$stJe->fetchColumn();
        $stJl = $db->prepare("INSERT INTO public.journal_lines (journal_id,project_id,account_id,debit,credit,description) VALUES (:j,:p,:a,:dr,:cr,:d)");
        $stJl->execute([':j'=>$jId,':p'=>$inv['project_id'],':a'=>$arAccId,':dr'=>round($retAmt,2),':cr'=>0,':d'=>"Piutang pelepasan retensi {$inv['inv_no']}"]);
        $stJl->execute([':j'=>$jId,':p'=>$inv['project_id'],':a'=>$retAccId,':dr'=>0,':cr'=>round($retAmt,2),':d'=>"Pelepasan piutang retensi {$inv['inv_no']}"]);
        $chk = $db->query("SELECT COALESCE(SUM(debit),0) dr, COALESCE(SUM(credit),0) cr FROM public.journal_lines WHERE journal_id={$jId}")->fetch(PDO::FETCH_ASSOC);
        if (abs((float)$chk['dr'] - (float)$chk['cr']) > 0.01) throw new Exception("Jurnal pelepasan retensi tidak seimbang.");
        $jrnMsg = " & Jurnal {$jRef}";
        $db->commit();
        add_json(true, [], "Retensi {$inv['inv_no']} dilepas ({$relNo}) -> Tagihan baru {$newInvNo} terbit{$jrnMsg}");
    } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); add_json(false, [], $e->getMessage()); }
} else { add_json(false, [], 'Task tidak dikenal.'); }
