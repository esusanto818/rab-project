# Handover Sesi Pengembangan: Modul Proyek AI, Print Task & Kesiapan Proyek (`router?id=178`)

- **Tanggal:** 20 Desember 2026
- **Workspace Dev:** `/home/myadmin/proyekgmn-dev`
- **Database Dev:** `proyekGMN_test`
- **Database Produksi Lokal:** `proyekGMN`
- **Dokumentasi Teknis:** `/home/myadmin/proyekgmn-dev/docs/MODUL_PROYEK_AI_DAN_KESIAPAN_PROYEK.md`

---

## 1. Status Pekerjaan yang Sudah Selesai & Terverifikasi

### A. Modul Proyek & AI Task/RAB (`router?id=118`)
1. **Multi-Provider AI Failover & Diagnostik (`php-func/ai_client.php` & `php-crud/m.proyekCRD.php`):**
   - Menghapus hardcode `GOOGLE_API_KEY` dan nama model lama di `m.proyekCRD.php`.
   - Menambahkan `ai_request_with_failover()` di `php-func/ai_client.php` yang mengambil seluruh provider aktif (`is_active = true`) dari `ai_provider_config` (`router?id=173`) dengan urutan prioritas **Gemini → Groq → OpenAI** dan `max_tokens` minimal `16384` (Gemini) / `8192` (lainnya).
   - Menampilkan info provider/model dan catatan failover di banner **Analisis AI**, atau menampilkan rincian penyebab error tiap provider jika seluruh provider gagal.
2. **Normalisasi Kategori & Pemisahan ke `task_expenses` (`php-crud/m.proyekCRD.php`):**
   - `mpExpCategory()` otomatis memetakan alias/typo kategori biaya (misalnya `peralatn` → `Peralatan`, `jasa`/`subkon` → `Upah`, `''` → `Lain-lain`).
   - Penyimpanan & pembacaan item biaya/jasa (`expenses`) dipindahkan dari `task_materials` ke tabel **`task_expenses`** (`task_id`, `budget_item_id`, `amount_budget`) untuk mematuhi trigger PostgreSQL `fn_check_task_material_category()`.
3. **Perbaikan UI Modal & Print Task (`js/m.proyek.js`, `js/m.proyek.print.js`, `views/m.proyek.print.php`, `css/app-theme.css`):**
   - Menambahkan class alert `.ai-alert-danger`, `.ai-alert-warning`, `.ai-alert-ok` dan background solid `#aiSticky` di `css/app-theme.css`.
   - Menambahkan pemisah ribuan (`fmtRp`) pada input Budget dan Nilai Kontrak (Plafon) di modal AI/Edit.
   - Menampilkan **Nama Proyek** pada header modal Edit Proyek dan modal Review/Edit Task & Material.
   - Memperbaiki `<script src="../js/m.proyek.print.js?v=...">` di `views/m.proyek.print.php` dan menambahkan kolom **Material Task**, **Biaya / Jasa**, **Estimasi (Max)**, serta baris **Total Estimasi Seluruh Task** pada halaman Print Task.

### B. Modul Kesiapan Proyek (`router?id=178`)
1. **Menu & Hak Akses (`proyekGMN_test`):**
   - Terdaftar pada `m_form_name` (`id = 178`, `group_id = 78`, `seq = 7020`, `php_url = project_readiness.php`, `js_url = project_readiness.js`, `active = true`) dengan salinan hak akses dari `form_id = 118` (`m_user_access_menu` & `m_role_access_menu`).
2. **Backend (`php-crud/project_readinessCRD.php`):**
   - `task=read`: Mengambil proyek aktif (`status <> 'Selesai'`), menyaring item material RAB (`LOWER(COALESCE(bi.category, '')) = 'material'` atau `bi.material_id IS NOT NULL AND bi.expense_id IS NULL`), menjumlahkan alokasi aktif dari `project_material_allocations` (baik via `budget_item_id` maupun `material_id`), dan menghitung badge status (`SIAP`, `PARSIAL`, `BELUM SAMA SEKALI`, `BELUM ADA RAB`).
   - `task=read_detail`: Mengambil rincian material per proyek beserta `Qty RAB`, `Teralokasi`, `Terpakai (Issued)`, `Kekurangan`, `Stok Gudang` (`view_stock_balance`), dan `Status Item`.
3. **Frontend (`js/project_readiness.js` & `css/app-theme.css`):**
   - Menyembunyikan `#editorWdw` dan ikon CRUD generik saat inisialisasi agar layar langsung menampilkan grid proyek (atas) dan rincian material (bawah).
   - Dilengkapi filter status, tombol pintas **Alokasi Material (`router?id=176&project_id=...`)**, **Buat PR Kekurangan (`router?id=138&project_id=...`)** via `sessionStorage` (`pr_draft_from_allocation`), serta **Auto-Refresh** (`visibilitychange`, `window.focus`, dan polling 30 detik).

---

## 2. Langkah Lanjutan untuk Thread Berikutnya

1. **Uji Alur Ujung-ke-Ujung (E2E) Kesiapan Proyek → Alokasi Material → Buat PR Kekurangan:**
   - Pastikan alokasi dari `router?id=176` langsung mengubah badge di `router?id=178` (`BELUM SAMA SEKALI` → `PARSIAL` → `SIAP`).
   - Pastikan tombol **Buat PR Kekurangan** mengisi draft item kekurangan di `router?id=138`.
2. **Sinkronisasi Database ke Produksi Lokal (`proyekGMN`):**
   - Salin registrasi menu `id=178` dan hak aksesnya (`m_form_name`, `m_user_access_menu`, `m_role_access_menu`) dari `proyekGMN_test` ke database `proyekGMN` (serta pastikan tabel `task_expenses` dan trigger terkait sudah sinkron).
3. **Deployment Kode ke Folder Produksi Lokal (jika sudah siap):**
   - Salin file yang sudah teruji dari `/home/myadmin/proyekgmn-dev` ke direktori produksi lokal dengan validasi sintaks tanpa `git commit` otomatis.

---

## 3. Aturan Kerja Proyek (Wajib Dipatuhi)

- Seluruh dokumentasi selalu disimpan di `/home/myadmin/proyekgmn-dev/docs`.
- Perubahan file di `php-crud/` menggunakan skrip PHP CLI singkat (maksimal 35 baris).
- Dilarang menulis inline CSS di file `.php` atau `.js` (semua styling dipusatkan di `css/app-theme.css`).
- Selalu validasi sintaks (`php -l` / `node --check`) setelah mengubah file dan jangan jalankan `git commit` otomatis.
