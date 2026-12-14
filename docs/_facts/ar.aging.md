# FAKTA KODE: ar.aging
_(otomatis; jangan edit. Sumber: php-crud/ar.agingCRD.php, 333 baris)_

## File terkait
- backend: `php-crud/ar.agingCRD.php`
- js: `js/ar.aging.js`
- view: `views/ar.aging.php`

## Action/task yang tersedia
`export_csv`, `list_cards`, `list_clients`, `list_details`

## Tabel DITULIS (verb@baris)

## Tabel DIBACA saja
`alloc_agg`, `bucket_agg`, `clients`, `inv_agg`, `pay_agg`, `per`, `project_invoices`, `project_payment_items`, `project_payments`, `projects`, `v_ar_card`

## Autoposting / stok
- rule_code terlihat: -
- reference_type: -

## Status/literal yang dipakai
`released`


## Hubungan lintas modul (terdeteksi)
- include/require: `../php-class/crudClass.php`, `../php-func/function.all.php`
- sessionStorage antar-halaman: -
- pindah halaman router?id=: -

## Aturan validasi tertulis di kode (pesan error)
- baris 57: Periode tidak valid.
- baris 69: Tanggal awal tidak boleh melebihi tanggal akhir.

## Transaksi DB
- BEGIN: 0, COMMIT: 0, ROLLBACK: 0
