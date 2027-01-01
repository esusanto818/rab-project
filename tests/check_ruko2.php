<?php
require_once __DIR__ . '/../php-func/function.all.php';
require_once __DIR__ . '/../php-class/crudClass.php';

$db = new crud();
$st = $db->prepare("SELECT p.id, p.name FROM public.projects p WHERE p.name ILIKE :q");
$st->execute([':q' => '%ruko2%']);
$proj = $st->fetch(PDO::FETCH_ASSOC);

if (!$proj) {
    echo "Proyek ruko2 tidak ditemukan.\n";
    exit;
}
$pid = (int)$proj['id'];
echo "Proyek ID: {$pid}, Nama: {$proj['name']}\n";

$stBi = $db->prepare("SELECT COUNT(*) AS n, SUM(qty_plan * unit_price_plan) AS total FROM public.budget_items WHERE project_id = :pid");
$stBi->execute([':pid' => $pid]);
$bi = $stBi->fetch(PDO::FETCH_ASSOC);
echo "Jumlah budget_items: {$bi['n']}, Total nilai RAB: {$bi['total']}\n";

$stTasks = $db->prepare("SELECT id, task_name FROM public.project_tasks WHERE project_id = :pid");
$stTasks->execute([':pid' => $pid]);
$tasks = $stTasks->fetchAll(PDO::FETCH_ASSOC);
echo "Jumlah project_tasks: " . count($tasks) . "\n";
foreach ($tasks as $t) {
    echo " - Task: {$t['task_name']} (ID: {$t['id']})\n";
    $stTm = $db->prepare("SELECT COUNT(*) AS n FROM public.task_materials WHERE task_id = :tid");
    $stTm->execute([':tid' => $t['id']]);
    echo "   Alokasi task_materials: " . $stTm->fetchColumn() . "\n";
}
?>