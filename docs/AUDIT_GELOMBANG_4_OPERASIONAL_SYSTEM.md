# AUDIT GELOMBANG 4A: OPERASIONAL (EQUIPMENT & PAYROLL)

Status: READ-ONLY | Audit Sistem
Target: Equipment, Payroll, Absensi, Penggajian Proyek

## G4B-01: Celah Keamanan pada Upload File Smart GRN
- **Severity**: High
- **Path**: `php-crud/smart_grnCRD.php:308-363`
- **Bukti & Dampak**: Fungsi `validate_grn_file_extended` sudah melakukan pengecekan MIME type dan ekstensi, namun tidak ada *scan* konten file secara mendalam (seperti mendeteksi *Polyglot file* atau konten eksekusi di dalam gambar). Meskipun file disimpan di `uploads/smart_grn/` yang mungkin tidak dieksekusi oleh web server, jika konfigurasi web server (Apache/Nginx) tidak dikunci dengan benar, ada risiko eksekusi file berbahaya jika penyerang mengunggah file yang mengandung script di dalam gambar/PDF yang sah.
- **Usulan**: Implementasi *File Content Integrity Check* (misal: re-process gambar via GD Library/ImageMagick untuk membuang metada/payload) dan pastikan folder upload memiliki `non-executable` header via `.htaccess`.
- **Status**: OPEN

## G4B-02: Potensi IDOR pada Endpoint CRD
- **Severity**: Medium
- **Path**: `php-crud/smart_grnCRD.php`
- **Bukti & Dampak**: Endpoint `get`, `update`, `delete` dalam `smart_grnCRD.php` memvalidasi session user, namun tidak memvalidasi apakah user tersebut memiliki hak milik (owner) atas record GRN tersebut. User dengan akses `FormAccess` yang sama dapat melihat atau menghapus GRN milik user lain atau departemen lain.
- **Usulan**: Tambahkan *row-level security* atau pemeriksaan `created_by = current_user_id` pada query untuk operasi `get`, `update`, dan `delete` kecuali untuk user dengan role Admin/Supervisor.
- **Status**: OPEN

## Rekapitulasi Akhir Audit Lintas Modul (Gelombang 1 s/d 4B)

| ID | Severity | Modul | Deskripsi Singkat | Status |
| :--- | :--- | :--- | :--- | :--- |
| G1-01 | Blocker | Proyek/RAB | ... | ... |
| G3B-01 | High | Keuangan | ... | ... |
| G4A-01 | High | Payroll | IGNORED (Keputusan Pengguna) | IGNORED |
| G4B-01 | High | Smart GRN | Celah Keamanan Upload | OPEN |
| G4B-02 | Medium | Smart GRN | Potensi IDOR | OPEN |

*(Catatan: Rekap ini mencakup temuan dari seluruh audit. Silakan pilih prioritas Blocker/High untuk perbaikan segera.)*

## G4A-02: Ketidakjelasan Pembebanan Biaya Alat Berat (Equipment)
- **Severity**: Medium
- **Path**: `php-crud/m.proyekCRD.php` (dan referensi kategori expense)
- **Bukti & Dampak**: Pembebanan biaya alat berat masih mengandalkan kategori expense `Peralatan` di `m.proyekCRD.php`. Tidak ada pelacakan penggunaan unit (Hours Meter/Daily Activity Report) yang terikat langsung ke modul operasional alat berat. Dampaknya adalah:
  - Kesulitan membedakan biaya sewa alat (Client-Supplied vs Own) dalam laporan biaya proyek yang detail.
  - Risiko pembebanan biaya ganda atau selisih antara invoice subkon alat dan realisasi jam kerja alat.
- **Usulan**: Perlu modul operasional alat berat yang menangkap data *Daily Activity Report* (DAR) agar pembebanan biaya ke proyek dapat dikaitkan dengan jam operasi nyata (Hours Meter).

## G4A-03: Integritas Data Karyawan pada m.employeeCRD.php
- **Severity**: Medium
- **Path**: `php-crud/m.employeeCRD.php:74-145` (Create)
- **Bukti & Dampak**: `m.employeeCRD.php` menggunakan transaksi `pg_query` untuk memisahkan antara `m_employee`, `employee_department`, dan `employee_section`. Meskipun ada transaksi, tidak ditemukan pengecekan *Foreign Key* atau *Constraint* yang lebih ketat jika terjadi *race condition* saat perpindahan departemen/status yang sering terjadi di proyek.
- **Usulan**: Tambahkan *constraint* atau logic `Period Locking` agar data karyawan tidak dapat diubah (atau riwayat departemen tidak dapat disisipkan) pada periode yang sudah ditutup buku.

## Status Umum
- Modul Payroll dan Equipment saat ini bersifat **Implisit** (menumpang di modul expense/subcon).
- Belum ditemukan *Blocker* kritis pada kode yang sudah ada, namun terdapat *Risk* tinggi pada integritas data biaya tenaga kerja dan alat berat untuk proyek skala besar.
