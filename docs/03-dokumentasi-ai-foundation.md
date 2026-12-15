# Dokumentasi: AI Foundation & Approval Matrix (Tahap 0 SDLC)
**Tanggal:** 2026-12-15
**Versi:** 1.0.0
**Database:** proyekGMN_test

---

## Ringkasan Eksekutif

Dokumen ini menyelimuti implementasi sistem AI yang dinamis dan matriks approval berjenjang untuk RAB Engineering System. Implementasi ini meliputi:

1. **AI Provider Configuration** - Sistem konfigurasi provider AI yang terpusat
2. **AI Request Handler** - Helper untuk request AI dengan fallback otomatis
3. **Approval Matrix** - Sistem approval berjenjang dengan dukungan WA & Desktop

---

## Daftar Isi

1. [Arsitektur Sistem](#arsitektur-sistem)
2. [Database Schema](#database-schema)
3. [API Reference](#api-reference)
4. [Frontend Integration](#frontend-integration)
5. [Konfigurasi](#konfigurasi)
6. [Testing](#testing)

---

## 1. Arsitektur Sistem

### 1.1 Komponen Utama

```
┌─────────────────────────────────────────────────────────────────┐
│                        FRONTEND (UI)                             │
├─────────────────────────────────────────────────────────────────┤
│  views/ai_provider_settings.php  <-> js/ai_provider_settings.js │
│  views/approval_matrix.php       <-> js/approval_matrix.js      │
└────────────────────────┬────────────────────────────────────────┘
                         │
┌────────────────────────▼────────────────────────────────────────┐
│                        BACKEND (PHP)                             │
├─────────────────────────────────────────────────────────────────┤
│  php-crud/ai_provider_settingsCRD.php                          │
│  php-crud/approval_matrixCRD.php                               │
│  php-crud/wa_approval_callback.php                              │
└────────────────────────┬────────────────────────────────────────┘
                         │
┌────────────────────────▼────────────────────────────────────────┐
│                    BUSINESS LOGIC LAYER                          │
├─────────────────────────────────────────────────────────────────┤
│  php-func/ai_client.php         (AI Request Handler)           │
│  php-func/approval_engine.php   (Approval Workflow)            │
│  php-func/function.all.php      (Perekat kompatibilitas)       │
└────────────────────────┬────────────────────────────────────────┘
                         │
┌────────────────────────▼────────────────────────────────────────┐
│                      DATABASE LAYER                              │
├─────────────────────────────────────────────────────────────────┤
│  ai_provider_config   - Konfigurasi AI provider                  │
│  ai_request_log       - Log request/response AI                  │
│  approval_matrix_rules - Aturan approval berjenjang              │
│  approval_queue       - Antrian approval saat ini                │
└─────────────────────────────────────────────────────────────────┘
```

### 1.2 Alur Request

1. User mengisi form AI Provider
2. CRD endpoint menyimpan config ke `ai_provider_config` (API key ter-enkripsi)
3. User mengklik "Test Koneksi"
4. `ai_client.php` membaca provider aktif dari DB
5. Request dikirim ke provider AI yang ditentukan
6. Hasil dicatat ke `ai_request_log`

---

## 2. Database Schema

### 2.1 Tabel `ai_provider_config`

| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | SERIAL | Primary Key |
| provider_code | VARCHAR(50) | Kode provider: `gemini`, `openai`, `groq`, `ollama` |
| provider_name | VARCHAR(100) | Nama display provider |
| base_url | TEXT | Endpoint API dasar |
| api_key_encrypted | TEXT | API key yang ter-encrypt (ditampil `****` di UI) |
| default_model | VARCHAR(100) | Model teks default |
| vision_model | VARCHAR(100) | Model untuk OCR/multimodal |
| temperature | DECIMAL(4,3) | Parameter suhu (default: 0.3) |
| max_tokens | INTEGER | Maksimal token output (default: 4096) |
| timeout_sec | INTEGER | Timeout request (default: 45 detik) |
| is_active | BOOLEAN | Apakah provider aktif |
| updated_by | INTEGER | ID user yang terakhir mengubah |
| updated_at | TIMESTAMP | Waktu terakhir update |

### 2.2 Tabel `ai_request_log`

| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | SERIAL | Primary Key |
| module_code | VARCHAR(50) | Module pemanggil (PROJECT_ANALYSIS, M_PROYEK) |
| provider_code | VARCHAR(50) | Provider yang digunakan |
| model_used | VARCHAR(100) | Model yang dipakai |
| status | VARCHAR(20) | `SUCCESS`, `ERROR`, `TIMEOUT` |
| latency_ms | INTEGER | Waktu response dalam ms |
| error_message | TEXT | Pesan error jika ada |
| created_by | INTEGER | User yang meminta |
| created_at | TIMESTAMP | Waktu request |
| request_payload | JSONB | Payload request (dipotong) |
| response_data | JSONB | Data response (dipotong) |

### 2.3 Tabel `approval_matrix_rules`

| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | SERIAL | Primary Key |
| module_code | VARCHAR(50) | `GRN`, `PO`, `CASH_ADVANCE`, `STOCK_ISSUE` |
| rule_name | VARCHAR(100) | Nama aturan |
| condition_type | VARCHAR(20) | `AMOUNT`, `OVER_DELIVERY_PCT`, `ALL` |
| min_value | DECIMAL(15,2) | Nilai minimum |
| max_value | DECIMAL(15,2) | Nilai maksimum |
| approver_level | INTEGER | Level approver (1, 2, 3...) |
| approver_role_id | INTEGER | Role approver |
| approver_user_id | INTEGER | User approver spesifik |
| allow_wa_approval | BOOLEAN | Boleh lewat WA |
| allow_desktop_approval | BOOLEAN | Boleh lewat Desktop |
| is_active | BOOLEAN | Apakah aturan aktif |

### 2.4 Tabel `approval_queue`

| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | SERIAL | Primary Key |
| module_code | VARCHAR(50) | Modul transaksi |
| ref_table | VARCHAR(50) | Tabel referensi |
| ref_id | INTEGER | ID record |
| payload_json | JSONB | Data yang perlu disetujui |
| current_level | INTEGER | Level saat ini |
| required_max_level | INTEGER | Level maksimal yang dibutuhkan |
| status | VARCHAR(20) | `PENDING`, `APPROVED`, `REJECTED`, `EXPIRED` |
| approval_token | VARCHAR(64) | Token sekali pakai untuk link WA |
| token_expires_at | TIMESTAMP | Kadaluarsa token |
| requested_by | INTEGER | User yang mengajukan |
| decided_by | INTEGER | User yang memutuskan |
| decided_channel | VARCHAR(10) | `WA` atau `DESKTOP` |
| decided_note | TEXT | Catatan keputusan |
| decided_at | TIMESTAMP | Waktu keputusan |

---

## 3. API Reference

### 3.1 AI Client Helper (`php-func/ai_client.php`)

#### `ai_request($db, $module_code, $prompt, $options = [], $user_id = 0)`

Kirim request ke AI dengan konfigurasi dinamis.

**Parameter:**
- `$db` - Koneksi PDO
- `$module_code` - Module pemanggil (untuk logging)
- `$prompt` - Prompt teks
- `$options` - Opsi: `model`, `temperature`, `max_tokens`, `timeout`
- `$user_id` - ID user

**Return:**
```php
[
    'success' => true|false,
    'response' => 'Hasil AI',
    'provider' => 'gemini|openai|groq|ollama',
    'model' => 'model yang dipakai',
    'error' => 'Pesan error (jika gagal)'
]
```

---

### 3.2 CRUD Endpoints

#### `php-crud/ai_provider_settingsCRD.php`

| Task | Method | Deskripsi |
|------|--------|-----------|
| `read` | GET/POST | Daftar semua provider |
| `read_one` | GET/POST | Detail provider by ID |
| `save` | POST | Simpan/Edit provider |
| `test_connection` | POST | Test koneksi provider |
| `delete` | POST | Hapus provider |
| `toggle_active` | POST | Aktif/nonaktifkan provider |

#### `php-crud/approval_matrixCRD.php`

| Task | Method | Deskripsi |
|------|--------|-----------|
| `read_rules` | GET/POST | Daftar semua aturan |
| `read_one_rule` | GET/POST | Detail aturan by ID |
| `save_rule` | POST | Simpan/Edit aturan |
| `delete_rule` | POST | Hapus aturan |
| `read_queue` | GET/POST | Daftar semua approval |
| `read_pending` | GET/POST | Approval yang pending |
| `approve` | POST | Setujui approval |
| `reject` | POST | Tolak approval |

---

## 4. Frontend Integration

### 4.1 Route Configuration

| File | Route | Menu |
|------|-------|------|
| `views/ai_provider_settings.php` | `/rab-project/dev/views/ai_provider_settings.php` | Konfigurasi AI |
| `views/approval_matrix.php` | `/rab-project/dev/views/approval_matrix.php` | Matriks Approval |

### 4.2 JavaScript API

```javascript
// AI Provider Settings
aiProviderSettings.openModal(providerId)  // Buka modal tambah/edit
aiProviderSettings.testConnection(providerId)  // Test koneksi
aiProviderSettings.toggleActive(providerId, isActive)  // Toggle status
aiProviderSettings.deleteProvider(providerId)  // Hapus provider

// Approval Matrix
approvalMatrix.openModal(ruleId)  // Buka modal aturan
approvalMatrix.deleteRule(ruleId)  // Hapus aturan
approvalMatrix.approveItem(queueId)  // Setujui dari queue
approvalMatrix.rejectItem(queueId)  // Tolak dari queue
```

---

## 5. Konfigurasi

### 5.1 Environment Variables

Pastikan environment berikut sudah diset di server:

```bash
# Database
RAB_DB_HOST=127.0.0.1
RAB_DB_PORT=5432
RAB_DB_USER=postgres
RAB_DB_NAME=proyekGMN_test
RAB_DB_PASSWORD=****

# AI Provider (opsional - untuk fallback)
GOOGLE_API_KEY=****
OPENAI_API_KEY=****
```

### 5.2 Langkah Deploy

1. **Run Migration:**
   ```sql
   \i sql/2026-12-15.ai_foundation.sql
   ```

2. **Restart PHP-FPM/Apache** untuk load ulang file PHP baru

3. **Login sebagai Admin** dan akses:
   - `Konfigurasi AI` -> isi API key untuk provider yang dipakai
   - `Matriks Approval` -> konfigurasi aturan approval

---

## 6. Testing

### 6.1 PHP Syntax Check

```bash
php -l php-func/ai_client.php
php -l php-func/approval_engine.php
php -l php-crud/ai_provider_settingsCRD.php
php -l php-crud/approval_matrixCRD.php
php -l php-crud/wa_approval_callback.php
php -l php-func/project.analysis.php
```

### 6.2 Database Test

```sql
-- Cek tabel baru
SELECT * FROM ai_provider_config;
SELECT * FROM ai_request_log LIMIT 5;
SELECT * FROM approval_matrix_rules;
SELECT * FROM approval_queue LIMIT 5;

-- Cek kolom baru di m_user
SELECT whatsapp_no FROM m_user LIMIT 5;
```

### 6.3 E2E Test Flow

1. Login sebagai admin
2. Akses `Konfigurasi AI`
3. Klik `Tambah Provider`
4. Isi:
   - Provider: Google Gemini
   - Base URL: https://generativelanguage.googleapis.com/v1beta/models
   - API Key: [API key valid]
   - Model: gemini-3.5-flash-lite
5. Cek `Test Koneksi` → Harus OK
6. Simpan → Provider muncul di list dengan status Aktif
7. Akses `Matriks Approval`
8. Klik `Tambah Aturan`
9. Isi:
   - Modul: GRN
   - Nama: GRN sampai Rp 50 Juta
   - Kondisi: AMOUNT
   - Nilai Min: 0
   - Nilai Max: 50000000
   - Level: 1
   - WA Approval: ✓
   - Desktop: ✓
10. Simpan

---

## Catatan Penting

1. **API Key dienkripsi** - Simpan base64 di DB, tampil `****` di UI
2. **Fallback aman** - Jika DB tidak tersedia, gunakan environment variable
3. **Approval workflow** - Setiap level membutuhkan keputusan yang sah
4. **Audit trail** - Semua keputusan dicatat di tabel `approval_queue`

---

## File yang Dibuat/Diedit

| File | Status |
|------|--------|
| `sql/2026-12-15.ai_foundation.sql` | ✅ Dibuat |
| `php-func/ai_client.php` | ✅ Dibuat |
| `php-func/approval_engine.php` | ✅ Dibuat |
| `php-crud/ai_provider_settingsCRD.php` | ✅ Dibuat |
| `php-crud/approval_matrixCRD.php` | ✅ Dibuat |
| `php-crud/wa_approval_callback.php` | ✅ Dibuat |
| `views/ai_provider_settings.php` | ✅ Dibuat |
| `views/approval_matrix.php` | ✅ Dibuat |
| `js/ai_provider_settings.js` | ✅ Dibuat |
| `js/approval_matrix.js` | ✅ Dibuat |
| `php-func/project.analysis.php` | ✅ Di-patch (hardcode dihapus) |

---

**Status:** SIAP UJI (Testing Fase 5)