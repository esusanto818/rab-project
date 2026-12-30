<?php
require_once __DIR__ . '/php-class/crudClass.php';
$db = new crud();

try {
    $sql = "ALTER TABLE public.material_out_items
            ADD COLUMN IF NOT EXISTS allocation_id INT REFERENCES project_material_allocations(id) ON DELETE SET NULL;
            CREATE INDEX IF NOT EXISTS idx_material_out_items_allocation ON public.material_out_items(allocation_id);";
    $db->query($sql);
    echo "SQL Executed Successfully.\n";

    // 1b. Registrasi Link 2 arah antara form 176 dan 144
    // Cek dulu apakah sudah ada
    $check = $db->prepare("SELECT COUNT(*) FROM m_form_links WHERE (form_id_1 = :f1 AND form_id_2 = :f2) OR (form_id_1 = :f2 AND form_id_2 = :f1)");
    $check->execute(['f1' => 176, 'f2' => 144]);
    if ($check->fetchColumn() == 0) {
        $db->insert('m_form_links', ['form_id_1' => 176, 'form_id_2' => 144]);
        $db->insert('m_form_links', ['form_id_1' => 144, 'form_id_2' => 176]);
        echo "Links registered.\n";
    } else {
        echo "Links already exist.\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
