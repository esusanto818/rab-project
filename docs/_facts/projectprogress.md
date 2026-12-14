# FAKTA KODE: projectprogress
_(otomatis; jangan edit. Sumber: php-crud/projectprogressCRD.php, 264 baris)_

## File terkait
- backend: `php-crud/projectprogressCRD.php`

## Action/task yang tersedia
`list_progress`, `list_projects`, `photo`, `save_progress`

## Tabel DITULIS (verb@baris)
- `project_progress`: INSERT@185
- `project_progress_photos`: INSERT@196

## Tabel DIBACA saja
`m_user_system`, `projects`

## Autoposting / stok
- rule_code terlihat: -
- reference_type: -

## Status/literal yang dipakai
`Berjalan`


## Hubungan lintas modul (terdeteksi)
- include/require: -
- sessionStorage antar-halaman: -
- pindah halaman router?id=: -

## Aturan validasi tertulis di kode (pesan error)
- baris 109: Proyek tidak valid.
- baris 134: Metode harus POST.
- baris 136: Anda tidak memiliki hak akses untuk mencatat progress.
- baris 149: Proyek wajib dipilih.
- baris 150: Persentase progress harus 0 - 100.
- baris 152: Tanggal tidak valid.
- baris 153: ID klien tidak valid.
- baris 173: Proyek tidak ditemukan.
- baris 180: Laporan 100% DITOLAK: belum ada realisasi pemakaian material (issue material Rp 0) untuk proyek ini. Catat issue material di modul Warehouse Issuing terlebih da
- baris 200: {$no}: upload gagal (kode {$f[
- baris 201: {$no}: ukuran harus di bawah 5 MB.
- baris 202: {$no}: file tidak valid.
- baris 204: {$no}: hanya JPG / PNG / WEBP.
- baris 206: {$no}: gagal menyimpan file.

## Transaksi DB
- BEGIN: 1, COMMIT: 1, ROLLBACK: 2
