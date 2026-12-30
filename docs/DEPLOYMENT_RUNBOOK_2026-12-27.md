# RUNBOOK DEPLOYMENT 2026-12-27

## 1. Audit Kesiapan LIVE (Read-Only)
- **Constraint Check:** Database LIVE `proyekGMN` memiliki duplikat `(reference_type, reference_id)` yang bersifat sah (pencatatan terpisah antara Tagihan dan PPN).
- **Penanganan:** Skrip deduplikasi akan membedakan tipe referensi (menambahkan suffix `_ppn`) untuk menghindari data loss.
- **Pembersihan:** Menjalankan pembersihan data duplikat mutlak (ID ganda identik).

## 2. Inventaris File & Skrip Migrasi
### Daftar File Utama:
- **PHP/View:** `php-crud/grnCRD.php`, `php-crud/subconCRD.php`, `php-crud/warehouse.issuingCRD.php`, `php-crud/material_allocationCRD.php`, `php-crud/material.leftoverCRD.php`, `php-crud/subcon.invoiceCRD.php`
- **JS/Views:** `views/grn.php`, `views/subcon.php`, `views/warehouse.issuing.php`, `views/material_allocation.php`, `views/material.leftover.php`, `js/grn.js`, `js/subcon.js`, `css/app-theme.css`

### Skrip Migrasi SQL (Urutan Eksekusi):
1. `sql/migrations/2026-12-27_deduplicate_journal_entries.sql`
2. `sql/2026-12-19-create-project-readiness-tables.sql`
3. `sql/2026-12-18-create-project-material-allocations.sql`
4. `sql/2026-12-18-add-allocation-id-to-warehouse-issue.sql`
5. `sql/migrations/2026-12-27_cleanup_grn_rbac.sql`
6. `sql/migrations/2026-12-27_consolidate_grn.sql`

## 3. Runbook Eksekusi
### A. Persiapan (PENTING!)
1. `pg_dump --clean --if-exists -U <user> -d proyekGMN > /backup/proyekGMN_pre_deploy_20261227.sql`
2. `cp -rp /home/myadmin/proyekgmn /backup/proyekGMN_app_pre_deploy_20261227`

### B. Eksekusi
1. `rsync -av --exclude={'tests', 'docs', 'uploads', '.git', 'vendor', 'config.php', '.env', 'koneksi.php', 'db.php', 'config'} /home/myadmin/proyekgmn-dev/ /home/myadmin/proyekgmn/`
2. `psql -U <user> -d proyekGMN -f sql/migrations/2026-12-27_deduplicate_journal_entries.sql`
3. `psql -U <user> -d proyekGMN -f sql/2026-12-19-create-project-readiness-tables.sql`
4. `psql -U <user> -d proyekGMN -f sql/2026-12-18-create-project-material-allocations.sql`
5. `psql -U <user> -d proyekGMN -f sql/2026-12-18-add-allocation-id-to-warehouse-issue.sql`
6. `psql -U <user> -d proyekGMN -f sql/migrations/2026-12-27_cleanup_grn_rbac.sql`
7. `psql -U <user> -d proyekGMN -f sql/migrations/2026-12-27_consolidate_grn.sql`

### C. Verifikasi & Rollback
- **Verifikasi:** Jalankan skrip rekonsiliasi terhadap DB `proyekGMN`.
- **Rollback:**
  - Restore DB: `psql -U <user> -d proyekGMN < /backup/proyekGMN_pre_deploy_20261227.sql`
  - Restore App: `rsync -av /backup/proyekGMN_app_pre_deploy_20261227/ /home/myadmin/proyekgmn/`
