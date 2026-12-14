# FAKTA KODE: supplier.payment
_(otomatis; jangan edit. Sumber: php-crud/supplier.paymentCRD.php, 813 baris)_

## File terkait
- backend: `php-crud/supplier.paymentCRD.php`
- js: `js/supplier.payment.js`
- view: `views/supplier.payment.php`

## Action/task yang tersedia
`create`, `delete`, `read`, `read_account`, `read_edit`, `read_payment_detail`, `read_payment_method`, `read_supplier`, `read_supplier_deposit_balance`, `read_unpaid_invoices`, `update`

## Tabel DITULIS (verb@baris)
- `supplier_payment_items`: DELETE@439, DELETE@550
- `supplier_payments`: DELETE@553

## Tabel DIBACA saja
`chart_of_accounts`, `journal_entries`, `journal_lines`, `m_suppliers`, `m_user_system`, `pg_attribute`, `pg_enum`, `pg_type`, `purchase_invoice_hdr`

## Autoposting / stok
- rule_code terlihat: `SUP_PAY_ADV`, `SUP_PAY_AP`, `SUP_PAY_DEP`
- reference_type: `supplier_payment`
- `AutoPostJournal(` @baris 589
- `AutoPostJournal(` @baris 604
- `AutoPostJournal(` @baris 620
- `ReverseJournalByReference(` @baris 642

## Status/literal yang dipakai
`posted`


## Hubungan lintas modul (terdeteksi)
- include/require: -
- sessionStorage antar-halaman: -
- pindah halaman router?id=: -

## Aturan validasi tertulis di kode (pesan error)
- baris 279: Saldo deposit yang dipakai (Rp 
- baris 282: Saldo deposit yang dipakai tidak boleh melebihi total alokasi ke invoice.
- baris 288: Total dibayar + saldo deposit belum cukup menutupi alokasi invoice.
- baris 322: ERROR ASLI DB HEADER: 
- baris 329: ERROR ASLI DB HEADER: id pembayaran tidak terbaca setelah insert.
- baris 339: ERROR ASLI DB ITEM (Invoice ID {$invId}): 
- baris 349: ERROR ASLI POST JURNAL: 
- baris 416: Data pembayaran tidak ditemukan.
- baris 448: Saldo deposit yang dipakai melebihi saldo tersedia (Rp 
- baris 451: Saldo deposit yang dipakai tidak boleh melebihi total alokasi ke invoice.
- baris 457: Total dibayar + saldo deposit belum cukup menutupi alokasi invoice.
- baris 478: GAGAL UPDATE HEADER: 
- baris 484: GAGAL INSERT ITEM UPDATE (Invoice ID {$invId}): 
- baris 535: Data pembayaran tidak ditemukan.
- baris 635: Tidak ada nominal untuk diposting ke jurnal.
- baris 689: Gagal generate nomor dokumen (
- baris 708: Format data alokasi invoice (arrItems) tidak valid.
- baris 720: Invoice yang sama tidak boleh muncul dua kali dalam satu pembayaran.
- baris 773: Invoice (id {$invId}) tidak ditemukan untuk supplier yang dipilih.
- baris 777: Invoice {$r[
- baris 781: Pembayaran untuk invoice {$r[
- baris 810: Saldo deposit supplier akan menjadi negatif (Rp 

## Transaksi DB
- BEGIN: 3, COMMIT: 4, ROLLBACK: 7
