# Refactoring Dokumentasi - Module 173: AI Provider Settings

## Ringkasan
Modul AI Provider Settings (id=173) telah direfaktor mengikuti pola `m.fiscalconfig.js` yang standar di aplikasi RAB Engineering System.

## Perubahan yang Dilakukan

### 1. JavaScript (`js/ai_provider_settings.js`)
- **Struktur Baru**: Mengikuti pola fiscalconfig.js 100%
- **Detail Panel**: Menambahkan container `aiDtlContainer` di bawah `divMainGrid`
- **Store Global**: `mainDs` dideklarasikan sebagai variabel global (tanpa var/let)
- **Form Editor**: Menggunakan `stdForm` dengan helper field:
  - `myTextField` untuk provider_code, provider_name, base_url, api_key, model fields
  - `myNumberField` untuk temperature, max_tokens, timeout_sec
  - `Ext.form.Checkbox` untuk status aktif
- **Toolbar**: Menambahkan tombol "Test Koneksi AI" yang memanggil `task='test_connection'`
- **Form Access**: Semua aksi dilindungi dengan `getFormAccess()` checks
- **Clean Closure**: Editor dan detail panel disembunyikan pada akhir Ext.onReady

### 2. View Template (`views/ai_provider_settings.php`)
- Menambahkan `<div id="aiDtlContainer" class="detail-panel-container">` untuk detail view
- Menambahkan template modal `editorWdw` dan `popWdw` lengkap dengan:
  - Header dengan tombol close (cancelEdit)
  - Menu action (save, discard)
  - Form container (editorFormMain)
  - Pop-up konfirmasi (popOK, popCancel)
- Cache-busting stylesheet timestamp menggunakan `filemtime()`

### 3. Backend CRD (`php-crud/ai_provider_settingsCRD.php`)
- **Bug Fix**: Line 75 - `$providerCode` diganti menjadi `$moduleCode`
- Endpoint yang sudah ada:
  - `read`: List semua provider (READ operation)
  - `read_one`: Detail single provider
  - `save`: Create/Update provider
  - `test_connection`: Test AI API connectivity
  - `delete`: Delete provider
  - `read_pending`, `approve`, `reject`: Dukiman approval

## Field Grid
| Kolom | Width | Renderer |
|-------|-------|----------|
| Provider | 200px | provider_name |
| Code | 100px | provider_code |
| Base URL | 250px | base_url |
| Default Model | 150px | default_model |
| Vision Model | 150px | vision_model |
| Temp | 70px | temperature |
| Max Tokens | 100px | max_tokens |
| Timeout | 90px | timeout_sec |
| Status | 80px | Aktif/Nonaktif (green/red) |

## Detail View Fields
- Nama Provider
- Base URL
- Model Default & Vision
- Temperature, Max Tokens, Timeout
- API Key (ditampilkan sebagai ****...)
- Status Rule

## Form Editor Fields
1. Provider Code (required, uppercase auto-convert)
2. Provider Name (required)
3. Base URL (required)
4. API Key (password, optional for update)
5. Default Model
6. Vision Model
7. Temperature (0-1, default 0.3)
8. Max Tokens (default 4096)
9. Timeout (sec, default 45)
10. Status Aktif (checkbox, default checked)

## Testing
- PHP syntax: ✅ No errors
- JavaScript syntax: ✅ Valid
- Playwright E2E: Run `rab-playwright-e2e` skill setelah deployment

## Catatan Penting
- Delete button saat ini dinonaktifkan di UI (butuh implementasi modal konfirmasi)
- API Key tidak pernah dikirim balik ke client (enkripsi base64)
- Test Koneksi AI hanya dapat dijalankan jika provider sudah memiliki API Key