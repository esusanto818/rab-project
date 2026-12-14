# FAKTA KODE: subcon
_(otomatis; jangan edit. Sumber: php-crud/subconCRD.php, 1298 baris)_

## File terkait
- backend: `php-crud/subconCRD.php`
- js: `js/subcon.js`
- js: `js/subcon.js`
- view: `views/subcon.php`

## Action/task yang tersedia
`approve_inspection`, `approve_progress`, `cancel_inspection`, `cancel_payment`, `cancel_progress`, `change_status`, `delete_contract`, `inspection_prepare`, `list_accounts`, `list_budget_items`, `list_contracts`, `list_project_options`, `list_project_tasks`, `list_spk_options`, `list_subcontractors`, `list_work_items`, `load_contract`, `progress_prepare`, `save_contract`, `save_inspection`, `save_payment`, `save_progress`, `save_subcontractor`

## Tabel DITULIS (verb@baris)
- `subcontractors`: INSERT@335, UPDATE@332
- `subcon_contracts`: INSERT@715, UPDATE@706, UPDATE@722, UPDATE@782, DELETE@797
- `subcon_contract_tasks`: INSERT@725, INSERT@728, DELETE@709, DELETE@796
- `subcon_progress`: INSERT@932, UPDATE@256, UPDATE@924, UPDATE@1004, UPDATE@1045
- `subcon_progress_dtl`: INSERT@939, UPDATE@237, DELETE@928
- `subcon_progress_qty_items`: INSERT@946, UPDATE@945, DELETE@954
- `subcon_inspections`: INSERT@1144, UPDATE@1042, UPDATE@1138, UPDATE@1176, UPDATE@1199
- `subcon_inspection_items`: INSERT@1149, DELETE@1140
- `subcon_payments`: INSERT@1251, UPDATE@1279

## Tabel DIBACA saja
`budget_items`, `chart_of_accounts`, `information_schema`, `journal_entries`, `m_user_system`, `pg_attribute`, `pg_enum`, `project_tasks`, `projects`, `spk`, `spk_work_items`

## Autoposting / stok
- rule_code terlihat: -
- reference_type: -
- `AutoPostJournal(` @baris 115
- `ReverseJournalByReference(` @baris 1039
- `ReverseJournalByReference(` @baris 1278

## Status/literal yang dipakai
`Diajukan`, `Dibatalkan`, `Disetujui`, `Draft`, `Selesai`
- peta transisi: SC_TRANSITIONS

## Hubungan lintas modul (terdeteksi)
- include/require: -
- sessionStorage antar-halaman: -
- pindah halaman router?id=: -

## Aturan validasi tertulis di kode (pesan error)
- baris 93: Tipe jurnal 
- baris 116: Gagal posting jurnal 
- baris 123: SPK tidak ditemukan.
- baris 322: Nama subkontraktor wajib diisi.
- baris 606: Proyek wajib dipilih.
- baris 607: Subkontraktor wajib dipilih.
- baris 608: Judul / lingkup pekerjaan wajib diisi.
- baris 609: Nilai kontrak harus lebih besar dari 0.
- baris 611: Tanggal selesai tidak boleh lebih awal dari tanggal mulai.
- baris 617: Proyek tidak ditemukan.
- baris 619: Subkontraktor tidak ditemukan / tidak aktif.
- baris 623: Tautan ke SPK belum aktif: jalankan database/subcontract_management_ddl.sql di database ini.
- baris 629: SPK yang dipilih tidak ditemukan.
- baris 630: Kontrak subkon hanya dapat ditautkan ke SPK bertipe Subkon.
- baris 646: Untuk menggunakan rincian volume (qty & harga satuan per item), pilih dulu 
- baris 647: Lingkup pekerjaan belum aktif: jalankan database/subcontract_management_ddl.sql di database ini.
- baris 658: {$no}: item lingkup bukan bagian dari SPK yang ditautkan.
- baris 659: {$no}: item lingkup yang sama dipilih dua kali.
- baris 661: {$no}: item lingkup berstatus {$wRow[
- baris 665: {$no}: nilai harus lebih besar dari 0.
- baris 668: {$no}: task yang sama dipilih dua kali.
- baris 673: {$no}: task bukan milik proyek ini.
- baris 682: Total pembagian task (
- baris 690: Baris RAB tidak ditemukan pada proyek ini.
- baris 695: Nilai SPK melebihi sisa anggaran RAB 
- baris 704: Hanya SPK berstatus Draft yang dapat diubah.
- baris 712: CreateRefNo() tidak tersedia.
- baris 754: SPK ini sudah punya prestasi / pembayaran, tidak dapat dibatalkan / dikembalikan ke Draft. Batalkan dokumen turunannya dulu.
- baris 758: Alasan pembatalan wajib diisi (minimal 5 karakter).
- baris 768: Penyetuju harus user lain selain pembuat SPK.
- baris 773: Masih ada prestasi berstatus Draft. Setujui atau batalkan dulu.
- baris 774: Progres SPK belum 100% (tertagih 
- baris 775: Uang muka subkon belum seluruhnya dipotong (sisa 
- baris 780: Kontrak subkon belum memiliki pembagian task. Edit kontrak dan tambahkan minimal satu baris task (atau gunakan 
- baris 793: Hanya SPK berstatus Draft yang dapat dihapus. Gunakan Batalkan untuk SPK lain.
- baris 795: SPK sudah memiliki prestasi, tidak dapat dihapus.
- baris 852: Isi progres minimal satu task.
- baris 856: Prestasi hanya dapat dibuat untuk SPK berstatus Disetujui.
- baris 859: Masih ada prestasi Draft pada SPK ini. Setujui atau batalkan dulu.
- baris 864: Prestasi tidak ditemukan.
- baris 865: Hanya prestasi berstatus Draft yang dapat diubah.
- baris 869: Prestasi ini sudah memiliki inspeksi aktif. Batalkan inspeksinya dulu sebelum mengubah klaim.
- baris 883: Task prestasi tidak termasuk dalam SPK ini.
- baris 905: Progres kumulatif tidak boleh lebih dari 100%.
- baris 906: Progres kumulatif tidak boleh lebih kecil dari progres sebelumnya (
- baris 917: Tidak ada kenaikan progres pada prestasi ini.
- baris 953: Baris klaim yang sudah pernah diperiksa tidak dapat dihapus; ubah qty-nya saja.
- baris 971: Prestasi tidak ditemukan.
- baris 972: Hanya prestasi berstatus Draft yang dapat disetujui.
- baris 974: SPK tidak berstatus Disetujui.
- baris 975: Penyetuju harus user lain selain pembuat prestasi.
- baris 984: Prestasi ini memiliki klaim kuantitas yang belum disetujui inspeksinya. Langkah: (1) Klik 
- baris 989: Tidak ada qty yang lolos inspeksi pada prestasi ini. Batalkan prestasi lalu buat klaim baru setelah perbaikan.
- baris 1000: Progres sebelumnya untuk 
- baris 1022: Alasan pembatalan wajib diisi (minimal 5 karakter).
- baris 1028: Prestasi tidak ditemukan.
- baris 1029: Prestasi sudah dibatalkan.
- baris 1032: SPK sudah Selesai, prestasi tidak dapat dibatalkan.
- baris 1035: Prestasi sudah ada pembayaran. Batalkan pembayarannya dulu.
- baris 1038: Hanya prestasi disetujui yang TERAKHIR yang dapat dibatalkan (progres periode berikutnya bergantung padanya).

## Transaksi DB
- BEGIN: 11, COMMIT: 11, ROLLBACK: 11
