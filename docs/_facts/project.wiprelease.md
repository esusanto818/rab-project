# FAKTA KODE: project.wiprelease
_(otomatis; jangan edit. Sumber: php-crud/project.wipreleaseCRD.php, 356 baris)_

## File terkait
- backend: `php-crud/project.wipreleaseCRD.php`
- js: `js/project.wiprelease.js`
- view: `views/project.wiprelease.php`

## Action/task yang tersedia
`delete_release`, `list_project_options`, `list_releases`, `preview`, `save_release`

## Tabel DITULIS (verb@baris)
- `project_wip_release`: INSERT@283, DELETE@334

## Tabel DIBACA saja
`journal_entries`, `journal_lines`, `material_out_header`, `material_out_items`, `projects`

## Autoposting / stok
- rule_code terlihat: -
- reference_type: -
- `AutoPostJournal(` @baris 292
- `ReverseJournalByReference(` @baris 333

## Status/literal yang dipakai
`posted`


## Hubungan lintas modul (terdeteksi)
- include/require: -
- sessionStorage antar-halaman: -
- pindah halaman router?id=: -

## Aturan validasi tertulis di kode (pesan error)
- baris 87: Proyek tidak ditemukan.
- baris 124: Persentase progress harus antara 0 - 100.
- baris 191: Proyek wajib dipilih.
- baris 260: Proyek wajib dipilih.
- baris 261: Tanggal pelepasan tidak valid.
- baris 268: Proyek tidak ditemukan.
- baris 272: Proyek ini belum punya WIP berjurnal. Posting issue material (atau backfill jurnal issue) terlebih dahulu.
- baris 275: Tidak ada WIP yang perlu dilepas: target dilepas 
- baris 279: CreateRefNo() tidak tersedia.
- baris 300: Gagal posting jurnal: 
- baris 325: Pelepasan tidak ditemukan.
- baris 330: Hanya pelepasan terakhir per proyek yang dapat dihapus. Hapus pelepasan yang lebih baru terlebih dahulu.

## Transaksi DB
- BEGIN: 2, COMMIT: 2, ROLLBACK: 3
