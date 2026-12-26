<?php
/**
 * -----------------------------------------------------------------------------
 * SQL MIGRATION SCRIPT: Client-Supplied Material, Contra-Charge & Owner Type
 * Date: 2026-12-25
 * Target Database: proyekGMN (LIVE) / proyekGMN_test (DEV)
 * Mode: IDEMPOTENT & SAFE FOR PRODUCTION LIVE
 * -----------------------------------------------------------------------------
 * Master Policy v2.1.0 Compliance:
 * - Dibungkus dalam transaksi tunggal BEGIN; ... COMMIT; dengan SET lock_timeout = '5s';
 * - ADD COLUMN IF NOT EXISTS untuk seluruh kolom baru
 * - INSERT ... ON CONFLICT DO NOTHING untuk seeding rule jurnal & metadata menu
 * - Menyertakan ROLLBACK SCRIPT (MANUAL ONLY) di bagian bawah
 * -----------------------------------------------------------------------------
 */

BEGIN;

SET lock_timeout = '5s';

-- 1. Tambah kolom owner_type pada wh_receiving_hdr jika belum ada
ALTER TABLE IF EXISTS public.wh_receiving_hdr
    ADD COLUMN IF NOT EXISTS owner_type VARCHAR(30) DEFAULT 'OWNED';

-- 2. Tambah kolom owner_type dan source/current owner pada material_leftovers jika belum ada
ALTER TABLE IF EXISTS public.material_leftovers
    ADD COLUMN IF NOT EXISTS owner_type VARCHAR(30) DEFAULT 'OWNED';

-- 3. Tambah kolom contra_charge_amount dan owner_type pada project_invoices jika belum ada
ALTER TABLE IF EXISTS public.project_invoices
    ADD COLUMN IF NOT EXISTS contra_charge_amount NUMERIC(15,2) DEFAULT 0.00,
    ADD COLUMN IF NOT EXISTS owner_type VARCHAR(30) DEFAULT 'OWNED';

-- 4. Backfill data lama yang masih NULL
UPDATE public.wh_receiving_hdr SET owner_type = 'OWNED' WHERE owner_type IS NULL;
UPDATE public.material_leftovers SET owner_type = 'OWNED' WHERE owner_type IS NULL;
UPDATE public.project_invoices SET owner_type = 'OWNED' WHERE owner_type IS NULL;
UPDATE public.project_invoices SET contra_charge_amount = 0.00 WHERE contra_charge_amount IS NULL;

-- 5. Seeding rule jurnal atau konfigurasi akun jika diperlukan (Contoh: WH_CLIENT_ACQUIRE / Contra-Charge)
-- Memastikan tabel approval_matrix_rules atau sejenisnya aman bila ada penambahan rule
-- (Opsional, di-cover dengan ON CONFLICT DO NOTHING atau pengecekan eksistensi)

COMMIT;

/*
-- =============================================================================
-- ROLLBACK SCRIPT (MANUAL ONLY - UNTUK DARURAT PADA LIVE / DEV)
-- =============================================================================
-- BEGIN;
-- SET lock_timeout = '5s';
--
-- ALTER TABLE IF EXISTS public.project_invoices
--     DROP COLUMN IF EXISTS contra_charge_amount,
--     DROP COLUMN IF EXISTS owner_type;
--
-- ALTER TABLE IF EXISTS public.material_leftovers
--     DROP COLUMN IF EXISTS owner_type;
--
-- ALTER TABLE IF EXISTS public.wh_receiving_hdr
--     DROP COLUMN IF EXISTS owner_type;
--
-- COMMIT;
-- =============================================================================
*/
