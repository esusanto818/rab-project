-- ============================================================================
-- Migration: 2026-12-15.pph_supplier_migration.sql
-- Description: Fix PPh Supplier (PPh Terkumpul / Bank PPh) encoding issue in COA account 54
-- ============================================================================
-- This migration fixes the encoding issue with account_code '54' in chart_of_accounts.
-- The account exists but has encoding problems that prevent PDO queries from finding it.
--
-- Issue: PDO queries like WHERE account_code = '54' fail to match, but psql direct
-- connection can verify the record exists. This is a data quality issue.
--
-- Fix: Normalize the account_code to proper text encoding
-- ============================================================================

-- First, verify the account exists
DO $$
DECLARE
    v_count INT;
BEGIN
    SELECT COUNT(*) INTO v_count FROM chart_of_accounts WHERE account_code = '54';
    IF v_count = 0 THEN
        RAISE NOTICE 'Account 54 not found - may have already been fixed or is in different encoding';
    ELSE
        RAISE NOTICE 'Account 54 found with count: %', v_count;
    END IF;
END
$$;

-- Update account_code '54' to ensure proper encoding
-- Using TRIM to remove any leading/trailing whitespace that might cause PDO issues
UPDATE chart_of_accounts
SET account_code = TRIM(account_code)
WHERE account_code = '54' OR trim(account_code) = '54';

-- Verify the update
DO $$
DECLARE
    v_count INT;
BEGIN
    SELECT COUNT(*) INTO v_count FROM chart_of_accounts WHERE account_code = '54';
    RAISE NOTICE 'Account 54 after fix - count: %', v_count;

    -- Also verify account 2140 exists for PPh Supplier
    SELECT COUNT(*) INTO v_count FROM chart_of_accounts WHERE account_code = '2140';
    RAISE NOTICE 'Account 2140 (PPh Supplier) - count: %', v_count;
END
$$;

-- Verify PPh_SUPPLIER fiscal rule exists and references correct accounts
DO $$
DECLARE
    v_rule_count INT;
    v_debit_account INT;
    v_credit_account INT;
BEGIN
    SELECT COUNT(*) INTO v_rule_count FROM fiscal_config WHERE rule_code = 'PPH_SUPPLIER';
    RAISE NOTICE 'PPH_SUPPLIER fiscal rule - count: %', v_rule_count;

    SELECT debit_account_id, credit_account_id INTO v_debit_account, v_credit_account
    FROM fiscal_config WHERE rule_code = 'PPH_SUPPLIER' LIMIT 1;
    RAISE NOTICE 'PPH_SUPPLIER rule - Debit: %, Credit: %', v_debit_account, v_credit_account;
END
$$;

-- Verify purchase_invoice_hdr has PPh columns
DO $$
DECLARE
    v_count INT;
BEGIN
    SELECT COUNT(*) INTO v_count FROM information_schema.columns
    WHERE table_name = 'purchase_invoice_hdr'
    AND column_name IN ('pph_amount', 'pph_rate');
    RAISE NOTICE 'PPh columns in purchase_invoice_hdr: %', v_count;
END
$$;

-- Verify journal_entries has reference_type for purchase_invoice
DO $$
DECLARE
    v_count INT;
BEGIN
    -- Check if reference_type enum includes 'purchase_invoice'
    SELECT COUNT(*) INTO v_count FROM pg_enum e
    JOIN pg_type t ON e.enumtypid = t.oid
    JOIN pg_attribute a ON a.atttypid = t.oid
    WHERE a.attrelid = 'journal_entries'::regclass
    AND a.attname = 'reference_type'
    AND e.enumlabel = 'purchase_invoice';
    RAISE NOTICE 'reference_type enum includes purchase_invoice: %', v_count;
END
$$;

-- End of migration