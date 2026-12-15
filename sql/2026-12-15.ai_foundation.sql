-- ============================================================================
-- AI Foundation Migration
-- Tahap 0: Fondasi AI Dinamis, Konsolidasi AI Existing, & Matriks Approval
-- Tanggal: 2026-12-15
-- Database: proyekGMN_test
-- Schema: m_user_system (bukan m_user)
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
    vision_model        VARCHAR(100),                   -- Model untuk OCR/multimodal
    temperature         DECIMAL(4,3) DEFAULT 0.3,
    max_tokens          INTEGER DEFAULT 4096,
    timeout_sec         INTEGER DEFAULT 45,
    is_active           BOOLEAN DEFAULT FALSE,          -- Provider harus aktif untuk digunakan
    updated_by          INTEGER,                        -- FK ke m_user_system.id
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
    created_by              INTEGER,
    created_at              TIMESTAMP DEFAULT NOW(),
    updated_by              INTEGER,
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
    created_by          INTEGER,
    created_at          TIMESTAMP DEFAULT NOW()
);

-- Index untuk performa
CREATE INDEX IF NOT EXISTS idx_approval_queue_status ON approval_queue(status);
CREATE INDEX IF NOT EXISTS idx_approval_queue_ref ON approval_queue(module_code, ref_table, ref_id);
CREATE INDEX IF NOT EXISTS idx_approval_queue_level ON approval_queue(current_level);

-- 5. Tambah kolom whatsapp_no pada m_user_system (bukan m_user)
-- ============================================================================
ALTER TABLE m_user_system ADD COLUMN IF NOT EXISTS whatsapp_no VARCHAR(30);
CREATE INDEX IF NOT EXISTS idx_m_user_system_whatsapp ON m_user_system(whatsapp_no);

-- 6. Menu registration untuk Konfigurasi AI dan Matriks Approval
-- ============================================================================
-- Buat grup menu 'AI & Otomasi' jika belum ada
INSERT INTO m_form_group (seq, name, remark, active)
VALUES (999, 'AI & Otomasi', 'AI System Configuration & Approval Matrix', TRUE)
ON CONFLICT DO NOTHING;

-- Dapatkan group_id untuk menu baru
WITH new_group AS (
    SELECT id FROM m_form_group WHERE seq = 999 AND name = 'AI & Otomasi'
)
-- Konfigurasi AI Provider
INSERT INTO m_form_name (group_id, seq, title, php_url, remark, active)
SELECT id, 1, 'Konfigurasi AI Provider', 'ai_provider_settings.php', 'AI Provider Configuration', TRUE
FROM new_group
WHERE NOT EXISTS (SELECT 1 FROM m_form_name WHERE php_url = 'ai_provider_settings.php');

-- Matriks Approval
INSERT INTO m_form_name (group_id, seq, title, php_url, remark, active)
SELECT id, 2, 'Matriks Approval', 'approval_matrix.php', 'Approval Workflow Configuration', TRUE
FROM new_group
WHERE NOT EXISTS (SELECT 1 FROM m_form_name WHERE php_url = 'approval_matrix.php');

-- 7. User access untuk menu baru
-- Grant akses ke user admin aktif di m_user_system (user_id = 1)
-- Dan juga ke role admin di m_role_access_menu
-- ============================================================================
-- Akses untuk user_id 1 (admin default) - idempotent
INSERT INTO m_user_access_menu (user_id, form_id, access_level)
SELECT
    1 as user_id,
    (SELECT id FROM m_form_name WHERE php_url = 'ai_provider_settings.php') as form_id,
    3 as access_level
WHERE EXISTS (SELECT 1 FROM m_user_system WHERE id = 1 AND active IS TRUE)
ON CONFLICT DO NOTHING;

INSERT INTO m_user_access_menu (user_id, form_id, access_level)
SELECT
    1 as user_id,
    (SELECT id FROM m_form_name WHERE php_url = 'approval_matrix.php') as form_id,
    3 as access_level
WHERE EXISTS (SELECT 1 FROM m_user_system WHERE id = 1 AND active IS TRUE)
ON CONFLICT DO NOTHING;

-- Akses untuk role admin (role_id = 1) - idempotent
INSERT INTO m_role_access_menu (role_id, form_id, access_level)
SELECT
    1 as role_id,
    (SELECT id FROM m_form_name WHERE php_url = 'ai_provider_settings.php') as form_id,
    3 as access_level
WHERE EXISTS (SELECT 1 FROM m_role WHERE id = 1)
ON CONFLICT DO NOTHING;

INSERT INTO m_role_access_menu (role_id, form_id, access_level)
SELECT
    1 as role_id,
    (SELECT id FROM m_form_name WHERE php_url = 'approval_matrix.php') as form_id,
    3 as access_level
WHERE EXISTS (SELECT 1 FROM m_role WHERE id = 1)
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

-- 9. Default approval rules untuk modul utama (idempotent, no duplicates)
-- Hanya seed rules pertama untuk masing-masing module
-- ============================================================================
INSERT INTO approval_matrix_rules
    (module_code, rule_name, condition_type, min_value, max_value, approver_level, allow_wa_approval, allow_desktop_approval, is_active)
VALUES
    ('GRN', 'GRN Up to 50J', 'AMOUNT', 0, 50000000, 1, TRUE, TRUE, TRUE),
    ('GRN', 'GRN Above 50J', 'AMOUNT', 50000000, NULL, 2, TRUE, TRUE, TRUE),
    ('PO', 'PO Up to 100J', 'AMOUNT', 0, 100000000, 1, TRUE, TRUE, TRUE),
    ('PO', 'PO Above 100J', 'AMOUNT', 100000000, NULL, 2, TRUE, TRUE, TRUE)
ON CONFLICT DO NOTHING;

-- ============================================================================
-- END OF MIGRATION
-- ============================================================================