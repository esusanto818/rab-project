-- ============================================================================
-- Skrip Migrasi Idempoten: Dedup & Unique Reference Journal Entries
-- Target: Memastikan tidak ada (reference_type, reference_id) ganda di journal_entries
-- sehingga unique constraint uq_journal_ref_type_id dapat diterapkan.
-- ============================================================================

BEGIN;

-- 1. Hapus entri yang 100% identik
DELETE FROM journal_entries a USING journal_entries b
WHERE a.id > b.id
  AND a.reference_type = b.reference_type
  AND a.reference_id = b.reference_id
  AND a.description = b.description
  AND a.total_debit = b.total_debit
  AND a.total_credit = b.total_credit;

-- 2. Untuk duplikat yang berbeda isi (Tagihan + PPN), kita bedakan reference_type-nya
-- Menggunakan suffix '_ppn' untuk baris yang mengandung deskripsi 'PPN'
UPDATE journal_entries
SET reference_type = reference_type || '_ppn'
WHERE id IN (
    SELECT id FROM (
        SELECT id, ROW_NUMBER() OVER (PARTITION BY reference_type, reference_id ORDER BY id) as rn
        FROM journal_entries
        WHERE (reference_type, reference_id) IN (
            SELECT reference_type, reference_id
            FROM journal_entries
            GROUP BY reference_type, reference_id
            HAVING count(*) > 1
        )
    ) t WHERE t.rn > 1
) AND (description ILIKE '%PPN%' OR description ILIKE '%Pajak%');

-- 3. Verifikasi akhir: Harus mengembalikan 0
DO $$
BEGIN
    IF (SELECT count(*) FROM (
            SELECT reference_type, reference_id, count(*)
            FROM journal_entries
            GROUP BY reference_type, reference_id
            HAVING count(*) > 1
        ) t) > 0 THEN
        RAISE EXCEPTION 'Masih terdapat duplikat reference_type/reference_id setelah deduplikasi!';
    END IF;
END $$;

COMMIT;
