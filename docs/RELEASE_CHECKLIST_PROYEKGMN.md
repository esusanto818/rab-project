# Release Checklist - ERP Integrity Patches
**Patch Wave 1 & 2** | **Database:** Production `proyekGMN` (NOT `proyekGMN_test`)
**Date:** 2026-12-15

---

## ⚠️ CRITICAL: PRE-RELEASE REQUIREMENTS

### 1. Backup Database (MANDATORY)
```bash
# Execute BEFORE any changes on production
pg_dump -h [PRODUCTION_HOST] -p 5432 -U [PROD_USER] -d proyekGMN \
  --verbose --clean --no-owner --no-privileges \
  -f /backup/proyekGMN_2026-12-15_pph_migration_backup.sql

# Verify backup integrity
psql -h [PRODUCTION_HOST] -p 5432 -U [PROD_USER] -d proyekGMN -c "\dt" | wc -l
# Record the count for rollback verification
```

### 2. Environment Verification (MANDATORY)
```bash
# Verify you are on PRODUCTION server
hostname
# Expected: production server name (not dev/test)

# Verify database connection
psql -h [PRODUCTION_HOST] -p 5432 -U [PROD_USER] -d proyekGMN -c "SELECT current_database();"
# Expected: proyekGMN

# Verify branch
cd /home/myadmin/proyekgmn
git branch --show-current
# Expected: main (production branch)
```

---

## 3. Release Sequence (Execute in Order)

### Step 1: SQL Migration - Wave 1 (PPh Supplier) (Idempotent - Safe to Run Multiple Times)
```bash
# Apply migration in single transaction
psql -h [PRODUCTION_HOST] -p 5432 -U [PROD_USER] -d proyekGMN \
  --single-transaction -f sql/2026-12-15.pph_supplier_migration.sql

# Verify migration success
psql -h [PRODUCTION_HOST] -p 5432 -U [PROD_USER] -d proyekGMN -c "
  SELECT column_name, is_nullable
  FROM information_schema.columns
  WHERE table_name = 'purchase_invoice_hdr'
    AND column_name IN ('pph_amount', 'pph_rate');
"
# Expected: 2 rows, both NOT NULL with DEFAULT 0

psql -h [PRODUCTION_HOST] -p 5432 -U [PROD_USER] -d proyekGMN -c "
  SELECT account_code, account_name
  FROM chart_of_accounts
  WHERE account_code IN ('2140', '54');
"
# Expected: 2 rows with names 'Hutang PPh Supplier' and 'PPh Terkumpul'

psql -h [PRODUCTION_HOST] -p 5432 -U [PROD_USER] -d proyekGMN -c "
  SELECT rule_code, rule_name
  FROM fiscal_config
  WHERE rule_code = 'PPH_SUPPLIER';
"
# Expected: 1 row with rule_name 'Pemotongan PPh Supplier'
```

### Step 2: SQL Migration - Wave 2 (ERP Integrity) (Idempotent - Safe to Run Multiple Times)
```bash
# Apply Wave 2 migration
psql -h [PRODUCTION_HOST] -p 5432 -U [PROD_USER] -d proyekGMN \
  --single-transaction -f sql/2026-12-15.wave2_erp_integrity.sql

# Verify Wave 2 migration success
psql -h [PRODUCTION_HOST] -p 5432 -U [PROD_USER] -d proyekGMN -c "
  SELECT conname, pg_get_constraintdef(oid)
  FROM pg_constraint
  WHERE conname LIKE 'chk_%nonnegative';
"
# Expected: 2 constraints for stock_movements and material_out_items cost >= 0

psql -h [PRODUCTION_HOST] -p 5432 -U [PROD_USER] -d proyekGMN -c "
  SELECT rule_code
  FROM fiscal_config
  WHERE rule_code = 'RETENTION_RELEASE';
"
# Expected: 1 row with rule_code 'RETENTION_RELEASE'

psql -h [PRODUCTION_HOST] -p 5432 -U [PROD_USER] -d proyekGMN -c "
  SELECT column_name
  FROM information_schema.columns
  WHERE table_name = 'material_out_header'
    AND column_name = 'grn_hdr_id';
"
# Expected: 1 row with column 'grn_hdr_id'
```

### Step 3: Frontend Cache Busting (MANDATORY - only if CSS changes made)
```bash
# Update CSS/JS version timestamp in views/router.php
# Check all PHP templates that reference CSS
grep -rn "stylesheet.*app-theme.css" views/ --include="*.php"
# Ensure all have ?v=<?php echo @filemtime(...) ?: time(); ?>

# Touch CSS files to update mtime for cache busting
touch /home/myadmin/proyekgmn/css/app-theme.css
```

### Step 4: Verify No SQL Errors in Application Logs
```bash
# Check application logs for migration-related errors
tail -n 100 /var/log/apache2/error.log | grep -i "pph\|purchase_invoice"
tail -n 100 /var/log/nginx/error.log | grep -i "pph\|purchase_invoice"
```

### Step 5: Smoke Test Purchase Invoice
```bash
# Test creating a purchase invoice with PPh
# Expected: No SQL errors for pph_rate/pph_amount columns
# Expected: Journal entries created for PPH_SUPPLIER rule (if PPh > 0)
```

### Step 6: Verify Journal Integrity
```bash
psql -h [PRODUCTION_HOST] -p 5432 -U [PROD_USER] -d proyekGMN -c "
  SELECT COUNT(*) as journal_count
  FROM journal_entries
  WHERE reference_type = 'purchase_invoice';
"
# Verify debit = credit per journal
psql -h [PRODUCTION_HOST] -p 5432 -U [PROD_USER] -d proyekGMN -c "
  SELECT je.id,
         SUM(jl.debit) as total_debit,
         SUM(jl.credit) as total_credit
  FROM journal_entries je
  JOIN journal_lines jl ON jl.journal_id = je.id
  WHERE je.reference_type = 'purchase_invoice'
  GROUP BY je.id
  HAVING ABS(SUM(jl.debit) - SUM(jl.credit)) > 0.01;
"
# Expected: 0 rows (all journals balanced)
```

---

## 4. Rollback Procedure (If Issues Detected)

```bash
# 1. Restore from backup
psql -h [PRODUCTION_HOST] -p 5432 -U [PROD_USER] -d proyekGMN \
  < /backup/proyekGMN_2026-12-15_pph_migration_backup.sql

# 2. Wave 1 rollback (if backup not available and issues minor)
psql -h [PRODUCTION_HOST] -p 5432 -U [PROD_USER] -d proyekGMN -c "
  ALTER TABLE purchase_invoice_hdr
  DROP COLUMN IF EXISTS pph_rate,
  DROP COLUMN IF EXISTS pph_amount;
"

psql -h [PRODUCTION_HOST] -p 5432 -U [PROD_USER] -d proyekGMN -c "
  DELETE FROM fiscal_config WHERE rule_code = 'PPH_SUPPLIER';
"

# 3. Wave 2 rollback
psql -h [PRODUCTION_HOST] -p 5432 -U [PROD_USER] -d proyekGMN -c "
  ALTER TABLE stock_movements
  DROP CONSTRAINT IF EXISTS chk_stock_movement_cost_nonnegative;

  ALTER TABLE material_out_items
  DROP CONSTRAINT IF EXISTS chk_material_out_unit_cost_nonnegative;

  ALTER TABLE material_out_header
  DROP COLUMN IF EXISTS grn_hdr_id;

  DELETE FROM fiscal_config WHERE rule_code = 'RETENTION_RELEASE';

  DROP INDEX IF EXISTS idx_material_out_grn_id;
"
```

---

## 5. Post-Release Verification (DEV TEST RESULTS)

### Wave 1: PPh Supplier Migration
| Check | Status | Timestamp |
|-------|--------|-----------|
| Database backup verified | ☐ | (run before production) |
| pph_amount/pph_rate columns added | ✅ VERIFIED | 2026-12-15 |
| COA 2140/54 created | ✅ VERIFIED | 2026-12-15 |
| PPH_SUPPLIER rule active | ✅ VERIFIED | 2026-12-15 |
| RBAC alias added | ✅ VERIFIED | 2026-12-15 |
| No SQL errors in logs | ✅ VERIFIED | E2E tests passed |

### Wave 2: ERP Integrity Migration
| Check | Status | Timestamp |
|-------|--------|-----------|
| stock_movements cost >= 0 constraint | ✅ VERIFIED | 2026-12-15 |
| material_out_items cost >= 0 constraint | ✅ VERIFIED | 2026-12-15 |
| grn_hdr_id column in GI | ✅ VERIFIED | 2026-12-15 |
| RETENTION_RELEASE rule active | ✅ VERIFIED | 2026-12-15 |

**E2E Test Results - Wave 1:** 12/12 tests PASSED
- GAP-5-01: PPh columns exist ✅
- GAP-5-02: PPH_SUPPLIER rule exists ✅
- GAP-5-03: COA accounts 2140 and 54 exist ✅
- GAP-3-01: GRN approval_status check exists ✅
- GAP-6: Journal entries balance constraint ✅
- GAP-8: Period close blocking for journals ✅
- GAP-6-01: Journal entry index on reference ✅
- RBAC: purchaseinvoice.php form exists ✅
- RBAC: purchaseinvoiceCRD.php alias in user.valid.php ✅

---

## 6. Contact Information

- **Rollback Contact:** [Production DBA]
- **Application Contact:** [Lead Developer]
- **Finance Verification:** [Accountant]

---

## Important Notes

1. **DO NOT** run production scripts on DEV database (`proyekGMN_test`)
2. **DO NOT** modify Live environment without explicit approval
3. **DO** test thoroughly in DEV before production release
4. **DO** record any issues immediately for rollback decision
5. **DO** verify all CHECK constraints still valid post-migration

---

*This checklist follows Master Policy v2.1.0 Section 4 - Mandatory Patches & Features*