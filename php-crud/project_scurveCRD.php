<?php
require_once __DIR__ . '/../php-func/user.valid.php';
require_once __DIR__ . '/../php-func/function.all.php';
require_once __DIR__ . '/../php-class/crudClass.php';
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json');
if (empty($_SESSION['user_id'])) { echo json_encode(['success' => false, 'message' => 'Sesi berakhir.']); exit; }

$db = new crud();
$task = $_REQUEST['task'] ?? '';

function sc_json($ok, $data = [], $msg = '', $extra = []) {
    echo json_encode(array_merge(['success' => $ok, 'message' => $msg, 'data' => $data], $extra), JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function sc_build_series($db, int $pid, string $mode = 'weekly'): array {
    $stP = $db->prepare("SELECT id, name, status, start_date, end_date, COALESCE(progress, 0) AS progress, COALESCE(contract_value, 0) AS contract_value FROM public.projects WHERE id = :id");
    $stP->execute([':id' => $pid]);
    $pj = $stP->fetch(PDO::FETCH_ASSOC);
    if (!$pj) return [];
    $ac = ProjectActualCost($db, $pid);
    $budget = $ac ? (float)$ac['budget_base'] : (float)$pj['contract_value'];
    if ($budget <= 0) $budget = (float)$pj['contract_value'];

    $stT = $db->prepare("SELECT pt.id, pt.task_name, pt.start_date, pt.end_date, COALESCE(pt.progress, 0) AS progress,
        COALESCE(NULLIF((SELECT SUM(sct.task_value) FROM public.subcon_contract_tasks sct JOIN public.subcon_contracts sc ON sc.id = sct.contract_id WHERE sct.task_id = pt.id AND sc.status <> 'Dibatalkan'), 0),
                 NULLIF((SELECT SUM(COALESCE(tm.qty_budget,0)) FROM public.task_materials tm WHERE tm.task_id = pt.id) * 10000, 0), 1000000) AS weight_amt
        FROM public.project_tasks pt WHERE pt.project_id = :p ORDER BY pt.start_date NULLS LAST, pt.id ASC");
    $stT->execute([':p' => $pid]);
    $tasks = $stT->fetchAll(PDO::FETCH_ASSOC);

    $minDt = $pj['start_date'] ?: date('Y-m-01');
    $maxDt = $pj['end_date'] ?: date('Y-m-t', strtotime('+2 months'));
    $sumW = 0.0;
    foreach ($tasks as $t) {
        if (!empty($t['start_date']) && $t['start_date'] < $minDt) $minDt = $t['start_date'];
        if (!empty($t['end_date']) && $t['end_date'] > $maxDt) $maxDt = $t['end_date'];
        $sumW += (float)$t['weight_amt'];
    }
    if ($maxDt < $minDt) $maxDt = date('Y-m-d', strtotime($minDt . ' +30 days'));
    $stLog = $db->prepare("SELECT report_date, percent_claimed FROM public.project_progress_log WHERE project_id = :p AND status = 'Diverifikasi' ORDER BY report_date ASC, id ASC");
    $stLog->execute([':p' => $pid]);
    $logs = $stLog->fetchAll(PDO::FETCH_ASSOC);

    $stCost = $db->prepare("SELECT movement_date AS dt, SUM(CASE WHEN movement_type='OUT' THEN qty*unit_cost ELSE -qty*unit_cost END) AS amt
        FROM public.stock_movements WHERE reference_type IN ('MATERIAL_OUT','MATERIAL_LEFTOVER') AND reference_id IN (
            SELECT id FROM public.material_out_header WHERE project_id = :p AND status = 'posted'
            UNION SELECT id FROM public.material_leftover_header WHERE project_id = :p AND status = 'posted'
        ) GROUP BY movement_date ORDER BY movement_date ASC");
    $stCost->execute([':p' => $pid]);
    $costRows = $stCost->fetchAll(PDO::FETCH_ASSOC);

    $buckets = [];
    $cur = strtotime($minDt); $endTs = strtotime($maxDt);
    while ($cur <= $endTs) {
        $pStart = date('Y-m-d', $cur);
        $pEnd = ($mode === 'monthly') ? date('Y-m-t', $cur) : date('Y-m-d', strtotime('+6 days', $cur));
        if (strtotime($pEnd) > $endTs) $pEnd = date('Y-m-d', $endTs);
        $lbl = ($mode === 'monthly') ? date('M Y', $cur) : date('d/m', $cur) . '-' . date('d/m', strtotime($pEnd));
        $buckets[] = ['label' => $lbl, 'start' => $pStart, 'end' => $pEnd];
        $cur = strtotime('+1 day', strtotime($pEnd));
    }

    $today = date('Y-m-d'); $planToday = 0.0; $series = [];
    foreach ($buckets as $idx => $b) {
        $bStart = strtotime($b['start']); $bEnd = strtotime($b['end']);
        $cumPlan = 0.0;
        if ($tasks && $sumW > 0) {
            foreach ($tasks as $t) {
                $ts = strtotime($t['start_date'] ?: $minDt); $te = strtotime($t['end_date'] ?: $maxDt);
                if ($te < $ts) $te = $ts;
                $dur = max(1, (int)round(($te - $ts) / 86400) + 1);
                $ovEnd = min($bEnd, $te);
                $doneDays = ($ovEnd >= $ts) ? min($dur, (int)round(($ovEnd - $ts) / 86400) + 1) : 0;
                $cumPlan += ((float)$t['weight_amt'] / $sumW) * 100.0 * ($doneDays / $dur);
            }
        } else {
            $totDays = max(1, (int)round((strtotime($maxDt) - strtotime($minDt)) / 86400) + 1);
            $elDays = min($totDays, max(0, (int)round(($bEnd - strtotime($minDt)) / 86400) + 1));
            $cumPlan = 100.0 * ($elDays / $totDays);
        }
        $cumPlan = min(100.0, round($cumPlan, 2));
        if ($b['start'] <= $today) $planToday = $cumPlan;

        $actPct = null;
        if ($b['start'] <= $today || ($idx === 0 && $minDt > $today && ((float)$pj['progress'] > 0 || count($costRows) > 0))) {
            $actPct = 0.0;
            foreach ($logs as $lg) { if ($lg['report_date'] <= $b['end']) $actPct = max($actPct, (float)$lg['percent_claimed']); }
            if ($b['end'] >= $today && (float)$pj['progress'] > $actPct) $actPct = (float)$pj['progress'];
        }
        $cumCost = 0.0;
        foreach ($costRows as $cr) { if ($cr['dt'] <= $b['end']) $cumCost += (float)$cr['amt']; }
        $costPct = (($b['start'] <= $today || ($idx === 0 && $minDt > $today && $cumCost > 0)) && $budget > 0) ? round(($cumCost / $budget) * 100.0, 2) : null;
        $prevPlan = $idx > 0 ? $series[$idx - 1]['plan_cum'] : 0.0;
        $series[] = [
            'no' => $idx + 1, 'period' => $b['label'], 'start' => $b['start'], 'end' => $b['end'],
            'plan_period' => round(max(0, $cumPlan - $prevPlan), 2), 'plan_cum' => $cumPlan,
            'actual_cum' => $actPct !== null ? round($actPct, 2) : null,
            'dev_pct' => $actPct !== null ? round($actPct - $cumPlan, 2) : null,
            'cost_cum_amt' => round($cumCost, 2), 'cost_cum_pct' => $costPct,
            'is_current' => ($b['start'] <= $today && $today <= $b['end'])
        ];
    }
    $actNow = (float)$pj['progress'];
    $devNow = round($actNow - $planToday, 2);
    $spi = $planToday > 0 ? round($actNow / $planToday, 2) : null;
    $costTot = $series ? max(array_column($series, 'cost_cum_amt')) : ($ac ? (float)$ac['cost_total'] : 0.0);
    $evTot = $ac ? (float)$ac['earned_value'] : ($budget * $actNow / 100.0);
    $cpi = $costTot > 0 ? round($evTot / $costTot, 2) : null;
    return ['project' => $pj, 'budget' => round($budget, 2), 'plan_today' => $planToday, 'actual_today' => $actNow,
            'dev_today' => $devNow, 'spi' => $spi, 'cpi' => $cpi, 'cost_total' => round($costTot, 2),
            'cost_pct' => $budget > 0 ? round($costTot / $budget * 100, 2) : 0, 'series' => $series];
}

if ($task === 'list_projects') {
    $q = trim((string)($_REQUEST['query'] ?? ''));
    $sql = "SELECT id, name, status, start_date, end_date, COALESCE(progress,0) AS progress, COALESCE(contract_value,0) AS contract_value FROM public.projects" . ($q !== '' ? " WHERE name ILIKE :q" : "") . " ORDER BY id DESC";
    $st = $db->prepare($sql);
    if ($q !== '') $st->execute([':q' => '%' . $q . '%']); else $st->execute();
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$r) {
        $sc = sc_build_series($db, (int)$r['id'], 'weekly');
        $r['id'] = (int)$r['id']; $r['progress'] = (float)$r['progress'];
        $r['plan_today'] = $sc['plan_today'] ?? 0; $r['dev_today'] = $sc['dev_today'] ?? 0; $r['spi'] = $sc['spi'] ?? null;
    }
    sc_json(true, $rows, '', ['totalCount' => count($rows)]);
} elseif ($task === 'get_scurve') {
    $pid = (int)($_REQUEST['project_id'] ?? 0);
    $mode = ($_REQUEST['mode'] ?? 'weekly') === 'monthly' ? 'monthly' : 'weekly';
    sc_json(true, sc_build_series($db, $pid, $mode));
} else {
    sc_json(false, [], 'Task tidak dikenal.');
}
