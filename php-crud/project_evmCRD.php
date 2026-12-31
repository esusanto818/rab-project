<?php
require_once __DIR__ . '/../php-func/user.valid.php';
require_once __DIR__ . '/../php-func/function.all.php';
require_once __DIR__ . '/../php-class/crudClass.php';
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json');
if (empty($_SESSION['user_id'])) { echo json_encode(['success' => false, 'message' => 'Sesi berakhir.']); exit; }

$db = new crud();
$task = $_REQUEST['task'] ?? '';

function evm_json($ok, $data = [], $msg = '', $extra = []) {
    echo json_encode(array_merge(['success' => $ok, 'message' => $msg, 'data' => $data], $extra), JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function evm_build_data($db, int $pid): array {
    $stP = $db->prepare("SELECT id, name, status, start_date, end_date, COALESCE(progress, 0) AS progress, COALESCE(contract_value, 0) AS contract_value FROM public.projects WHERE id = :id");
    $stP->execute([':id' => $pid]);
    $pj = $stP->fetch(PDO::FETCH_ASSOC);
    if (!$pj) return [];

    $acData = function_exists('ProjectActualCost') ? ProjectActualCost($db, $pid) : [];
    $bac = !empty($acData['budget_base']) ? (float)$acData['budget_base'] : (float)$pj['contract_value'];
    if ($bac <= 0) $bac = (float)$pj['contract_value'];

    $stT = $db->prepare("SELECT pt.id, pt.start_date, pt.end_date,
        COALESCE(NULLIF((SELECT SUM(sct.task_value) FROM public.subcon_contract_tasks sct JOIN public.subcon_contracts sc ON sc.id = sct.contract_id WHERE sct.task_id = pt.id AND sc.status <> 'Dibatalkan'), 0),
        NULLIF((SELECT SUM(COALESCE(tm.qty_budget,0)) FROM public.task_materials tm WHERE tm.task_id = pt.id) * 10000, 0), 1000000) AS weight_amt
        FROM public.project_tasks pt WHERE pt.project_id = :p");
    $stT->execute([':p' => $pid]);
    $today = date('Y-m-d'); $sumW = 0.0; $planW = 0.0;
    foreach ($stT->fetchAll(PDO::FETCH_ASSOC) as $t) {
        $w = (float)$t['weight_amt']; $sumW += $w;
        $sd = $t['start_date'] ?: $pj['start_date']; $ed = $t['end_date'] ?: $pj['end_date'];
        $pct = ($sd && $ed) ? ($today >= $ed ? 1.0 : ($today <= $sd ? 0.0 : min(1.0, max(0, (strtotime($today) - strtotime($sd)) / 86400) / max(1, (strtotime($ed) - strtotime($sd)) / 86400)))) : 0.0;
        $planW += ($w * $pct);
    }
    $planRatio = $sumW > 0 ? ($planW / $sumW) : 0.0;
    $actRatio = ((float)$pj['progress']) / 100.0;
    $pv = round($bac * $planRatio, 2);
    $ev = !empty($acData['earned_value']) ? round((float)$acData['earned_value'], 2) : round($bac * $actRatio, 2);
    $ac = !empty($acData['cost_total']) ? round((float)$acData['cost_total'], 2) : 0.0;
    $spi = $pv > 0 ? round($ev / $pv, 2) : ($ev > 0 ? 1.00 : 0.00);
    $cpi = $ac > 0 ? round($ev / $ac, 2) : ($ev > 0 ? 1.00 : 0.00);
    $eac = $cpi > 0 ? round($bac / $cpi, 2) : round($bac, 2);

    $cfRows = [];
    $queries = [
        "SELECT pp.payment_date::text AS tgl, pp.payment_no AS doc_no, CONCAT('Pembayaran Termin (', COALESCE(pi.inv_no, '-'), ')') AS ket, COALESCE(ppi.amount_paid, 0) AS cash_in, 0::numeric AS cash_out FROM public.project_payment_items ppi JOIN public.project_payments pp ON pp.id = ppi.payment_id JOIN public.project_invoices pi ON pi.id = ppi.invoice_id WHERE pi.project_id = :p",
        "SELECT sm.movement_date::text AS tgl, COALESCE(sm.reference_no, 'GI') AS doc_no, 'Pengeluaran Material Gudang (GI)' AS ket, 0::numeric AS cash_in, SUM(sm.qty * sm.unit_cost) AS cash_out FROM public.stock_movements sm JOIN public.material_out_header moh ON moh.id = sm.reference_id WHERE moh.project_id = :p AND UPPER(sm.reference_type) = 'MATERIAL_OUT' GROUP BY sm.movement_date, sm.reference_no",
        "SELECT sm.movement_date::text AS tgl, COALESCE(sm.reference_no, 'MLO') AS doc_no, 'Retur Sisa Material Proyek (MLO)' AS ket, SUM(sm.qty * sm.unit_cost) AS cash_in, 0::numeric AS cash_out FROM public.stock_movements sm JOIN public.material_leftover_header mlh ON mlh.id = sm.reference_id WHERE mlh.project_id = :p AND UPPER(sm.reference_type) = 'MATERIAL_LEFTOVER' GROUP BY sm.movement_date, sm.reference_no",
        "SELECT sp.payment_date::text AS tgl, sp.payment_no AS doc_no, 'Pembayaran Subkontraktor' AS ket, 0::numeric AS cash_in, COALESCE(sp.amount, 0) AS cash_out FROM public.subcon_payments sp JOIN public.subcon_contracts sc ON sc.id = sp.contract_id WHERE sc.project_id = :p AND LOWER(COALESCE(sp.status,'')) = 'posted'",
        "SELECT trx_date::text AS tgl, voucher_no AS doc_no, COALESCE(notes, 'Petty Cash Proyek') AS ket, 0::numeric AS cash_in, COALESCE(total_amount, 0) AS cash_out FROM public.project_petty_cash WHERE project_id = :p AND LOWER(COALESCE(status,'')) = 'posted'"
    ];
    foreach ($queries as $sql) {
        try { $st = $db->prepare($sql); $st->execute([':p' => $pid]); $cfRows = array_merge($cfRows, $st->fetchAll(PDO::FETCH_ASSOC)); } catch (Throwable $e) {}
    }
    usort($cfRows, function ($a, $b) { return strcmp((string)($a['tgl'] ?? ''), (string)($b['tgl'] ?? '')); });

    $totIn = 0.0; $totOut = 0.0; $bal = 0.0;
    foreach ($cfRows as &$r) {
        $in = (float)$r['cash_in']; $out = (float)$r['cash_out'];
        $totIn += $in; $totOut += $out; $bal += ($in - $out);
        $r['cash_in'] = round($in, 2); $r['cash_out'] = round($out, 2); $r['balance'] = round($bal, 2);
    }

    return [
        'project' => $pj,
        'metrics' => ['bac' => round($bac, 2), 'pv' => $pv, 'ev' => $ev, 'ac' => $ac, 'sv' => round($ev - $pv, 2), 'cv' => round($ev - $ac, 2), 'spi' => $spi, 'cpi' => $cpi, 'eac' => $eac, 'etc' => round(max(0, $eac - $ac), 2), 'vac' => round($bac - $eac, 2), 'plan_pct' => round($planRatio * 100, 2)],
        'cashflow_summary' => ['cash_in' => round($totIn, 2), 'cash_out' => round($totOut, 2), 'net_cashflow' => round($totIn - $totOut, 2)],
        'cashflow' => $cfRows
    ];
}

if ($task === 'list_projects') {
    $rows = $db->query("SELECT id, name, status, COALESCE(progress,0) AS progress FROM public.projects ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$r) { $d = evm_build_data($db, (int)$r['id']); $r['spi'] = $d['metrics']['spi'] ?? 0; $r['cpi'] = $d['metrics']['cpi'] ?? 0; }
    evm_json(true, $rows, '', ['totalCount' => count($rows)]);
} elseif ($task === 'get_evm') {
    evm_json(true, evm_build_data($db, (int)($_REQUEST['project_id'] ?? 0)));
} else { evm_json(false, [], 'Task tidak dikenal.'); }
