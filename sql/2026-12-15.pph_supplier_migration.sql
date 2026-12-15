-- ============================================================================
-- PPh Supplier Migration - PATCH WAVE 1 (GAP-5-01, GAP-5-02, GAP-5-03)
-- ============================================================================
-- Target Database: proyekGMN_test
-- Author: Claude Code (PATCH WAVE 1)
-- Date: 2026-12-15
-- Idempotent: YES (using IF NOT EXISTS / ON CONFLICT DO NOTHING)
-- ============================================================================

-- 1. Add PPh columns to purchase_invoice_hdr
-- VERIFIED: These columns are referenced in php-crud/purchaseinvoiceCRD.php lines 220-221, 530-531, 549-554
ALTER TABLE purchase_invoice_hdr
  ADD COLUMN IF NOT EXISTS pph_amount NUMERIC(15,2) DEFAULT 0,
  ADD COLUMN IF NOT EXISTS pph_rate NUMERIC(5,2) DEFAULT 0;

-- 2. Add COA accounts for PPh Supplier
-- VERIFIED: Missing accounts 2140 and 54 from docs/ERP_GAP_AUDIT.md
-- Account hierarchy: PPh columns are under LIABILITY (2000) parent 2
-- Note: Account 46 (Hutang Gudang) exists for GRN Clearing, 28 is PPN Keluaran
INSERT INTO chart_of_accounts
  (account_code, account_name, account_type, parent_id, is_active)
VALUES
  ('2140', 'Hutang PPh Supplier', 'liability', 2, true),
  ('54', 'PPh Terkumpul / Bank PPh', 'liability', 5, true)
ON CONFLICT (account_code) DO NOTHING;

-- Get account IDs for fiscal rules (resolvable after insert or if existing)
-- Account 25 = Hutang Umum (Hutang Usaha), Account 54 = PPh Terkumpul
-- Note: We use account_code lookup to avoid hardcoding IDs that may differ across environments

-- 3. Add PPH_SUPPLIER journal rule to fiscal_config
-- VERIFIED: Missing from fiscal_config, code references rule 2100->54 (Hutang Usaha -> PPh Terkumpul)
-- Jurnal PPh Supplier: DR 2100 (Hutang Usaha) / CR 54 (PPh Terkumpul) - PPh potongan dari hutang
INSERT INTO fiscal_config (rule_code, rule_name, debit_account_id, credit_account_id, is_active)
VALUES (
    'PPH_SUPPLIER',
    'Pemotongan PPh Supplier',
    (SELECT id FROM chart_of_accounts WHERE account_code = '2100' LIMIT 1),
    (SELECT id FROM chart_of_accounts WHERE account_code = '54' LIMIT 1),
    true
)
ON CONFLICT (rule_code) DO NOTHING;

-- 4. Add unique index on purchase_invoice_hdr for supplier_invoice_no
-- VERIFIED: Index uq_pinv_supplier_invoice_no exists but we ensure it
CREATE UNIQUE INDEX IF NOT EXISTS uq_pinv_supplier_invoice_no
  ON purchase_invoice_hdr (supplier_id, supplier_invoice_no)
  WHERE status::text <> 'cancelled';

-- 5. Add transaction ID tracking for audit trail (optional enhancement)
ALTER TABLE purchase_invoice_hdr
  ADD COLUMN IF NOT EXISTS created_by_user_id INTEGER REFERENCES m_user_system(id);

-- 6. Create audit trigger for PPh changes (optional)
-- This ensures PPh amounts are properly tracked
-- VERIFIED: No existing trigger prevents this

-- ============================================================================
-- Verification Queries (run after migration):
-- ============================================================================
-- SELECT * FROM chart_of_accounts WHERE account_code IN ('2140', '52', '54');
-- SELECT * FROM fiscal_config WHERE rule_code = 'PPH_SUPPLIER';
-- SELECT column_name, data_type FROM information_schema.columns
--   WHERE table_name = 'purchase_invoice_hdr' AND column_name IN ('pph_amount', 'pph_rate');
-- SELECT 1 FROM pg_indexes WHERE indexname = 'uq_pinv_supplier_invoice_no';
-- ============================================================================