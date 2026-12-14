# FAKTA KODE: purchase.return
_(otomatis; jangan edit. Sumber: php-crud/purchase.returnCRD.php, 475 baris)_

## File terkait
- backend: `php-crud/purchase.returnCRD.php`
- js: `js/purchase.return.js`
- view: `views/purchase.return.php`

## Action/task yang tersedia
`cancel`, `cancel_order`, `detail`, `list`, `lookup_rcv`, `order`, `rcv_items`, `resolve`, `save`, `unsend`, `upload_evidence`

## Tabel DITULIS (verb@baris)
- `supplier_return_hdr`: INSERT@287, UPDATE@281, UPDATE@349, UPDATE@373, UPDATE@393, UPDATE@418
- `supplier_return_dtl`: INSERT@295, UPDATE@392, DELETE@284
- `material_out_header`: INSERT@337, UPDATE@372, UPDATE@388
- `material_out_items`: INSERT@345

## Tabel DIBACA saja
`grn_hdr`, `m_suppliers`, `materials`, `projects`, `purchase_orders`, `warehouses`, `wh_receiving_dtl`, `wh_receiving_hdr`

## Autoposting / stok
- rule_code terlihat: `RETURN_CREDIT_NOTE`
- reference_type: -
- `JrnReverseByRef(` @baris 390
- `WhDeleteMovementsByRef(` @baris 391
- `JrnPost(` @baris 423

## Status/literal yang dipakai
`Diajukan`, `Dibatalkan`, `Diganti`, `Dikirim`, `Kredit`, `posted`, `reversed`


## Hubungan lintas modul (terdeteksi)
- include/require: `../php-class/crudClass.php`, `../php-func/function.all.php`, `../php-func/function.stock.php`, `../php-func/journal.stock.php`
- sessionStorage antar-halaman: -
- pindah halaman router?id=: -

## Aturan validasi tertulis di kode (pesan error)
- baris 70: Action tidak dikenali.
- baris 156: ID dokumen tidak valid.
- baris 188: Dokumen RCV tidak valid.
- baris 190: Dokumen RCV tidak ditemukan / belum posted.
- baris 226: Dokumen RCV wajib dipilih.
- baris 228: Dokumen RCV tidak ditemukan / belum posted.
- baris 233: Supplier pada GRN / PO untuk RCV ini belum terisi.
- baris 241: Material pada detail tidak valid.
- baris 242: Qty retur harus lebih besar dari 0.
- baris 243: Jenis cacat wajib dipilih untuk setiap baris.
- baris 249: Isi qty retur minimal untuk satu material.
- baris 254: Dokumen tidak ditemukan.
- baris 255: Hanya retur berstatus Diajukan yang dapat diubah.
- baris 261: Material ID 
- baris 310: ID dokumen tidak valid.
- baris 314: Dokumen tidak ditemukan.
- baris 315: Hanya retur berstatus Diajukan yang dapat diperintahkan ke W/H.
- baris 318: Retur belum memiliki item.
- baris 331: Stok tersedia 
- baris 360: ID dokumen tidak valid.
- baris 363: Dokumen tidak ditemukan.
- baris 365: Hanya retur berstatus Diperintahkan / Disiapkan yang dapat dibatalkan perintahnya (untuk Dikirim gunakan Batal Kirim).
- baris 370: Dokumen issue W/H sudah diproses gudang, tidak dapat dibatalkan dari sini.
- baris 382: ID dokumen tidak valid.
- baris 385: Dokumen tidak ditemukan.
- baris 386: Hanya retur berstatus Dikirim yang dapat dibatalkan pengirimannya.
- baris 408: ID dokumen tidak valid.
- baris 409: Jenis penyelesaian harus Ganti Barang atau Kredit.
- baris 411: Penyelesaian Kredit wajib mengisi no. nota kredit dan nilai kredit (> 0).
- baris 415: Dokumen tidak ditemukan.
- baris 416: Hanya retur berstatus Dikirim yang dapat diselesaikan.
- baris 432: ID dokumen tidak valid.
- baris 435: Dokumen tidak ditemukan.
- baris 436: Hanya retur berstatus Diajukan yang dapat dibatalkan (untuk Dikirim gunakan Batal Kirim).
- baris 448: File gagal diunggah (kode 
- baris 451: Ukuran file maksimal 5 MB.
- baris 455: Tipe file tidak diizinkan. Gunakan JPG, PNG, WEBP, GIF atau PDF.
- baris 460: Isi file tidak sesuai dengan ekstensinya.
- baris 464: Folder uploads/return tidak bisa dibuat. Buat manual dan beri izin tulis untuk user web server.
- baris 472: Gagal menyimpan file. Cek izin tulis folder uploads/return.

## Transaksi DB
- BEGIN: 6, COMMIT: 6, ROLLBACK: 2
