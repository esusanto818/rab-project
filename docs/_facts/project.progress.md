# FAKTA KODE: project.progress
_(otomatis; jangan edit. Sumber: php-crud/project.progressCRD.php, 447 baris)_

## File terkait
- backend: `php-crud/project.progressCRD.php`
- js: `js/project.progress.js?v=20261222c
- view: `views/project.progress.php`

## Action/task yang tersedia
`cancel_claim`, `list_log`, `list_projects`, `submit_claim`, `upload_evidence`, `verify`

## Tabel DITULIS (verb@baris)
- `project_progress_log`: INSERT@317, UPDATE@362, UPDATE@425
- `projects`: UPDATE@394
- `project_invoices`: UPDATE@398

## Tabel DIBACA saja
`m_employee`, `m_user_system`

## Autoposting / stok
- rule_code terlihat: -
- reference_type: -

## Status/literal yang dipakai
`Berjalan`, `Diajukan`, `Dibatalkan`, `released`


## Hubungan lintas modul (terdeteksi)
- include/require: -
- sessionStorage antar-halaman: -
- pindah halaman router?id=: -

## Aturan validasi tertulis di kode (pesan error)
- baris 81: Anda tidak memiliki hak akses untuk {$what}.
- baris 176: Proyek tidak valid.
- baris 211: File gagal diunggah (kode 
- baris 214: Ukuran file maksimal 5 MB.
- baris 218: Tipe file tidak diizinkan. Gunakan JPG, PNG, WEBP, GIF atau PDF.
- baris 223: Isi file tidak sesuai dengan ekstensinya.
- baris 227: Folder uploads/progress tidak bisa dibuat. Buat manual dan beri izin tulis untuk user web server.
- baris 235: Gagal menyimpan file. Cek izin tulis folder uploads/progress.
- baris 277: Tanggal laporan tidak valid.
- baris 278: Tanggal laporan tidak boleh di masa depan.
- baris 279: Persen progress harus antara 0 - 100.
- baris 280: Bukti (no. foto / BAP / link) wajib diisi.
- baris 287: Proyek tidak ditemukan.
- baris 289: Progress hanya bisa dilaporkan untuk proyek berstatus Berjalan / Tertunda (status sekarang: {$pj[
- baris 293: Klaim {$pct}% harus lebih besar dari progress terverifikasi saat ini ({$cur}%).
- baris 297: Masih ada klaim progress yang menunggu verifikasi. Verifikasi / batalkan dulu.
- baris 340: Keputusan tidak valid.
- baris 347: Klaim tidak ditemukan.
- baris 348: Klaim ini sudah berstatus {$cl[
- baris 350: Klaim tidak boleh diverifikasi oleh pelapornya sendiri. Minta PM / QS lain memverifikasi.
- baris 358: Proyek tidak ditemukan.
- baris 361: Alasan penolakan wajib diisi.
- baris 370: Klaim {$pct}% tidak lebih besar dari progress terverifikasi sekarang ({$pj[
- baris 381: Data proyek tidak ditemukan.
- baris 383: Indeks biaya pada progress 
- baris 420: Klaim tidak ditemukan.
- baris 421: Klaim berstatus {$cl[
- baris 423: Hanya pelapor (atau pemverifikasi) yang dapat membatalkan klaim ini.

## Transaksi DB
- BEGIN: 3, COMMIT: 4, ROLLBACK: 3
