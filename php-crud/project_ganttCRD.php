<?php
require_once __DIR__ . '/../php-func/user.valid.php';
require_once __DIR__ . '/../php-func/function.all.php';
require_once __DIR__ . '/../php-class/crudClass.php';
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json');

$db = new crud();
$task = $_REQUEST['task'] ?? '';

function gt_json($ok, $data = [], $msg = '', $extra = []) {
    echo json_encode(array_merge(['success' => $ok, 'message' => $msg, 'data' => $data], $extra), JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if ($task === 'list_projects') {
    $today = date('Y-m-d');
    $sql = "SELECT p.id, p.name, p.status, p.start_date, p.end_date, COALESCE(p.progress,0) AS progress,
            (SELECT COUNT(*) FROM public.project_tasks t WHERE t.project_id = p.id) AS total_tasks,
            (SELECT COUNT(*) FROM public.project_tasks t WHERE t.project_id = p.id AND COALESCE(t.progress,0) >= 100) AS done_tasks,
            (SELECT COUNT(*) FROM public.project_tasks t WHERE t.project_id = p.id AND COALESCE(t.progress,0) < 100 AND t.end_date IS NOT NULL AND t.end_date < :td) AS late_tasks
            FROM public.projects p ORDER BY p.id DESC";
    $st = $db->prepare($sql);
    $st->execute([':td' => $today]);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$r) {
        $r['id'] = (int)$r['id']; $r['progress'] = (float)$r['progress'];
        $r['total_tasks'] = (int)$r['total_tasks']; $r['done_tasks'] = (int)$r['done_tasks']; $r['late_tasks'] = (int)$r['late_tasks'];
    }
    gt_json(true, $rows, '', ['totalCount' => count($rows)]);
} elseif ($task === 'get_gantt') {
    $pid = (int)($_REQUEST['project_id'] ?? 0);
    $stP = $db->prepare("SELECT id, name, status, start_date, end_date, COALESCE(progress,0) AS progress FROM public.projects WHERE id = :id");
    $stP->execute([':id' => $pid]);
    $pj = $stP->fetch(PDO::FETCH_ASSOC);
    if (!$pj) gt_json(false, [], 'Proyek tidak ditemukan.');

    $stT = $db->prepare("SELECT pt.id, pt.task_name, pt.start_date, pt.end_date, COALESCE(pt.progress,0) AS progress, pt.status,
        (SELECT STRING_AGG(DISTINCT sc.spk_no, ', ') FROM public.subcon_contract_tasks sct JOIN public.subcon_contracts sc ON sc.id = sct.contract_id WHERE sct.task_id = pt.id AND sc.status <> 'Dibatalkan') AS spk_no
        FROM public.project_tasks pt WHERE pt.project_id = :p ORDER BY pt.start_date NULLS LAST, pt.id ASC");
    $stT->execute([':p' => $pid]);
    $tasks = $stT->fetchAll(PDO::FETCH_ASSOC);
    $minDt = $pj['start_date'] ?: date('Y-m-01');
    $maxDt = $pj['end_date'] ?: date('Y-m-t', strtotime('+1 month'));
    $today = date('Y-m-d'); $doneCnt = 0; $runCnt = 0; $lateCnt = 0;
    foreach ($tasks as &$t) {
        if (!empty($t['start_date']) && $t['start_date'] < $minDt) $minDt = $t['start_date'];
        if (!empty($t['end_date']) && $t['end_date'] > $maxDt) $maxDt = $t['end_date'];
        $pr = (float)$t['progress'];
        $isLate = ($pr < 100 && !empty($t['end_date']) && $t['end_date'] < $today);
        if ($pr >= 100) $doneCnt++; elseif ($isLate) $lateCnt++; elseif ($pr > 0) $runCnt++;
        $t['id'] = (int)$t['id']; $t['progress'] = $pr; $t['is_late'] = $isLate;
    }
    unset($t);
    if ($maxDt < $minDt) $maxDt = date('Y-m-d', strtotime($minDt . ' +14 days'));
    $totDays = max(1, (int)round((strtotime($maxDt) - strtotime($minDt)) / 86400) + 1);
    $todayPct = null;
    if ($today >= $minDt && $today <= $maxDt) $todayPct = round(((strtotime($today) - strtotime($minDt)) / 86400) / $totDays * 100, 2);

    foreach ($tasks as &$t) {
        $ts = $t['start_date'] ?: $minDt; $te = $t['end_date'] ?: $maxDt;
        if ($te < $ts) $te = $ts;
        $dur = max(1, (int)round((strtotime($te) - strtotime($ts)) / 86400) + 1);
        $off = max(0, (int)round((strtotime($ts) - strtotime($minDt)) / 86400));
        $t['duration_days'] = $dur;
        $t['left_pct'] = round($off / $totDays * 100, 2);
        $t['width_pct'] = max(2.5, round($dur / $totDays * 100, 2));
    }
    unset($t);
    gt_json(true, ['project' => $pj, 'min_date' => $minDt, 'max_date' => $maxDt, 'total_days' => $totDays, 'today_pct' => $todayPct,
                   'kpi' => ['total' => count($tasks), 'done' => $doneCnt, 'running' => $runCnt, 'late' => $lateCnt], 'tasks' => $tasks]);
} elseif ($task === 'save_task_schedule') {
    if (function_exists('app_require_form_access')) app_require_form_access(2);
    $tid = (int)($_POST['task_id'] ?? 0);
    $sd = trim((string)($_POST['start_date'] ?? ''));
    $ed = trim((string)($_POST['end_date'] ?? ''));
    $pr = max(0, min(100, (float)($_POST['progress'] ?? 0)));
    if ($tid <= 0 || $sd === '' || $ed === '') gt_json(false, [], 'Task, tanggal mulai, dan tanggal selesai wajib diisi.');
    if ($ed < $sd) gt_json(false, [], 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.');
    $st = $db->prepare("UPDATE public.project_tasks SET start_date = CAST(:sd AS date), end_date = CAST(:ed AS date), progress = :pr, status = CASE WHEN :pr >= 100 THEN 'Selesai' WHEN :pr > 0 THEN 'Berjalan' ELSE 'Belum Mulai' END WHERE id = :id");
    $st->execute([':sd' => $sd, ':ed' => $ed, ':pr' => $pr, ':id' => $tid]);
    gt_json(true, [], 'Jadwal task berhasil diperbarui.');
} else { gt_json(false, [], 'Task tidak dikenal.'); }
