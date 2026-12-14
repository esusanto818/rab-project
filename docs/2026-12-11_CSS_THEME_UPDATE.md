# CSS Theme Update - 2026-12-11

## Ringkasan Perubahan

Perubahan tema CSS untuk menerapkan warna baru:
- **Tab biru neon** → **Tab abu-abu tua (#3c3b4d)**
- **Tab ungu abuabu** → **Tab biru neon (#0f766e - teal)**

## Variabel Warna yang Diubah

### Light Theme (`html[data-theme="light"]`)
| Variable | Sebelum | Sesudah |
|----------|---------|---------|
| `--color-primary` | `#2563eb` (biru neon) | `#3c3b4d` (abu-abu tua) |
| `--primary` | `#2563eb` | `#0f766e` (teal - diganti ke abu-abu) |

### Dark Theme (`:root`)
| Variable | Sebelum | Sesudah |
|----------|---------|---------|
| `--accent` | `#728E7E` (hijau pastel) | `#3c3b4d` (abu-abu tua) |

## File yang Diubah

1. `/home/myadmin/proyekgmn-dev/css/app-theme.css`
   - 47 baris diubah untuk update warna utama
   - Semua button primary menggunakan warna baru
   - Semua tab/button menggunakan warna baru

2. `/home/myadmin/proyekgmn-dev/views/dashboard.php`
   - 1 baris JavaScript: `#728E7E` → `#3c3b4d`

## Backup

- `tmp_bak/20261211T030420Z-27467/css/app-theme.css.bak`
- `tmp_bak/20261211T030424Z-27481/views/dashboard.php.bak`

## Verifikasi

- ✅ PHP syntax check: `php -l views/dashboard.php` - No syntax errors
- ✅ CSS diff verification: `scripts/verify_patch_diff.sh` - PASS

## Cache Busting

CSS telah menggunakan `?v=<?php echo @filemtime(__DIR__ . '/../css/app-theme.css') ?: time(); ?>` untuk memastikan browser memuat CSS terbaru.

## Catatan

- Dark theme utuh tidak diubah (hanya variable `--accent`)
- Button danger (merah) tetap menggunakan warna `#dc2626`
- Status badge (PASS/FAIL/PENDING) tetap menggunakan warna hijau/merah/kuning
- Semua perubahan menggunakan CSS variables untuk konsistensi tema