# Router Path Guardrail

## Problem Ditemukan
Saat membuka `http://127.0.0.1/rab-project/dev/views/router?id=175` (Smart GRN Multimodal), muncul error: "File halaman tidak ditemukan pada lokasi yang diizinkan."

## Root Cause
Kolom `php_url` di tabel `m_form_name` untuk menu `id=175` mengandung `views/smart_grn.php` padahal seharusnya `smart_grn.php`.

## Penjelasan
File `views/router.php` sudah menambahkanPrefiks `views/` secara otomatis:

```php
// Router line 102-103
$php_url = __DIR__ . '/../' . $form['php_url'];
if (file_exists($php_url)) {
    require_once $php_url;
}
```

Jadi jika `php_url = 'smart_grn.php'`, maka:
- `$php_url = '/home/myadmin/proyekgmn-dev/views/../smart_grn.php'`
- `= '/home/myadmin/proyekgmn-dev/smart_grn.php'`

**Tapi** jika `php_url = 'views/smart_grn.php'`:
- `$php_url = '/home/myadmin/proyekgmn-dev/views/../views/smart_grn.php'`
- File tidak ada di lokasi tersebut

## Contoh Menu yang Benar

| Menu | ID | php_url |
|------|-----|---------|
| AI Provider Settings | 173 | ai_provider_settings.php |
| Approval Matrix | 174 | approval_matrix.php |
| Smart GRN Multimodal | 175 | **smart_grn.php** ✅ |

## Guardrail untuk Pengembangan

**WAJIB** saat membuat menu baru:
- `php_url` = `nama_file.php` (tanpa prefiks `views/`)
- Router akan otomatis menambahkan `views/` prefix

**Contoh yang SALAH:**
```sql
INSERT INTO m_form_name (php_url, ...) VALUES ('views/my_new_page.php', ...);
```

**Contoh yang BENAR:**
```sql
INSERT INTO m_form_name (php_url, ...) VALUES ('my_new_page.php', ...);
```

## File yang Terpengaruh

Jika ada menu lain dengan path yang salah, perbaiki dengan:
```sql
UPDATE m_form_name 
SET php_url = 'smart_grn.php' 
WHERE id = 175 AND php_url != 'smart_grn.php';
```

## Fix yang Diterapkan

1. Database:
```sql
UPDATE m_form_name SET php_url = 'smart_grn.php' WHERE id = 175;
```

2. SQL Migration (`sql/2026-12-16.smart_grn_multimodal.sql`):
```sql
-- Di bagian INSERT menu
INSERT INTO m_form_name (..., php_url, ...) 
VALUES (..., 'smart_grn.php', ...);
```