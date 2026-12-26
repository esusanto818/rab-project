# Dokumentasi Pembaruan: Modul Proyek AI, Print Task & Kesiapan Proyek (`router?id=178`)

- **Tanggal Pembaruan:** 20 Desember 2026
- **Direktori Kerja:** `/home/myadmin/proyekgmn-dev`
- **Database Dev:** `proyekGMN_test`
- **Status:** Terverifikasi di Environment Dev (tanpa inline CSS, lulus `php -l` & `node --check`)

---

## 1. Ringkasan Perubahan Utama

1. **Multi-Provider AI Failover & Diagnostik (`php-func/ai_client.php` & `php-crud/m.proyekCRD.php`)**
   - Menghapus hardcode `GOOGLE_API_KEY` dan model lama (`gemini-3.6-flash` / `gemini-3.5-flash-lite`) di `m.proyekCRD.php`.
   - Menambahkan fungsi `ai_request_with_failover()` di `php-func/ai_client.php` yang membaca seluruh provider aktif (`is_active = true`) dari tabel `ai_provider_config` (menu **Konfigurasi AI `router?id=173`**) dengan urutan prioritas **Gemini → Groq → OpenAI**.
   - Menaikkan batas `max_tokens` minimal (`16384` untuk Gemini, `8192` untuk provider lain) agar respons JSON BoQ yang panjang tidak terpotong di tengah.
   - Menampilkan informasi provider & model yang berhasil digunakan (beserta catatan failover jika provider utama gagal) langsung di banner **Analisis AI**, atau menampilkan rincian penyebab error tiap provider ke user jika seluruh provider gagal.

2. **Normalisasi Kategori & Pemisahan Tabel `task_expenses` (`php-crud/m.proyekCRD.php`)**
   - Menambahkan pemetaan alias/typo kategori biaya pada `mpExpCategory()` (misalnya `peralatn`/`alat` → `Peralatan`, `jasa`/`tenaga`/`subkon` → `Upah`, `mobilisasi` → `Transport`, `makan` → `Konsumsi`, serta default `''` → `Lain-lain`).
   - Memisahkan penyimpanan item biaya/jasa (`kind = 'expenses'`) dari `task_materials` ke tabel **`task_expenses`** (`task_id`, `budget_item_id`, `amount_budget`) untuk mematuhi trigger PostgreSQL `fn_check_task_material_category()` yang mewajibkan `task_materials` hanya mereferensikan `budget_items` berkategori `Material`.
   - Memperbarui query `mpLoadMaterialContext()`, `read_tasks`, dan `load_task_plan` agar membaca dan menjumlahkan data biaya dari `task_expenses` secara konsisten.

3. **Perbaikan Tampilan Modal Edit, Pemisah Ribuan & Print Task (`js/m.proyek.js`, `js/m.proyek.print.js`, `views/m.proyek.print.php`, `css/app-theme.css`)**
   - Menambahkan class alert terpusat di `css/app-theme.css` (`.ai-alert-danger`, `.ai-alert-warning`, `.ai-alert-ok`) serta background solid pada sticky summary bar (`#aiSticky`) agar tidak bertumpuk saat digulir.
   - Menambahkan pemisah ribuan (`fmtRp`) pada kolom input **Budget** dan **Nilai Kontrak (Plafon)** di modal Review/Edit AI.
   - Menampilkan **Nama Proyek** secara dinamis pada header jendela **Edit Proyek** dan modal **Review / Edit Task & Material**.
   - Memperbaiki jalur skrip `../js/m.proyek.print.js` pada `views/m.proyek.print.php` serta menambahkan kolom **Material Task**, **Biaya / Jasa**, **Estimasi (Max)**, dan baris **Total Estimasi Seluruh Task** di `js/m.proyek.print.js`.

4. **Implementasi Penuh Modul Kesiapan Proyek (`router?id=178`)**
   - **Registrasi Menu & Hak Akses:** Terdaftar pada `m_form_name` (`id = 178`, `group_id = 78` / `V. PROYEK → ADMINISTRATION`, `seq = 7020`, `php_url = project_readiness.php`, `js_url = project_readiness.js`, `active = true`) dengan salinan hak akses dari `form_id = 118` (`m_user_access_menu` & `m_role_access_menu`).
   - **Backend (`php-crud/project_readinessCRD.php`):**
     - `task=read`: Mengambil seluruh proyek aktif (`status <> 'Selesai'`) beserta jumlah item material RAB (`LOWER(COALESCE(bi.category, '')) = 'material'` atau `bi.material_id IS NOT NULL AND bi.expense_id IS NULL`), total alokasi aktif dari `project_material_allocations` (baik via `budget_item_id` maupun `material_id`), total kekurangan, persentase kesiapan, serta status badge otomatis (`SIAP`, `PARSIAL`, `BELUM SAMA SEKALI`, `BELUM ADA RAB`).
     - `task=read_detail`: Menampilkan rincian item material per proyek beserta `Qty RAB`, `Teralokasi`, `Terpakai (Issued)`, `Kekurangan`, `Stok Gudang` (`view_stock_balance`), dan `Status Item`.
   - **Frontend (`js/project_readiness.js` & `css/app-theme.css`):**
     - Menyembunyikan modal `#editorWdw` dan ikon CRUD generik saat inisialisasi agar layar langsung menampilkan grid atas (Daftar Proyek Aktif) dan grid bawah (Rincian Material Proyek).
     - Dilengkapi tombol pintas ke **Alokasi Material (`router?id=176&project_id=...`)** dan **Buat PR Kekurangan (`router?id=138&project_id=...`)** yang otomatis mengirim daftar item kurang via `sessionStorage` (`pr_draft_from_allocation`).
     - Dilengkapi **Auto-Refresh** otomatis saat tab kembali aktif (`visibilitychange` / `window.focus`) dan polling ringan setiap 30 detik sambil mempertahankan baris proyek yang sedang dipilih.

---

## 2. Daftar File yang Diubah / Dibuat

| File | Keterangan Perubahan |
| :--- | :--- |
| `php-func/ai_client.php` | Penambahan fungsi `ai_request_with_failover()` lintas provider (`gemini`, `groq`, `openai`, `ollama`) |
| `php-crud/m.proyekCRD.php` | Integrasi `ai_request_with_failover()`, normalisasi alias `mpExpCategory()`, pemisahan penyimpanan & pembacaan ke `task_expenses` |
| `js/m.proyek.js` | Class alert `.ai-alert-*`, pemisah ribuan input Budget & Kontrak, tampilkan nama proyek di header modal Edit & Task |
| `views/m.proyek.print.php` | Perbaikan path `<script src="../js/m.proyek.print.js?v=...">` dengan cache-busting |
| `js/m.proyek.print.js` | Penambahan kolom `Material Task`, `Biaya / Jasa`, `Estimasi (Max)`, dan total estimasi di tabel Print Task |
| `php-crud/project_readinessCRD.php` | Endpoint `read` dan `read_detail` untuk perhitungan kesiapan material proyek |
| `js/project_readiness.js` | UI dua panel (Proyek & Rincian Material), filter status, tombol pintas `router?id=176` & `router?id=138`, serta auto-refresh |
| `css/app-theme.css` | Penambahan class `.ai-alert-danger`, `.ai-alert-warning`, `.ai-alert-ok`, `#aiSticky`, `.pr-badge-*`, dan `.pr-detail-spacer` |

---

## 3. Verifikasi & Langkah Lanjutan (Produksi Lokal)

### Perintah Verifikasi Sintaks & File
```bash
cd /home/myadmin/proyekgmn-dev && \
php -l php-func/ai_client.php && \
php -l php-crud/m.proyekCRD.php && \
php -l php-crud/project_readinessCRD.php && \
php -l views/m.proyek.print.php && \
node --check js/m.proyek.js && \
node --check js/m.proyek.print.js && \
node --check js/project_readiness.js
```

### Sinkronisasi Database ke Produksi Lokal (`proyekGMN`)
Sebelum memindahkan kode ke folder produksi lokal, pastikan registrasi menu `id=178` dan hak aksesnya (`m_form_name`, `m_user_access_menu`, `m_role_access_menu`) disalin dari `proyekGMN_test` ke database `proyekGMN`.

---

## 4. Log Deployment Produksi Lokal
- **Waktu Deployment:** 20 Desember 2026, 10:24 WIB
- **Direktori Tujuan:** `/home/myadmin/proyekgmn`
- **Database Tujuan:** `proyekGMN` (sinkronisasi fungsi trigger `fn_check_task_material_category()`, menu `id = 178`, `104` baris `m_user_access_menu`, dan `1` baris `m_role_access_menu`)
- **Direktori Backup:** `/home/myadmin/backup_proyekgmn_20261220_102429`
- **Status Validasi:** Seluruh file PHP dan JavaScript lolos `php -l` dan `node --check` tanpa error.
