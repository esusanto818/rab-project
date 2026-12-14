# FAKTA KODE: leftover
_(otomatis; jangan edit. Sumber: php-crud/leftoverCRD.php, 220 baris)_

## File terkait
- backend: `php-crud/leftoverCRD.php`

## Action/task yang tersedia
`approve_transaction`, `create_lot`, `create_transaction`, `list_lots`, `load_lot`, `post_transaction`

## Tabel DITULIS (verb@baris)
- `spk_material_leftover_lots`: INSERT@83
- `spk_material_leftover_transactions`: INSERT@142, UPDATE@182, UPDATE@204

## Tabel DIBACA saja
`materials`, `projects`, `subcontractors`

## Autoposting / stok
- rule_code terlihat: -
- reference_type: -

## Status/literal yang dipakai
-


## Hubungan lintas modul (terdeteksi)
- include/require: `../php-class/crudClass.php`, `../php-func/function.all.php`
- sessionStorage antar-halaman: -
- pindah halaman router?id=: -

## Aturan validasi tertulis di kode (pesan error)
- baris 180: Hanya transaksi DRAFT yang bisa di-approve.
- baris 201: Transaksi harus berstatus APPROVED untuk diposting.

## Transaksi DB
- BEGIN: 4, COMMIT: 4, ROLLBACK: 4
