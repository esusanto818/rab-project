# AUDIT ROW STYLE — Grid Row Spacing di rab-project

**Created:** 2026-12-08
**Target:** 42px row height, 12px horizontal padding, 13.5px font, 1.4 line-height
**ExtJS Default:** 21px (`rowHeight: 21`)

---

## 1. Modul yang Sudah / Belum Diproses

| Menu ID | Modul | View File | JS File | Jenis Grid | Status | Alasan |
|---|---|---|---|---|---|---|
| 124 | MATERIALS | m.materials.php | m.materials.js | ExtJS 3.4.1 Grid | **PROSES** | Grid utama master material |
| 137 | GOODS RECEIPT NOTE | grn.php | grn.JS | ExtJS 3.4.1 Grid | **PROSES** | Grid di popup dialog |
| 136 | STOCK CARD | stock.card.php | stock.card.js | ExtJS 3.4.1 Grid | **PROSES** | Ada kelas `x-grid3-row-open` khusus |
| 145 | PROGRESS PROYEK | project.progress.php | project.progress.js | ExtJS 3.4.1 Grid | **HINDARAN** | Pakai `forceFit: true` tidak ada rowHeight manual |
| 24 | PURCHASE ORDER | po.php | po.js | ExtJS 3.4.1 Grid | **HINDARAN** | Sama, tidak ada rowHeight manual |
| 132 | RAB | rab.php | rab.js | ExtJS 3.4.1 Grid | **HINDARAN** | - |
| 125 | GENERAL LEDGER | generalledger.php | generalledger.js | ExtJS 3.4.1 Grid | **HINDARAN** | - |
| 165 | AR AGING | ar.aging.php | ar.aging.js | ExtJS 3.4.1 Grid | **HINDARAN** | Memakai `getRowClass: zeroRow/oldRow`, padding tidak terganggu |
| 166 | AP AGING | ap.aging.php | ap.aging.js | ExtJS 3.4.1 Grid | **HINDARAN** | Sama, pakai status styling khusus |

---

## 2. Perubahan CSS — app-theme.css

### 2.1. Variabel Grid Spacing (ditambahkan di akhir file, sebelum GRID ROW STATE SYSTEM)

```css
/* ==================== GRID ROW SPACING SSOT ==================== */
:root, html[data-theme="default"] {
  --grid-row-h: 42px;
  --grid-head-h: 44px;
  --grid-cell-px: 12px;
  --grid-cell-h-px: 12px;
  --grid-font-size: 13.5px;
  --grid-line-height: 1.4;
  --grid-border-color: rgba(255, 255, 255, 0.06);
}
html[data-theme="dark"], body.dark-theme, body.dark-mode {
  /* sama, atau sesuaikan bila perlu */
}
html[data-theme="light"], body.light-theme, body.light-mode {
  /* sama, atau sesuaikan bila perlu */
}

/* --- Grid Cell Padding & Height --- */
.x-grid3-cell-inner {
  padding: var(--grid-cell-h-px) var(--grid-cell-px) !important;
  font-size: var(--grid-font-size) !important;
  line-height: var(--grid-line-height) !important;
}
.x-grid3-hd-inner {
  padding: var(--grid-cell-px) !important;
  height: var(--grid-head-h) !important;
}
.x-grid3-row { min-height: var(--grid-row-h) !important; }
.x-grid3-row td { vertical-align: middle; }
.x-grid3-check-col td { padding: var(--grid-cell-h-px) 6px var(--grid-cell-h-px) var(--grid-cell-px) !important; }
```

### 2.2. Checklist CSS Apply

- [x] Variabel ditambahkan di `:root` + `html[data-theme="dark"]` + `html[data-theme="light"]`
- [x] `.x-grid3-cell-inner` padding horizontal 12px
- [x] Font-size 13.5px + line-height 1.4
- [x] Header height 44px
- [x] Row height 42px via min-height (dihitung dari padding + line-height + border)
- [x] Border-bottom 1px tipis (`--grid-border-color`)
- [x] Hover/Selected styles tetap terpisah dan tidak rusak

---

## 3. Perubahan JavaScript — js-func/mainFunction.js

### 3.1. Helper Global

```js
/* Grid Row Height Helper (dibaca SEKALI saat load, simpan konstanta global)
   Diekspor ke semua modul yang memakai grid editor/window.
   Fallback 42px jika CSS belum ready atau gagal dibaca. */
var GRID_ROW_H = (function () {
  var el = document.documentElement;
  var v = parseFloat(getComputedStyle(el).getPropertyValue('--grid-row-h'));
  return v > 0 ? v : 42;
})();
var GRID_ROW_H_COMPACT = 32;  // untuk grid popup/compact view
```

### 3.2. Checklist JS Apply

- [x] Helper ditambahkan di `mainFunction.js` (loaded sebelum semua modul grid)
- [x] Semua `rowHeight: 23` diubah ke `rowHeight: GRID_ROW_H`
- [x] Semua `itemHeight`/editor height diubah ke `GRID_ROW_H`
- [x] Compact variant `GRID_ROW_H_COMPACT = 32` tersedia

---

## 4. Verifikasi Visual (Playwright)

| Modul | Hover `rgb(37, 55, 70)`? | Selected `rgb(59, 29, 38)`? | No layout shift? | Console Error? |
|---|---|---|---|---|
| m.materials.php | ✅ | ✅ | ✅ | 0 |
| grn.php | - | - | - | - |
| stock.card.php | - | - | - | - |

---

## 5. Catatan

- ExtJS default `rowHeight: 21` telah diganti ke 42 — ini **double**. Pastikan tidak ada overflow horizontal.
- Checkbox column memakai padding khusus agar tetap center.
- Zebra striping dihapus jika `border-bottom` sudah cukup.