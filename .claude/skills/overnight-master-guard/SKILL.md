---
name: overnight-master-guard
description: Aturan wajib eksekusi semalaman (Overnight Batch) untuk proyek RAB Engineering System (/home/myadmin/proyekgmn-dev) yang mengikat Master Policy v2.1.0, CSS-FIRST Phase Gate, dan Low-RAM 6GB Sequential Mode.
---

# OVERNIGHT EXECUTION PROTOCOL (RAB Engineering System v2.1.0)

Dokumen ini menjadi pedoman wajib setiap kali perintah **Overnight / Nightly Run** dipicu dari WhatsApp atau CLI pada `/home/myadmin/proyekgmn-dev`.

---

## 1. Gerbang Keamanan & Lingkungan (Hard Gates)
1. **LIVE IS STRICTLY READ-ONLY:** DILARANG keras menyentuh `/home/myadmin/proyekgmn` atau database `proyekGMN`.
2. **Pre-Flight Check Wajib:**
   - Pastikan berada di `/home/myadmin/proyekgmn-dev` (`pwd -P`).
   - Pastikan database di `php-func/function.all.php` mengarah ke `proyekGMN_test`.
   - Buat branch khusus malam ini dari branch `dev`:
     `git checkout dev && git pull --ff-only 2>/dev/null; git checkout -b nightly-$(date +%Y%m%d-%H%M)`
   - Jika salah satu pengecekan di atas gagal atau ambigu, **STOP SEGERA** dan laporkan `BLOCKED`.

---

## 2. Kepatuhan Fase Aktif: `CSS-FIRST` (Master Policy Pasal 3)
Selama fase `CSS-FIRST` masih aktif (belum dinyatakan selesai oleh user):
- **Prioritas Utama:** `css/app-theme.css`, tata letak, *grid wrap*, keseragaman bentuk/warna tombol, kontras palet *light/dark*, warna hover/selected row, dan modal.
- **Pemisahan CSS Wajib:** Dilarang menulis CSS di dalam file `.js`; konsolidasikan seluruh embedded CSS ke `css/app-theme.css`.
- **ExtJS Specificity Rule:** Targetkan `.x-grid3-cell-inner` & `td`/`.x-grid3-cell`, serta set `background-image: none !important` pada `.x-grid3-row-over` dan `.x-grid3-row-selected`.
- **Cache Busting Wajib:** Setiap edit file CSS global wajib memperbarui query string versi (`?v=<?php echo @filemtime(...) ?: time(); ?>`) pada tag `<link rel="stylesheet">` di template PHP (`views/router.php`, `includes/many-template-icn.php`, `views/*.php`).
- **Larangan Logic Edit:** JANGAN ubah file PHP/SQL/RBAC/logika bisnis kecuali diminta eksplisit oleh user pada daftar tugas malam ini; jika menemukan akar masalah di PHP/SQL, cukup catat sebagai laporan temuan (`AUDIT_ONLY`).

---

## 3. Protokol Edit & Batas Memori (RAM 6 GB Sequential Mode)
1. **Sequential Execution (Anti-Hang):** Jalankan sub-agen **satu per satu secara berurutan**. DILARANG menjalankan agen atau penulis file secara paralel.
2. **Batch Limit:** Maksimal 3–5 file per *batch* perbaikan.
3. **Backup & Diff Wajib per File:**
   - Sebelum mengedit file apa pun, jalankan: `scripts/backup_file.sh <relative-path>`
   - Setelah mengedit file, jalankan: `scripts/verify_patch_diff.sh <backup-path> <target-path>` serta cek sintaks (`php -l` untuk PHP, node/syntax check untuk JS).
4. **PHP 7.4 & ERP Invariants (Jika Mode IMPLEMENTATION/APPROVED_PATCH Aktif):**
   - Dilarang sintaks PHP 8+ (`match`, `str_contains`, union types). Pertahankan gaya DB asli file (`PDO` vs `pg_query_params`).
   - Draf migrasi SQL hanya boleh disimpan di `sql/` dan **TIDAK PERNAH** dieksekusi otomatis.
   - Setiap pembuatan modul/halaman baru wajib didaftarkan ke menu aplikasi dan `FormAccess` (`php-func/user.valid.php`).

---

## 4. Aturan Verifikasi Visual & Anti "False Completion"
- **No Visual Claim Without Proof:** Tugas UI/CSS dilarang diklaim `VERIFIED` / selesai sebelum diverifikasi via Playwright (`rab-playwright-e2e`) dengan pengecekan `getComputedStyle()` pada elemen target.
- **Playwright Low-RAM Rule:** Jalankan Playwright dalam mode *headless*, maksimal **1 worker**, dan pastikan seluruh proses browser/chromium dimatikan setelah verifikasi selesai agar RAM 6 GB tetap lega.
- Gunakan status jujur: `VERIFIED`, `NOT_TESTED`, `OPEN`, atau `BLOCKED`.

## 4b. Dashboard Freeze Rules (Fase 1 & Fase 2: Penguncian & Pembersihan CSS)
- **Satu-satunya file dashboard aktif:** `views/dashboard.php`. Semua varian dan cadangan (`views/dashboardV1.php`, `views/dashboardQ.php`, `views/dashboard.cldweb.php`, `views/dashboard.latest.php`, `views/dashboardlatest.qw.php`, `views/dashboard*.bak*`, `views/router.php.bak*`, `includes/*.bak*`) dipindahkan ke `docs/_archive_views/` dan **DILARANG** digunakan sebagai referensi implementasi.
- **Palet hex dashboard berstatus FROZEN:** Definisi tunggal di `css/app-theme.css` bawah komentar `/* [FROZEN DASHBOARD PALETTE - DO NOT MODIFY HEX VALUES] */`. Nilai: `--bg-deep: #060b16`, `--bg-deeper: #040812`, `--bg-card: #0c1426`, `--bg-inner: #111c33`, `--accent: #0284c7`, `--accent-2: #38bdf8`, `--text-main: #f8fafc`, `--text-sub: #94a3b8`, `--border-soft: rgba(56, 189, 248, 0.15)`, `--border-strong: rgba(56, 189, 248, 0.3)`, `--hover-bg: #16233d`, `--hover-bg-strong: #1e2f52`, `--hover-text: #ffffff`. **Haram diubah** saat audit modul lain. Light Theme tetap utuh.
- **Konsolidasi CSS eksternal:** Gabungkan aturan dari file CSS sumber (`css/myFonts.css`, `css/popUp.css`, `css/logWdw.css`, `css/ButtonColumn.css`, `css/menu.css`) ke `css/app-theme.css` sebagai satu blok terpadu. **Kecualikan** `css/theme-sync.css` dan `css/app-standard.css` — token mereka (`--primary-color`, `--bg-app`, `--app-*`) dan aturan grid ExtJS berpotensi bentrok dengan FROZEN DASHBOARD PALETTE dan GRID ROW STATE SYSTEM SSOT.
- **Pemanggilan CSS tunggal:** Setiap template PHP (`includes/many-template-icn.php`, `views/router.php`, `views/rab_input.php`, `view_project.progress.php`, dan semua `views/*.php`) WAJIB hanya memuat `css/app-theme.css` dengan query string cache-busting terbaru (mis. `?v=20261215e`). Biarkan library vendor (`ext-all.css`, `xtheme`) tetap dimuat terpisah. Jangan memuat CSS ganda dari file sumber yang sudah dikonsolidasikan.

---

## 5. Dokumentasi & Ringkasan Laporan Pagi (WhatsApp Output)
1. Simpan laporan teknis lengkap di:
   `/home/myadmin/proyekgmn-dev/docs/nightly-report-$(date +%Y%m%d).md`
2. Perbarui `.claude/commands/docs/SESSION_LOG.md`.
3. Format output akhir di terminal (untuk diteruskan Hermes Agent ke WhatsApp) wajib ringkas, terstruktur, dan memuat:
   - **Branch Git:** Nama branch hasil kerja malam ini.
   - **Status Tugas:** Daftar tugas beserta status (`VERIFIED` / `NOT_TESTED` / `BLOCKED`).
   - **File Diubah & Hasil Verifikasi:** Daftar file, hasil `verify_patch_diff.sh`, serta bukti `getComputedStyle()` (jika UI/CSS).
   - **Temuan Lanjutan / Butuh Approval:** Daftar temuan PHP/SQL/Logic (jika ada) yang menunggu persetujuan user.
