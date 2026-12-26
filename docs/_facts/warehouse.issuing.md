# FAKTA KODE: warehouse.issuing
_(otomatis; jangan edit. Sumber: php-crud/warehouse.issuingCRD.php, 533 baris)_

## File terkait
- backend: `php-crud/warehouse.issuingCRD.php`
- js: `js/warehouse.issuing.js?v=20261222g
- view: `views/warehouse.issuing.php`

## Action/task yang tersedia
`backfill_return_journal`, `deliver`, `detail`, `list`, `lookup_materials`, `lookup_projects`, `lookup_warehouses`, `prepare`, `reverse`, `save`, `upload_proof`

## Tabel DITULIS (verb@baris)
- `material_out_header`: INSERT@304, UPDATE@369, UPDATE@387, UPDATE@461
- `material_out_items`: INSERT@338, INSERT@448, DELETE@434
- `supplier_return_hdr`: UPDATE@389, UPDATE@464
- `supplier_return_dtl`: UPDATE@455

## Tabel DIBACA saja
`budget_items`, `journal_entries`, `m_suppliers`, `materials`, `projects`, `stock_movements`, `v_project_actual_cost`, `warehouses`

## Autoposting / stok
- rule_code terlihat: `ISSUE_PROJECT`, `RETURN_SUPPLIER`
- reference_type: -
- `WhPostMovement(` @baris 342
- `JrnPost(` @baris 353
- `JrnReverseByRef(` @baris 371
- `WhDeleteMovementsByRef(` @baris 372
- `WhPostMovement(` @baris 451
- `JrnPost(` @baris 459
- `JrnPost(` @baris 524

## Status/literal yang dipakai
`Diganti`, `Dikirim`, `Kredit`, `posted`, `reversed`


## Hubungan lintas modul (terdeteksi)
- include/require: `../php-class/crudClass.php`, `../php-func/function.all.php`, `../php-func/function.stock.php`, `../php-func/journal.stock.php`
- sessionStorage antar-halaman: -
- pindah halaman router?id=: -

## Aturan validasi tertulis di kode (pesan error)
- baris 65: Action tidak dikenali.
- baris 100: Proyek tidak ditemukan.
- baris 195: ID dokumen tidak valid.
- baris 272: Proyek wajib dipilih.
- baris 273: Gudang wajib dipilih.
- baris 276: Gudang tidak ditemukan / tidak aktif.
- baris 282: Material pada detail tidak valid.
- baris 283: Qty issue harus lebih besar dari 0.
- baris 316: Material ID 
- baris 320: Material {$name} belum di-RCV / stok di gudang kosong.
- baris 322: Qty issue {$name} (
- baris 326: Material {$name} tidak ada di RAB proyek ini.
- baris 330: Issue {$name} melebihi batas RAB +
- baris 363: ID dokumen tidak valid.
- baris 366: Dokumen tidak ditemukan.
- baris 367: Hanya dokumen berstatus posted yang dapat di-reverse.
- baris 368: Dokumen ini adalah issue Retur Supplier. Gunakan Batal Kirim di modul Retur Supplier.
- baris 380: ID dokumen tidak valid.
- baris 383: Dokumen tidak ditemukan.
- baris 384: Siap Kirim hanya untuk issue Retur Supplier.
- baris 385: Hanya dokumen berstatus pending yang dapat ditandai Siap Kirim.
- baris 403: ID dokumen tidak valid.
- baris 404: Kurir / kendaraan pengiriman wajib diisi.
- baris 405: Nama penerima wajib diisi.
- baris 411: Bukti harus berupa file yang diunggah atau link http(s).
- baris 414: Bukti maksimal 5 file.
- baris 419: Dokumen tidak ditemukan.
- baris 420: Konfirmasi dikirim hanya untuk issue Retur Supplier.
- baris 421: Tandai Siap Kirim terlebih dahulu sebelum konfirmasi dikirim.
- baris 422: Hanya dokumen berstatus prepared yang dapat dikonfirmasi dikirim.
- baris 424: Dokumen retur asal tidak ditemukan.
- baris 432: Retur belum memiliki item.
- baris 475: File gagal diunggah (kode 
- baris 478: Ukuran file maksimal 5 MB.
- baris 482: Tipe file tidak diizinkan. Gunakan JPG, PNG, WEBP, GIF atau PDF.
- baris 487: Isi file tidak sesuai dengan ekstensinya.
- baris 491: Folder uploads/delivery tidak bisa dibuat. Buat manual dan beri izin tulis untuk user web server.
- baris 499: Gagal menyimpan file. Cek izin tulis folder uploads/delivery.
- baris 512: Akses ditolak.

## Transaksi DB
- BEGIN: 5, COMMIT: 5, ROLLBACK: 2
