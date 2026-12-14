# FAKTA KODE: purchase.planning
_(otomatis; jangan edit. Sumber: php-crud/purchase.planningCRD.php, 288 baris)_

## File terkait
- backend: `php-crud/purchase.planningCRD.php`
- js: `js/purchase.planning.js`
- view: `views/purchase.planning.php`

## Action/task yang tersedia
`check_inventory`, `list_projects`, `load_planning`

## Tabel DITULIS (verb@baris)

## Tabel DIBACA saja
`budget_items`, `materials`, `po_items`, `projects`, `purchase_orders`

## Autoposting / stok
- rule_code terlihat: -
- reference_type: -

## Status/literal yang dipakai
`Dibatalkan`


## Hubungan lintas modul (terdeteksi)
- include/require: -
- sessionStorage antar-halaman: `po_draft_from_planning`
- pindah halaman router?id=: 24

## Aturan validasi tertulis di kode (pesan error)
- baris 140: Proyek belum dipilih
- baris 196: Proyek belum dipilih.
- baris 200: Tidak ada material yang diperiksa.
- baris 284: Task tidak dikenali: 

## Transaksi DB
- BEGIN: 0, COMMIT: 0, ROLLBACK: 0
