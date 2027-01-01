-- Pembersihan Menu & RBAC untuk Smart GRN & Warehouse Receiving
-- Menonaktifkan menu lama tanpa menghapus riwayat transaksi

UPDATE m_form_name
SET active = false
WHERE php_url IN ('smart_grn.php', 'whrcv.php', 'warehouse.receiving.php');

-- Hapus atau nonaktifkan akses untuk menu yang dinonaktifkan
DELETE FROM m_user_access_menu
WHERE form_id IN (
    SELECT id FROM m_form_name WHERE active = false AND php_url IN ('smart_grn.php', 'whrcv.php', 'warehouse.receiving.php')
);

DELETE FROM m_role_access_menu
WHERE form_id IN (
    SELECT id FROM m_form_name WHERE active = false AND php_url IN ('smart_grn.php', 'whrcv.php', 'warehouse.receiving.php')
);
