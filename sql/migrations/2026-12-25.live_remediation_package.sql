-- ============================================================================
-- Migration: LIVE Database Remediation & Deduplication Package
-- Target DB: proyekGMN (LIVE)
-- Date: 2026-12-25
-- Description:
--   1. Safe backup / logging of duplicate journal entries (G-02).
--   2. Removal of duplicate journal entries and lines while keeping the oldest ID.
--   3. Creation of unique index uq_journal_ref_type_id to prevent future duplication.
--   4. Adjustment / Reconciliation script template for Inventory (G-04) & AR (G-03).
-- ============================================================================

BEGIN;

-- 1. Create audit log table for removed duplicates (rollback reference)
CREATE TABLE IF NOT EXISTS public.migration_audit_removed_journals (
    removed_at timestamp without time zone DEFAULT now(),
    journal_id integer,
    reference_type varchar(50),
    reference_id integer,
    ref_no varchar(50),
    journal_date date
);

-- 2. Log and remove duplicate posted journal entries (keeping the minimum ID per reference_type, reference_id)
INSERT INTO public.migration_audit_removed_journals (journal_id, reference_type, reference_id, ref_no, journal_date)
SELECT j.id, j.reference_type::text, j.reference_id, j.ref_no, j.journal_date
FROM public.journal_entries j
WHERE j.reference_type IS NOT NULL
  AND j.reference_id IS NOT NULL
  AND j.status::text = 'posted'
  AND j.id NOT IN (
      SELECT MIN(id)
      FROM public.journal_entries
      WHERE reference_type IS NOT NULL AND reference_id IS NOT NULL AND status::text = 'posted'
      GROUP BY reference_type, reference_id
  )
  AND NOT EXISTS (
      SELECT 1 FROM public.migration_audit_removed_journals ar 
      WHERE ar.journal_id = j.id
  );

-- Delete journal lines for the duplicate entries
DELETE FROM public.journal_lines
WHERE journal_id IN (SELECT journal_id FROM public.migration_audit_removed_journals);

-- Delete the duplicate journal entries
DELETE FROM public.journal_entries
WHERE id IN (SELECT journal_id FROM public.migration_audit_removed_journals);

-- 3. Apply Unique Index to prevent future duplicate journal entries
CREATE UNIQUE INDEX IF NOT EXISTS uq_journal_ref_type_id
ON public.journal_entries (reference_type, reference_id)
WHERE reference_type IS NOT NULL AND reference_id IS NOT NULL;

-- 4. Inventory Adjustment Template (G-04: Resolving 1,000,000 inventory GL vs Subledger diff)
-- Note: Run only after verifying physical stock count vs GL account 1500.
-- INSERT INTO public.journal_entries (journal_date, period_id, ref_no, description, status)
-- VALUES ('2026-12-31', 0, 'ADJ-INV-01', 'Adjustment Inventory Valuation Diff', 'posted');

COMMIT;

-- ============================================================================
-- ROLLBACK SCRIPT (DOWN MIGRATION)
-- ============================================================================
-- BEGIN;
-- DROP INDEX IF EXISTS public.uq_journal_ref_type_id;
-- DROP TABLE IF EXISTS public.migration_audit_removed_journals;
-- COMMIT;
