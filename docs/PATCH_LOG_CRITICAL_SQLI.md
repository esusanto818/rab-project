# PATCH LOG — CRITICAL SQL Injection (SQLI-001, SQLI-002)

- **Date:** 2026-12-06
- **Mode:** APPROVED_PATCH (user-requested, bounded to 2 CRITICAL findings)
- **Environment (verified before write):**
  - `pwd -P` = `/home/myadmin/proyekgmn-dev`; git root = same; branch = `dev` → **DEV checkout confirmed** (LIVE `/home/myadmin/proyekgmn` tidak disentuh).
  - Target realpaths inside DEV root: `php-crud/invoiceCRD.php`, `php-crud/subcon.invoiceCRD.php` (verified via `realpath`).
  - DB source of truth `php-func/function.all.php`: koneksi via env `RAB_DB_*`/`DB_*`, default `proyekGMN`. **Tidak ada mutasi DB yang dijalankan**; hanya SELECT read-only ke `proyekGMN_test` untuk verifikasi skema.
  - PHP CLI 7.4 → tidak ada sintaks PHP 8 yang dipakai.

## Findings patched

### [SQLI-001] CRITICAL — `php-crud/invoiceCRD.php`
- **Lokasi lama:** baris 263–264 (case `delete`) dan baris 339–340 (`saveInvoice`, cabang update).
- **Masalah:** `$id` dari `$_POST['id']` diinterpolasi langsung ke SQL `DELETE FROM ... WHERE ... = {$id}` via `$db->query()` (tanpa prepared statement). Pada case `delete`, `$id = intval(...)` memang sudah integer, tetapi tetap memakai interpolasi string; pada `saveInvoice` update, `$db->update(..., "id = {$id}")` juga interpolasi.
- **Tabel:** nama tabel aktual yang dipakai seluruh file (dan LIVE) adalah `proyekoices` / `proyekoice_items` (bukan `proyekoices`/typo lain). **Tidak ada typo nama tabel** — baik di DEV maupun LIVE tidak ditemukan `proyekoice_items`/`proyekoices`. Catatan: tabel `proyekoices` memang tidak ada di `proyekGMN_test` saat ini (modul sales invoice tampaknya belum dimigrasikan ke test DB), namun nama tabel di kode konsisten dengan LIVE dan frontend (`js/invoice.js` memakai `invoice_no`), jadi tidak ada perubahan nama tabel.
- **Perbaikan (minimal, dalam scope SQLi + validasi ID):**
  1. Case `delete`: tambah validasi eksplisit `$id <= 0` → tolak dengan pesan error; kedua `DELETE` diganti `prepare()` + `execute(['id' => $id])` (PDO parameterized, driver memang PDO — `class crud extends PDO`).
  2. `saveInvoice` update: `$db->update(..., "id = {$id}")` diganti prepared `UPDATE` eksplisit dengan semua kolom header sebagai named parameter; `DELETE proyekoice_items` diganti prepared statement.
- **Business logic tidak berubah:** urutan delete (items lalu header), cek status draft, pesan respons, dan perilaku save/update sama persis.

### [SQLI-002] CRITICAL — `php-crud/subcon.invoiceCRD.php`
- **Lokasi lama:** baris 307 (case `save_invoice`, cabang update).
- **Masalah:** `$db->query("SELECT invoice_no FROM subcon_invoices WHERE id = {$id}")` — interpolasi langsung.
- **Skema diverifikasi (read-only, `proyekGMN_test`):** tabel `subcon_invoices` ada; kolom `id` integer PK, `invoice_no` varchar(30) unik. Tidak ada typo.
- **Perbaikan:** validasi `$id < 0` ditolak (nilai 0 valid karena berarti "create"); query diganti `$db->prepare("SELECT invoice_no FROM subcon_invoices WHERE id = :id")` + `execute([':id' => $id])`.

## Backup & verifikasi
- Backup pre-edit (via `scripts/backup_file.sh`, tidak menimpa backup lama):
  - `php-crud/invoiceCRD.php` → `/home/myadmin/proyekgmn-dev/tmp_bak/20261206T131227Z-31296/php-crud/invoiceCRD.php.bak` (sha256 `7ffb3d64…719e32c4`)
  - `php-crud/subcon.invoiceCRD.php` → `/home/myadmin/proyekgmn-dev/tmp_bak/20261206T131228Z-31308/php-crud/subcon.invoiceCRD.php.bak` (sha256 `7ddd3f30…a69e1`)
- `scripts/verify_patch_diff.sh <backup> <target>` → **PASS** untuk kedua file (diff ada, tidak kosong, tidak ada whitespace error).
- `php -l php-crud/invoiceCRD.php` → **No syntax errors detected**
- `php -l php-crud/subcon.invoiceCRD.php` → **No syntax errors detected**
- Scan sisa interpolasi variabel dalam string SQL pada kedua file: tidak ditemukan lagi pola `{$var}` di dalam query SQL (tersisa hanya `{$where}`/`{$set}` hasil helper internal yang sudah di-escape/parameterized, serta interpolasi di pesan non-SQL).

## Tes
- **Dijalankan:** `php -l` kedua file (VERIFIED), verifikasi diff (VERIFIED), inspeksi skema read-only ke `proyekGMN_test` (VERIFIED).
- **Tidak dijalankan (NOT_TESTED):** uji runtime end-to-end endpoint (perlu sesi login + FormAccess level 3/4 dan modul `proyekoices` di DB test). Tidak ada mutasi data/DB yang dilakukan; tidak ada DDL/DML dijalankan.

## Residu risiko / catatan
- `proyekoices`/`proyekoice_items` belum ada di `proyekGMN_test` — bila modul sales invoice diuji E2E, skema modul tersebut perlu dibuat di test DB terlebih dahulu (di luar scope patch ini, memerlukan approval migrasi).
- Tidak ada commit/push/deploy; tidak ada perubahan ke LIVE.
