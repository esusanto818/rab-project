# 2026-12-08 — Penyeragaman Hover & Selected Baris Grid/Tabel (Seluruh Modul)

- **Mode:** IMPLEMENTATION + CSS AUDIT (CSS-FIRST gate aktif, sesuai CLAUDE.md v2.1.0 §3)
- **Environment:** DEV only — `pwd -P` = `/home/myadmin/proyekgmn-dev`, branch `dev`. LIVE (`/home/myadmin/proyekgmn`) **TIDAK disentuh**.
- **Scope:** Hanya styling interaksi baris tabel/grid (hover & selected). Tidak ada perubahan PHP/SQL/logika bisnis/RBAC.

## 1. Spesifikasi warna (mengikuti badge status GRN dark theme)

| State | Dark theme | Light/default theme (adaptasi kontras) |
|---|---|---|
| Hover | bg `#18352C` (+ fallback `rgba(52,211,153,0.14)`), teks `#6EE7B7`, indikator kiri `border-left:3px solid #34D399` | bg `#D9EFE3`, teks `#14532D`, aksen `#34D399` |
| Selected | bg `#3B1D26`, teks `#FCA5A5`, indikator `box-shadow: inset 3px 0 0 #F87171` + `border-left:3px solid #F87171` | bg `#F6DCDC`, teks `#7F1D1D`, aksen `#F87171` |
| Hover + Selected | `rgba(248,113,113,0.25)` (`--grid-selected-bg-strong`) — selected tetap terbaca jelas | `#F3C9C9` |
| Transisi | `transition: background-color 0.15s ease, color 0.15s ease` | sama |

## 2. SSOT (single source of truth)

Seluruh state baris grid ExtJS 3.4.1 diatur di blok pamungkas **"GRID ROW STATE SYSTEM — SSOT"** di akhir `css/app-theme.css` (mulai ~line 6890), memakai variabel per tema:

- `css/app-theme.css` blok palet (`:root`/`html[data-theme="dark"]`/`html[data-theme="light"]`): `--grid-hover-bg`, `--grid-hover-text`, `--grid-hover-accent`, `--grid-selected-bg`, `--grid-selected-bg-strong`, `--grid-selected-text`, `--grid-selected-accent`.
- Selector mencakup semua level: `.x-grid3-row`, `table.x-grid3-row-table`, `td`, `td.x-grid3-cell`, `td.x-grid3-col`, `.x-grid3-cell`, `.x-grid3-cell-inner`, termasuk varian `:nth-child(odd/even)` dan grid kustom `.x-grid3-hd-row-user-*`.
- Ditambah blok baru §10 untuk **tabel HTML biasa** (`table tbody tr:hover`, `tr.selected` / `tr.active` / `tr.row-selected`) agar nuansa sama dengan grid.

## 3. File yang diubah (4 CSS + 1 view)

| File | Perubahan | Backup (tmp_bak) |
|---|---|---|
| `css/app-theme.css` | Variabel hover/selected baru per tema; blok SSOT: hover tambah indikator kiri hijau + transition; selected tambah transition; hover+selected memakai `--grid-selected-bg-strong`; indikator selected diganti `box-shadow: inset 3px 0 0 var(--grid-selected-accent)`; blok §9 hover+selected utk grid kustom; blok §10 tabel HTML; rule lama `#1d4ed8` selected & per-grid hard-coded (`#0b558b`, `#80b246`, `#ff4b45`, `#e7002b`, dll) diganti `var(--grid-*)` | `tmp_bak/20261207T184909Z-218153/css/app-theme.css.bak` |
| `css/grddetail.css` | Hover `#082138`/`#16324A`/`#BAE6FD` → `var(--grid-hover-*)`; selected `#0a2d4a`/light `#DBEAFE` → `var(--grid-selected-*)`; tambah rule hover+selected `--grid-selected-bg-strong` | `tmp_bak/20261207T184910Z-218165/css/grddetail.css.bak` |
| `css/app-standard.css` | `.x-grid3-row-over`/`-selected` (pakai `--app-elevated`/`--app-selected`) → `var(--grid-hover-*)`/`var(--grid-selected-*)`; hover+selected → `--grid-selected-bg-strong`; indikator kiri sesuai state | `tmp_bak/20261207T184910Z-218176/css/app-standard.css.bak` |
| `css/mainCSS.css` | Rule lama `rgba(85,92,105,.7)` hover & `rgba(153,112,33,.2)` selected → `var(--grid-*)`; blok selected light/dark `#5f7d6b`/`#728E7E` + `td.x-grid3-col-*` → `var(--grid-selected-*)`; per-grid `.x-grid3-hd-row-user-*` hard-coded → `var(--grid-*)`; tambah hover+selected | `tmp_bak/20261207T200002Z-224335/css/mainCSS.css.bak` |
| `views/dashboard.cldweb.php` | 4× `tr.className = 'hover:bg-[#071d30]/40 transition'` → `'hover:bg-[#18352c] hover:text-[#6ee7b7] transition'` (tabel polos dashboard) | `tmp_bak/20261207T212907Z-231460/views/dashboard.cldweb.php.bak` |

## 4. Verifikasi

- `scripts/verify_patch_diff.sh` untuk ke-5 file: **PASS** (diff hygiene, tanpa whitespace error).
- Brace balance CSS: app-theme 1552/1552, grddetail 53/53, app-standard 38/38, mainCSS 614/614 — **OK**.
- `php -l views/dashboard.cldweb.php` — **No syntax errors**.
- Sweep akhir: tidak ada lagi `background-color: #hex/rgba(...)` hard-coded pada selector `x-grid3-row-over`/`x-grid3-row-selected` di luar komentar (sisa hanya baris komentar `/* ... */` yang memang sengaja non-aktif).
- Load order: `css/app-theme.css` dimuat terakhir (via `views/router.php:70` & akhir `includes/many-template-icn.php` yang memindahkan link resmi ke bawah), sehingga blok SSOT menang dalam cascade. `grddetail.css`/`mainCSS.css` hanya dipakai `view_project.progress.php` & `php/menu.php`, dan kini juga mengacu `var(--grid-*)`.

## 5. Catatan

- `assets/css/app-standard.css` (dipakai dashboard) memakai variabel lokalnya sendiri (`--bg-elevated`, `--accent-primary`) dan tidak memuat app-theme.css; tidak diubah karena dashboard tidak memakai grid ExtJS (tabel polos sudah diseragamkan lewat item 3).
- `login.php` hanya punya `<style>` untuk halaman login (tanpa tabel/grid) — tidak relevan.
- Status: **VERIFIED** (static: diff + syntax + brace balance). Visual/browser test belum dijalankan — **NOT_TESTED** via Playwright.
