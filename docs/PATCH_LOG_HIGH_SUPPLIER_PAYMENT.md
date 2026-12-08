# PATCH LOG — HIGH Findings: Modul Supplier Payment

- **Tanggal:** 2026-12-06 (UTC)
- **Mode:** `APPROVED_PATCH` (2 temuan HIGH eksplisit disetujui pengguna)
- **Environment:** DEV checkout `/home/myadmin/proyekgmn-dev` (git branch `dev`, realpath terverifikasi, tidak ada symlink LIVE). Database uji: `proyekGMN_test` (diuji read-only + transaksi ROLLBACK; diverifikasi tidak ada data berubah permanen). PHP CLI 7.4.33.
- **File yang diubah:**
  - `php-crud/supplier.paymentCRD.php`
  - `js/supplier.payment.js`

## Backups (dibuat via `scripts/backup_file.sh` sebelum edit)

- `tmp_bak/20261206T134828Z-34604/php-crud/supplier.paymentCRD.php.bak` — SHA256 `43dde7f86c331d55a0a9512d8a094d1db4c7b0852e4e3762b458a019d41cf8e5`
- `tmp_bak/20261206T134829Z-34615/js/supplier.payment.js.bak` — SHA256 `181cc73c9024effd064c71de25b1d6c0c9b73377c2fa20e0899926cc81d8f2e2`

## Perubahan

### [IDOR-001] (High) — `php-crud/supplier.paymentCRD.php`

**Sebelum:** `SpLockInvoices()` menjalankan
`SELECT id FROM purchase_invoice_hdr WHERE id IN ($in) ORDER BY id FOR UPDATE`
 tanpa filter `supplier_id` — user bisa mengunci baris invoice milik supplier lain. Validasi kepemilikan di `SpValidateAllocations()` baru berjalan setelah lock dan pesan errornya (`milik supplier yang berbeda`) membocorkan eksistensi invoice milik supplier lain.

**Sesudah:**
1. `SpLockInvoices($db, $ids, $supplierId = 0)` — parameter baru opsional; bila `$supplierId > 0`, klausa `AND supplier_id = :lsid` ditambahkan ke query `FOR UPDATE` ( tetap parameterized via `SpInList` + named param).
2. `SpValidateAllocations()` memanggil `SpLockInvoices($db, $ids, $supplierId)` dan query validasi kini berisi `AND inv.supplier_id = :vsid`, sehingga invoice milik supplier lain tidak pernah masuk hasil sama sekali.
3. Pesan error diubah menjadi generik: `Invoice (id X) tidak ditemukan untuk supplier yang dipilih.` — tidak lagi membedakan "tidak ada" vs "milik supplier lain".

Semua SQL tetap fully parameterized (tidak ada string interpolation untuk nilai). Callers `update` (baris ~432) dan `delete` (baris ~541) memanggil `SpLockInvoices` tanpa argumen ketiga → perilaku lama terjaga (mengunci invoice lama milik pembayaran yang dihapus, yang memang harus dikunci apa pun suppliernya).

### [GAP-AP-01] (High) — `js/supplier.payment.js` + kontrak dengan backend

**Sebelum:** `js/supplier.payment.js:371` mengirim `params: { task: 'read_detail', payment_id: paymentId }`, sedangkan backend hanya mendefinisikan `case 'read_payment_detail'` → respons `Task tidak dikenali` → panel detail stuck "Memuat detail alokasi...".

**Sesudah:** task diselaraskan menjadi `'read_payment_detail'`. Kontrak JSON diverifikasi cocok 100%:
- Backend `case 'read_payment_detail'` (baris 70) mengembalikan `data[]` berisi: `invoice_no, supplier_invoice_no, invoice_date, total_amount, unpaid_amount, amount_paid`.
- Frontend `renderPaymentDetailPanel()` (baris 250) membaca tepat field-field tersebut (`r.invoice_no, r.supplier_invoice_no, r.invoice_date, r.total_amount, r.unpaid_amount, r.amount_paid`) — tidak ada perubahan field yang diperlukan.

## Verifikasi

| Pemeriksaan | Perintah | Hasil |
|---|---|---|
| Diff hygiene file PHP | `scripts/verify_patch_diff.sh <bak> php-crud/supplier.paymentCRD.php` | PASS (exit 0), SHA256 target `f859032e906f1e0da03f955f6001356e73761b20614638a5156c00d012f12279` |
| Diff hygiene file JS | `scripts/verify_patch_diff.sh <bak> js/supplier.payment.js` | PASS (exit 0), SHA256 target `d253e58cb7780713ffba93dc305cda6b20d0876db954699d29772fae4f7e40bf` |
| PHP syntax | `php -l php-crud/supplier.paymentCRD.php` | `No syntax errors detected` (exit 0) |
| JS syntax | `node --check js/supplier.payment.js` | OK (exit 0) |
| Uji IDOR fungsional (proyekGMN_test, transaksi + ROLLBACK) | skrip PHP sementara `/tmp/sp_test/test_idor2.php` | 4/4 skenario PASS: invoice supplier lain ditolak dengan pesan generik; invoice milik supplier yang sama diterima; invoice fiktif ditolak; alokasi campuran ditolak |
| Kebersihan DB setelah uji | `SELECT count(*) FROM purchase_invoice_hdr` sebelum/sesudah rollback + cek dummy `TEST-IDOR-TMP` | count kembali ke 1, tidak ada baris dummy tersisa — **tidak ada data berubah permanen** |
| Diff review | `git diff` kedua file | 2 file berubah, +17/-7, tidak ada file lain tersentuh, tidak ada secrets |

## Status pengujian

- **IDOR-001: VERIFIED** — patch terbukti menolak alokasi invoice milik supplier lain pada level lock (`FOR UPDATE`) maupun validasi, dengan pesan generik (anti-enumeration). Diuji terhadap `proyekGMN_test` via transaksi rollback.
- **GAP-AP-01: VERIFIED (kontrak statis + syntax)** — nama task kini sama persis antara frontend (`read_payment_detail`) dan backend (`case 'read_payment_detail'`); field JSON sudah cocok. **NOT_TESTED secara runtime end-to-end** (belum ada server HTTP uji yang berjalan untuk klik grid sungguhan) — direkomendasikan uji manual: pilih satu baris di grid utama modul Supplier Payment, pastikan panel detail menampilkan tabel alokasi invoice, bukan "Memuat detail alokasi...".
- End-to-end create/update/delete payment via HTTP: **NOT_TESTED** (memerlukan sesi login + server uji; tidak dijalankan pada patch ini).

## Risiko tersisa / catatan

- Perilaku `SpLockInvoices` tanpa argumen supplier (dipakai saat update/delete untuk invoice lama) sengaja dipertahankan agar tetap mengunci semua invoice yang relevan dengan pembayaran yang sedang diubah — ini bukan IDOR karena invoice tersebut sudah tercatat pada pembayaran itu sendiri.
- Tidak ada perubahan pada CSS, schema, RBAC, atau logika bisnis lain sesuai fase CSS-first.
- Tidak ada commit/push/deploy yang dilakukan.
