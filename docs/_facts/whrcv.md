# FAKTA KODE: whrcv
_(otomatis; jangan edit. Sumber: php-crud/whrcvCRD.php, 433 baris)_

## File terkait
- backend: `php-crud/whrcvCRD.php`
- js: `js/whrcv.js`
- js: `js/whrcv.js`
- view: `views/whrcv.php`

## Action/task yang tersedia
`create`, `list`, `list_bin_locations`, `list_grn_receivable`, `list_warehouses`, `load_grn_dtl`, `read_edit`, `reverse`

## Tabel DITULIS (verb@baris)
- `wh_receiving_hdr`: INSERT@276, UPDATE@414
- `wh_receiving_dtl`: INSERT@327

## Tabel DIBACA saja
`bin_locations`, `budget_items`, `finance_settings`, `grn_dtl`, `grn_hdr`, `m_currency`, `m_suppliers`, `po_items`, `stock_movement_hdr`, `stock_movements`, `warehouses`

## Autoposting / stok
- rule_code terlihat: `GRN_RCV`
- reference_type: `wh_receiving`
- `PostStockMovement(` @baris 13
- `PostStockMovement(` @baris 344
- `AutoPostJournal(` @baris 363
- `ReverseStockMovementByReference(` @baris 410
- `ReverseJournalByReference(` @baris 411

## Status/literal yang dipakai
`open`, `partial`, `posted`, `reversed`


## Hubungan lintas modul (terdeteksi)
- include/require: -
- sessionStorage antar-halaman: -
- pindah halaman router?id=: -

## Aturan validasi tertulis di kode (pesan error)
- baris 195: Data tidak ditemukan
- baris 221: GRN belum dipilih
- baris 222: Gudang penerima belum dipilih
- baris 223: Minimal 1 item harus diisi qty diterima
- baris 228: Total qty diterima harus lebih dari 0
- baris 235: GRN tidak ditemukan
- baris 265: Ada Bin Location yang bukan milik gudang penerima.
- baris 273: Gagal generate No. Ref WH Rcv.
- baris 312: Baris GRN tidak ditemukan (grn_dtl_id=
- baris 314: Qty WH Rcv untuk {$it[
- baris 372: Gagal posting jurnal: 
- baris 388: ID WH Receiving tidak valid
- baris 395: Data tidak ditemukan atau sudah di-reverse
- baris 407: Pembatalan penerimaan gagal: stok barang dari penerimaan ini sudah terpakai
- baris 429: Task tidak dikenali: 

## Transaksi DB
- BEGIN: 4, COMMIT: 3, ROLLBACK: 2
