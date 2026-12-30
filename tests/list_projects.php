<?php
require_once __DIR__ . '/../php-func/function.all.php';
require_once __DIR__ . '/../php-class/crudClass.php';

$db = new crud();
$st = $db->query("SELECT id, name FROM public.projects ORDER BY id DESC LIMIT 5");
$projects = $st->fetchAll(PDO::FETCH_ASSOC);
foreach ($projects as $p) {
    echo "ID: {$p['id']}, Nama: {$p['name']}\n";
}
?>