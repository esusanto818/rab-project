# FAKTA KODE: stock.card
_(otomatis; jangan edit. Sumber: php-crud/stock.cardCRD.php, 238 baris)_

## File terkait
- backend: `php-crud/stock.cardCRD.php`
- js: `js/stock.card.js`
- view: `views/stock.card.php`

## Action/task yang tersedia
`card`, `lookup_items`, `lookup_warehouses`, `snapshot`

## Tabel DITULIS (verb@baris)

## Tabel DIBACA saja
`materials`, `stock_movements`, `warehouses`

## Autoposting / stok
- rule_code terlihat: -
- reference_type: -

## Status/literal yang dipakai
-


## Hubungan lintas modul (terdeteksi)
- include/require: `../php-class/crudClass.php`, `../php-func/function.all.php`, `../php-func/function.stock.php`
- sessionStorage antar-halaman: -
- pindah halaman router?id=: -

## Aturan validasi tertulis di kode (pesan error)
- baris 44: Action tidak dikenali.
- baris 119: Item wajib dipilih.
- baris 124: Tanggal awal tidak boleh melebihi tanggal akhir.
- baris 185: Gudang wajib dipilih.
- baris 191: Gudang tidak ditemukan.
- baris 212: Data terlalu besar. Pilih rentang sinkron yang lebih pendek (mis. 30 hari).

## Transaksi DB
- BEGIN: 0, COMMIT: 0, ROLLBACK: 0
