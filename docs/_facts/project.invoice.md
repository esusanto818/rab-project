# FAKTA KODE: project.invoice
_(otomatis; jangan edit. Sumber: php-crud/project.invoiceCRD.php, 737 baris)_

## File terkait
- backend: `php-crud/project.invoiceCRD.php`
- js: `js/project.invoice.js`
- view: `views/project.invoice.php`

## Action/task yang tersedia
`delete_invoice`, `draft`, `list_clients`, `list_invoices`, `list_projects`, `load_invoice`, `open`, `overdue`, `paid`, `partial`, `release_invoice`, `release_invoices`, `released`, `save_invoice`, `unpaid`, `unrelease_invoice`, `update_faktur_pajak`

## Tabel DITULIS (verb@baris)
- `project_invoices`: INSERT@540, DELETE@682

## Tabel DIBACA saja
`accounting_periods`, `clients`, `fiscal_config`, `journal_entries`, `m_employee`, `m_user_system`, `project_payment_items`, `project_payments`, `projects`

## Autoposting / stok
- rule_code terlihat: `PROJECT_INVOICE`, `PROJECT_RETENTION`
- reference_type: -
- `AutoPostJournal(` @baris 103
- `AutoPostJournal(` @baris 110
- `AutoPostJournal(` @baris 118
- `ReverseJournalByReference(` @baris 521
- `ReverseJournalByReference(` @baris 647
- `ReverseJournalByReference(` @baris 681

## Status/literal yang dipakai
`open`, `paid`, `partial`, `posted`, `released`


## Hubungan lintas modul (terdeteksi)
- include/require: -
- sessionStorage antar-halaman: -
- pindah halaman router?id=: -

## Aturan validasi tertulis di kode (pesan error)
- baris 78: Catatan penerbitan terlalu panjang (maksimal 200 karakter).
- baris 80: Catatan penerbitan terlalu panjang (maksimal 200 karakter).
- baris 107: Gagal posting jurnal penagihan: 
- baris 114: Gagal posting jurnal retensi proyek: 
- baris 122: Gagal posting jurnal PPN Keluaran: 
- baris 147: Tidak ada periode akuntansi yang mencakup tanggal {$journalDate} (invoice {$invNo}). Buat periode-nya dulu di menu Fiscal Period.
- baris 150: Periode akuntansi untuk tanggal {$journalDate} sudah ditutup. Invoice {$invNo} tidak dapat diterbitkan.
- baris 160: No. faktur pajak {$fpNo} sudah dipakai invoice {$dup}.
- baris 190: Invoice tidak ditemukan.
- baris 192: Invoice {$inv[
- baris 195: Invoice {$inv[
- baris 444: Persentase retensi harus antara 0 - 100.
- baris 450: Proyek wajib dipilih.
- baris 451: Nama termin wajib diisi.
- baris 452: Tanggal invoice tidak valid.
- baris 453: Tanggal jatuh tempo tidak valid.
- baris 454: Jatuh tempo tidak boleh lebih awal dari tanggal invoice.
- baris 455: Persentase harus antara 0 - 100.
- baris 456: Tarif PPN harus antara 0 - 100%.
- baris 457: Tanggal faktur pajak tidak valid.
- baris 458: Isi no. faktur pajak, atau kosongkan tanggalnya.
- baris 465: Proyek tidak ditemukan.
- baris 466: Proyek tidak termasuk client yang dipilih.
- baris 474: Invoice tidak ditemukan.
- baris 475: Proyek invoice tidak dapat diganti. Hapus lalu terbitkan ulang bila salah proyek.
- baris 477: Invoice {$inv[
- baris 480: Invoice {$inv[
- baris 485: Nilai invoice (DPP) harus lebih dari 0.
- baris 493: Total tagihan DPP (
- baris 515: Total akumulasi termin invoice (
- baris 537: CreateRefNoDb() tidak tersedia.
- baris 574: Invoice wajib dipilih.
- baris 575: Tanggal terbit tidak valid.
- baris 604: Tidak ada invoice yang dipilih untuk diterbitkan.
- baris 606: Tanggal terbit tidak valid.
- baris 636: Invoice wajib dipilih.
- baris 640: Invoice tidak ditemukan.
- baris 642: Invoice {$inv[
- baris 645: Invoice {$inv[
- baris 674: Invoice tidak ditemukan.
- baris 676: Invoice {$inv[
- baris 679: Invoice {$inv[
- baris 703: Tanggal faktur pajak tidak valid.
- baris 704: No. faktur pajak maksimal 30 karakter.
- baris 705: Isi no. faktur pajak, atau kosongkan tanggalnya.
- baris 709: Invoice tidak ditemukan.
- baris 710: Invoice {$inv[

## Transaksi DB
- BEGIN: 6, COMMIT: 6, ROLLBACK: 9
