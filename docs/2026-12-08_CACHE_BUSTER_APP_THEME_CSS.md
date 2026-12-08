# 2026-12-08 — Cache-Buster `app-theme.css` pada Master Material (router?id=124)

- **Mode:** APPROVED_PATCH (finding MM-01 dari audit `router?id=124` hover/selected)
- **Environment:** DEV only — `pwd -P` = `/home/myadmin/proyekgmn-dev`, branch `dev`, DB `proyekGMN_test` (terverifikasi via `current_database()`). LIVE **TIDAK disentuh**.
- **Gejala:** Halaman Master Material (`views/router?id=124` → `views/m.materials.php`) masih menampilkan hover/selected warna lama di browser meski SSOT `css/app-theme.css` sudah benar.

## 1. Root cause (VERIFIED)

- `views/m.materials.php:21` memuat `../css/app-theme.css` **tanpa query string**, sementara `views/router.php:70` memakai `?v=<?=filemtime(...)?>`. Akibatnya halaman aktual memuat app-theme.css dua kali (satu dengan versi, satu tanpa) dan browser dapat menyajikan salinan **cache lama** untuk yang tanpa versi.
- SSOT di `css/app-theme.css` (blok "GRID ROW STATE SYSTEM — SSOT", line 6880-7111) sudah mencakup selector generik `html body .x-grid3-row-over:not(.x-grid3-row-selected)` (L6965, `var(--grid-hover-bg) !important`) dan `html body .x-grid3-row-selected` (L6993, `var(--grid-selected-bg) !important`) — grid polos Master Material (tanpa class `x-grid3-hd-row-user-*`) pasti tercakup. Tidak ada override JS/inline.

## 2. Patch yang diterapkan (1 file)

| File | Perubahan | Backup |
|---|---|---|
| `views/m.materials.php:21` | `href="../css/app-theme.css"` → `href="../css/app-theme.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-theme.css') ?: time(); ?>"` | `tmp_bak/20261208T020159Z-279776/views/m.materials.php.bak` (sha256 `0084d5d3…`) |

## 3. Verifikasi

- `scripts/verify_patch_diff.sh` → **PASS** (diff hygiene, no whitespace errors).
- `php -l views/m.materials.php` → **No syntax errors**.
- `git diff` menunjukkan tepat 1 baris berubah (line 21).
- Visual browser test (hover/selected warna baru muncul): **NOT_TESTED** — perlu hard refresh `Ctrl+Shift+R` saat uji manual.

## 4. Temuan lanjutan (OPEN, belum di-patch)

Masih ada **74 file** `views/*.php` + `includes/*.php` lain yang memuat `app-theme.css` tanpa cache-buster (daftar lengkap hasil grep). Perlu di-batch 3–5 file per batch sesuai CLAUDE.md §5, atau cukup hard-refresh browser bila Cache-Control server sudah benar. Belum ada persetujuan patch untuk file-file tersebut.

## 5. Catatan

- Pola cache-buster yang dipakai sama dengan `views/router.php:70` dan `includes/many-template-icn.php:14` (filemtime-based), sehingga saat `app-theme.css` berubah, `?v=` otomatis ikut berubah.
- Tidak ada perubahan PHP logic/SQL/RBAC — hanya atribut `href` link CSS.
