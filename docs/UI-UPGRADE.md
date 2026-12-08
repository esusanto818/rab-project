# UI-UPGRADE.md
Dokumentasi upgrade CSS Tahap A — ExtJS 3.4.1 Theme Modernisasi

**Tanggal**: 2026-12-08
**Mode**: Tahap A (CSS-ONLY, read-only audit + patch)
**File yang diedit**: `css/app-theme.css`

---

## ✅ PERUBAHAN YANG DAPAT DIPERIKSA

### 1. THEME TOKEN BARU (Tambahan di akhir theme block)

| Token | Light | Dark | Fungsi |
|-------|-------|------|--------|
| `--bg-page` | `#eceff5` | `#0f172a` | Background halaman utama |
| `--text` | `#0f172a` | `#e5e9f0` | Teks utama halaman |
| `--text-muted` | `#64748b` | `#94a3b8` | Teks tidak aktif/muted |
| `--radius-card` | `12px` | `12px` | Radius kartu (opt-in) |
| `--radius-ctl` | `8px` | `8px` | Radius kontrol/tombol |
| `--color-primary` | `#2563eb` | `#2563eb` | Primary color |
| `--color-success` | `#15803d` | `#16a34a` | Success color |
| `--color-danger` | `#dc2626` | `#ef4444` | Danger color |
| `--color-secondary` | `#64748b` | `#334155` | Secondary color |

### 2. PAGE TITLE (`h1:first-of-type`)
- **Target**: `html[data-theme="light"] body:not(.mobile) h1:first-of-type`
- **Override**: Tidak mengganggu halaman mobile (`dashboard.m.php`)
- **Spesifikasi**: `body:not(.mobile)` exclude mobile pages

### 3. SECTION TITLE (`.section-title`)
- **Target**: `body:not(.mobile) .section-title`
- **Override tidak untuk mobile pages**
- **Penggunaan di markup**: `views/dashboard.m.php:86,94` (mobile, tidak terpakai)

### 4. SIDEBAR THEME OVERRIDE
- **File markup yang di-overrides**:
  - `views/nav_wrapper.php:68` — Tailwind `bg-[#060a12]`
  - `views/nav_wrapper.php:151` — Tailwind `bg-rose-600` (logout button)
- **Override lewat**: `html[data-theme] .sidebar`
- **Tidak pakai `!important`** — specificity menang melawan Tailwind utility class
- **Penggunaan token**: `var(--bg-page)` dan `var(--text)`

### 5. BUTTON SYSTEM
- **`--btn-radius`**: Diubah dari `5px` ke `var(--radius-ctl)` (`8px`)
- **Button border-radius**: Menggunakan `var(--btn-radius)` tanpa `!important`
- **Button color tokens** (mengacu ke `--color-primary`, `--color-success`, dll):
  - `--btn-primary-bg: var(--color-primary)`
  - `--btn-success-bg: var(--color-success)`
  - `--btn-danger-bg: var(--color-danger)`
  - `--btn-secondary-bg: var(--color-secondary)`

### 6. CARD PANEL RADIUS (opt-in)
- **Class**: `.card-panel`
- **Penggunaan**: Tambahkan class ini pada panel ExtJS yang ingin tampilan kartu dengan radius 12px
- **Tidak mengubah `.x-panel` umum**
- **File/markup penggunaan**: Tidak ada yang saat ini memakai class ini di markup. Ini placeholder untuk Tahap B.

---

## 🧪 VERIFIKASI (Setelah patch)
- [x] Braces balance ✅ (1573 `{` = 1573 `}`)
- [x] Tidak ada `!important` baru ✅

---

## 📌 NEXT STEP
Lanjut ke **Tahap B** (form field, tab, window/popup, grid) setelah persetujuan.

---

*Generated with [Claude Code](https://claude.com/claude-code)*