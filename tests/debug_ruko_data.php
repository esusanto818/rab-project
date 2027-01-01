<?php
require_once __DIR__ . '/../php-func/function.all.php';
require_once __DIR__ . '/../php-class/crudClass.php';

$db = new crud();
$pid = 1;

// Cek budget_items
$stBi = $db->prepare("SELECT count(*) as n FROM public.budget_items WHERE project_id = :id");
$stBi->execute([':id' => $pid]);
echo "Items di budget_items: " . $stBi->fetchColumn() . "\n";

// Cek tasks
$stTk = $db->prepare("SELECT count(*) as n FROM public.project_tasks WHERE project_id = :id");
$stTk->execute([':id' => $pid]);
echo "Tasks di project_tasks: " . $stTk->fetchColumn() . "\n";

// Cek isi budget_items
$stItems = $db->prepare("SELECT item_name, category, qty_plan, unit_price_plan FROM public.budget_items WHERE project_id = :id");
$stItems->execute([':id' => $pid]);
foreach ($stItems->fetchAll(PDO::FETCH_ASSOC) as $i) {
    echo " - Item: {$i['item_name']}, Cat: {$i['category']}, Qty: {$i['qty_plan']}, Harga: {$i['unit_price_plan']}\n";
}
?>