# FAKTA KODE: subcon.progress
_(otomatis; jangan edit. Sumber: php-crud/subcon.progressCRD.php, 285 baris)_

## File terkait
- backend: `php-crud/subcon.progressCRD.php`
- js: `js/subcon.progress.js`
- view: `views/subcon.progress.php`

## Action/task yang tersedia
`approve_inspection`, `get_progress_items`, `list_inspections`, `load_inspection`, `save_progress_draft`

## Tabel DITULIS (verb@baris)
- `subcon_inspections`: INSERT@158
- `subcon_inspection_items`: INSERT@170

## Tabel DIBACA saja
`spk_work_items`, `subcon_contracts`, `subcon_progress`, `subcon_progress_qty_items`, `subcontractors`

## Autoposting / stok
- rule_code terlihat: -
- reference_type: -

## Status/literal yang dipakai
-


## Hubungan lintas modul (terdeteksi)
- include/require: -
- sessionStorage antar-halaman: -
- pindah halaman router?id=: -

## Aturan validasi tertulis di kode (pesan error)
- baris 149: Data work item tidak ditemukan untuk klaim.
- baris 152: Klaim melebihi kontrak! Kontrak: {$res[

## Transaksi DB
- BEGIN: 1, COMMIT: 1, ROLLBACK: 2
