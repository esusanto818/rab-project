<?php
require_once __DIR__ . '/../php-func/function.all.php';
require_once __DIR__ . '/../php-class/crudClass.php';

$db = new crud();
// Cari proyek dengan budget_items terbanyak atau yang baru dibuat
$st = $db->query("SELECT p.id, p.name, COUNT(bi.id) AS bi_count FROM public.projects p LEFT JOIN public.budget_items bi ON bi.project_id = p.id GROUP BY p.id, p.name ORDER BY p.id DESC LIMIT 10");
foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $p) {
    echo "ID: {$p['id']}, Nama: {$p['name']}, Budget Items: {$p['bi_count']}\n";
}
?>