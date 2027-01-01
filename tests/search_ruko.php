<?php
require_once __DIR__ . '/../php-func/function.all.php';
require_once __DIR__ . '/../php-class/crudClass.php';

$db = new crud();
$st = $db->prepare("SELECT id, name FROM public.projects WHERE name ILIKE :q");
$st->execute([':q' => '%ruko%']);
$ps = $st->fetchAll(PDO::FETCH_ASSOC);

if (empty($ps)) {
    echo "Tidak ditemukan proyek dengan nama mengandung 'ruko'.\n";
} else {
    foreach ($ps as $p) {
        echo "ID: {$p['id']}, Nama: '{$p['name']}'\n";
    }
}
?>