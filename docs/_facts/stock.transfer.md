# FAKTA KODE: stock.transfer
_(otomatis; jangan edit. Sumber: php-crud/stock.transferCRD.php, 175 baris)_

## File terkait
- backend: `php-crud/stock.transferCRD.php`
- js: `js/stock.transfer.js`
- view: `views/stock.transfer.php`

## Action/task yang tersedia
`detail`, `list`, `lookup_items`, `lookup_warehouses`, `reverse`, `save`

## Tabel DITULIS (verb@baris)
- `stock_transfer_hdr`: INSERT@135, UPDATE@170
- `stock_transfer_dtl`: INSERT@152

## Tabel DIBACA saja
`materials`, `stock_movements`, `warehouses`

## Autoposting / stok
- rule_code terlihat: -
- reference_type: -
- `WhPostMovement(` @baris 154
- `WhPostMovement(` @baris 155
- `WhDeleteMovementsByRef(` @baris 172

## Status/literal yang dipakai
`posted`, `reversed`


## Hubungan lintas modul (terdeteksi)
- include/require: `../php-class/crudClass.php`, `../php-func/function.all.php`, `../php-func/function.stock.php`
- sessionStorage antar-halaman: -
- pindah halaman router?id=: -

## Aturan validasi tertulis di kode (pesan error)
- baris 41: Action tidak dikenali.
- baris 82: ID dokumen tidak valid.
- baris 119: Gudang asal dan tujuan wajib dipilih.
- baris 120: Gudang asal dan tujuan tidak boleh sama.
- baris 122: Gudang asal / tujuan tidak ditemukan atau tidak aktif.
- baris 128: Item pada detail tidak valid.
- baris 129: Qty transfer harus lebih besar dari 0.
- baris 148: Qty transfer 
- baris 165: ID dokumen tidak valid.
- baris 168: Dokumen tidak ditemukan.
- baris 169: Hanya dokumen berstatus posted yang dapat di-reverse.

## Transaksi DB
- BEGIN: 2, COMMIT: 2, ROLLBACK: 2
