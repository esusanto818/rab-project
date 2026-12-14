# FAKTA KODE: m.fiscalperiod
_(otomatis; jangan edit. Sumber: php-crud/m.fiscalperiodCRD.php, 355 baris)_

## File terkait
- backend: `php-crud/m.fiscalperiodCRD.php`
- js: `js/m.fiscalperiod.js`
- view: `views/m.fiscalperiod.php`

## Action/task yang tersedia
`close`, `create`, `delete`, `read`, `read_edit`, `read_open`, `reopen`

## Tabel DITULIS (verb@baris)
- `accounting_periods`: INSERT@142, UPDATE@281, UPDATE@309, DELETE@338
- `journal_entries`: INSERT@250
- `journal_lines`: INSERT@267

## Tabel DIBACA saja
`chart_of_accounts`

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
- baris 264: Gagal membuat header jurnal penutup.

## Transaksi DB
- BEGIN: 2, COMMIT: 2, ROLLBACK: 2
