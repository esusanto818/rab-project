# FAKTA KODE: material.leftover
_(otomatis; jangan edit. Sumber: php-crud/material.leftoverCRD.php, 371 baris)_

## File terkait
- backend: `php-crud/material.leftoverCRD.php`
- js: `js/material.leftover.js`
- view: `views/material.leftover.php`

## Action/task yang tersedia
`detail`, `list`, `lookup_materials`, `lookup_projects`, `lookup_warehouses`, `position`, `reverse`, `save`

## Tabel DITULIS (verb@baris)
- `material_leftover_header`: INSERT@270, UPDATE@348
- `material_leftover_items`: INSERT@276
- `stock_movements`: INSERT@278, DELETE@347

## Tabel DIBACA saja
`budget_items`, `journal_entries`, `material_out_items`, `materials`, `projects`, `warehouses`

## Autoposting / stok
- rule_code terlihat: -
- reference_type: -
- `AutoPostJournal(` @baris 302
- `ReverseJournalByReference(` @baris 346

## Status/literal yang dipakai
`posted`, `reversed`


## Hubungan lintas modul (terdeteksi)
- include/require: -
- sessionStorage antar-halaman: -
- pindah halaman router?id=: -

## Aturan validasi tertulis di kode (pesan error)
- baris 178: ID dokumen tidak valid.
- baris 241: Proyek wajib dipilih.
- baris 242: Gudang tujuan wajib dipilih.
- baris 243: Tanggal tidak valid.
- baris 244: Tambahkan minimal satu material.
- baris 250: Material pada detail tidak valid.
- baris 251: Qty retur sisa harus lebih besar dari 0.
- baris 262: Proyek tidak ditemukan.
- baris 266: Gudang tidak ditemukan / tidak aktif.
- baris 268: CreateRefNo() tidak tersedia.
- baris 286: Material ID {$mid} tidak ditemukan.
- baris 289: {$name}: tidak ada qty issue bersih untuk proyek ini (belum pernah di-issue / sudah diretur seluruhnya).
- baris 291: {$name}: qty retur sisa (
- baris 306: Gagal posting jurnal: 
- baris 329: Dokumen tidak ditemukan.
- baris 330: Hanya dokumen berstatus posted yang dapat di-reverse.
- baris 340: Tidak dapat di-reverse: stok {$it[

## Transaksi DB
- BEGIN: 2, COMMIT: 2, ROLLBACK: 3
