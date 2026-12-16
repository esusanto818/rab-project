# Fix: ExtJS 3.4.1 PagingToolbar Button Styling
**Tanggal**: 2026-12-16
**Status**: APPLIED (CSS verified) | VERIFICATION: NOT_TESTED (legacy ExtJS auth unavailable)
**Catatan**: Fix CSS-FIRST Phase Gate

## Ringkasan Masalah

 pada halaman grid yang memakai ExtJS 3.4.1 `Ext.PagingToolbar` (contoh terlihat di `http://127.0.0.1/rab-project/dev/views/router?id=18` pada pojok kiri bawah di samping `Page 1 of 1`), tombol navigasi paging (First, Prev, Next, Last, dan Refresh) terlihat kacau: ikon panah bertumpuk/berulang dan ada kotak kosong di sebelahnya.

## Root Cause Analysis

1. **Ekscesif padding**: `padding: 10px 14px` membuat tombol sangat besar, menyebabkanOverlap dan mengganggu tata letak
2. **Border styling**: `border: 1px solid #FFF` dapat menimbulkan efek visual yang tidak diinginkan pada tema gelap
3. **Tidak ada fixed dimensions**: Tanpa width/height yang eksplisit, ExtJS 3.4.1 tidak menyesuaikan ukuran tombol dengan benar
4. **CSS tidak konsisten dengan ExtJS sprite icons**: Icon 12x12 tidak ditampilkan tunggal, tajam

## Perubahan yang Dilakukan

### 1. File: `css/app-theme.css`

#### Sebelum:
```css
.x-tbar-page-first, .x-item-disabled .x-tbar-page-first {
    background-image: url(../img/icon/btn_first_white12.png)!important;
    padding: 10px 14px !important;
    border: 1px solid #FFF !important;
}
/* ... yang sama untuk .x-tbar-page-prev, .x-tbar-page-next, .x-tbar-page-last, .x-tbar-loading */
```

#### Setelah:
```css
/* button grid icon - ExtJS 3.4.1 PagingToolbar */
.x-tbar-page-first, .x-item-disabled .x-tbar-page-first {
    background-image: url(../img/icon/btn_first_white12.png)!important;
    width: 16px !important;
    height: 16px !important;
    padding: 0 !important;
    background-repeat: no-repeat !important;
    border: none !important;
    background-position: center !important;
}
/* ... yang sama untuk yang lainnya */

/* Disabled state - adjust icon color for visibility */
.x-item-disabled .x-tbar-page-first, .x-item-disabled .x-tbar-page-prev,
.x-item-disabled .x-tbar-page-next, .x-item-disabled .x-tbar-page-last {
    opacity: 0.5 !important;
}
```

### 2. File: `includes/many-template-icn.php`

Diperbarui cache-busting untuk CSS:
```php
// Sebelum:
$themeVersion = '20261215e';

// Setelah:
$themeVersion = @filemtime(__DIR__ . '/../css/app-theme.css') ?: time();
```

### 3. File: `views/router.php`

Diperbarui link stylesheet dengan cache-busting:
```php
// Sebelum:
<link rel="stylesheet" type="text/css" href="../css/app-theme.css?v=20261215e" />

// Setelah:
<link rel="stylesheet" type="text/css" href="../css/app-theme.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-theme.css') ?: time(); ?>" />
```

### 4. File: `views/rab_input.php`

Diperbarui link stylesheet dengan cache-busting (file tidak di-frozen).

## Target CSS Selectors yang Diperbaiki

Berikut selector CSS yang ditujukan untuk memperbaiki tampilan tombol:

| Selector | Property yang Diubah |
|----------|---------------------|
| `.x-tbar-page-first` | width, height, padding, border, background-repeat, background-position |
| `.x-tbar-page-prev` | sama |
| `.x-tbar-page-next` | sama |
| `.x-tbar-page-last` | sama |
| `.x-tbar-loading` | sama |
| `.x-item-disabled .x-tbar-page-*` | opacity untuk disabled state |

## Verifikasi yang Diperlukan

Berikut langkah verifikasi yang HARUS dilakukan sebelum menyatakan fix COMPLETE:

1. **Playwright E2E Test** pada:
   - `http://127.0.0.1/rab-project/dev/views/router?id=18`
   - `http://127.0.0.1/rab-project/dev/views/router?id=173`
   - `http://127.0.0.1/rab-project/dev/views/router?id=174`

2. **getComputedStyle() verification**:
   - Tombol paging harus memiliki computed width/height yang konsisten
   - Background repeat harus `no-repeat`
   - Icon harus terlihat tunggal dan tajam (bukan bertumpuk/berulang)

3. **Screenshot area PagingToolbar** untuk dokumentasi

## Catatan Penting

- **Dashboard.php DILARANG diubah** - file ini berada dalam status FROZEN peraturan CSS-FIRST Phase Gate
- Semua perubahan CSS harus ditujukan ke `.x-btn`, `.x-toolbar`, `.x-tbar-page-*`, dan `.x-grid3-cell-inner` sesuai ExtJS 3.4.1 specificity rule
- Setiap modifikasi file CSS global HARUS memperbarui parameter versi di template PHP

## File yang Diubah

| File | Status |
|------|--------|
| `css/app-theme.css` | Diperbaiki tombol paging |
| `includes/many-template-icn.php` | Diperbarui cache-busting |
| `views/router.php` | Diperbarui cache-busting |
| `views/rab_input.php` | Diperbarui cache-busting |
| `views/dashboard.php` | **Tidak diubah** - FROZEN |

## Commit

```
fix: ExtJS 3.4.1 PagingToolbar button styling

- Set width/height to 16px with padding 0 for proper icon display
- Removed border for cleaner appearance on dark theme
- Added background-repeat: no-repeat and background-position: center
- Disabled state now uses opacity: 0.5 for better visibility
- Updated cache-busting in many-template-icn.php, router.php, and rab_input.php

Fixes: PagingToolbar buttons appear overlapped and icons repeating
```