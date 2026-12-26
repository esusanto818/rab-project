# Spesifikasi Teknis: Integrasi Warehouse Issue & Smart Natural Language Allocation (`router?id=176`)

## Aturan Bisnis Utama (Wajib Dipatuhi)
1. **Pemisahan Tegas Alokasi vs Warehouse Issue:**
   - **Alokasi Material (`router?id=176`)** mengunci kuota material untuk proyek berdasarkan RAB (`budget_items`) & ketersediaan stok bebas gudang. Jika stok gudang kurang, user **tidak boleh** memaksakan alokasi dari stok kosong, melainkan diarahkan untuk membeli dulu (Purchase Planning / PO).
   - **Warehouse Issue** **100% berbasis Alokasi** (`project_material_allocations` berstatus `ACTIVE`). Issue hanya memotong saldo `qty_allocated - qty_issued` dan tidak boleh langsung mengambil dari RAB tanpa alokasi.
2. **Patuhi Seluruh Guardrails di `docs/handover_20261218.md` & `CLAUDE.md`:**
   - Gunakan PDO murni, nama kolom baku (`materials.material_name`, `budget_items.qty_plan`), path AJAX `'../php-crud/<modul>CRD.php'`, tutup `#editorWdw` di akhir `Ext.onReady`, dan jaga agar tidak ada duplikasi fungsi helper (`if (!function_exists(...))`).
   - **Area Larangan Sentuh (Freeze):** Jangan ubah `po.js`, `poCRD.php`, `smart_grn.js`, `smart_grnCRD.php`, dan `purchase.planning*`.

---

## Tahap 1: Selesaikan Integrasi Alokasi Material (`id=176`) <-> Warehouse Issue
1. **Inspeksi Skema & File Warehouse Issue:** Periksa `m_form_name`, `views/`, `js/`, `php-crud/`, dan tabel PostgreSQL milik Warehouse Issue (`material_out_header`, `material_out_items`, dll.).
2. **Link Navigasi (`m_form_links` & Tombol UI):**
   - Daftarkan relasi 2 arah di `m_form_links` antara `id = 176` (Alokasi Material) dan form Warehouse Issue.
   - Tambahkan tombol **"Buat Warehouse Issue"** di `js/material_allocation.js` dan tombol **"Lihat Alokasi Proyek"** di `js/` milik Warehouse Issue.
3. **Pemotongan `qty_issued` FIFO & Validasi Ketat (`php-crud/` Warehouse Issue):**
   - Tambahkan kolom nullable `allocation_id` (FK ke `project_material_allocations.id`) pada tabel detail/header Warehouse Issue melalui migrasi SQL di `sql/`.
   - Kunci baris alokasi aktif dengan `FOR UPDATE` (`ORDER BY allocation_date ASC, id ASC`), validasi `qty_issue <= SUM(qty_allocated - qty_issued)`, potong `qty_issued` secara FIFO saat simpan/posting, dan kembalikan `qty_issued` saat dokumen Issue dibatalkan/dihapus.

---

## Tahap 2: Bangun Smart Natural Language Allocation + Auto-RAB Approval (`router?id=176`)
Tambahkan panel **"Smart Alokasi (Bahasa Alami)"** pada bagian atas modul Alokasi Material (`views/material_allocation.php`, `js/material_allocation.js`, dan `php-crud/material_allocationCRD.php`) dengan tetap mempertahankan grid monitoring & input manual yang sudah ada:

1. **Input Bahasa Alami (*Natural Language Entry*):**
   - Contoh perintah: *"Alokasikan semua material untuk proyek Gedung Wisma A - Surabaya"* atau *"Alokasikan 50 sak semen untuk proyek Gedung MERR"*.
   - Gunakan helper AI bersama (`php-func/ai_client.php` — cek fungsi yang tersedia terlebih dahulu agar tidak bentrok) + pencocokan fleksibel ke tabel `projects` (`ILIKE` / normalisasi nama proyek).
2. **Skenario A — Proyek Sudah Punya Task & RAB (`budget_items` ada):**
   - Tarik seluruh item material RAB proyek (`budget_items` join `materials`), hitung **Sisa Kuota RAB** (`qty_plan - sudah_dialokasikan`) sebagai **Default Qty Alokasi** (atau sesuai qty spesifik jika disebutkan di prompt).
   - Hitung **Stok Free Gudang** (`Stok Fisik` dari `stock_movements` dikurangi `Total Alokasi Aktif` seluruh proyek).
   - Tampilkan **Tabel Pratinjau Validasi**: `Kode`, `Nama Material`, `Qty RAB`, `Sudah Dialokasikan`, `Qty Diminta`, `Stok Free Gudang`, `Bisa Dialokasikan`, `Kurang (Perlu Beli)`, dan `Status`.
   - Sediakan tombol **"Simpan Semua Alokasi"** untuk menyimpan sekaligus semua item yang valid (`Bisa Dialokasikan > 0`) dalam 1 transaksi database (`ALC-...`).
   - Jika ada item berstatus **Stok Kurang (Perlu Beli)**, tampilkan tombol pintas **"Buka Purchase Planning"** (`router?id=138`) untuk memproses pembelian kekurangannya.
3. **Skenario B — Proyek Belum Punya Task & RAB (`budget_items` kosong):**
   - Backend mengembalikan flag `needs_rab_approval: true` beserta data proyek (`project_id`, `project_name`, `project_scope`).
   - Frontend menampilkan dialog konfirmasi persetujuan user: *"Proyek [Nama Proyek] belum memiliki Task & RAB. Buat estimasi Task & RAB menggunakan AI sekarang?"*
   - Jika user **Setuju**, panggil endpoint AI untuk menyusun draft Task & Material RAB (mengacu pada pola `m.proyekCRD.php`), tampilkan pratinjau agar user bisa meninjau/mengonfirmasi, simpan ke `project_tasks` & `budget_items`, lalu **otomatis jalankan ulang validasi pratinjau alokasi**.
4. **Kartu Monitoring Stok & Alokasi per Proyek:**
   - Tambahkan ringkasan monitoring **Total Alokasi**, **Sudah Di-Issue**, dan **Sisa Alokasi** per proyek pada layar `router?id=176` agar status stok selalu terlihat jelas.

---

## Tahap 3: Pengujian Mandiri (Tanpa Ubah Dokumentasi Dulu)
1. Jalankan `php -l` pada seluruh file PHP yang dibuat/diubah.
2. Uji seluruh alur via PHP CLI dengan transaksi rollback (`BEGIN` -> test -> `ROLLBACK`):
   - Simpan & batal Warehouse Issue (pemotongan FIFO & rollback `qty_issued`).
   - Parse & validasi Smart Allocation untuk proyek dengan RAB ada (stok cukup vs stok kurang).
   - Deteksi proyek tanpa RAB (`needs_rab_approval: true`) & simulasi pembuatan RAB.
3. Berhenti setelah pengujian lulus dan laporkan hasilnya kepada user sebelum memperbarui file dokumentasi.
