# HANDOFF ESTAFET — RAB-PROJECT (`proyekgmn-dev`)
**Tanggal:** 1 Januari 2027  
**Workspace DEV:** `/home/myadmin/proyekgmn-dev` (Database: `proyekGMN_test` | Branch: `dev`)  
**Workspace LIVE:** `/home/myadmin/proyekgmn` (Database: `proyekGMN` — *STRICTLY UNTOUCHED / BELUM DI-DEPLOY*)

---

## 1. Ringkasan Pencapaian & Perubahan Selesai di DEV

1. **Dashboard Terpadu (`views/dashboard.php`):**
   - Tab utama **Ringkasan Proyek** kini menggabungkan langsung **4 Kartu KPI EVM**, **Matriks Kinerja Lintas Proyek**, serta sub-panel interaktif (*inline* tanpa membuka tab baru): **Kurva-S SVG**, **Gantt Chart Timeline**, **Detail EVM & Buku Besar Kas**, dan **Adendum/VO & Retensi**.
2. **Modul Kontrol Proyek Baru (`router?id=180` – `183`):**
   - **Kurva-S Proyek (`id=180`):** Grafik mingguan/bulanan *Rencana Kumulatif*, *Realisasi Fisik*, *Serapan Biaya*, serta indikator `SPI` & `CPI`.
   - **Gantt Chart Proyek (`id=181`):** Timeline WBS horizontal dengan mode *zoom*, kolom *sticky*, penanda SPK, dan edit tanggal jadwal langsung.
   - **Earned Value & Cashflow (`id=182`):** Perhitungan lengkap `BAC, PV, EV, AC, SV, CV, SPI, CPI, EAC, ETC, VAC` serta **Buku Besar Arus Kas Proyek**.
   - **Adendum / VO & Retensi Termin (`id=183`):** Approval VO (`ADD-...`) otomatis memperbarui nilai kontrak & tanggal selesai proyek; rilis retensi (`REL-...`) otomatis menerbitkan invoice tagihan baru (`INV-...`) dan jurnal `PROJECT_INVOICE`.
3. **Konsolidasi Modul & Penyederhanaan Navigasi Menu:**
   - **Data Proyek & Kontrak (`router?id=118`):** Re-design form tema gelap kontras tinggi, repositori **Upload Foto Lokasi / Gambar Kerja / Model 3D** (`public.project_attachments`), **Impor BOQ / RAB (CSV)**, dan **BIM 3D Viewer** *inline*.
   - **Monitoring Proyek (`router?id=178`):** Menggabungkan *Kesiapan Eksekusi & Alokasi* + *Pemakaian Material vs Progres* (`id=154` dinonaktifkan).
   - **Perencanaan & Alokasi Material (`router?id=176`):** Menggabungkan *Alokasi Stok & Smart Alokasi* + *Perencanaan Beli (Purchase Planning) & Cek Stok* (`id=138` dinonaktifkan).
   - **Progress Proyek & Subkon (`router?id=146`):** Menggabungkan *Progress Proyek Utama* + *Opname BAPP Subkontraktor* + shortcut ke **Mobile Daily Site Report (`router?id=147`)** (dilengkapi **Pra-Analisa Foto vs Task AI Vision**, **Auto-Weather GPS & Jam Terhenti**, **Stepper Tenaga Kerja & K3**, dan **Cetak PDF**).
   - **Kartu Piutang & Hutang (`router?id=165`):** Menggabungkan *Piutang Klien (AR)*, *Hutang Supplier (AP)* (`ap.aging.php` dinonaktifkan), serta tab **Info Tagihan Subkon (`Read-Only / Zero-Journal`)**.
   - **Approval PR & PO (`router?id=174`):** Dipindahkan ke grup menu **Inventory** dengan tab **Kotak Approval (PR & PO)** + **Matriks Approval Berjenjang** (`id=185` Petty Cash duplikat dinonaktifkan; tetap memakai `id=179`).
4. **Materi Presentasi & Penawaran:**
   - Slide deck interaktif 9-slide siap cetak PDF tersimpan di `docs/PRESENTASI_RAB_PROJECT.html` dan halaman *landing* `index.php` telah diperbarui.

---

## 2. Daftar Tugas Sesi Berikutnya (Lanjut Nanti)

1. **Uji Coba End-to-End Skenario Baru di Browser DEV (`proyekGMN_test`):**
   - Uji input & *approve* **Adendum/VO & Rilis Retensi (`router?id=183`)** → cek invoice baru & jurnal `PROJECT_INVOICE`.
   - Uji input & *posting* **Petty Cash Proyek (`router?id=179`)** → cek dampaknya ke **Actual Cost (`AC`)** di **EVM (`router?id=182`)** dan **Dashboard (`dashboard.php`)**.
   - Uji **Approval PR & PO (`router?id=174`)** pada dokumen berstatus *Diajukan*.
2. **Skrip Migrasi & Deployment Aman DEV (`proyekgmn-dev`) → LIVE (`proyekgmn`):**
   - Lakukan *full backup* database `proyekGMN` & direktori `/home/myadmin/proyekgmn` terlebih dahulu.
   - Jalankan migrasi SQL idempoten (`project_addendums`, `project_attachments`, dan pembaruan `m_form_name` + RBAC) ke `proyekGMN` tanpa menyalin data uji `proyekGMN_test`.
   - Jalankan rekonsiliasi terkontrol untuk selisih historis AR lama (`-8.300.000.000,01`) di `proyekGMN` setelah disetujui.
