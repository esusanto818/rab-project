Handover Pengerjaan — Modul Kesiapan Proyek (router?id=178) & Lanjutan

Tanggal: 19 Desember 2026
Direktori Kerja: /home/myadmin/proyekgmn-dev
Direktori Dokumentasi: /home/myadmin/proyekgmn-dev/docs
Database Aktif Dev: proyekGMN_test (default di php-class/crudClass.php baris 2 & 38; sinkronkan ke proyekGMN setelah selesai)

1. Pekerjaan yang Sudah Selesai & Terverifikasi

1. Modul Sebelumnya (Terselesaikan):
	• Smart Material Allocation (router?id=176): Validasi ketat kuota RAB (REJECTED_RAB), pemisahan tombol Alokasikan Stok (ACTIVE) dan Buat PR (redirect via sessionStorage pr_draft_from_allocation ke router?id=138), serta tombol #smartAlloc di includes/div-header-icn.php.
	• Bin Location (router?id=133) & WH Receiving (router?id=134): Penambahan kolom bin_location_id pada public.stock_movements, update PostStockMovement(), backfill WHR-2610-00001, dan perbaikan read_bin_detail.
	• Kartu Stok (router?id=136): Filter -- Semua Gudang -- & -- Semua Barang --, urutan Material → Proyek → Gudang, dan pemusatan style grid di css/app-theme.css.
2. Registrasi Menu & Hak Akses Kesiapan Proyek (id=178):
	• Menu lama id=177 (project_material_monitor) sudah dibersihkan dari m_form_name, m_user_access_menu, dan m_role_access_menu.
	• Menu id=178 (Kesiapan Proyek, php_url='project_readiness.php', js_url='project_readiness.js', active=true) sudah dipindahkan ke group_id = 78 (V. PROYEK → ADMINISTRATION) dengan seq = 7020 (di bawah BIAYA LANGSUNG).
	• Hak akses user (m_user_access_menu) dan role (m_role_access_menu) sudah disalin dari form_id = 118 (PROYEK) dan sudah dibersihkan dari duplikat.
3. Verifikasi File Modul id=178:
	• File views/project_readiness.php (1.062 bytes), php-crud/project_readinessCRD.php (9.931 bytes), dan js/project_readiness.js (2.579 bytes) sudah ada, lulus php -l dan node --check, serta bebas inline CSS (NO_INLINE_CSS_OK).

2. Kendala Terakhir yang Perlu Dilanjutkan (router?id=178)

• Gejala Saat Ini: Halaman http://127.0.0.1/rab-project/dev/views/router?id=178 sudah bisa diakses tanpa error file tidak ditemukan, tetapi layar hanya menampilkan bar/modal kosong bertombol SAVE dan DISCARD (grid daftar proyek, badge kesiapan, dan panel rincian material belum ter-render).
• Dugaan Penyebab:
	1. Ketidakcocokan ID elemen kontainer HTML di views/project_readiness.php dengan target render di js/project_readiness.js.
	2. Error runtime JavaScript di js/project_readiness.js (misalnya pemanggilan komponen/fungsi global ExtJS atau helper yang belum terdefinisi).
	3. Respons JSON dari php-crud/project_readinessCRD.php kosong atau mengembalikan error SQL.

3. Langkah Eksekusi untuk Sesi Berikutnya

1. Inspeksi Kode views/project_readiness.php, js/project_readiness.js, dan php-crud/project_readinessCRD.php:bash
cd /home/myadmin/proyekgmn-dev && \
echo "=== VIEWS ===" && cat views/project_readiness.php && \
echo "=== JS ===" && cat js/project_readiness.js && \
echo "=== CRUD HEAD ===" && head -n 50 php-crud/project_readinessCRD.php
Use code with caution.
2. Cek DevTools Browser (F12) pada router?id=178:
	• Periksa tab Console untuk error JS merah dan tab Network untuk respons project_readinessCRD.php.
3. Perbaiki Render UI & Uji Fitur Lengkap:
	• Pastikan daftar proyek aktif (status <> 'Selesai') tampil dengan badge kesiapan (SIAP, PARSIAL, BELUM SAMA SEKALI, BELUM ADA RAB).
	• Uji panel rincian material per proyek serta tombol pintas ke Alokasi Material (router?id=176) dan Buat PR Kekurangan (router?id=138).
4. Sinkronisasi ke Database Produksi Lokal (proyekGMN):
	• Setelah id=178 berjalan normal di proyekGMN_test, sinkronkan record m_form_name, m_user_access_menu, dan m_role_access_menu untuk id=178 (serta penghapusan id=177) ke database proyekGMN.

4. Aturan Lingkungan Penting

• Simpan seluruh file dokumentasi di /home/myadmin/proyekgmn-dev/docs.
• Jangan gunakan tool Update/Write pada folder php-crud/ (gunakan skrip PHP CLI singkat maksimal 35 baris per eksekusi).
• Pisahkan seluruh CSS ke css/app-theme.css (tanpa inline CSS di .php maupun .js).
• Jangan lakukan git commit otomatis.
• Selalu jalankan php -l untuk file PHP dan node --check untuk file JS setelah diubah.
