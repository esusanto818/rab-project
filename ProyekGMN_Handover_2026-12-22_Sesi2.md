# Handover Pengembangan ProyekGMN — Sesi 2 (22 Desember 2026)

## 1. Ringkasan Modul yang Diperbarui & Diuji (`dev`)

### A. Purchase Order (`router?id=24`)
* **File:** `js/po.js`
* **Perubahan:** Kolom badge **Posisi PO** dipindahkan tepat setelah **No. PO** dan tabel diatur `forceFit: true`.
* **Status:** Teruji (`PARTIAL RCV` tampil di `PO-2612-00001`).

### B. Warehouse Receiving (`router?id=134`)
* **File:** `js/whrcv.js`, `php-crud/whrcvCRD.php`
* **Perubahan:**
  * Ditambahkan field **Default Bin Location** di header form penerima.
  * Jika baris item dikosongkan bin-nya, otomatis memakai `Default Bin Location` dari header; jika diisi manual per baris (termasuk saat *Split Bin*), nilai baris tetap diprioritaskan.
  * Mendukung penerimaan parsial lintas gudang dari 1 dokumen GRN (misal sebagian ke **Gudang Utama**, sisanya ke **Gudang Proyek**).

### C. Alokasi Material Proyek (`router?id=176`)
* **File:** `js/material_allocation.js`, `js/material_allocation_ui.js`, `php-crud/material_allocationCRD.php`
* **Perubahan:**
  * **Guard Alokasi Subkon `INCLUDE`:** Diterapkan penuh pada `get_project_materials`, `create`/`update` manual, serta `parse_smart_allocation` & `save_smart_allocation`.
  * **Header Filter Cepat:** Ditambahkan bar filter **Kartu Proyek** dan 4 **Kartu Status** (`Semua Item`, `Siap Issue`, `Perlu Buat PO`, `Menunggu PO`).
  * **Kolom Task RAB:** Ditambahkan informasi task RAB terkait pada grid utama.
  * **Panel Detail Bawah (History Transaksi Material):** Saat baris material diklik, menampilkan riwayat kronologis lengkap (`1. PO` → `2. GRN` → `3. W/H Receiving` → `4. Alokasi Proyek` → `5. SPK` → `6. W/H Issuing`) beserta nomor dokumen, tanggal, gudang/lot/mandor, qty, dan tombol **`Issue Material Ini`**.
  * **Sinkronisasi `qty_issued`:** Kolom `SUDAH ISSUE` dan `SISA ALOKASI` otomatis ter-update saat transaksi Warehouse Issuing diposting (`posted`).

### D. SPK - Surat Perintah Kerja (`router?id=153`)
* **File:** `js/spk.js`, `php-crud/spkCRD.php`, `php-func/function.spk.php`
* **Perubahan:**
  * Tombol **`+ Semua Material (Qty Maks)`** difilter berdasarkan **Task Proyek** yang ditambahkan ke SPK (`task_materials`) dan otomatis mengisi kolom **Untuk Task**.
  * **Pembulatan ke Atas (`ceil`):** Kuota SPK dibulatkan ke atas untuk satuan tanpa melebihi `sisa_rab`, `sisa_alokasi_proyek`, maupun `stock_available` gudang.

### E. Warehouse Issuing (`router?id=144`)
* **File:** `js/warehouse.issuing.js`, `php-crud/warehouse.issuingCRD.php`
* **Perubahan:**
  * Ditambahkan endpoint `lookup_spk` dan filter material berdasarkan `spk_id` (`Diterbitkan`).
  * Ditambahkan tombol **`+ Semua Material`**, tabel `forceFit: true` (lebar penuh), serta tombol merah **`X` (Hapus baris)** di sisi kanan grid.
  * Saat diposting (`posted`), otomatis mengurangi `qty_allocated` (`qty_issued` & status `PARTIAL_ISSUED` / `ISSUED`) pada `project_material_allocations`.

### F. Progress Proyek Berbasis Task + AI Vision Audit (`router?id=146`)
* **File:** `js/project.progress.js`, `php-crud/project.progressCRD.php`
* **Perubahan:**
  * **Endpoint `photo` Sesi-Login:** Link `Foto 1` pada bukti klaim diarahkan ke `project.progressCRD.php?task=photo&file=...` untuk melewati blokir `.htaccess` `uploads/progress/` dengan pemeriksaan sesi login.
  * **Entry Minimal Berbasis Task Proyek:** Ditambahkan 1 dropdown **Task Proyek** di form `Lapor Progress` dan diperbesar menjadi `680x590` dengan panel **Hasil Analisa AI**.
  * **AI Vision Audit (`ai_vision_extract`):** Foto bukti yang diunggah diaudit otomatis terhadap **Task Proyek** yang dipilih:
    * **Sesuai Task:** Klaim diajukan (`Diajukan`) dengan catatan `[AI Verified: ...]` dan saat diverifikasi memperbarui `project_tasks.progress` serta total `projects.progress`.
    * **Tidak Sesuai / Bohong:** **Foto bukti tetap disimpan** di `uploads/progress/` sebagai arsip audit, tetapi **progres otomatis dikunci `0%`** dengan status **`Ditolak` / `Ditolak AI (0%)`** dan alasan deteksi AI.

---

## 2. Posisi Data Uji Coba Terkini (`dev` — Proyek: Gedung Wisma A - Surabaya)
* **PO:** `PO-2612-00001` (sudah diproses GRN & W/H Rcv).
* **Kontrak Subkon (`router?id=161`):** `SPK-2612-00001` (`KONTRAKTOR A`, `Exclude (By Company)`, status `Disetujui`).
* **SPK (`router?id=153`):**
  * `SPK-2612-00001` (`Subkon`, 9 item material, status `Diterbitkan`).
  * `SPK-2612-00002` (`Internal`, 10 item material, status `Diterbitkan`).
* **Warehouse Issuing (`router?id=144`):** `GI-2612-00001` (`posted`, 10 item untuk `SPK-2612-00002` dari `Gudang Utama`).
* **Progress Proyek (`router?id=146`):** Klaim task `Persiapan dan Pekerjaan Tanah` (`20%`) sudah lolos audit AI Vision dan berstatus `Diajukan` (menunggu verifikasi).

---

## 3. Rencana Lanjutan (Sesi 3)
1. **Penyatuan Progress Subkon ke Progress Proyek Berbasis Task (`router?id=146`):**
   * Mendeteksi otomatis apakah `Task Proyek` yang dilaporkan terhubung ke kontrak/SPK subkon (`subcon_contract_tasks` / `spk_tasks`).
   * Saat klaim diverifikasi, otomatis memperbarui progres pada kontrak/SPK subkon agar langsung siap ditagihkan di modul **Subcon Invoice**.
2. **Uji End-to-End Subcon Invoice:** Memastikan tagihan subkon terbentuk dari progres task yang sudah diverifikasi.
3. **Sinkronisasi `dev` → `prod`:** Menyalin seluruh file yang telah teruji dari `/home/myadmin/proyekgmn-dev/` ke direktori `prod` beserta backup dan migrasi kolom database (`spk_id`, `task_id`, `task_percent_claimed`, `progress`).
