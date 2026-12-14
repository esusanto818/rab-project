# Patch: Chart.js CSS Variables Theme Update

**Tanggal**: 2026-12-11  
**Status**: IMPLEMENTED  
**Verifikasi**: PHP syntax check ✓, Patch diff check ✓

## Ringkasan

Perubahan warna Chart.js di dashboard untuk memakai CSS variables yang benar (`--status-ok`, `--status-warn`, `--status-danger`, `--status-info`) sesuai permintaan pengguna.

## Perubahan yang Dilakukan

### 1. css/app-theme.css
- **Tambahan**: Status CSS variables di `:root` (dark mode)
  - `--status-ok: #34d399`
  - `--status-warn: #fbbf24`
  - `--status-danger: #f87171`
  - `--status-info: #60a5fa`
- **Tambahan**: Status CSS variables di `[data-theme="light"]`
  - `--status-ok: #16a34a`
  - `--status-warn: #d97706`
  - `--status-danger: #dc2626`
  - `--status-info: #2563eb`

### 2. views/dashboard.php
- **Dihapus**: Inline `<style>` block (baris 40-53) yang mendefinisikan status variables
- **Diperbarui**: `rethemeCharts()` untuk memakai warna status:
  - Financial chart: Pendapatan = `--status-ok`, Pengeluaran = `--status-danger`
  - Doughnut chart: ON_TRACK = `--status-ok`, WARNING = `--status-warn`, OVERBUDGET = `--status-danger`
  - Bar material chart: Budget Qty = `--status-ok`, Out Qty = `--status-warn`
- **Diperbarui**: `renderFinChart()` untuk memakai status colors
- **Diperbarui**: `renderDoughnutChart()` untuk memakai status colors
- **Diperbarui**: `renderBarMaterialChart()` untuk memakai status colors

## Environment Verification

- **Branch**: `dev`
- **Working Directory**: `/home/myadmin/proyekgmn-dev`
- **Symlink**: `/home/myadmin/proyekgmn/dev` → `/home/myadmin/proyekgmn-dev` (webroot)
- **Database**: Menggunakan environment variables (proyekGMN_test via RAB_DB_NAME)

## Rollback Plan

Jika diperlukan, gunakan backup:
- `tmp_bak/20261211T021959Z-18423/views/dashboard.php.bak`
- `tmp_bak/20261211T021959Z-18434/css/app-theme.css.bak`