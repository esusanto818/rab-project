# PATCH LOG — MEDIUM Security/RBAC Findings

- **Tanggal:** 2026-12-06
- **Mode:** `APPROVED_PATCH` (user secara eksplisit menyetujui finding IDs & file pada permintaan ini)
- **Environment (terverifikasi sebelum write):**
  - PWD fisik: `/home/myadmin/proyekgmn-dev`; `git rev-parse --show-toplevel` = sama; branch = `dev`
  - Docroot DEV: `/var/www/html/rab-project/dev` -> symlink ke `/home/myadmin/proyekgmn-dev` (terkonfirmasi)
  - LIVE (`/home/myadmin/proyekgmn`, `/var/www/html/rab-project/live`) **tidak disentuh**
  - `scripts/dev_preflight.sh` exit 0, `CHECKOUT_MATCH=EXPECTED_DEV_PATH`
  - DB: koneksi aplikasi dibaca dari env `RAB_DB_*`/`DB_*` di `php-func/function.all.php`; default `proyekGMN`. **Tidak ada mutasi DB yang dijalankan pada patch ini** — seluruh pengujian bersifat read-only (SELECT menu, `php -l`, smoke test fungsi tanpa DB). Pengujian mutasi tetap harus memakai `proyekGMN_test` secara eksplisit.

## Finding yang dipatch

| ID | File | Perubahan | Status |
|---|---|---|---|
| GAP-RBAC-01 | `php-func/user.valid.php:153` | Tambah `'subcon.invoiceCRD.php' => array('subcon.invoice.php')` ke `$endpointAliases` (menu `subcon.invoice.php` = form_id 163, terverifikasi via SELECT read-only ke `proyekGMN_test`) | VERIFIED (diff + php -l) |
| MASS-001 (risk_level) | `php-crud/project.paymentCRD.php` | Audit kode: `risk_level` hanya **dibaca** dari `ai_variance_logs` (baris 207/233) dan ditulis oleh mesin analisis server (`pp_variance_payload`), **tidak ada** pembacaan `$_POST`/`$_REQUEST` untuk `risk_level` → tidak dapat di-override dari client. Tidak ada perubahan kode yang diperlukan; diverifikasi via grep (tidak ada `$_POST['risk_level']`). | VERIFIED (static) |
| MASS-002 (items) | `php-crud/project.paymentCRD.php` (save_payment, ±baris 634) | `json_decode` di-cast ke string; tambah validasi struktur ketat: `items` harus array, tiap elemen array dengan `invoice_id` & `amount_paid` numerik, selain itu response ditolak sebelum transaksi. Kepemilikan `invoice_id` terhadap `client_id` sudah diverifikasi via JOIN `projects` + prepared statement (`FOR UPDATE OF v`) dan pengecekan `(int)$inv['client_id'] !== $clientId` (sudah ada, dipertahankan, diberi komentar patch). | VERIFIED (diff + php -l + smoke test) |
| MASS-001/002 (supplier) | `php-crud/supplier.paymentCRD.php` | `SpNormalizeItems()` diperketat: non-array → Exception; elemen non-array / kunci non-numerik → Exception (sebelumnya di-skip/return kosong). `SpValidateAllocations()` kini memfilter `AND inv.supplier_id = :vsid` (parameterized) dan `SpLockInvoices()` mengunci dengan `AND supplier_id = :lsid` (anti-IDOR, parameterized). `arrItems` di-cast `(string)` saat json_decode di create & update. | VERIFIED (diff + php -l + smoke test) |
| ERROR-001 | `php-crud/supplier.paymentCRD.php` (catch create ±360, update ±498, delete ±563) | `$e->getMessage()` tidak lagi dikirim ke klien; dicatat via `error_log('[supplier.paymentCRD][task] ...')` dan klien menerima pesan generik ("Terjadi kesalahan ... Detail sudah dicatat di log server."). Exception bisnis terkendali (validasi input) tetap mengirim pesan ramah via path terpisah (tidak terpengaruh). | VERIFIED (diff + php -l + grep: tidak ada lagi `'message' => $e->getMessage()` yang tersisa) |
| ERROR-002 | `php-crud/purchaseinvoiceCRD.php:628` | Pola sama diterapkan pada outer catch: `error_log('[purchaseinvoiceCRD] ...')` + pesan generik ke klien (sebelumnya mengembalikan `$e->getMessage()` mentah). | VERIFIED (diff + php -l) |
| DEBUG-01 | `php-func/function.all.php:4-9` | Tambah `ini_set('display_errors','0')`, `ini_set('display_startup_errors','0')`, `ini_set('log_errors','1')` setelah `error_reporting(...)` — error tetap tercatat penuh ke log server, tidak pernah tampil di output HTTP. | VERIFIED (php -l + runtime check: dengan patch, `trigger_error` tidak muncul di output; tanpa patch muncul) |

## Backup (dibuat sebelum setiap edit, via `scripts/backup_file.sh`)

- `tmp_bak/20261206T151541Z-42167/php-func/user.valid.php.bak` (sha256 663d0afd…)
- `tmp_bak/20261206T151541Z-42178/php-crud/project.paymentCRD.php.bak` (sha256 c0ef1a75…)
- `tmp_bak/20261206T151541Z-42189/php-crud/supplier.paymentCRD.php.bak` (sha256 f859032e…)
- `tmp_bak/20261206T151541Z-42200/php-crud/purchaseinvoiceCRD.php.bak` (sha256 47d434a5…)
- `tmp_bak/20261206T151542Z-42211/php-func/function.all.php.bak` (sha256 aaa50f6e…)

## Verifikasi per-file (`scripts/verify_patch_diff.sh`)

Semua 5 file: **PASS** ("target differs from backup and git diff --check found no whitespace errors").

## Syntax check

`php -l` pada kelima file PHP hasil: **No syntax errors detected** (exit 0) untuk masing-masing.

## Pengujian perilaku (tanpa mutasi DB)

- Smoke test `SpNormalizeItems` (logika baru): input valid lolos; `invoice_id="abc"`, elemen scalar, `null` (json_decode gagal), dan duplikat **ditolak** dengan pesan yang jelas. — VERIFIED
- Smoke test validasi `items` ala `project.paymentCRD`: valid lolos; string non-numerik, kunci hilang, elemen scalar, dan non-array ditolak. — VERIFIED
- DEBUG-01 runtime: dengan `display_errors=0` + `log_errors=1`, `trigger_error()` **tidak muncul** di stdout; tanpa patch (display_errors=1) muncul. — VERIFIED
- **NOT_TESTED:** pengujian end-to-end HTTP terhadap endpoint (membutuhkan sesi login & server berjalan) dan pengujian mutasi data ke `proyekGMN_test` — tidak dijalankan pada sesi ini sesuai pembatasan read-only untuk DB.

## Catatan risiko / tindak lanjut

- Perubahan pesan error ke generik dapat menyulitkan debugging dari sisi klien; detail tetap tersedia di server log (`error_log`).
- `SpNormalizeItems` kini melempar Exception untuk input non-array — dipanggil di dalam blok try yang sudah menangani rollback, sehingga aman.
- Tidak ada perubahan skema, tidak ada DDL/DML, tidak ada commit/push/deploy, LIVE tidak tersentuh.
