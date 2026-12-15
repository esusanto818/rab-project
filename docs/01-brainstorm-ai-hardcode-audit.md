# Audit AI Hardcode - Discover Phase

**Tanggal:** 2026-12-15
**Database:** proyekGMN_test
**Mode:** AUDIT_ONLY (Read-only)

---

## Temuan Utama

### ID: FND-001 | SEVERITY: CRITICAL | FILE: `php-func/function.all.php`

**Lokasi:** Baris 872-926
**Tipe:** OPENAI_API_KEY HARDCODE

**Evidence:**
```php
function mpCallChatGPT($prompt, $timeout = 30) {
    // 1. Masukkan API Key OpenAI Anda di sini (atau via Environment Variable)
    $apiKey = getenv('OPENAI_API_KEY') ?: 'sk-proj-Lorem ipsum dolor sit amet, consectetur adipiscing elit. Morbi quis orci molestie elit scelerisque cursus.';
    // ...
}
```

**Masalah:**
- Hardcode placeholder API key berbahaya
- Placeholder tidak valid, akan menyebabkan error jika environment variable tidak diset
- Mencerminkan contoh buruk implementasi

**Proposed Fix:**
- Hapus fallback placeholder
- Gunakan environment variable saja
- Berikan pesan error yang jelas bila tidak diset
- Arahkan pengguna ke menu Konfigurasi AI yang akan dibuat

---

### ID: FND-002 | SEVERITY: VERIFIED | FILE: `php-func/project.analysis.php`

**Lokasi:** Baris 36-66
**Tipe:** GOOGLE_API_KEY (ENV)

**Evidence:**
```php
function dash_call_gemini(string $prompt, int $timeout = 45): string {
    $apiKey = getenv('GOOGLE_API_KEY');
    if (!$apiKey) throw new Exception('GOOGLE_API_KEY belum diset di environment server.');
    // ...
}
```

**Status:** VERIFIED - BERSIH (menggunakan environment variable dengan error handling yang baik)

**Proposed Fix:**
- REFACTORY ke ai_client.php untuk konsistensi
- Dukung konfigurasi dinamis dari database
- Fallback ke environment variable bila DB tidak tersedia

---

### ID: FND-003 | SEVERITY: VERIFIED | FILE: `php-crud/m.proyekCRD.php`

**Lokasi:** Baris 106-139
**Tipe:** GOOGLE_API_KEY (ENV)

**Evidence:**
```php
function mpCallGemini($prompt, $timeout = 20) {
    $apiKey = getenv('GOOGLE_API_KEY');
    $candidateModels = ['gemini-3.6-flash','gemini-3.5-flash-lite'];
    // ...
}
```

**Status:** VERIFIED - BERSIH (menggunakan environment variable)

**Proposed Fix:**
- REFACTORY ke ai_client.php
- Konsolidasi konfigurasi model
- Logging request ke database

---

## Pola Umum yang Ditemukan

### 1. Environment Variable Usage
- File: project.analysis.php, m.proyekCRD.php
- Key: GOOGLE_API_KEY
- Status: Benar, tapi tidak terpusat

### 2. Hardcode Fallback (BENAR-BENAR SALAH)
- File: function.all.php
- Key: OPENAI_API_KEY
- Status: CRITICAL - HARUS DILIHATKAN KE TABLE CONFIG

### 3. Model List tidak terpusat
- project.analysis.php: ['gemini-3.6-flash', 'gemini-3.5-flash-lite']
- m.proyekCRD.php: ['gemini-3.6-flash','gemini-3.5-flash-lite']
- function.all.php: 'gpt-4o-mini'

---

## Rencana Refactor

### Langkah 1: Buat Helper Terpusat
File: `php-func/ai_client.php`
- Membaca konfigurasi dari tabel `ai_provider_config`
- Fallback ke environment variable
- Logging ke `ai_request_log`

### Langkah 2: Update Existing Functions
- `dash_call_gemini()` → wrapper ke `ai_request()`
- `mpCallGemini()` → wrapper ke `ai_request()`
- `mpCallChatGPT()` → wrapper ke `ai_request()` (HINDARI hardcode!)

### Langkah 3: Database Migration
File: `sql/2026-12-15.ai_foundation.sql`
- Buat tabel `ai_provider_config`
- Buat tabel `ai_request_log`
- Tambah kolom `whatsapp_no` ke `m_user`

---

## File yang Perlu Diubah

| File | Status |
|------|--------|
| `php-func/function.all.php` | BLOCKED (hapus hardcode) |
| `php-func/project.analysis.php` | REFACTORY |
| `php-crud/m.proyekCRD.php` | REFACTORY |
| `php-func/ai_client.php` | BARU |

---

## Verifikasi Lingkungan

**DEV Environment:**
- Branch: `dev`
- Database: `proyekGMN_test`
- Status: Siap untuk migrasi

**LIVE Environment:**
- Status: READ-ONLY (tidak boleh diubah)

---

## Kesimpulan

1. **CRITICAL**: Hardcode API key di `function.all.php` harus dihapus segera
2. **VERIFIED**: File lain sudah menggunakan environment variable dengan baik
3. **ACTION**: Implementasi helper terpusat `ai_client.php` untuk konsistensi
4. **MIGRATION**: Jalankan `sql/2026-12-15.ai_foundation.sql` di database `proyekGMN_test`

---

*Audit selesai - siap ke Fase 2-Design*