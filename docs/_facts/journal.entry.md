# FAKTA KODE: journal.entry
_(otomatis; jangan edit. Sumber: php-crud/journal.entryCRD.php, 371 baris)_

## File terkait
- backend: `php-crud/journal.entryCRD.php`
- js: `js/journal.entry.js`
- view: `views/journal.entry.php`

## Action/task yang tersedia
`create`, `delete`, `post`, `read`, `read_edit`, `read_lines`, `reverse`, `update`

## Tabel DITULIS (verb@baris)
- `journal_entries`: INSERT@183, UPDATE@220, DELETE@253
- `journal_lines`: INSERT@207, DELETE@252, DELETE@355

## Tabel DIBACA saja
`accounting_periods`, `chart_of_accounts`

## Autoposting / stok
- rule_code terlihat: -
- reference_type: -

## Status/literal yang dipakai
`posted`, `reversed`


## Hubungan lintas modul (terdeteksi)
- include/require: -
- sessionStorage antar-halaman: -
- pindah halaman router?id=: -

## Aturan validasi tertulis di kode (pesan error)
- baris 162: ID jurnal tidak valid.
- baris 171: Hanya jurnal berstatus Posted yang bisa di-reverse.
- baris 178: Periode jurnal asal tidak ditemukan atau sudah ditutup; reverse tidak diizinkan.
- baris 199: Gagal membuat jurnal reversal.
- baris 204: Jurnal asal tidak memiliki detail; reversal dibatalkan.
- baris 222: Status jurnal asal berubah; reversal dibatalkan.
- baris 240: ID jurnal tidak valid.
- baris 247: Jurnal tidak ditemukan.
- baris 249: Hanya jurnal berstatus Draft yang boleh dihapus.
- baris 255: Jurnal gagal dihapus; status mungkin telah berubah.

## Transaksi DB
- BEGIN: 2, COMMIT: 2, ROLLBACK: 2
