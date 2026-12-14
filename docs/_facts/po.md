# FAKTA KODE: po
_(otomatis; jangan edit. Sumber: php-crud/poCRD.php, 474 baris)_

## File terkait
- backend: `php-crud/poCRD.php`
- js: `js/po.js`
- js: `js/po.js`
- view: `views/po.php`

## Action/task yang tersedia
`change_status`, `delete_po`, `get_exchange_rate`, `list_currencies`, `list_pos`, `list_project_options`, `list_rab_items`, `list_suppliers`, `load_po`, `save_po`

## Tabel DITULIS (verb@baris)
- `purchase_orders`: INSERT@412, UPDATE@405, UPDATE@438, DELETE@464
- `po_items`: INSERT@416, DELETE@408, DELETE@463

## Tabel DIBACA saja
`accounting_periods`, `budget_items`, `finance_settings`, `grn_dtl`, `grn_hdr`, `m_currency`, `m_suppliers`, `materials`, `projects`, `stock_movements`, `tax_exchange_rate_dtl`, `warehouses`

## Autoposting / stok
- rule_code terlihat: -
- reference_type: -

## Status/literal yang dipakai
`Diajukan`, `Dibatalkan`, `Disetujui`, `Draft`, `Selesai`, `posted`, `released`, `reversed`, `void`
- peta transisi: PO_TRANSITIONS

## Hubungan lintas modul (terdeteksi)
- include/require: -
- sessionStorage antar-halaman: `po_draft_from_planning`
- pindah halaman router?id=: -

## Aturan validasi tertulis di kode (pesan error)
- baris 58: Mata uang dasar belum dikonfigurasi (finance_settings.base_currency_id).
- baris 93: Proyek tidak ditemukan.
- baris 160: PO {$pno}: supplier tidak aktif; release ditolak. Pilih supplier aktif.
- baris 166: PO {$pno}: tanggal PO tidak valid.
- baris 169: PO {$pno}: periode akuntansi untuk tanggal 
- baris 176: PO {$pno}: tidak memiliki item; release ditolak.
- baris 198: PO {$pno}: item tidak terikat ke RAB proyek ini; release ditolak.
- baris 207: PO {$pno}: {$name} qty harus > 0.
- baris 208: PO {$pno}: {$name} harga satuan tidak valid.
- baris 213: PO {$pno}: {$name} qty PO 
- baris 219: PO {$pno}: {$name} qty PO 
- baris 227: PO {$pno}: {$name} nilai PO 
- baris 354: Tanggal PO tidak valid.
- baris 355: Proyek wajib dipilih.
- baris 356: Minimal satu material harus diisi.
- baris 357: Tarif PPN harus lebih dari 0 dan maksimal 100%.
- baris 360: Periode akuntansi untuk tanggal PO 
- baris 361: Supplier tidak aktif; pilih supplier yang aktif.
- baris 363: Mata uang PO tidak ditemukan.
- baris 370: PO tidak ditemukan.
- baris 372: Supplier tidak ditemukan.
- baris 379: {$no}: material dan qty (> 0) wajib diisi.
- baris 380: {$no}: harga satuan tidak valid.
- baris 382: {$no}: material tidak ada di RAB proyek ini.
- baris 402: Total PO proyek setara 
- baris 403: Total PO proyek setara 
- baris 410: CreateRefNoDb() tidak tersedia.
- baris 428: PO tidak ditemukan.
- baris 429: Status {$po[
- baris 430: PO ini sudah ada barang yang diterima (GRN), tidak dapat dibatalkan / dikembalikan ke Draft.
- baris 434: Supplier wajib diisi sebelum PO diajukan / disetujui.
- baris 448: PO tidak ditemukan.
- baris 449: Hanya PO berstatus Draft yang dapat dihapus. Gunakan Batalkan untuk PO lain.
- baris 458: PO tidak dapat dibatalkan: sudah memiliki dokumen GRN aktif
- baris 462: PO sudah memiliki GRN, tidak dapat dihapus.

## Transaksi DB
- BEGIN: 3, COMMIT: 3, ROLLBACK: 5
