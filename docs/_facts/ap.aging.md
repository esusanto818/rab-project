# FAKTA KODE: ap.aging
_(otomatis; jangan edit. Sumber: php-crud/ap.agingCRD.php, 329 baris)_

## File terkait
- backend: `php-crud/ap.agingCRD.php`
- js: `js/ap.aging.js`
- view: `views/ap.aging.php`

## Action/task yang tersedia
`export_csv`, `list_cards`, `list_details`, `list_suppliers`

## Tabel DITULIS (verb@baris)

## Tabel DIBACA saja
`alloc_agg`, `bucket_agg`, `inv_agg`, `m_suppliers`, `pay_agg`, `per`, `purchase_invoice_hdr`, `supplier_payment_items`, `supplier_payments`, `v_ap_card`

## Autoposting / stok
- rule_code terlihat: -
- reference_type: -

## Status/literal yang dipakai
`reversed`, `void`


## Hubungan lintas modul (terdeteksi)
- include/require: `../php-class/crudClass.php`, `../php-func/function.all.php`
- sessionStorage antar-halaman: -
- pindah halaman router?id=: -

## Aturan validasi tertulis di kode (pesan error)
- baris 57: Periode tidak valid.
- baris 69: Tanggal awal tidak boleh melebihi tanggal akhir.

## Transaksi DB
- BEGIN: 0, COMMIT: 0, ROLLBACK: 0
