# FAKTA KODE: stock.opname
_(otomatis; jangan edit. Sumber: php-crud/stock.opnameCRD.php, 385 baris)_

## File terkait
- backend: `php-crud/stock.opnameCRD.php`
- js: `js/stock.opname.js`
- view: `views/stock.opname.php`

## Action/task yang tersedia
`approve`, `cancel`, `detail`, `list`, `lookup_materials`, `lookup_warehouses`, `refresh`, `save`, `snapshot`, `submit`

## Tabel DITULIS (verb@baris)
- `stock_opname_hdr`: INSERT@232, UPDATE@225, UPDATE@280, UPDATE@299, UPDATE@351, UPDATE@381
- `stock_opname_dtl`: INSERT@243, UPDATE@297, UPDATE@335, UPDATE@345, UPDATE@379, DELETE@226

## Tabel DIBACA saja
`journal_entries`, `m_user_system`, `materials`, `stock_movements`, `warehouses`

## Autoposting / stok
- rule_code terlihat: `STOCK_ADJ_GAIN`, `STOCK_ADJ_LOSS`
- reference_type: `stock_adjustment`
- `WhPostMovement(` @baris 332
- `WhPostMovement(` @baris 340
- `JrnPost(` @baris 349
- `JrnPost(` @baris 350
- `JrnReverseByRef(` @baris 377
- `WhDeleteMovementsByRef(` @baris 378

## Status/literal yang dipakai
`Diajukan`, `Dibatalkan`, `Disetujui`, `Draft`


## Hubungan lintas modul (terdeteksi)
- include/require: `../php-class/crudClass.php`, `../php-func/function.all.php`, `../php-func/function.stock.php`, `../php-func/journal.stock.php`
- sessionStorage antar-halaman: -
- pindah halaman router?id=: -

## Aturan validasi tertulis di kode (pesan error)
- baris 68: Action tidak dikenali.
- baris 96: Dokumen opname tidak ditemukan.
- baris 132: ID dokumen tidak valid.
- baris 143: Dokumen opname tidak ditemukan.
- baris 180: Gudang wajib dipilih.
- baris 202: Gudang wajib dipilih.
- baris 204: Gudang tidak ditemukan / tidak aktif.
- baris 205: Tambahkan minimal satu material.
- baris 210: Material pada detail tidak valid.
- baris 211: Material yang sama tidak boleh muncul dua kali dalam satu opname.
- baris 213: Qty hitung tidak boleh negatif.
- baris 215: Alasan selisih tidak valid.
- baris 223: Hanya opname berstatus Draft yang dapat diubah.
- baris 224: Gudang tidak dapat diubah. Batalkan dokumen ini lalu buat opname baru.
- baris 230: Gudang ini masih punya opname berjalan (
- baris 238: Material ID 
- baris 263: Alasan selisih wajib dipilih untuk 
- baris 266: Biaya satuan wajib diisi (> 0) untuk selisih lebih 
- baris 269: Belum ada material yang dihitung. Isi qty hitung minimal satu baris.
- baris 278: Hanya opname berstatus Draft yang dapat diajukan.
- baris 291: Refresh hanya untuk opname Draft / Diajukan.
- baris 310: Hanya opname berstatus Diajukan yang dapat disetujui.
- baris 312: Penyetuju harus user lain selain pengaju opname.
- baris 362: Alasan pembatalan wajib diisi (minimal 5 karakter).
- baris 365: Dokumen sudah dibatalkan.
- baris 374: Tidak dapat dibatalkan: stok lebih 

## Transaksi DB
- BEGIN: 5, COMMIT: 5, ROLLBACK: 2
