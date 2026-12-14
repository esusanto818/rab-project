# FAKTA KODE: project.payment
_(otomatis; jangan edit. Sumber: php-crud/project.paymentCRD.php, 972 baris)_

## File terkait
- backend: `php-crud/project.paymentCRD.php`
- js: `js/project.payment.js`
- view: `views/project.payment.php`

## Action/task yang tersedia
`analyze_project_variance`, `delete_payment`, `delete_termin`, `get_client_deposit`, `get_exchange_rate`, `latest_project_variance`, `list_account_options`, `list_client_options`, `list_currencies`, `list_outstanding`, `list_payments`, `list_project_options`, `load_payment`, `save_payment`, `save_termin`, `update_faktur_pajak`

## Tabel DITULIS (verb@baris)
- `project_invoices`: INSERT@472, UPDATE@775, UPDATE@916, DELETE@842
- `project_payments`: INSERT@762, DELETE@922
- `project_payment_items`: INSERT@774, DELETE@921

## Tabel DIBACA saja
`ai_variance_logs`, `chart_of_accounts`, `clients`, `journal_entries`, `m_currency`, `m_employee`, `m_user_system`, `projects`, `tax_exchange_rate_dtl`, `tax_exchange_rate_hdr`

## Autoposting / stok
- rule_code terlihat: `PROJECT_INVOICE`
- reference_type: -
- `AutoPostJournal(` @baris 149
- `AutoPostJournal(` @baris 160
- `AutoPostJournal(` @baris 800
- `ReverseJournalByReference(` @baris 841
- `ReverseJournalByReference(` @baris 920

## Status/literal yang dipakai
`released`


## Hubungan lintas modul (terdeteksi)
- include/require: -
- sessionStorage antar-halaman: -
- pindah halaman router?id=: -

## Aturan validasi tertulis di kode (pesan error)
- baris 157: Gagal posting jurnal penagihan: 
- baris 168: Gagal posting jurnal PPN Keluaran: 
- baris 442: Proyek wajib dipilih.
- baris 443: Nama termin wajib diisi.
- baris 444: Tanggal termin tidak valid.
- baris 445: Persentase harus antara 0 - 100.
- baris 446: Tarif PPN harus antara 0 - 100%.
- baris 447: Tanggal faktur pajak tidak valid.
- baris 454: Proyek tidak ditemukan.
- baris 455: Proyek tidak termasuk client yang dipilih.
- baris 459: Nilai termin harus lebih dari 0.
- baris 466: Total termin DPP (
- baris 469: CreateRefNo() tidak tersedia.
- baris 652: Tanggal pembayaran tidak valid.
- baris 653: Client wajib dipilih.
- baris 654: Metode pembayaran tidak valid.
- baris 655: Alokasikan pembayaran ke minimal satu termin.
- baris 661: Client tidak ditemukan.
- baris 669: Mata uang tidak ditemukan.
- baris 673: Kurs {$curRow[
- baris 678: Akun kas/bank tidak ditemukan.
- baris 692: {$no}: termin dan nilai bayar (> 0) wajib diisi.
- baris 693: {$no}: termin dobel.
- baris 698: {$no}: termin tidak ditemukan.
- baris 701: {$no}: termin {$inv[
- baris 703: {$no}: termin {$inv[
- baris 710: Termin {$inv[
- baris 723: Deposit client tidak cukup (tersedia 
- baris 724: Deposit yang dipakai melebihi total alokasi termin.
- baris 729: Jumlah diterima tidak valid.
- baris 738: Kas diterima + deposit lebih kecil dari total alokasi termin.
- baris 742: Jumlah diterima harus lebih dari 0.
- baris 750: Jumlah diterima lebih kecil dari total alokasi termin.
- baris 757: Akun Kas/Bank wajib dipilih.
- baris 758: CreateRefNo() tidak tersedia.
- baris 801: Gagal posting jurnal: 
- baris 832: Termin tidak ditemukan.
- baris 833: Termin bukan milik client yang dipilih.
- baris 838: Termin {$inv[
- baris 864: Tanggal faktur pajak tidak valid.
- baris 865: No. faktur pajak maksimal 30 karakter.
- baris 866: Isi no. faktur pajak, atau kosongkan tanggalnya.
- baris 875: Termin tidak ditemukan.
- baris 876: Termin bukan milik client yang dipilih.
- baris 877: Termin {$inv[
- baris 883: No. faktur pajak {$fpNo} sudah dipakai termin {$dup}.
- baris 910: Pembayaran tidak ditemukan.
- baris 926: Pembayaran ini tidak bisa dihapus: deposit yang dihasilkannya sudah dipakai pembayaran lain (kekurangan 

## Transaksi DB
- BEGIN: 5, COMMIT: 5, ROLLBACK: 8
