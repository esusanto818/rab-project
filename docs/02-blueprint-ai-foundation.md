# Blueprint: AI Foundation & Approval Matrix (Tahap 0 SDLC)
**Tanggal:** 2026-12-15
**Author:** Claude Code | Engineering Orchestrator

---

## Fase 1: Discover - Audit AI Hardcode ✅

### Temuan Kritis

| FILE | LINE | HARDCODE TYPE | EVIDENCE | STATUS |
|------|------|---------------|----------|--------|
| `php-func/project.analysis.php` | 36-66 | Gemini API | `getenv('GOOGLE_API_KEY')`, URL `generativelanguage.googleapis.com` | HARDEN |
| `php-func/function.all.php` | 872-926 | OpenAI API (HARDCODE KEY!) | API key: `'sk-proj-Lorem ipsum...'` (placeholder yang jahat), model `gpt-4o-mini` | CRITICAL |
| `php-crud/m.proyekCRD.php` | 106-139 | Gemini API | `getenv('GOOGLE_API_KEY')`, URL `generativelanguage.googleapis.com` | HARDEN |

### Pola yang Ditemukan

1. **Gemini (Google):** `dash_call_gemini()` & `mpCallGemini()` - menggunakan environment variable GOOGLE_API_KEY
2. **OpenAI:** `mpCallChatGPT()` - menggunakan getenv() DAN hardcode fallback key yang berbahaya

### Rekomendasi Refactoring

- Semua panggilan AI harus dialihkan ke helper terpusat `php-func/ai_client.php`
- Konfigurasi dinamis dari tabel `ai_provider_config` PostgreSQL
- Fallback aman jika konfigurasi belum ada

---

## Fase 2: Design - Blueprint Teknis

### 2.1 Skema Database Migration (`sql/2026-12-15.ai_foundation.sql`)

#### Tabel `ai_provider_config`

```sql
CREATE TABLE IF NOT EXISTS ai_provider_config (
    id              SERIAL PRIMARY KEY,
    provider_code   VARCHAR(50) NOT NULL UNIQUE,  -- 'groq', 'openrouter', 'gemini', 'ollama'
    provider_name   VARCHAR(100) NOT NULL,         -- 'Google Gemini', 'OpenAI GPT', 'Groq Llama'
    base_url        TEXT NOT NULL,                  -- Endpoint API
    api_key_encrypted TEXT,                         -- Dioencrypt di DB, tampil **** di UI
    default_model   VARCHAR(100) NOT NULL,          -- Model teks default
    vision_model    VARCHAR(100),                   -- Model multimodal (OCR)
    temperature     DECIMAL(4,3) DEFAULT 0.3,
    max_tokens      INTEGER DEFAULT 4096,
    timeout_sec     INTEGER DEFAULT 45,
    is_active       BOOLEAN DEFAULT FALSE,
    updated_by      INTEGER,                        -- FK ke m_user.id
    updated_at      TIMESTAMP DEFAULT NOW()
);

-- Seed provider default (semua NON-AKTIF dulu, user harus konfigurasi)
INSERT INTO ai_provider_config 
    (provider_code, provider_name, base_url, default_model, vision_model, is_active)
VALUES 
    ('gemini', 'Google Gemini', 'https://generativelanguage.googleapis.com/v1beta/models', 
     'gemini-3.5-flash-lite', 'gemini-1.5-pro', FALSE),
    ('openai', 'OpenAI', 'https://api.openai.com/v1', 'gpt-4o-mini', 'gpt-4o', FALSE),
    ('groq', 'Groq', 'https://api.groq.com/openai/v1', 'llama-3.1-70b-versatile', 'llama-3.2-90b-vision-preview', FALSE)
ON CONFLICT (provider_code) DO NOTHING;
```

#### Tabel `ai_request_log`

```sql
CREATE TABLE IF NOT EXISTS ai_request_log (
    id              SERIAL PRIMARY KEY,
    module_code     VARCHAR(50),           -- 'PROJECT_ANALYSIS', 'M_PROYEK'
    provider_code   VARCHAR(50) NOT NULL,
    model_used      VARCHAR(100) NOT NULL,
    status          VARCHAR(20) NOT NULL, -- 'SUCCESS', 'ERROR', 'TIMEOUT'
    latency_ms      INTEGER,
    error_message   TEXT,
    created_by      INTEGER,
    created_at      TIMESTAMP DEFAULT NOW(),
    request_payload JSONB,
    response_data   JSONB
);
```

#### Tabel `approval_matrix_rules`

```sql
CREATE TABLE IF NOT EXISTS approval_matrix_rules (
    id                  SERIAL PRIMARY KEY,
    module_code         VARCHAR(50) NOT NULL,    -- 'GRN', 'PO', 'CASH_ADVANCE', 'STOCK_ISSUE'
    rule_name           VARCHAR(100) NOT NULL,
    condition_type      VARCHAR(20) NOT NULL,   -- 'AMOUNT', 'OVER_DELIVERY_PCT', 'ALL'
    min_value           DECIMAL(15,2) DEFAULT 0,
    max_value           DECIMAL(15,2),
    approver_level      INTEGER NOT NULL,       -- 1, 2, 3...
    approver_role_id    INTEGER,                -- opsional
    approver_user_id    INTEGER,                -- opsional
    allow_wa_approval   BOOLEAN DEFAULT FALSE,
    allow_desktop_approval BOOLEAN DEFAULT TRUE,
    is_active           BOOLEAN DEFAULT TRUE,
    created_by          INTEGER,
    created_at          TIMESTAMP DEFAULT NOW(),
    updated_by          INTEGER,
    updated_at          TIMESTAMP DEFAULT NOW()
);
```

#### Tabel `approval_queue`

```sql
CREATE TABLE IF NOT EXISTS approval_queue (
    id                  SERIAL PRIMARY KEY,
    module_code         VARCHAR(50) NOT NULL,
    ref_table           VARCHAR(50) NOT NULL,
    ref_id              INTEGER NOT NULL,
    payload_json        JSONB NOT NULL,
    current_level       INTEGER DEFAULT 1,
    required_max_level  INTEGER NOT NULL,
    status              VARCHAR(20) DEFAULT 'PENDING',  -- PENDING, APPROVED, REJECTED, EXPIRED
    approval_token      VARCHAR(64),                     -- sekali pakai
    token_expires_at    TIMESTAMP,
    requested_by        INTEGER NOT NULL,
    decided_by          INTEGER,
    decided_channel     VARCHAR(10),                    -- 'WA', 'DESKTOP'
    decided_note        TEXT,
    decided_at          TIMESTAMP,
    created_at          TIMESTAMP DEFAULT NOW()
);

-- Index untuk performa
CREATE INDEX idx_approval_queue_status ON approval_queue(status);
CREATE INDEX idx_approval_queue_ref ON approval_queue(module_code, ref_table, ref_id);
```

#### Tabel `m_user` - Tambah kolom `whatsapp_no`

```sql
ALTER TABLE m_user ADD COLUMN IF NOT EXISTS whatsapp_no VARCHAR(20);
CREATE INDEX IF NOT EXISTS idx_m_user_whatsapp ON m_user(whatsapp_no);
```

### 2.2 Helper `php-func/ai_client.php`

**Contract:**
```php
/**
 * AI Client - Helper terpusat untuk semua request AI
 */
function ai_get_active_provider($db): ?array;  // Ambil provider aktif
function ai_request($db, string $module_code, string $prompt, array $options = []): array;  // Request teks
function ai_multimodal($db, string $module_code, $image_data, string $prompt): array;  // Gambar/PDF
function ai_log_request($db, array $params): int;  // Log request
```

### 2.3 UI Desktop - `views/ai_provider_settings.php`

**Layout:**
- Grid provider dengan kolom: Provider, Base URL, Model Default, Model Vision, Temperature, Max Tokens, Status, Last Updated
- Form modal untuk CRUD provider
- Kolom API Key: tampil `****` dengan tombol "Show/Hide"
- Tombol "Test Koneksi" untuk setiap provider
- Checkbox "Aktif" untuk mengaktifkan/menonaktifkan provider

---

### 2.4 Menu Registration SQL

```sql
-- Menu Konfigurasi AI
INSERT INTO m_form_name (php_url, form_name, category, created_at) 
VALUES ('ai_provider_settings.php', 'Konfigurasi AI Provider', 'Konfigurasi', NOW())
ON CONFLICT (php_url) DO NOTHING;

-- Menu Matriks Approval
INSERT INTO m_form_name (php_url, form_name, category, created_at) 
VALUES ('approval_matrix.php', 'Matriks Approval', 'Konfigurasi', NOW())
ON CONFLICT (php_url) DO NOTHING;

-- User Access - buat role admin dengan akses penuh
INSERT INTO m_user_access_menu (user_id, form_id, access_level, granted_by, granted_at)
SELECT 1, id, 3, 1, NOW() FROM m_form_name 
WHERE php_url IN ('ai_provider_settings.php', 'approval_matrix.php')
ON CONFLICT DO NOTHING;
```

---

## Fase 3: Build - Implementasi

### Urutan File yang Akan Dibuat

1. **sql/2026-12-15.ai_foundation.sql** - Migrasi database
2. **php-func/ai_client.php** - Helper AI terpusat
3. **php-func/approval_engine.php** - Evaluator & eksekutor approval
4. **php-crud/ai_provider_settingsCRD.php** - CRUD API provider
5. **php-crud/approval_matrixCRD.php** - CRUD API approval matrix
6. **php-crud/wa_approval_callback.php** - Callback WA approval
7. **views/ai_provider_settings.php** - UI Desktop provider
8. **views/approval_matrix.php** - UI Desktop approval matrix
9. **js/ai_provider_settings.js** - JS untuk provider UI
10. **js/approval_matrix.js** - JS untuk approval matrix UI

### CSS Requirements

- Semua style harus di `css/app-theme.css` (tanpa embedded CSS)
- Patuhi Frozen Dashboard Palette untuk warna utama
- Gunakan variabel CSS untuk tema

---

## Fase 4: Audit & Patch

### File yang Perlu Patch (setelah helper dibuat)

1. `php-func/project.analysis.php` - Ganti `dash_call_gemini()` dengan `ai_request()`
2. `php-func/function.all.php` - Hapus `mpCallChatGPT()` (ganti dengan `ai_request()`)
3. `php-crud/m.proyekCRD.php` - Ganti `mpCallGemini()` dengan `ai_request()`

---

## Fase 5: Testing & Docs

### Test Plan

1. **PHP Syntax:** `php -l` semua file baru & yang diedit
2. **Database Migration:** Jalankan migration di `proyekGMN_test` (ROLLBACK jika error)
3. **AI Provider Test:** Simpan API key, tekan "Test Koneksi"
4. **Approval Simulation:** Buat GRN > Rp 10J, simulasi 2-level approval (WA & Desktop)
5. **Playwright E2E:** Tes UI, form submission, callback WA

### Dokumentasi yang Harus Dibuat

1. `docs/03-dokumentasi-ai-foundation.md` - Dokumentasi lengkap
2. `docs/SESSION_LOG.md` - Log sesi pembangunan

---

## Timeline Estimasi

| Fase | Estimasi Waktu | File utama |
|------|----------------|------------|
| 1-Discover | 10 menit | Audit existing |
| 2-Design | 15 menit | Blueprint |
| 3-Build | 60 menit | 10 file utama |
| 4-Audit-Patch | 20 menit | 3 file existing |
| 5-Test-Docs | 25 menit | Testing + Docs |
| **TOTAL** | **~2 jam** | |

---

**Status:** Ready untuk Fase 3 - Build