# FAKTA KODE: invoice
_(otomatis; jangan edit. Sumber: php-crud/invoiceCRD.php, 367 baris)_

## File terkait
- backend: `php-crud/invoiceCRD.php`
- js: `js/invoice.js`
- js: `js/invoice.js`

## Action/task yang tersedia
`create`, `delete`, `finalize`, `read`, `read_customer`, `read_edit`, `read_items`, `read_so`, `read_so_items`, `update`

## Tabel DITULIS (verb@baris)
- `proyekoices`: UPDATE@216, UPDATE@346, DELETE@270
- `proyekoice_items`: DELETE@268, DELETE@349

## Tabel DIBACA saja
`items`, `m_customer`, `sales_order`, `sales_order_item`

## Autoposting / stok
- rule_code terlihat: `SLSCREDIT`
- reference_type: `sales_proyekoice`
- `AutoPostJournal(` @baris 10
- `AutoPostJournal(` @baris 223

## Status/literal yang dipakai
-


## Hubungan lintas modul (terdeteksi)
- include/require: -
- sessionStorage antar-halaman: -
- pindah halaman router?id=: -

## Aturan validasi tertulis di kode (pesan error)
- baris 206: Invoice tidak ditemukan.
- baris 219: Gagal finalisasi -- status invoice sudah berubah, silakan reload.
- baris 232: Jurnal otomatis gagal dibuat: 

## Transaksi DB
- BEGIN: 1, COMMIT: 2, ROLLBACK: 1
