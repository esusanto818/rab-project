<?php
require_once __DIR__ . '/../php-func/function.all.php';
require_once __DIR__ . '/../php-class/crudClass.php';

$db = new crud();
// Cari ruko2
$st = $db->query("SELECT id, name FROM public.projects WHERE name ILIKE '%ruko2%'");
$ruko2 = $st->fetchAll(PDO::FETCH_ASSOC);

foreach ($ruko2 as $p) {
    echo "ID: {$p['id']}, Nama: {$p['name']}\n";

    // Cek budget_items
    $stBi = $db->prepare("SELECT count(*) as n FROM public.budget_items WHERE project_id = :id");
    $stBi->execute([':id' => $p['id']]);
    echo "  Items di budget_items: " . $stBi->fetchColumn() . "\n";

    // Cek tasks
    $stTk = $db->prepare("SELECT count(*) as n FROM public.project_tasks WHERE project_id = :id");
    $stTk->execute([':id' => $p['id']]);
    echo "  Tasks di project_tasks: " . $stTk->fetchColumn() . "\n";
}
?>