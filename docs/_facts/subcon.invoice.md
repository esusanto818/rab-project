# FAKTA KODE: subcon.invoice
_(otomatis; jangan edit. Sumber: php-crud/subcon.invoiceCRD.php, 600 baris)_

## File terkait
- backend: `php-crud/subcon.invoiceCRD.php`
- js: `js/subcon.invoice.js`
- view: `views/subcon.invoice.php`

## Action/task yang tersedia
`approve_invoice`, `cancel_invoice`, `cancel_payment`, `list_accounts`, `list_contracts`, `list_invoices`, `list_progress`, `load_invoice`, `save_invoice`, `save_payment`, `update_invoice_status`

## Tabel DITULIS (verb@baris)
- `subcon_invoices`: INSERT@321, UPDATE@303, UPDATE@366, UPDATE@389, UPDATE@458, UPDATE@534
- `subcon_invoice_payments`: INSERT@524, UPDATE@568

## Tabel DIBACA saja
`chart_of_accounts`, `fiscal_config`, `journal_entries`, `m_user_system`, `subcon_contracts`, `subcon_progress`, `subcontractors`

## Autoposting / stok
- rule_code terlihat: -
- reference_type: -
- `AutoPostJournal(` @baris 60
- `ReverseJournalByReference(` @baris 455
- `ReverseJournalByReference(` @baris 565

## Status/literal yang dipakai
`Diajukan`, `Dibatalkan`, `Disetujui`, `Draft`


## Hubungan lintas modul (terdeteksi)
- include/require: -
- sessionStorage antar-halaman: -
- pindah halaman router?id=: -

## Aturan validasi tertulis di kode (pesan error)
- baris 61: Gagal posting jurnal 
- baris 259: ID invoice tidak valid.
- baris 269: Kontrak subkon wajib dipilih.
- baris 270: Tanggal invoice wajib diisi.
- baris 271: Total invoice harus lebih dari 0.
- baris 279: Kontrak subkon tidak ditemukan atau tidak berstatus Disetujui.
- baris 287: Prestasi tidak ditemukan atau belum disetujui.
- baris 292: Prestasi ini sudah di-invoice.
- baris 300: Invoice tidak ditemukan.
- baris 301: Hanya invoice Draft yang bisa diubah.
- baris 318: CreateRefNoDb() tidak tersedia.
- baris 351: Invoice tidak ditemukan.
- baris 355: Status {$inv[
- baris 386: Invoice tidak ditemukan.
- baris 387: Hanya invoice Diajukan yang bisa disetujui.
- baris 427: Alasan pembatalan minimal 5 karakter.
- baris 434: Invoice tidak ditemukan.
- baris 435: Invoice sudah dibatalkan.
- baris 448: Invoice tidak dapat dibatalkan: sudah memiliki pembayaran aktif
- baris 452: Invoice sudah ada pembayaran. Batalkan pembayaran dulu.
- baris 497: Invoice wajib dipilih.
- baris 498: Akun kas/bank wajib dipilih.
- baris 499: Jumlah pembayaran harus lebih dari 0.
- baris 500: Tanggal pembayaran wajib diisi.
- baris 507: Invoice tidak ditemukan.
- baris 508: Hanya invoice Disetujui yang bisa dibayar.
- baris 509: Invoice tidak sesuai kontrak.
- baris 517: Jumlah pembayaran melebihi sisa hutang invoice (sisa: 
- baris 521: CreateRefNoDb() tidak tersedia.
- baris 554: Alasan pembatalan minimal 5 karakter.
- baris 561: Pembayaran tidak ditemukan.
- baris 562: Pembayaran sudah dibatalkan.

## Transaksi DB
- BEGIN: 6, COMMIT: 6, ROLLBACK: 6
