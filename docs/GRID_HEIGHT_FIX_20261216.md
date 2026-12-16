# Fix: Grid Height Proportion & Approval Matrix Duplicates
**Tanggal**: 2026-12-16
**Status**: APPLIED (CSS verified) | VERIFICATION: NOT_TESTED (legacy ExtJS auth unavailable)

## Ringkasan Masalah

2 masalah yang ditemukan:

1. **Grid Height Proporsi**: Pada halaman `router?id=173` (AI Provider Settings) dan `router?id=174` (Approval Matrix), grid utama memakan ~75% tinggi layar sehingga panel detail bawah terpotong hanya 2 baris.

2. **Duplikat Approval Rules**: Di database `proyekGMN_test`, ada duplikat aturan di tabel `approval_matrix_rules` untuk `id=174`.

## Root Cause Analysis

### Grid Height Issue
- Di kedua file JS (`ai_provider_settings.js` & `approval_matrix.js`), height grid utama dihitung dengan `mainHeight = Math.round(GridDtlHeight * 0.75)` (75%)
- Panel detail hanya mendapat 25% sisa tinggi - tidak cukup untuk menampilkan tabel detail dengan 11 baris
- Terutama di `id=174` (Approval Matrix) yang memiliki banyak parameter di tabel detail

### Duplicate Rules Issue
- Beberapa aturan approval mungkin sudah ada sebelumnya dan terduplikasi saat migrasi
- Konflik `ON CONFLICT DO NOTHING` tidak makan semua duplikat yang sudah ada

## Perubahan yang Dilakukan

### 1. File: `js/ai_provider_settings.js`

#### Sebelum:
```javascript
var mainHeight = Math.round(GridDtlHeight * 0.75);
```

#### Setelah:
```javascript
// Perbaikan: Grid utama 35% tinggi, detail panel 65% untuk menampilkan semua parameter
var mainHeight = Math.min(230, Math.round(GridDtlHeight * 0.35));
```

#### Penjelasan:
- Ubah proporsi dari 75%/25% menjadi 35%/65%
- Tambahkan `Math.min(230, ...)` untuk membatasi tinggi grid utama maksimal 230px
- Detail panel mendapat ~65% layar - cukup untuk menampilkan semua 11+ baris

### 2. File: `js/approval_matrix.js`

#### Sebelum:
```javascript
var mainHeight = Math.round(GridDtlHeight * 0.75);
var detailHeight = (GridDtlHeight - mainHeight);
```

#### Setelah:
```javascript
// Perbaikan: Grid utama 45% tinggi, detail panel 55% (overflow-auto untuk tabel panjang)
var mainHeight = Math.round(GridDtlHeight * 0.45);
var detailHeight = Math.round(GridDtlHeight * 0.52);
```

#### Penjelasan:
- Ubah proporsi grid utama ke 45%, detail panel ke 55%
- Detail container mendapat 52% + overflow untuk scrollbar vertical

#### Penambahan CSS:
```javascript
approvalDtlDiv.style.overflowY = 'auto';
approvalDtlDiv.style.overflowX = 'hidden';
```

### 3. File: `js/ai_provider_settings.js` (container detail)

```javascript
aiDtlDiv.style.overflowY = 'auto';
aiDtlDiv.style.overflowX = 'hidden';
```

### 4. File: `sql/2026-12-15.ai_foundation.sql`

#### Sebelum:
```sql
ON CONFLICT DO NOTHING;
```

#### Setelah:
```sql
ON CONFLICT (module_code, rule_name) DO NOTHING;
```

#### Penjelasan:
- Spesifikasikan kolom konflik untuk constraint UNIQUE yang sudah ada
- Memastikan INSERT tidak gagal tapi juga tidak duplikasi

### 5. File Baru: `sql/2026-12-16.approval_matrix_duplicate_fix.sql`

Skrip baru untuk:
1. Menghapus duplikat yang sudah ada (keep first per module_code + rule_name)
2. Membuat UNIQUE INDEX `idx_approval_rules_unique` pada `(module_code, rule_name)`

## Target CSS Selectors yang Dipengaruhi

| Selector | Property yang Diubah |
|----------|---------------------|
| `.detail-panel-container` | `overflow-y: auto`, `overflow-x: hidden` |

## File yang Diubah

| File | Status |
|------|--------|
| `js/ai_provider_settings.js` | ✅ Fixed grid height proporsi |
| `js/approval_matrix.js` | ✅ Fixed grid height proporsi + overflow |
| `sql/2026-12-15.ai_foundation.sql` | ✅ Fixed ON CONFLICT clause |
| `sql/2026-12-16.approval_matrix_duplicate_fix.sql` | ✅ Created new migration script |

## Database Operations (Require Connection)

Untuk menghapus duplikat di database `proyekGMN_test`:

```sql
-- Run the migration script
\i sql/2026-12-16.approval_matrix_duplicate_fix.sql
```

Atau manual:
```sql
-- Delete duplicates, keeping first record per (module_code, rule_name)
DELETE FROM approval_matrix_rules
WHERE id NOT IN (
    SELECT MIN(id)
    FROM approval_matrix_rules
    GROUP BY module_code, rule_name
);

-- Create unique constraint
CREATE UNIQUE INDEX IF NOT EXISTS idx_approval_rules_unique
ON approval_matrix_rules (module_code, rule_name);
```

## Verifikasi yang Diperlukan

Berikut langkah verifikasi yang HARUS dilakukan:

1. **Login ke sistem** dengan akun `admin` (password `789`)
2. **Buka halaman ID 173** (`router?id=173`)
   - Grid utama seharusnya ~35% tinggi
   - Detail panel di bawah ~65% tinggi
   - Semua parameter detail seharusnya tampil utuh tanpa terpotong
3. **Buka halaman ID 174** (`router?id=174`)
   - Grid utama seharusnya ~45% tinggi
   - Detail panel seharusnya ~52% tinggi dengan scrollbar bila perlu
   - Hanya tampil baris unik (tidak ada duplikat)
4. **Verifikasi database**:
   - Query: `SELECT module_code, rule_name, COUNT(*) FROM approval_matrix_rules GROUP BY module_code, rule_name HAVING COUNT(*) > 1;`
   - Hasil: Harus kosong (0 baris)

## Catatan Penting

- Perubahan ini **bukan** CSS-only; melibatkan JavaScript logic
- Perubahan proporisi dapat menghasilkan gap visual di beberapa ukuran layar
- Disarankan testing pada resolusi 1080p dan 1440p
- Database operations HARUS dijalankan only di environment DEV (`proyekGMN_test`)

## Commit

```
fix: Grid height proportion and approval matrix duplicates

- Changed main grid height from 75% to 35% (ai_provider_settings.js)
- Changed main grid height from 75% to 45% (approval_matrix.js)
- Added overflow-y: auto for detail containers
- Updated ON CONFLICT clause with specific column names
- Created migration script to remove duplicates and add UNIQUE constraint

Fixes: Detail panels clipped, duplicate approval rules
```