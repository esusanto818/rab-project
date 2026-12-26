# Handover Lanjutan Pengembangan Sistem ERP (`proyekgmn-dev`) — 18 Desember 2026

## 1. Status Selesai & Terverifikasi
* **Smart GRN (`id=175`), Purchase Order (`id=24`), & Purchase Planning (`id=138`):** Stabil dan masuk area **FREEZE** (dilarang diubah).
* **Master Proyek (`id=118`) & Cetak (`views/m.proyek.print.php`):**
  * Fixed fatal error `Cannot redeclare mpCallGemini()` di `php-crud/m.proyekCRD.php`.
  * Didaftarkan `'m.proyek.print.php' => array('m.proyek.php')` pada `$endpointAliases` di `php-func/user.valid.php`.
  * Halaman cetak (`views/m.proyek.print.php`) sudah memakai CSS mandiri tanpa `app-theme.css` (header nama proyek, metadata lengkap, spasi baris lega, dan mode `@media print` hitam-putih sudah berjalan rapi).
* **Modul Alokasi Material (`id=176`):** Tabel `project_material_allocations`, backend `php-crud/material_allocationCRD.php`, UI `views/material_allocation.php` & `js/material_allocation.js`, serta RBAC (`m_form_name`, `m_role_access_menu`, `m_user_access_menu`) sudah aktif.
* **Konfigurasi Claude Code & Router (`127.0.0.1:3458`):**
  * `CLAUDE.md` sudah diperbarui dengan seluruh *guardrails*.
  * Model aktif Claude Code sudah dipindah ke `GEMINI/gemini-3.1-flash-lite` (hapus `GROQ/openai/gpt-oss-120b` dari fallback karena selalu `400`).

## 2. Posisi Terakhir & File Terkait
* **ID Form Terkonfirmasi:**
  * **Alokasi Material:** `id = 176` (`material_allocation.php`)
  * **Warehouse Issuing:** `id = 144` (`warehouse.issuing.php` / `js/warehouse.issuing.js?v=20261222g
* **File Migrasi & Spesifikasi yang Sudah Ada di Repo:**
  * `sql/2026-12-18-add-allocation-id-to-warehouse-issue.sql` (sudah dibuat, siap dijalankan ke `proyekGMN_test`).
  * `docs/spec_smart_allocation.md` (berisi spesifikasi lengkap Tahap 1–3).
  * `php-crud/warehouse.issuingCRD.php` (sedang di tahap edit izin file pada Claude Code).
  * *Catatan bersih-bersih:* Hapus file sementara `scripts/migrate_issue.php` jika masih ada setelah migrasi selesai.

## 3. Aturan Bisnis & Guardrails Wajib
1. **Pemisahan Tegas Alokasi vs Warehouse Issue:**
   * **Alokasi (`id=176`):** Mengunci stok bebas gudang ke proyek berdasarkan kuota RAB (`budget_items`). Jika stok kurang, user diarahkan membeli dulu (Purchase Planning `id=138` / PO).
   * **Warehouse Issue (`id=144`):** 100% berbasis saldo `project_material_allocations` (`status = 'ACTIVE'`). Tidak boleh mengeluarkan barang melebihi `SUM(qty_allocated - qty_issued)`.
2. **Aturan Eksekusi Claude Code (Anti-Limit 429 & Anti-Compaction):**
   * Selalu gunakan prompt mikro per file (jangan muat skill `project-intelligence` dan jangan scan direktori).
   * Selalu jalankan `/clear` di antara setiap prompt mikro.
   * Koneksi DB via PHP CLI wajib memakai `include 'php-class/crudClass.php'; $db = new crud();` (jangan pakai `psql` manual).
3. **Dokumentasi:** Jangan ubah dokumentasi akhir sebelum seluruh fitur diuji dan terverifikasi lulus.

## 4. Antrean Tugas Berikutnya (Lanjut di New Chat)
1. **Selesaikan Langkah 1 (`warehouse.issuingCRD.php` & DB):**
   * Pastikan `sql/2026-12-18-add-allocation-id-to-warehouse-issue.sql` sudah tereksekusi & link 2 arah `m_form_links` (`176 <-> 144`) terdaftar.
   * Selesaikan validasi ketat `issue_type = 'PROJECT'`, pemotongan `qty_issued` FIFO (`FOR UPDATE`), simpan `allocation_id` di `material_out_items`, dan rollback `qty_issued` saat reverse/hapus, lalu uji `php -l` & PHP CLI rollback.
2. **Langkah 2 — Tombol Shortcut UI (`id=176 <-> id=144`):**
   * Tambah tombol **"Buat Warehouse Issue"** di `js/material_allocation.js` (`router?id=144&allocation_id=<id>&project_id=<project_id>`) dan **"Lihat Alokasi Proyek"** di `js/warehouse.issuing.js?v=20261222g
3. **Langkah 3 — Smart Natural Language Allocation + Auto-RAB Approval (`id=176`):**
   * Implementasikan panel entry bahasa alami di `views/material_allocation.php`, `js/material_allocation.js`, dan `php-crud/material_allocationCRD.php` sesuai `docs/spec_smart_allocation.md` (tarik qty default dari RAB jika ada; jika RAB/Task kosong, minta persetujuan user agar AI membuatkan Task & RAB).
4. **Uji Browser & Update Dokumentasi:** Setelah semua berjalan normal di browser, baru perbarui `docs/material_allocation.md`.
