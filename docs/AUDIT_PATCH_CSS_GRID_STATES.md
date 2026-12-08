# AUDIT & PATCH — CSS Grid Row States (Hover & Selected)

- **Tanggal:** 2026-12-07
- **Mode:** AUDIT + APPROVED_PATCH (CSS-first, sesuai instruksi pengguna pada pesan ini)
- **Environment:** DEV only — `pwd -P` = `/home/myadmin/proyekgmn-dev`, branch `dev`, symlink `dev -> /home/myadmin/proyekgmn-dev` terverifikasi. LIVE (`/home/myadmin/proyekgmn`) **tidak disentuh**.
- **SSOT tema:** `css/app-theme.css` (dimuat最后 oleh semua views via `views/router.php:70` dan `includes/many-template-icn.php`).

---

## 1. Akar masalah (root cause)

State baris grid ExtJS 3.4.1 (`x-grid3-row`) ditimpa oleh banyak sekali aturan `background` yang saling konflik dan sebagian di antaranya **tanpa warna latar yang jelas** atau malah **transparan**, sehingga hover/selected tampak "tidak ada warna":

1. `css/app-theme.css:292` — `.x-grid3-scroller, .x-grid3-row { background-color: rgba(0,0,0,.0); }` → baris normal **transparan**, menyatu dengan panel.
2. `css/app-theme.css:319-326` — `.x-grid3-row-over` hanya `background-image:none` (tanpa `background-color` pada row-nya; hanya `.x-grid3-cell` yang diberi `rgba(85,92,105,.7)`), dan `.x-grid3-row-selected` diberi `rgba(0,0,0,.5)` + cell `rgba(153,112,33,.2)` — warna gelap/mudah hilang, tidak konsisten antar tema.
3. `css/app-theme.css:2258-2280` — blok "Light Green" `.x-grid3-row-selected { background-color:#A8D5A2 !important; }` **tanpa selector tema** → menimpa selected di dark theme juga, dan tidak menyentuh `table.x-grid3-row-table` sehingga bisa tertutup.
4. `css/app-theme.css` ~6882-7097 — beberapa blok "FINAL GRID ROW COLOR SYSTEM" memakai `var(--grid-*)` tapi **hanya pada row & td**, tidak pada `table.x-grid3-row-table` / `.x-grid3-cell`, plus satu blok terakhir memakai `#1d4ed8` (biru) untuk selected dan `#163a5f` untuk hover **tanpa pembeda tema light/dark yang benar** (hover dark = `#163a5f`, tapi selected selalu `#1d4ed8`).
5. `css/ext-all.css` & `ext-3.4.1/.../ext-all.css` — rule bawaan `.x-grid3-row-over{background-color:#efefef;background-image:url(row-over.gif)}` dan `.x-grid3-row-selected{background-color:#dfe8f6!important}`; karena `app-theme.css` dimuat belakangan, rule lama di app-theme yang hanya mengosongkan `background-image` tanpa warna solid membuat row-over bisa jatuh ke background bawaan/tembus.
6. `getRowClass` di `js/ap.aging.js:121-122`, `js/ar.aging.js:121-122`, `js/stock.card.js:207` mengembalikan class kustom (`x-grid3-row-ap-zero`, `-ap-old`, `-ar-zero`, `-ar-old`, `x-grid3-row-open`) yang hanya mengubah **warna teks** (`app-theme.css:5375-5399`) — tidak menimpa background, tapi pada row yang sama saat hover/selected, teks bisa kalah kontras.
7. `js/balancesheet.js:112` mengembalikan **inline `style="background:..."`** pada renderer tabel HTML (bukan grid ExtJS) — ini berada di luar scope grid `x-grid3` dan sengaja **tidak diubah** (bukan ExtJS grid; CSS-first scope menjaga agar tidak mengubah markup/logika JS).

## 2. Daftar selector yang bentrok (sebelum patch)

| File:line (sebelum) | Selector | Konflik |
|---|---|---|
| css/app-theme.css:292 | `.x-grid3-row` | background transparan |
| css/app-theme.css:312 | `.x-grid3-row-alt` | `rgba(0,0,0,.1)` tanpa tema |
| css/app-theme.css:319-320 | `.x-grid3-row-over` / `.x-grid3-row-over .x-grid3-cell` | row tanpa warna; cell `rgba(85,92,105,.7)` |
| css/app-theme.css:323-324 | `.x-grid3-row-selected` / cell | `rgba(0,0,0,.5)` / `rgba(153,112,33,.2)` |
| css/app-theme.css:2184-2280 | selected light/dark + `#A8D5A2` | selected hijau tanpa tema; tidak mencakup row-table |
| css/app-theme.css:2501-2530 | `body .x-grid3-row-over/-selected` | warna solid navy, tanpa beda tema |
| css/app-theme.css:2867-2928 | `html[data-theme] body .x-grid3-row-over:not(.x-grid3-row-selected)` | sudah benar arah, tapi cell-inner di-set `transparent` (bisa kalah oleh rule lain) |
| css/app-theme.css:6882-7097 | blok "FINAL GRID ROW COLOR SYSTEM" + `#1d4ed8`/`#163a5f` | selected/hover hard-coded, tidak mencakup `table.x-grid3-row-table`, prioritas sama dengan blok lain |
| css/ext-all.css & ext-3.4.1 ext-all.css | `.x-grid3-row-over`, `.x-grid3-row-selected`, `.x-grid3-row-alt` | bawaan ExtJS (abu-abu/biru muda + gif) |

## 3. Variabel warna yang dipakai (per tema)

Palet sudah didefinisikan di `css/app-theme.css` blok palet (sekitar line 3542-3611):

| Variabel | default/California | dark (Obsidian) | light (Sage) |
|---|---|---|---|
| `--grid-row-bg` | #FFFFFF | #2D4354 | #E4EED9 |
| `--grid-row-alt` | #E8F1F5 | #253746 | #D6E4C7 |
| `--grid-cell-text` | #243958 | #FED7A5 | #263D32 |
| `--grid-selected-bg` | #7FC8D6 | #9E6752 | #729E7E |
| `--grid-selected-text` | #243958 | #FFFFFF | #FFFFFF |
| `--grid-hover-bg` (baru, fallback) | #DCEBF5 | #3A5A78 | #C9E3C0 |
| `--grid-hover-text` (baru, fallback) | #243958 | #FED7A5 | #263D32 |
| aksen indikator kiri selected | `--accent-strong` | #FED7A5 | #94BC9B |

Catatan: `html[data-theme]` hanya bernilai `light` atau `dark` (lihat `js-func/theme.global.js:62-67`), sehingga blok `:root, html[data-theme="default"]` berfungsi sebagai fallback aman.

## 4. Perbaikan terpusat yang diterapkan (SSOT)

Satu blok pamungkas **GRID ROW STATE SYSTEM — SSOT** ditambahkan di **akhir** `css/app-theme.css` (mulai baris ~7100), sehingga menang dalam cascade (source order terakhir + specificity `html body ...` + `!important`). Blok ini menerapkan warna latar pada **semua level**: `.x-grid3-row`, `table.x-grid3-row-table`, `td`, `td.x-grid3-cell`/`td.x-grid3-col`, `.x-grid3-cell`, `.x-grid3-cell-inner` — untuk state:

1. Normal — `var(--grid-row-bg)`
2. Zebra — `var(--grid-row-alt)`
3. Hover (`:not(.x-grid3-row-selected)`) — `var(--grid-hover-bg)`
4. Selected (termasuk `.x-grid3-row-alt.x-grid3-row-selected`) — `var(--grid-selected-bg)` + teks `var(--grid-selected-text)` + indikator kiri `border-left:3px solid var(--accent-strong)`
5. Hover+Selected bersamaan — selected tetap menang
6. Class kustom `getRowClass` (aging/stock/grid-*-row) dibiarkan mengatur teks, dengan background dikembalikan `transparent` agar tidak menutupi state hover/selected.

**Tidak ada file JS/PHP yang diubah.** Inline style di JS (mis. `js/balancesheet.js:112`) adalah tabel HTML non-ExtJS dan sengaja dibiarkan (di luar scope grid `x-grid3`; would require JS change = out of CSS-first scope).

## 5. Verifikasi yang dilakukan

- `scripts/backup_file.sh css/app-theme.css` → backup `tmp_bak/20261206T203154Z-72656/css/app-theme.css.bak` (sha256 `4744ce78…`).
- `scripts/verify_patch_diff.sh <backup> css/app-theme.css` → **PASS** (target differs, `git diff --check` bersih).
- `git diff --check -- css/app-theme.css` → bersih.
- Brace balance file CSS: 1478 `{` == 1478 `}` (valid secara struktur).
- `git status` menunjukkan patch ini hanya mengubah `css/app-theme.css` (perubahan file lain pada working tree adalah sudah ada sebelumnya dari sesi lain, bukan dari patch ini).

## 6. Yang BELUM diverifikasi (butuh hard-refresh browser)

- **Verifikasi visual aktual di browser belum bisa dilakukan dari sesi CLI ini.** Status: `NOT_TESTED` (visual), bukan PASS.
- Panduan uji manual (wajib hard-refresh karena ada query `?v=` cache):
  1. Buka halaman grid apa pun di DEV (mis. `views/po.php`, `m.supplier.php`, `ap.aging.php`), tekan **Ctrl+Shift+R** (hard refresh) untuk melewati cache `app-theme.css?v=20261201-buttonfix1`.
  2. **Dark theme:** hover sebuah baris → latar harus `#3A5A78` (jelas, bukan transparan); klik baris → latar `#9E6752` dengan teks putih dan garis kiri aksen; hover baris terpilih → tetap `#9E6752`.
  3. **Light theme:** ganti tema via theme switcher; baris normal `#E4EED9`, zebra `#D6E4C7`, hover `#C9E3C0`, selected `#729E7E` teks putih.
  4. Cek juga grid di dalam window/modal (`.x-window .x-grid3-row-*`) dan `#divMainGrid` / `#editorFormGrid` — sudah dicakup selector-nya.
  5. Baris dengan `getRowClass` (AP/AR aging, stock card) saat di-hover/selected harus tetap menunjukkan warna state, bukan tertutup warna kustom.

## 7. Ringkasan sesi (sesuai format penutup CSS_AUDIT_STANDARD.md)

- **Area diperiksa:** `css/app-theme.css` (7097 baris, seluruh selector `x-grid3-row*`), `css/app-standard.css`, `css/grddetail.css`, `css/mainCSS.css`, `css/ext-all.css`, `ext-3.4.1/resources/css/ext-all.css`, `css/theme-sync.css`, `views/router.php`, `includes/many-template-icn.php`, `js/*.js` (getRowClass & inline background).
- **Temuan baru:** 7 akar masalah (tabel §1–§2), terutama row background transparan (`app-theme.css:292`), selected hijau tanpa tema (`:2258`), dan blok tail hard-coded `#1d4ed8`/`#163a5f` tanpa cakupan `row-table`.
- **Patch dilakukan:** 1 blok SSOT "GRID ROW STATE SYSTEM" di akhir `css/app-theme.css` (baris ~7100–7210) + variabel `--grid-hover-bg/--grid-hover-text` per tema. Hanya `css/app-theme.css` yang diubah.
- **Verifikasi:** backup + `verify_patch_diff.sh` PASS, `git diff --check` PASS, brace balance OK. **Visual browser: NOT_TESTED** (perlu hard-refresh manual, lihat §6).
- **Belum selesai / risiko:** tampilan aktual per modul belum dikonfirmasi visual; jika masih ada grid yang "kalah", kemungkinan ada stylesheet lain yang dimuat setelah `app-theme.css` pada halaman spesifik — laporkan nama halamannya.
- **Langkah berikutnya:** hard-refresh & uji manual seperti §6; setelah pengguna menyatakan CSS selesai, fase berikutnya dapat dimulai.

---

## 8. PATCH LANJUTAN — 2026-12-07 (laporan user: background baris hover/selected masih tertutup di `views/router.php?id=124` Master Material)

- **Mode:** APPROVED_PATCH (CSS-first; hanya CSS yang diubah). Environment: DEV `/home/myadmin/proyekgmn-dev`, branch `dev` (terverifikasi `pwd -P`, `readlink -f` semua target di dalam DEV). LIVE tidak disentuh.
- **Investigasi baru (akar masalah aktual):**
  1. **Urutan muat aktual halaman ExtJS (via `views/m.materials.php` → `includes/many-template-icn.php`):** `ext-3.4.1/ext-all.css` → `css/ext-all.css` → … → `css/app-standard.css` (dipindah ke **PALING AKHIR** oleh skrip `finalizeThemeOrder` di `many-template-icn.php:28-60`) → lalu `views/m.materials.php:21` menambah `css/app-theme.css` **setelah** itu. Jadi pada halaman ExtJS, **`app-standard.css`Effects dimuat SEBELUM `app-theme.css`**, dan `app-theme.css` tetap yang terakhir → SSOT menang. `css/theme-sync.css` **tidak mengandung satu pun rule `x-grid3`** (terverifikasi) — tidak menimpa.
  2. **Atribut tema aktual:** `js-func/theme.global.js:67` — `document.documentElement.setAttribute('data-theme', 'dark'|'light')` pada `<html>`. Jadi selector `html[data-theme="dark"]` / `html[data-theme="light"]` di app-theme.css cocok; `:root, html[data-theme="default"]` hanya fallback.
  3. **Variabel terdefinisi penuh** (diverifikasi): `--grid-hover-bg` line 7116/7120/7124; `--grid-selected-bg` 3559/3584/3609; `--grid-row-bg` 3556/3581/3606; `--grid-row-alt` 3557/3582/3607; `--grid-cell-text` 3558/3583/3608; `--grid-selected-text` 3560/3585/3610. Tidak ada yang kosong/transparent.
  4. **Akar masalah nyata:** blok lama di `app-theme.css` sebelum SSOT memakai selector `:nth-child(odd/even)` dengan `!important` (mis. `#divMainGrid .x-grid3-body .x-grid3-row:nth-child(even) …` line ~6975-6990) yang **specificity-nya (ID + class + pseudo) lebih tinggi** daripada selector SSOT `html body .x-grid3-row-over:not(…)` (tanpa ID). Pada specificity berbeda, `!important` tidak bisa mengalahkan — **row yang juga `:nth-child(even)` kalah** dan background hover/selected tertutup warna zebra/row-bg. ExtJS 3.4.1 memang sering tidak memberi `.x-grid3-row-alt` (zebra via nth-child), sehingga ini yang dialami Master Material.
  5. **Konflik dari `app-standard.css` (dimuat sebelum app-theme, tapi tetap sumber konflik):** rule `.x-grid3-row-over … { background-color: var(--app-deeper) !important }` dan `.x-grid3-row-selected … { background-color: var(--app-selected) !important }` memakai `!important` tanpa `html body` — kalah dari SSOT (specificity lebih rendah), tapi tetap dibersihkan agar tidak menjadi sumber kebingungan jika urutan muat berubah.
- **Patch yang diterapkan (2 file, hanya CSS):**
  1. `css/app-theme.css` — blok SSOT (mulai line 7099) diperkuat dengan selector **`:nth-child(odd)/:nth-child(even)`** pada semua state: normal-zebra baru (blok 1b, line 7139-7150), hover (blok 3, line 7151-7181), selected (blok 4, line 7184-7205), hover+selected (blok 5, line 7218-7241). Selector baru memakai `html body .x-grid3-body … :nth-child(…)` sehingga pada titik yang sama dengan rule lama (#divMainGrid + nth-child), SSOT **berada di source order terakhir** dan menang; untuk row tanpa ID container, specificity `html body .x-grid3-body .x-grid3-row-over:nth-child(even)` (0,4,3-ish) tetap mengalahkan rule lama non-ID.
  2. `css/app-standard.css` — `background-color`/`background-image` pada `.x-grid3-row`, `.x-grid3-row-alt`, `.x-grid3-row-over`, `.x-grid3-row-selected` **dihapus** (diganti komentar pengarah ke SSOT); hanya `color` & `border-color` yang dipertahankan. Ini menghilangkan kemungkinan app-standard menimpa background state bila urutan muat di halaman lain berbeda.
- **Backup & verifikasi:**
  - `scripts/backup_file.sh css/app-theme.css` → `tmp_bak/20261207T013122Z-102737/css/app-theme.css.bak` (sha256 `4879a83d…`)
  - `scripts/backup_file.sh css/app-standard.css` → `tmp_bak/20261207T013128Z-102757/css/app-standard.css.bak` (sha256 `37db9ffb…`)
  - `scripts/verify_patch_diff.sh <backup> <target>` untuk **kedua file → PASS** (RC=0)
  - `git diff --check` → bersih; brace balance `app-theme.css` 1588/1588, `app-standard.css` 35/35; hanya 2 file CSS yang berubah oleh patch ini.
- **Verifikasi visual browser: NOT_TESTED** — perlu hard-refresh (`Ctrl+Shift+R`) pada `views/router.php?id=124` (cache `app-theme.css?v=20261201-buttonfix1` — pertimbangkan menaikkan query `?v=` bila browser masih menyajikan versi lama).
- **Ekspektasi setelah hard-refresh:** Dark — hover `#3A5A78`, selected `#9E6752` (teks putih + indikator kiri); Light — hover `#C9E3C0`, selected `#729E7E`; zebra `:nth-child(even)` memakai `--grid-row-alt` dan **kalah** saat di-hover/selected karena `:not(.x-grid3-row-over):not(.x-grid3-row-selected)`.
- **File JS/PHP: tidak diubah.**
