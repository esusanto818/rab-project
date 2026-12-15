---
description: ERP Full Cycle Orchestrator - Audit, Patch, Test, and Document all 6 ERP cycles (RAB/BOQ, Procurement, Warehouse, Subcontractor, Client Billing, Auto-Journal) sequentially with 6GB RAM constraint
argument-hint: [all | audit | patch | test] - Default: all
---

# ERP Full Cycle Orchestrator

**Mode:** Sequential Execution (RAM 6GB, 1 agent at a time, NO PARALLEL)

## Usage
- `/erp-full-cycle all` → Run Fase 1-4 complete
- `/erp-full-cycle audit` → Only Fase 1 (DB-Code Audit)
- `/erp-full-cycle patch` → Only Fase 2 (Apply patches from ERP_GAP_AUDIT.md)
- `/erp-full-cycle test` → Only Fase 3 & 4 (QA Test + Documentation)

## Execution Phases

### FASE 1: AUDIT (db-code-auditor)
Mengaudit 6 siklus ERP konstruksi di database `proyekGMN_test` dan `/php-crud/`:
1. **RAB/BOQ Budget Control** - Budget vs Actual, approval workflow
2. **Procurement PR-PO** - Purchase request to order validation
3. **Warehouse 3-Way Matching & Costing** - GRN, Stock, GI reconciliation
4. **Subcontractor Progress & Retensi** - Progress claim, retention handling
5. **Client Billing/AR/AP/PPN** - Invoice to payment flow
6. **Auto-Journal Debit=Kredit** - Double-entry accounting validation

**Output:** `docs/ERP_GAP_AUDIT.md`

---

### FASE 2: PATCH (fullstack-patcher)
Menerbal temuan CRITICAL & HIGH secara bertahap:
- Maksimal 5 file per batch
- Backup wajib (`scripts/backup_file.sh`)
- Verifikasi diff (`scripts/verify_patch_diff.sh`) + `php -l`
- Pakai `pg_query_params`, transaksi `BEGIN/COMMIT`, `FOR UPDATE`
- **DILARANG** ubah Frozen Dashboard Palette

---

### FASE 3: TEST (qa-test-engineer)
Membuat & menjalankan skrip uji E2E otomatis:
- File: `tests/e2e_erp_integrity.php`
- Mode: `BEGIN ... ROLLBACK` (tidak merusak data)
- Uji: Normal flow + violation scenarios (over-budget, double-GRN)

---

### FASE 4: DOCS & COMMIT (tech-writer)
- Perbarui dokumentasi di `/home/myadmin/proyekgmn-dev/docs/`
- Jalankan `php -l` semua file PHP
- Jalankan `git diff --check`
- Commit rapi ke branch `dev`

---

## Hard Gates (Master Policy v2.1.0)
- LIVE PATH STRICTLY READ-ONLY: `/home/myadmin/proyekgmn`
- Pre-Write Verification: `pwd -P`, branch `dev`, DB `proyekGMN_test`
- CSS Phase Gate aktif - prioritaskan CSS sebelum logic