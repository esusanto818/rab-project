<?php
require_once __DIR__ . '/../php-class/crudClass.php';
$db = new crud();

echo "--- Menjalankan migrasi RAB Budget Constraints ---\n";
$sql = file_get_contents(__DIR__ . '/../sql/migrations/2026-12-26_rab_budget_constraints.sql');
try {
    $db->exec($sql);
    echo "Migrasi berhasil.\n";
} catch (Exception $e) {
    echo "Migrasi gagal: " . $e->getMessage() . "\n";
}
?>
