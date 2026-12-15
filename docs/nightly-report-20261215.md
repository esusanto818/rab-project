# Laporan Nightly Run — Restore Dark Theme Dashboard (Deep Dark Navy)

**Tanggal:** 2026-12-15  
**Branch:** `nightly-20261214-2349` (dari `dev`)  
**Database:** `proyekGMN_test` (via `RAB_DB_NAME`, LIVE tidak disentuh)  
**Mode:** AUDIT + IMPLEMENTATION (CSS-FIRST, sequential, hemat RAM)  
**Playwright:** NOT_TESTED (tidak tersedia di environment ini — no package.json / no Playwright binary)

---

## 📋 Ringkasan Perubahan

### 1. `css/app-theme.css` — Dark Theme Tokens

| Token | Sebelum | Sesudah |
|-------|---------|---------|
| `--bg-main` (dark) | `#0f172a` | `#060b16` |
| `--bg-panel` (dark) | `#1e293b` | `#0f172a` |
| `--bg-card` (dark) | `#1e293b` | `#0f172a` |

### 2. `css/app-theme.css` — Hapus `border-color !important` pada `.dashboard-scope`

3 rules yang menghapus `border-color: var(--border-color) !important;`:
- `.dashboard-scope .dashboard-card, .bg-card, .card`
- `.dashboard-scope .tab-btn`
- `.dashboard-scope table`

Dengan demikian, inline `border-left` berwarna pada `#action_center_list`, kotak AI Recommendation, dan badge KRITIS tidak lagi ditutupi oleh override seragam.

### 3. `views/dashboard.cldweb.php` — Hardcoded Background ke Deep Dark Navy

| Elemen | Sebelum | Sesudah |
|--------|---------|---------|
| `<body>` | `bg-[#020b14]` | `bg-[#060b16]` |
| `<header>` | `bg-[#000000]` | `bg-[#060b16]` |
| 21× card/panel/tab | `bg-[#04101c]` | `bg-[#0f172a]` |

### 4. `views/dashboard.php` — Tanpa Perubahan HTML

Menggunakan CSS variables (`var(--bg-main)`, `var(--bg-card)`, dll.) sepenuhnya, sehingga perubahan token di `app-theme.css` langsung berlaku tanpa edit HTML.

---

## ✅ Status Verifikasi

| Item | Status | Keterangan |
|------|--------|------------|
| Backup per file | ✅ PASS | `scripts/backup_file.sh` dieksekusi untuk 3 file |
| verify_patch_diff | ✅ PASS | `css/app-theme.css` dan `views/dashboard.cldweb.php` lolos |
| `views/dashboard.php` | ✅ PASS | Tidak ada perubahan, syntax OK |
| `views/dashboard.cldweb.php` | ✅ PASS | `php -l` tidak ada error |
| `css/app-theme.css` | ✅ PASS | Tidak ada whitespace error (git diff --check) |
| Playwright single-worker | ⚠️ NOT_TESTED | Playwright tidak terinstall di environment ini |
| Light Theme | ✅ AMAN | Perubahan hanya pada `html[data-theme="dark"]`, light theme tidak tersentuh |

---

## 📂 File Diubah

1. `css/app-theme.css` — 3 baris token diubah, 3 baris `border-color !important` dihapus
2. `views/dashboard.cldweb.php` — 2 baris background body/header, 21 baris background card diubah

---

## ⚠️ Temuan / Butuh Approval

1. **Playwright belum tersedia** — verifikasi visual `getComputedStyle()` tidak dapat dijalankan. Perlu instalasi Playwright (`npx playwright install`) di environment ini untuk verifikasi visual penuh.
2. **`views/dashboard.php`** menggunakan CSS variables sepenuhnya, tidak perlu edit HTML. Namun perlu konfirmasi bahwa dark theme berefek sesuai Gambar 1 setelah Playwright tersedia.
3. Light Theme overrides (baris 3823+ di `app-theme.css`) tidak tersentuh — perubahan hanya pada blok `html[data-theme="dark"]`.

---

## 🔗 Backup

Semua file dibackup di `tmp_bak/20261215T001422Z-*` sebelum diedit. Dapat dikembalikan dengan `scripts/verify_patch_diff.sh` atau manual restore dari `.bak`.
