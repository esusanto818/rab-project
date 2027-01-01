<?php
require_once __DIR__ . '/../php-class/crudClass.php';
$db = new crud();

echo "--- Tahap 1: Cek & Migrasi --- \n";
// Gunakan query langsung via PDO
$res = $db->query("SELECT column_name FROM information_schema.columns WHERE table_name='material_out_items' AND column_name='allocation_id'");
if (!$res || $res->rowCount() === 0) {
    echo "Menjalankan migrasi SQL...\n";
    $sql = file_get_contents(__DIR__ . '/../sql/2026-12-18-add-allocation-id-to-warehouse-issue.sql');
    $db->exec($sql);
} else {
    echo "Kolom allocation_id sudah ada.\n";
}

echo "\n--- Tahap 2: Simulasi Transaksi ---\n";
try {
    $db->beginTransaction();

    $db->exec("INSERT INTO project_material_allocations (project_id, material_id, qty_allocated, qty_issued, status, allocation_date)
                VALUES (1, 1, 100, 0, 'active', '2026-12-18')");
    $allocId = (int)$db->lastInsertId('project_material_allocations_id_seq');

    $row = $db->query("SELECT SUM(qty_allocated - qty_issued) as saldo FROM project_material_allocations WHERE id=$allocId")->fetch();
    if ($row['saldo'] < 10) throw new Exception("Saldo kurang");

    $db->exec("UPDATE project_material_allocations SET qty_issued = qty_issued + 10 WHERE id=$allocId");

    $check = $db->query("SELECT qty_issued FROM project_material_allocations WHERE id=$allocId")->fetch();
    echo "qty_issued setelah issue: " . $check['qty_issued'] . "\n";

    $db->exec("UPDATE project_material_allocations SET qty_issued = qty_issued - 10 WHERE id=$allocId");

    $final = $db->query("SELECT qty_issued FROM project_material_allocations WHERE id=$allocId")->fetch();
    echo "qty_issued setelah reverse: " . $final['qty_issued'] . "\n";

    echo "Simulasi sukses.\n";
    $db->rollBack();
} catch (Exception $e) {
    $db->rollBack();
    echo "Simulasi gagal: " . $e->getMessage() . "\n";
}
?>