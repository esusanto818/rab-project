# FAKTA KODE: spk
_(otomatis; jangan edit. Sumber: php-crud/spkCRD.php, 634 baris)_

## File terkait
- backend: `php-crud/spkCRD.php`
- js: `js/spk.js`
- js: `js/spk.js`
- view: `views/spk.php`

## Action/task yang tersedia
`cancel`, `close`, `delete`, `detail`, `issue`, `list`, `lookup_materials`, `lookup_projects`, `lookup_subcontractors`, `lookup_tasks`, `quota`, `save`, `save_work_items`

## Tabel DITULIS (verb@baris)
- `spk_work_items`: INSERT@319, UPDATE@315, DELETE@330
- `spk`: INSERT@491, INSERT@495, UPDATE@332, UPDATE@474, UPDATE@477, UPDATE@581
- `spk_tasks`: INSERT@506, DELETE@516
- `spk_items`: INSERT@523, INSERT@526, DELETE@480
- `spk_material_supply`: INSERT@533, DELETE@484

## Tabel DIBACA saja
`budget_items`, `information_schema`, `material_out_header`, `material_out_items`, `materials`, `project_tasks`, `projects`, `subcon_contract_tasks`, `subcon_contracts`, `subcon_payments`, `subcon_progress`, `subcon_progress_qty_items`, `subcontractors`

## Autoposting / stok
- rule_code terlihat: -
- reference_type: -

## Status/literal yang dipakai
`Dibatalkan`, `Disetujui`, `Draft`, `Selesai`, `posted`


## Hubungan lintas modul (terdeteksi)
- include/require: `../php-class/crudClass.php`, `../php-func/function.all.php`, `../php-func/function.spk.php`, `../php-func/function.stock.php`
- sessionStorage antar-halaman: -
- pindah halaman router?id=: -

## Aturan validasi tertulis di kode (pesan error)
- baris 73: Action tidak dikenali.
- baris 140: SPK tidak ditemukan.
- baris 266: Lingkup pekerjaan belum aktif: jalankan database/subcontract_management_ddl.sql di database ini.
- baris 270: Data lingkup pekerjaan tidak valid.
- baris 274: Lingkup pekerjaan hanya dapat diubah saat SPK berstatus Draft.
- baris 275: Lingkup pekerjaan saat ini hanya untuk SPK bertipe Subkon.
- baris 348: Pilih proyek yang valid.
- baris 382: Tipe SPK tidak valid.
- baris 387: Tanggal selesai kerja tidak boleh lebih awal dari tanggal mulai.
- baris 390: SPK subkon belum aktif: jalankan database/subcontract_management_ddl.sql di database ini.
- baris 392: Pilih subkontraktor yang aktif untuk SPK subkon.
- baris 399: Tambahkan minimal satu material.
- baris 402: Pilih minimal satu task proyek untuk SPK.
- baris 404: Proyek wajib dipilih.
- baris 405: Proyek tidak ditemukan.
- baris 418: Material pada detail tidak valid.
- baris 419: Qty SPK harus lebih besar dari 0.
- baris 420: Sumber material tidak valid.
- baris 422: Material ID 
- baris 424: Material per task / sumber subkon belum aktif: jalankan spk.material.task.sql di database ini.
- baris 427: Material sumber Subkon hanya untuk SPK bertipe Subkon (
- baris 441: Tambahkan minimal satu material.
- baris 449: Task SPK tidak valid atau dipilih lebih dari sekali.
- baris 451: Task yang dipilih bukan bagian dari proyek ini.
- baris 458: Material ID 
- baris 466: Hanya SPK berstatus Draft yang dapat diubah.
- baris 468: Tipe SPK tidak dapat diubah. Buat SPK baru dengan tipe yang diinginkan.
- baris 472: SPK ini sudah terhubung ke kontrak subkon: proyek dan subkontraktor tidak dapat diubah.
- baris 483: Pasokan material subkon pada SPK ini sudah tercatat diterima, sehingga daftar material tidak dapat disimpan ulang.
- baris 519: Task pada baris material harus salah satu task yang dipilih pada SPK ini.
- baris 531: Task pada baris material harus salah satu task yang dipilih pada SPK ini.
- baris 548: Hanya SPK berstatus Draft yang dapat diterbitkan.
- baris 558: SPK Subkon belum dapat diterbitkan: kontrak subkon harus berstatus 
- baris 562: SPK Subkon belum dapat diterbitkan: lingkup pekerjaan (qty & harga satuan) belum diisi. Klik tombol 
- baris 567: SPK belum dapat diterbitkan: proyek ini belum menerima pembayaran termin.
- baris 568: SPK belum dapat diterbitkan: nilai kontrak proyek belum diisi atau pembayaran belum tercatat.
- baris 592: Hanya SPK berstatus Diterbitkan yang dapat ditutup.
- baris 604: SPK berstatus 
- baris 605: SPK ini sudah dipakai issue material. Reverse issue terkait dulu, atau gunakan Tutup SPK.
- baris 612: Kontrak subkon yang terhubung sudah memiliki prestasi atau pembayaran. Batalkan prestasi / pembayaran itu dulu.
- baris 627: Hanya SPK berstatus Draft yang dapat dihapus. Gunakan Batalkan untuk SPK lain.
- baris 629: SPK ini sudah terhubung ke kontrak subkon. Putuskan atau hapus kontrak subkonnya dulu.

## Transaksi DB
- BEGIN: 6, COMMIT: 6, ROLLBACK: 2
