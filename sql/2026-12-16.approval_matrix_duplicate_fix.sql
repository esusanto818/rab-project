-- ============================================================================
-- Approval Matrix Duplicate Fix
-- Tanggal: 2026-12-16
-- Database: proyekGMN_test
-- ============================================================================
-- Tujuan: Menghapus duplikat approval_matrix_rules dan menambahkan constraint
-- agar tidak pernah terduplikasi lagi.
-- ============================================================================

-- 1. Hapus duplikat approval_matrix_rules
-- Keep only the first (lowest id) record per (module_code, rule_name) combination
-- This removes all duplicate rules, keeping only the original
DELETE FROM approval_matrix_rules
WHERE id NOT IN (
    SELECT MIN(id)
    FROM approval_matrix_rules
    GROUP BY module_code, rule_name
);

-- 2. Tambahkan UNIQUE INDEX untuk mencegah duplikat di masa depan
-- (Jika sudah ada, CREATE INDEX IF NOT EXISTS akan melewatkannya)
CREATE UNIQUE INDEX IF NOT EXISTS idx_approval_rules_unique
ON approval_matrix_rules (module_code, rule_name);

-- 3. Verifikasi hasil - query untuk mengecek bahwa tidak ada duplikat lagi
-- SELECT module_code, rule_name, COUNT(*) as count
-- FROM approval_matrix_rules
-- GROUP BY module_code, rule_name
-- HAVING COUNT(*) > 1;

-- 4. Verifikasi data yang tersisa
-- SELECT * FROM approval_matrix_rules ORDER BY module_code, rule_name;

-- ============================================================================
-- END OF FIX
-- ============================================================================