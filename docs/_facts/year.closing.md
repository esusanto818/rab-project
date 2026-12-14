# FAKTA KODE: year.closing
_(otomatis; jangan edit. Sumber: php-crud/year.closingCRD.php, 431 baris)_

## File terkait
- backend: `php-crud/year.closingCRD.php`
- js: `js/year.closing.js`
- view: `views/year.closing.php`

## Action/task yang tersedia
`delete_closing`, `list_accounts`, `list_closings`, `list_years`, `preview`, `save_closing`

## Tabel DITULIS (verb@baris)
- `journal_entries`: INSERT@327
- `journal_lines`: INSERT@335
- `year_closing`: INSERT@362, DELETE@409
- `accounting_periods`: UPDATE@357, UPDATE@405

## Tabel DIBACA saja
`chart_of_accounts`, `journal_date`

## Autoposting / stok
- rule_code terlihat: -
- reference_type: -
- `ReverseJournalByReference(` @baris 408

## Status/literal yang dipakai
`closed`, `posted`, `reversed`


## Hubungan lintas modul (terdeteksi)
- include/require: -
- sessionStorage antar-halaman: -
- pindah halaman router?id=: -

## Aturan validasi tertulis di kode (pesan error)
- baris 176: Akun terpilih tidak valid / tidak bersaldo pada tahun ini (ID 
- baris 196: Akun Laba Ditahan tidak ditemukan.
- baris 197: Akun penampung laba harus bertipe ekuitas (equity).
- baris 198: Akun penampung laba tidak aktif.
- baris 248: Tahun buku tidak valid.
- baris 306: Tahun buku tidak valid.
- baris 307: Pilih minimal satu akun yang akan ditutup.
- baris 314: Tahun {$year} belum berakhir. Konfirmasi diperlukan untuk menutup lebih awal.
- baris 317: Tidak ada saldo pendapatan / beban pada tahun {$year}.
- baris 319: Pilih minimal satu akun yang akan ditutup.
- baris 348: Jurnal penutup tidak seimbang (
- baris 394: Data penutupan tidak ditemukan.
- baris 400: Hanya penutupan tahun terakhir yang dapat dibuka kembali. Buka kembali tahun yang lebih baru terlebih dahulu.

## Transaksi DB
- BEGIN: 2, COMMIT: 2, ROLLBACK: 3
