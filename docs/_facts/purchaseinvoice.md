# FAKTA KODE: purchaseinvoice
_(otomatis; jangan edit. Sumber: php-crud/purchaseinvoiceCRD.php, 632 baris)_

## File terkait
- backend: `php-crud/purchaseinvoiceCRD.php`
- js: `js/purchaseinvoice.js`
- js: `js/purchaseinvoice.js`
- view: `views/purchaseinvoice.php`

## Action/task yang tersedia
`backfill_journal`, `create`, `delete`, `read`, `read_available_grn`, `read_invoice_detail`, `read_invoice_print`, `read_supplier`, `update`

## Tabel DITULIS (verb@baris)
- `purchase_invoice_hdr`: INSERT@441, UPDATE@458, DELETE@583
- `purchase_invoice_dtl`: INSERT@469, DELETE@460, DELETE@582

## Tabel DIBACA saja
`grn_dtl`, `grn_hdr`, `journal_entries`, `ke`, `m_currency`, `m_employee`, `m_suppliers`, `m_user_system`, `pg_attribute`, `pg_class`, `pg_enum`, `pg_type`, `purchase_orders`, `supplier`, `supplier_payment_items`, `supplier_return_dtl`, `supplier_return_hdr`, `wh_receiving_hdr`

## Autoposting / stok
- rule_code terlihat: `PPH_SUPPLIER`, `PURCHASE_INVOICE_PPN`, `PUR_INVOICE`
- reference_type: -
- `AutoPostJournal(` @baris 181
- `AutoPostJournal(` @baris 188
- `AutoPostJournal(` @baris 195
- `ReverseJournalByReference(` @baris 557
- `ReverseJournalByReference(` @baris 581

## Status/literal yang dipakai
`Dikirim`, `Kredit`, `posted`, `reversed`, `void`


## Hubungan lintas modul (terdeteksi)
- include/require: -
- sessionStorage antar-halaman: -
- pindah halaman router?id=: -

## Aturan validasi tertulis di kode (pesan error)
- baris 167: Tipe jurnal 
- baris 185: Gagal posting jurnal invoice: 
- baris 192: Gagal posting jurnal PPN Masukan: 
- baris 199: Gagal posting jurnal PPh Supplier: 
- baris 364: Invoice tidak valid.
- baris 378: Invoice tidak ditemukan.
- baris 419: Tanggal faktur pajak tidak valid (YYYY-MM-DD).
- baris 420: Tanggal invoice tidak valid (YYYY-MM-DD).
- baris 421: Supplier wajib dipilih.
- baris 424: Minimal satu GRN harus di-match ke invoice.
- baris 450: Invoice tidak ditemukan.
- baris 473: GRN pada rincian invoice tidak valid.
- baris 474: Nominal matched harus lebih besar dari 0.
- baris 475: GRN yang sama tidak boleh muncul dua kali dalam satu invoice.
- baris 479: GRN pada rincian invoice tidak ditemukan.
- baris 484: Satu invoice hanya boleh satu mata uang (
- baris 514: PPN yang diinput (
- baris 537: No. faktur pajak 
- baris 544: Total invoice (
- baris 567: ID invoice tidak valid.
- baris 574: Invoice tidak ditemukan.

## Transaksi DB
- BEGIN: 3, COMMIT: 3, ROLLBACK: 2
