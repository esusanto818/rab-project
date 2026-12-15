-- ============================================================================
-- AI Foundation Migration
-- Tahap 0: Fondasi AI Dinamis, Konsolidasi AI Existing, & Matriks Approval
-- Tanggal: 2026-12-15
-- Database: proyekGMN_test
-- ============================================================================

-- 1. Tabel ai_provider_config
-- Konfigurasi dinamis untuk semua provider AI
-- ============================================================================
CREATE TABLE IF NOT EXISTS ai_provider_config (
    id                  SERIAL PRIMARY KEY,
    provider_code       VARCHAR(50) NOT NULL UNIQUE,  -- 'gemini', 'openai', 'groq', 'ollama'
    provider_name       VARCHAR(100) NOT NULL,         -- 'Google Gemini', 'OpenAI GPT', 'Groq Llama'
    base_url            TEXT NOT NULL,                  -- Endpoint API dasar
    api_key_encrypted   TEXT,                           -- Disimpan ter-encrypt, tampil **** di UI
    default_model       VARCHAR(100) NOT NULL,          -- Model teks default
    vision_model        VARCHAR(100),                   -- Model multimodal (OCR/gambar)
    temperature         DECIMAL(4,3) DEFAULT 0.3,
    max_tokens          INTEGER DEFAULT 4096,
    timeout_sec         INTEGER DEFAULT 45,
    is_active           BOOLEAN DEFAULT FALSE,          -- Provider harus aktif untuk digunakan
    updated_by          INTEGER,                        -- FK ke m_user.id
    updated_at          TIMESTAMP DEFAULT NOW(),
    CONSTRAINT chk_provider_code CHECK (provider_code IN ('gemini', 'openai', 'groq', 'ollama', 'openrouter'))
);

-- 2. Tabel ai_request_log
-- Catatan semua request AI untuk audit & debugging
-- ============================================================================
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

-- Index untuk performa
CREATE INDEX IF NOT EXISTS idx_ai_request_log_module ON ai_request_log(module_code);
CREATE INDEX IF NOT EXISTS idx_ai_request_log_created_at ON ai_request_log(created_at);

-- 3. Tabel approval_matrix_rules
-- Aturan approval berjenjang (WA & Desktop)
-- ============================================================================
CREATE TABLE IF NOT EXISTS approval_matrix_rules (
    id                      SERIAL PRIMARY KEY,
    module_code             VARCHAR(50) NOT NULL,    -- 'GRN', 'PO', 'CASH_ADVANCE', 'STOCK_ISSUE'
    rule_name               VARCHAR(100) NOT NULL,
    condition_type          VARCHAR(20) NOT NULL,   -- 'AMOUNT', 'OVER_DELIVERY_PCT', 'ALL'
    min_value               DECIMAL(15,2) DEFAULT 0,
    max_value               DECIMAL(15,2),
    approver_level          INTEGER NOT NULL,       -- 1, 2, 3...
    approver_role_id        INTEGER,                -- opsional
    approver_user_id        INTEGER,                -- opsional
    allow_wa_approval       BOOLEAN DEFAULT FALSE,
    allow_desktop_approval  BOOLEAN DEFAULT TRUE,
    is_active               BOOLEAN DEFAULT TRUE,
    created_at              TIMESTAMP DEFAULT NOW(),
    updated_at              TIMESTAMP DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_approval_rules_module ON approval_matrix_rules(module_code);
CREATE INDEX IF NOT EXISTS idx_approval_rules_active ON approval_matrix_rules(is_active);

-- 4. Tabel approval_queue
-- Antrian approval untuk workflow berjenjang
-- ============================================================================
CREATE TABLE IF NOT EXISTS approval_queue (
    id                  SERIAL PRIMARY KEY,
    module_code         VARCHAR(50) NOT NULL,
    ref_table           VARCHAR(50) NOT NULL,
    ref_id              INTEGER NOT NULL,
    payload_json        JSONB NOT NULL,
    current_level       INTEGER DEFAULT 1,
    required_max_level  INTEGER NOT NULL,
    status              VARCHAR(20) DEFAULT 'PENDING',  -- PENDING, APPROVED, REJECTED, EXPIRED
    approval_token      VARCHAR(64),                     -- sekali pakai untuk link WA
    token_expires_at    TIMESTAMP,
    requested_by        INTEGER NOT NULL,
    decided_by          INTEGER,
    decided_channel     VARCHAR(10),                    -- 'WA', 'DESKTOP'
    decided_note        TEXT,
    decided_at          TIMESTAMP,
    created_at          TIMESTAMP DEFAULT NOW()
);

-- Index untuk performa
CREATE INDEX IF NOT EXISTS idx_approval_queue_status ON approval_queue(status);
CREATE INDEX IF NOT EXISTS idx_approval_queue_ref ON approval_queue(module_code, ref_table, ref_id);
CREATE INDEX IF NOT EXISTS idx_approval_queue_level ON approval_queue(current_level);

-- 5. Tambah kolom whatsapp_no pada m_user (jika belum ada)
-- ============================================================================
ALTER TABLE m_user ADD COLUMN IF NOT EXISTS whatsapp_no VARCHAR(20);
CREATE INDEX IF NOT EXISTS idx_m_user_whatsapp ON m_user(whatsapp_no);

-- 6. Menu registration untuk Konfigurasi AI dan Matriks Approval
-- ============================================================================
-- Daftar menu yang perlu didaftarkan ke m_form_name
-- NOTE: Jalankan ini setelah tabel m_form_name ada

DO $$
BEGIN
    -- Konfigurasi AI Provider
    IF NOT EXISTS (SELECT 1 FROM m_form_name WHERE php_url = 'ai_provider_settings.php') THEN
        INSERT INTO m_form_name (php_url, title, "group_id", "seq", remark)
        SELECT 'ai_provider_settings.php', 'Konfigurasi AI Provider', 999, '00', 'AI System Configuration'
        WHERE NOT EXISTS (SELECT 1 FROM m_form_name WHERE php_url = 'ai_provider_settings.php')
        LIMIT 1;
    END IF;

    -- Matriks Approval
    IF NOT EXISTS (SELECT 1 FROM m_form_name WHERE php_url = 'approval_matrix.php') THEN
        INSERT INTO m_form_name (php_url, title, "group_id", "seq", remark)
        SELECT 'approval_matrix.php', 'Matriks Approval', 999, '00', 'Approval Workflow Configuration'
        WHERE NOT EXISTS (SELECT 1 FROM m_form_name WHERE php_url = 'approval_matrix.php')
        LIMIT 1;
    END IF;
END $$;

-- 7. User access untuk menu baru
-- ============================================================================
-- Grant akses ke user dengan ID 1 (admin default)
-- m_user_access_menu structure: user_id, form_id, access_level

INSERT INTO m_user_access_menu (user_id, form_id, access_level)
SELECT
    1 as user_id,
    (SELECT id FROM m_form_name WHERE php_url = 'ai_provider_settings.php') as form_id,
    3 as access_level
WHERE EXISTS (SELECT 1 FROM m_form_name WHERE php_url = 'ai_provider_settings.php')
ON CONFLICT DO NOTHING;

INSERT INTO m_user_access_menu (user_id, form_id, access_level)
SELECT
    1 as user_id,
    (SELECT id FROM m_form_name WHERE php_url = 'approval_matrix.php') as form_id,
    3 as access_level
WHERE EXISTS (SELECT 1 FROM m_form_name WHERE php_url = 'approval_matrix.php')
ON CONFLICT DO NOTHING;

-- 8. Seed provider default (tidak aktif - user harus konfigurasi)
-- ============================================================================
INSERT INTO ai_provider_config
    (provider_code, provider_name, base_url, default_model, vision_model, is_active)
VALUES
    ('gemini', 'Google Gemini', 'https://generativelanguage.googleapis.com/v1beta/models',
     'gemini-3.5-flash-lite', 'gemini-1.5-pro', FALSE),
    ('openai', 'OpenAI', 'https://api.openai.com/v1',
     'gpt-4o-mini', 'gpt-4o', FALSE),
    ('groq', 'Groq', 'https://api.groq.com/openai/v1',
     'llama-3.1-70b-versatile', 'llama-3.2-90b-vision-preview', FALSE)
ON CONFLICT (provider_code) DO NOTHING;

-- 9. Default approval rules untuk modul utama
-- ============================================================================
-- GRN approval: Level 1 <= Rp 50J, Level 2 > Rp 50J
INSERT INTO approval_matrix_rules
    (module_code, rule_name, condition_type, min_value, max_value, approver_level, allow_wa_approval, allow_desktop_approval, is_active)
VALUES
    ('GRN', 'GRN Up to 50J', 'AMOUNT', 0, 50000000, 1, TRUE, TRUE, TRUE),
    ('GRN', 'GRN Above 50J', 'AMOUNT', 50000000, NULL, 2, TRUE, TRUE, TRUE)
ON CONFLICT DO NOTHING;

-- PO approval: Level 1 <= Rp 100J, Level 2 > Rp 100J
INSERT INTO approval_matrix_rules
    (module_code, rule_name, condition_type, min_value, max_value, approver_level, allow_wa_approval, allow_desktop_approval, is_active)
VALUES
    ('PO', 'PO Up to 100J', 'AMOUNT', 0, 100000000, 1, TRUE, TRUE, TRUE),
    ('PO', 'PO Above 100J', 'AMOUNT', 100000000, NULL, 2, TRUE, TRUE, TRUE)
ON CONFLICT DO NOTHING;

-- ============================================================================
-- END OF MIGRATION
-- ============================================================================