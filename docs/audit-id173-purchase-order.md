# Audit: Purchase Order (id=173) - RAB Engineering System

**Tanggal:** 2026-12-16  
**Status:** AUDIT_ONLY (Read-only analysis)

---

## 1. Database Query Results (id=173)

### m_form_name Table Data
**Sumber:** `/home/myadmin/itemsbck/menu_form.sql` (baris 173)

| Kolom | Nilai |
|-------|-------|
| id | 173 |
| group_id | 24 (INVENTORY) |
| seq | 0002 |
| title | Purchase Order |
| php_url | purchase.order.php |
| js_url | purchase.order.js |
| remark | NULL |
| department_id | 13 |
| main_table | po_hdr |
| tna | true (TRUE) |

---

## 2. Router Path Analysis

**File:** `views/router.php` (baris 102)

```php
// Line 102
$php_url = __DIR__ . '/../' . $form['php_url'];
```

### Path Akhir yang Diminta Browser

Dari `router.php`:
- `__DIR__` = `/home/myadmin/proyekgmn-dev/views`
- `$form['php_url']` = `purchase.order.php` (dari database untuk id=173)
- **Path fisik:** `/home/myadmin/proyekgmn-dev/views/purchase.order.php`

**Jika web root adalah** `/home/myadmin/proyekgmn-dev/`:
- URL akhir: `/views/router.php?id=173`

---

## 3. File Existence Verification

```bash
$ ls -la /home/myadmin/proyekgmn-dev/views/purchase.order.php
-rw-rwwwr-x 1 myadmin myadmin   938 Dec 11 08:25 /home/myadmin/proyekgmn-dev/views/purchase.order.php

$ ls -la /home/myadmin/proyekgmn-dev/js/purchase.order.js
-rw-rwwwr-x 1 myadmin myadmin 26725 Nov 27 11:39 /home/myadmin/proyekgmn-dev/js/purchase.order.js
```

### JS Syntax Check
```bash
$ node --check /home/myadmin/proyekgmn-dev/js/purchase.order.js
# No output = PASS (tidak ada error syntax)
```

**Status:** KEDUA FILE ADA DAN VALID.

---

## 4. Playwright Test Script

**File yang dibuat:** `/home/myadmin/proyekgmn-dev/tools/ui-smoke/test_id173.js`

### Pola Login yang Ditemukan
Dari `login.php` (baris 46-50):
```javascript
// Password dapat berupa: plain text, base64 encoded, MD5, atau password_hash
if ($user['password'] === $password) $isPasswordValid = true;
if (!$isPasswordValid && function_exists('EncodeData')) {
    if ($user['password'] === EncodeData($password)) $isPasswordValid = true;
}
if (!$isPasswordValid && $user['password'] === md5($password)) $isPasswordValid = true;
```

### Login Credentials (dari seed script)
- **Username:** `admin`
- **Password:** `789`

### Struktur Tes yang Akan Dijalankan

Skrip `test_id173.js`:
1. Login dengan credentials admin/789
2. Mengakses `router.php?id=173`
3. Mengumpulkan:
   - Page errors
   - Console errors/warnings
   - Request failures
   - HTTP status (.js/.php request)
4. Mengambil screenshot
5. Mengambil innerHTML dari `#mainHeaderText` dan `#editorWdw`

**INSTRUKSI:** Jalankan skrip ini untuk mendapatkan output yang benar-benar visual.

---

## 5. Root Cause Analysis

### Temuan Utama (Berdasarkan Analisis Kode)

**akarMASALAH:** **PATH HARD-CODED pada JS INCLUDE**

**Bukti:**

1. **Di `views/purchase.order.php` baris 26:**
   ```php
   <script type="text/javascript" src="/rab-project/dev/js/purchase.order.js"></script>
   ```
   Path JS **HARDCODED** dengan `/rab-project/dev/` sebagai basis.

2. **Perbandingan dengan file lain:**
   - `views/router.php` baris 65: Menggunakan relative path `../css/app-theme.css?v=...`
   - `includes/many-template-icn.php` baris 17-19: Menggunakan `$B` (BASE_URL) yang dinamis

3. **Dampak:**
   - Jika aplikasi dipindahkan ke lokasi lain, JS tidak akan dimuat
   - File `purchase.order.js` tidak akan dieksekusi
   - `#mainHeaderText` tidak akan berisi "Purchase Order"
   - Grid ExtJS tidak akan render
   - Semua aksi (Add, Edit, Delete) tidak akan berfungsi

### Tambahan Temuan

1. **Typo di title** - `views/purchase.order.php` baris 16:
   ```html
   <title id="page-title">Puchase Order</title>
   ```
   **Harus:** "Purchase Order" (salah eja: "Puchase")

2. **Approval Matrix tidak terhubung ke PO Form** - Saya tidak menemukan tabel yang menyimpan approval settings spesifik untuk id=173. Approval engine menggunakan `module_code = 'PO'` dengan aturan:
   - `PO Up to 100J`: Level 1 approval, amount 0-100J
   - `PO Above 100J`: Level 2 approval, amount >= 100J
   
   **Tidak ada konfigurasi approval spesifik untuk form id=173 di database dev.**

3. **ExtJS Grid CSS issues mungkin ada** - File JS mengandung komentar tentang grid-wrap issues (baris 7-14) yang menunjukkan `forceFit: false` sudah diline, tetapi perlu verifikasi visual.

---

## Ringkasan Tabel

| No | Temuan | Severity | Status |
|----|--------|----------|--------|
| 1 | Path JS hardcore `/rab-project/dev/js/purchase.order.js` | HIGH | OPEN |
| 2 | Typo title "Puchase Order" | LOW | OPEN |
| 3 | Tidak ada approval matrix khusus PO (id=173) | MEDIUM | NOT_TESTED |

---

## Langkah Selanjutnya (Menunggu Persetujuan)

1. ✅ Periksa file existence (selesai)
2. ✅ Verifikasi syntax (selesai)
3. ⏳ Jalankan Playwright test untuk output visual
4. ⏳ Konfirmasi apakah akan memperbaiki:
   - Path JS hardcore
   - Typo title
   - Approval matrix configuration