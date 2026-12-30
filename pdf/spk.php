<?php
require_once __DIR__ . '/print.common.php';
$db = pr_boot();

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) { echo 'ID SPK wajib diisi.'; exit; }

$hasSubcon = (bool)$db->query("SELECT 1 FROM information_schema.columns WHERE table_schema='public' AND table_name='spk' AND column_name='execution_subcontractor_id' LIMIT 1")->fetchColumn();
$hasMatTask = ((int)$db->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema='public' AND table_name='spk_items' AND column_name='spk_task_id'")->fetchColumn() > 0)
           && ((int)$db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='public' AND table_name='spk_material_supply'")->fetchColumn() > 0);
$hasWorkItems = (bool)$db->query("SELECT to_regclass('public.spk_work_items')")->fetchColumn();

if ($hasSubcon) {
    $st = $db->prepare("SELECT s.*, p.name AS project_name, c.name AS client_name,
                               sb.name AS subcontractor_name, sc.spk_no AS contract_no, sc.status AS contract_status
                          FROM spk s
                          JOIN projects p ON p.id = s.project_id
                          LEFT JOIN clients c ON c.id = p.client_id
                          LEFT JOIN subcontractors sb ON sb.id = s.execution_subcontractor_id
                          LEFT JOIN subcon_contracts sc ON sc.id = COALESCE(s.subcon_contract_id, (SELECT id FROM subcon_contracts WHERE spk_id = s.id LIMIT 1))
                         WHERE s.id = :id");
} else {
    $st = $db->prepare("SELECT s.*, p.name AS project_name, c.name AS client_name,
                               'INTERNAL'::text AS spk_type, NULL::text AS subcontractor_name, NULL::text AS contract_no, NULL::text AS contract_status
                          FROM spk s JOIN projects p ON p.id = s.project_id LEFT JOIN clients c ON c.id = p.client_id
                         WHERE s.id = :id");
}
$st->execute(['id' => $id]);
$s = $st->fetch(PDO::FETCH_ASSOC);
if (!$s) { echo 'SPK tidak ditemukan.'; exit; }

$isSubcon = (($s['spk_type'] ?? 'INTERNAL') === 'SUBCON');

$st = $db->prepare("SELECT t.id, t.task_name, t.start_date, t.end_date, COALESCE(t.status, '') AS status
                      FROM spk_tasks st JOIN public.project_tasks t ON t.id = st.task_id
                     WHERE st.spk_id = :id ORDER BY t.start_date NULLS LAST, t.id");
$st->execute(['id' => $id]);
$tasks = $st->fetchAll(PDO::FETCH_ASSOC);

$workItems = [];
if ($isSubcon && $hasWorkItems) {
    $st = $db->prepare("SELECT wi.work_code, wi.description, wi.unit, wi.contract_qty, wi.unit_price, wi.line_amount,
                               wi.material_supply, t.task_name
                          FROM spk_work_items wi LEFT JOIN public.project_tasks t ON t.id = wi.project_task_id
                         WHERE wi.spk_id = :id ORDER BY wi.sort_order, wi.id");
    $st->execute(['id' => $id]);
    $workItems = $st->fetchAll(PDO::FETCH_ASSOC);
}

if ($hasMatTask) {
    $st = $db->prepare("SELECT x.supply_source, x.task_id, x.task_name, x.material_id, m.material_code, m.material_name,
                               COALESCE(NULLIF(x.unit, ''), m.unit, '') AS unit, x.qty, x.notes
                          FROM (
                              SELECT 'COMPANY'::text AS supply_source, st.task_id, t.task_name, si.material_id, si.unit, si.qty, si.notes
                                FROM spk_items si LEFT JOIN spk_tasks st ON st.id = si.spk_task_id LEFT JOIN public.project_tasks t ON t.id = st.task_id
                               WHERE si.spk_id = :id
                              UNION ALL
                              SELECT 'SUBCON'::text, st.task_id, t.task_name, ms.material_id, ms.unit, ms.qty_planned, ms.notes
                                FROM spk_material_supply ms LEFT JOIN spk_tasks st ON st.id = ms.spk_task_id LEFT JOIN public.project_tasks t ON t.id = st.task_id
                               WHERE ms.spk_id = :id AND ms.supply_source = 'SUBCON'
                          ) x
                          JOIN materials m ON m.id = x.material_id
                         ORDER BY x.task_name NULLS FIRST, m.material_name, x.supply_source");
    $st->execute(['id' => $id]);
    $planRows = $st->fetchAll(PDO::FETCH_ASSOC);
} else {
    $planRows = [];
}

$planGroups = [];
foreach ($tasks as $t) {
    $jdw = ($t['start_date'] ? pr_date($t['start_date']) : '-') . ' s/d ' . ($t['end_date'] ? pr_date($t['end_date']) : '-');
    $planGroups['t' . $t['id']] = ['name' => $t['task_name'], 'schedule' => $jdw, 'status' => ($t['status'] ?: 'Belum Mulai'), 'rows' => []];
}
foreach ($planRows as $pr) {
    $k = $pr['task_id'] ? ('t' . $pr['task_id']) : 't0';
    if (!isset($planGroups[$k])) {
        $planGroups[$k] = ['name' => $pr['task_id'] ? ($pr['task_name'] ?: 'Task') : 'Umum (Tidak Terkait Task Tertentu)', 'schedule' => '', 'status' => '', 'rows' => []];
    }
    $planGroups[$k]['rows'][] = $pr;
}

$st = $db->prepare("SELECT si.material_id, m.material_code, m.material_name, COALESCE(NULLIF(si.unit, ''), m.unit, '') AS unit,
                           SUM(si.qty) AS qty, MAX(si.notes) AS notes
                      FROM spk_items si JOIN materials m ON m.id = si.material_id
                     WHERE si.spk_id = :id
                     GROUP BY si.material_id, m.material_code, m.material_name, COALESCE(NULLIF(si.unit, ''), m.unit, '')
                     ORDER BY m.material_name");
$st->execute(['id' => $id]);
$items = $st->fetchAll(PDO::FETCH_ASSOC);

$st = $db->prepare("SELECT i.material_id, SUM(i.qty_out) AS q
                      FROM material_out_items i JOIN material_out_header h ON h.id = i.material_out_id
                     WHERE h.spk_id = :id AND h.status = 'posted' GROUP BY i.material_id");
$st->execute(['id' => $id]);
$used = [];
foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) { $used[(int)$r['material_id']] = (float)$r['q']; }

function q4($v) { return number_format((float)$v, 4, '.', ','); }
function amt2($v) { return number_format((float)$v, 2, '.', ','); }
$tipeLabel = $isSubcon ? 'Subkontraktor' : 'Internal (Kerja Sendiri)';
pr_open('SPK ' . $s['spk_no'], 'SURAT PERINTAH KERJA (SPK)', [
    'No. SPK: <b>' . pr_e($s['spk_no']) . '</b> &nbsp;|&nbsp; Tanggal: <b>' . pr_e(pr_date($s['spk_date'])) . '</b> &nbsp;|&nbsp; Tipe: <b>' . pr_e($tipeLabel) . '</b> &nbsp;|&nbsp; Status: <b>' . pr_e($s['status']) . '</b>'
]);
?>
<table class="rpt fx" style="margin-top:8px">
    <colgroup><col style="width:165px"><col></colgroup>
    <tr><td><b>Proyek</b></td><td><?php echo pr_e($s['project_name']); ?></td></tr>
    <tr class="z"><td><b>Klien</b></td><td><?php echo pr_e($s['client_name'] ?: '-'); ?></td></tr>
<?php if ($isSubcon) { ?>
    <tr><td><b>Subkontraktor</b></td><td><b><?php echo pr_e($s['subcontractor_name'] ?: '-'); ?></b><?php if (!empty($s['contract_no'])) echo ' &nbsp;(No. Kontrak: ' . pr_e($s['contract_no']) . ')'; ?></td></tr>
    <tr class="z"><td><b>Jadwal Kerja</b></td><td><?php echo pr_e(($s['work_start_date'] ? pr_date($s['work_start_date']) : '-') . ' s/d ' . ($s['work_end_date'] ? pr_date($s['work_end_date']) : '-')); ?></td></tr>
<?php } ?>
    <tr><td><b>Mandor / Pelaksana</b></td><td><?php echo pr_e($s['foreman'] ?: '-'); ?></td></tr>
    <tr class="z"><td><b>Uraian Pekerjaan</b></td><td><?php echo pr_e($s['description'] ?: '-'); ?></td></tr>
<?php if (!empty($s['remark'])) { ?>
    <tr><td><b>Catatan</b></td><td><?php echo pr_e($s['remark']); ?></td></tr>
<?php } ?>
</table>

<?php if ($isSubcon && count($workItems)) { ?>
<h3>LINGKUP PEKERJAAN SUBKONTRAKTOR</h3>
<table class="rpt fx">
    <colgroup><col style="width:36px"><col style="width:85px"><col><col style="width:150px"><col style="width:80px"><col style="width:55px"><col style="width:100px"><col style="width:110px"><col style="width:85px"></colgroup>
    <tr><th>No</th><th>Kode</th><th>Uraian Pekerjaan</th><th>Task</th><th class="r">Qty</th><th>Sat</th><th class="r">Harga Satuan</th><th class="r">Jumlah</th><th>Material</th></tr>
<?php
    $wi = 0; $wiTotal = 0.0;
    $supMap = ['COMPANY' => 'Perusahaan', 'SUBCON' => 'Subkon', 'MIXED' => 'Campuran'];
    foreach ($workItems as $w) {
        $wiTotal += (float)$w['line_amount'];
        $supTxt = $supMap[$w['material_supply']] ?? $w['material_supply'];
        echo '<tr' . ($wi % 2 ? ' class="z"' : '') . '><td>' . (++$wi) . '</td><td>' . pr_e($w['work_code'] ?: '-') . '</td><td>' . pr_e($w['description']) . '</td>' .
             '<td>' . pr_e($w['task_name'] ?: '-') . '</td><td class="r">' . q4($w['contract_qty']) . '</td><td>' . pr_e($w['unit']) . '</td>' .
             '<td class="r">' . amt2($w['unit_price']) . '</td><td class="r"><b>' . amt2($w['line_amount']) . '</b></td><td>' . pr_e($supTxt) . '</td></tr>';
    }
    echo '<tr><td colspan="7" class="r"><b>Total Lingkup Pekerjaan</b></td><td class="r"><b>' . amt2($wiTotal) . '</b></td><td></td></tr>';
?>
</table>
<?php } ?>

<?php if (count($planGroups)) {
    $tNum = 0;
    foreach ($planGroups as $k => $grp) {
        if (!count($grp['rows']) && $k === 't0') continue;
        $tNum++;
        $meta = [];
        if (!empty($grp['schedule'])) $meta[] = 'Jadwal: <b>' . pr_e($grp['schedule']) . '</b>';
        if (!empty($grp['status'])) $meta[] = 'Status: <b>' . pr_e($grp['status']) . '</b>';
        $metaStr = count($meta) ? ' <span style="font-weight:normal; font-size:11px;">(' . implode(' | ', $meta) . ')</span>' : '';
?>
<h3><?php echo ($k === 't0' ? '' : 'TASK ' . $tNum . ': ') . pr_e($grp['name']) . $metaStr; ?></h3>
<table class="rpt fx">
    <colgroup><col style="width:36px"><col style="width:90px"><col><col style="width:105px"><col style="width:55px"><col style="width:165px"><col style="width:140px"></colgroup>
    <tr><th>No</th><th>Kode</th><th>Material</th><th class="r">Qty</th><th>Sat</th><th>Sumber</th><th>Catatan</th></tr>
<?php
        if (!count($grp['rows'])) {
            echo '<tr><td colspan="7" class="muted">Belum ada material untuk task ini.</td></tr>';
        } else {
            $mi = 0;
            foreach ($grp['rows'] as $m) {
                $srcLabel = ($m['supply_source'] === 'SUBCON') ? '<b>Subkon (dibawa subkon)</b>' : 'Perusahaan (stok gudang)';
                echo '<tr' . ($mi % 2 ? ' class="z"' : '') . '><td>' . (++$mi) . '</td><td>' . pr_e($m['material_code']) . '</td><td>' . pr_e($m['material_name']) . '</td>' .
                     '<td class="r"><b>' . q4($m['qty']) . '</b></td><td>' . pr_e($m['unit']) . '</td><td>' . $srcLabel . '</td><td>' . pr_e($m['notes']) . '</td></tr>';
            }
        }
?>
</table>
<?php } } ?>

<?php if (!$isSubcon || count($items)) { ?>
<h3>REKAP MATERIAL YANG DIIZINKAN KELUAR DARI GUDANG</h3>
<table class="rpt fx">
    <colgroup><col style="width:36px"><col style="width:90px"><col><col style="width:60px"><col style="width:110px"><col style="width:110px"><col style="width:110px"><col style="width:140px"></colgroup>
    <tr><th>No</th><th>Kode</th><th>Material</th><th>Sat</th><th class="r">Qty SPK</th><th class="r">Terpakai</th><th class="r">Sisa</th><th>Catatan</th></tr>
<?php
$i = 0;
foreach ($items as $it) {
    $u = isset($used[(int)$it['material_id']]) ? $used[(int)$it['material_id']] : 0.0;
    $q = (float)$it['qty'];
    echo '<tr' . ($i % 2 ? ' class="z"' : '') . '><td>' . (++$i) . '</td><td>' . pr_e($it['material_code']) . '</td><td>' . pr_e($it['material_name']) . '</td><td>' . pr_e($it['unit']) .
         '</td><td class="r">' . q4($q) . '</td><td class="r">' . q4($u) . '</td><td class="r">' . q4(max(0, $q - $u)) . '</td><td>' . pr_e($it['notes']) . '</td></tr>';
}
if (!count($items)) echo '<tr><td colspan="8" class="muted">Tidak ada item.</td></tr>';
?>
</table>
<?php } ?>

<table class="fx" style="width:100%; margin-top:40px; border-collapse:collapse; text-align:center">
    <colgroup><col><col><col></colgroup>
    <tr><td>Dibuat oleh</td><td>Disetujui oleh</td><td><?php echo $isSubcon ? 'Diterima oleh (Subkontraktor)' : 'Diterima oleh (Mandor)'; ?></td></tr>
    <tr><td style="height:80px"></td><td></td><td></td></tr>
    <tr><td>( ........................ )</td><td>( ........................ )</td><td>( <?php echo pr_e($isSubcon ? ($s['subcontractor_name'] ?: ($s['foreman'] ?: '........................')) : ($s['foreman'] ?: '........................')); ?> )</td></tr>
</table>
<?php pr_close(); ?>
