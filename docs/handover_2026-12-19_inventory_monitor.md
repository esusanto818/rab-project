# Handover Pengerjaan — Smart Alokasi, Kartu Stok, Bin Location & Monitor Material Proyek
**Tanggal:** 19 Desember 2026  
**Direktori Kerja:** `/home/myadmin/proyekgmn-dev`  
**Database Aktif:** `proyekGMN` (sudah disinkronkan dari `proyekGMN_test`)

---

## 1. Pekerjaan yang Sudah Selesai & Terverifikasi
1. **Sinkronisasi Database (`proyekGMN_test` → `proyekGMN`):**
   - Seluruh skema dan data terbaru telah disalin ke database aktif `proyekGMN`.
2. **Smart Material Allocation (`router?id=176` — `php-crud/material_allocationCRD.php` & `js/material_allocation.js`):**
   - **Validasi Ketat Kuota RAB:** Menghapus status `PENDING_APPROVAL` untuk permintaan over-RAB; sistem menolak tegas (`REJECTED_RAB`) jika `qty_requested > remaining_rab`.
   - **Pemisahan Tombol Aksi:**
     - **Alokasikan Stok:** Menyimpan stok bebas (`allocatable_qty`) langsung berstatus `ACTIVE`.
     - **Buat PR:** Menyimpan draf kekurangan (`shortage_pr_qty`) ke `sessionStorage` (`pr_draft_from_allocation`) dan mengarahkan ke **Purchase Planning (`router?id=138&project_id=...`)** (`js/purchase.planning.js`).
   - **UI & Toolbar:** Tombol `#smartAlloc` di `includes/div-header-icn.php` memakai ikon `flash_on`, lebar `88px` di `css/app-theme.css`, otomatis tersembunyi di halaman selain `id=176`, dan input otomatis dibersihkan setelah validasi selesai.
3. **Bin Location (`router?id=133`) & WH Receiving (`router?id=134`):**
   - Menambahkan kolom `bin_location_id` pada `public.stock_movements`, memperbarui `PostStockMovement()` (`php-func/function.all.php`) dan `php-crud/whrcvCRD.php`, serta backfill data historis (`WHR-2610-00001`).
   - Memperbaiki `read_bin_detail` di `php-crud/bin.locationCRD.php` agar memakai tabel `public.materials` dan melebarkan grid `js/bin.location.js` maksimal selebar layar.
4. **Kartu Stok (`router?id=136` — `php-crud/stock.cardCRD.php` & `js/stock.card.js`):**
   - Mendukung opsi `-- Semua Gudang --` (`0`) dan `-- Semua Barang --` (`0`), diurutkan berdasarkan **Material → Proyek → Gudang**.
   - Menampilkan kolom **Bin / Rak**, **Dokumen / Ket.**, **Awal (Opening)**, **Masuk**, **Keluar**, **Fisik**, **Alokasi**, dan **Free Stock** (kolom Harga dihapus).
   - Penyelarasan global header-data grid & multi-line cell wrap dipusatkan di `css/app-theme.css`.

---

## 2. Langkah Lanjutan untuk Thread Berikutnya
1. **Selesaikan Registrasi Hak Akses Modul Baru `Monitor Material Proyek` (`id=177`):**
   - Record menu sudah masuk ke `m_form_name` (`id=177`, `group_id=78` [V. PROYEK → ADMINISTRATION], `seq=7020`, `title='MONITOR MATERIAL PROYEK'`, `php_url='project_material_monitor.php'`, `js_url='project_material_monitor.js'`, `active=true`).
   - Cek nama kolom pada `m_role_access_menu` dan `m_user_access_menu`, lalu salin hak akses dari `form_id = 118` (`PROYEK`) untuk `form_id = 177`.
2. **Verifikasi 3 File Modul `id=177`:**
   - Pastikan `views/project_material_monitor.php`, `php-crud/project_material_monitorCRD.php`, dan `js/project_material_monitor.js` tersedia, tervalidasi (`php -l` & `node --check`), dan tanpa inline CSS (menggunakan `css/app-theme.css`).
3. **Pengujian Browser:**
   - Logout & Login ulang agar menu muncul di **V. PROYEK → ADMINISTRATION → MONITOR MATERIAL PROYEK** (`router?id=177`).
   - Uji daftar proyek aktif (`status <> 'Selesai'`), badge status kesiapan (`SIAP`, `PARSIAL`, `BELUM SAMA SEKALI`, `BELUM ADA RAB`), panel rincian item material, serta tombol pintas ke **Alokasi Material (`id=176`)** dan **Buat PR Kekurangan (`id=138`)**.

---

## 3. Aturan Lingkungan Penting
- Jangan gunakan tool `Update`/`Write` pada folder `php-crud/` (gunakan skrip PHP CLI singkat maksimal 35 baris per eksekusi).
- Jangan lakukan `git commit` otomatis.
- Selalu jalankan `php -l` untuk file PHP dan `node --check` untuk file JS setelah diubah.
