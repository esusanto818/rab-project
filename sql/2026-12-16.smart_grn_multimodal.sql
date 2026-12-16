-- ============================================================================
-- Smart GRN Multimodal - Migration 2026-12-16
-- Idempotent migration for AI-powered GRN extraction and matching
-- Version: 1.0.0
-- Database: proyekGMN_test
-- ============================================================================

-- Check if tables already exist (idempotent check)
DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_tables WHERE tablename = 'grn_ai_extractions') THEN
        -- CREATE TABLE: grn_ai_extractions
        -- Stores AI-extraction results from GRN documents (delivery notes, photos)
        CREATE TABLE grn_ai_extractions (
            id                      SERIAL PRIMARY KEY,
            grn_no                  VARCHAR(50) NOT NULL,           -- GRN number for reference
            po_id                   INTEGER REFERENCES purchase_orders(id) ON DELETE SET NULL,
            po_no                   VARCHAR(50),                     -- PO number for display
            supplier_id             INTEGER REFERENCES m_suppliers(id),
            supplier_name           VARCHAR(150),
            delivery_note_no        VARCHAR(100),                    -- Supplier's delivery note / surat jalan
            delivery_date           DATE,
            file_path               TEXT,                            -- Stored path in uploads/smart_grn/
            file_type               VARCHAR(20),                     -- jpg, png, webp, pdf
            ai_provider             VARCHAR(50),                     -- gemini, openai, groq
            ai_model                VARCHAR(100),                  -- Model used for extraction
            raw_ai_json             JSONB,                           -- Raw AI response for audit
            extracted_json          JSONB,                           -- Normalized extraction result
            match_status            VARCHAR(20) NOT NULL DEFAULT 'PENDING'
                                    CHECK (match_status IN ('MATCHED', 'PARTIAL_MISMATCH', 'UNMATCHED', 'PENDING')),
            total_amount            NUMERIC(18,2),                   -- Total from AI-extracted items
            discrepancy_notes       TEXT,                            -- Notes on any discrepancies
            approval_status         VARCHAR(20) NOT NULL DEFAULT 'PENDING'
                                    CHECK (approval_status IN ('AUTO_APPROVED', 'PENDING_APPROVAL', 'APPROVED', 'REJECTED')),
            approval_queue_id       INTEGER REFERENCES approval_queue(id) ON DELETE SET NULL,
            created_by              INTEGER REFERENCES m_user_system(id),
            created_at              TIMESTAMP DEFAULT NOW(),
            updated_at              TIMESTAMP DEFAULT NOW(),
            CONSTRAINT uq_grn_ai_ext_grn_no UNIQUE (grn_no)
        );
    END IF;
END $$;

DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_tables WHERE tablename = 'grn_ai_extraction_items') THEN
        -- CREATE TABLE: grn_ai_extraction_items
        -- Individual items extracted from AI processing
        CREATE TABLE grn_ai_extraction_items (
            id                      SERIAL PRIMARY KEY,
            extraction_id           INTEGER NOT NULL REFERENCES grn_ai_extractions(id) ON DELETE CASCADE,
            po_item_id              INTEGER REFERENCES po_items(id) ON DELETE SET NULL,
            item_code               VARCHAR(50),
            item_name_extracted     VARCHAR(200),                    -- Name found in document
            item_name_matched       VARCHAR(200),                    -- Best matched item name
            qty_po                  NUMERIC(14,4),                   -- Quantity in PO
            qty_extracted           NUMERIC(14,4),                   -- Quantity extracted from document
            qty_received            NUMERIC(14,4),                   -- Final received quantity (user corrected)
            uom                     VARCHAR(20),
            unit_price              NUMERIC(15,4),
            line_total              NUMERIC(18,2),
            match_flag              VARCHAR(20) NOT NULL DEFAULT 'MATCH'
                                    CHECK (match_flag IN ('MATCH', 'QTY_DIFF', 'ITEM_UNKNOWN', 'EXTRA_ITEM')),
            confidence_score        NUMERIC(5,4),                    -- AI confidence 0.0000 - 1.0000
            created_at              TIMESTAMP DEFAULT NOW()
        );
    END IF;
END $$;

-- Indexes for performance (CREATE INDEX CONCURRENTLY not used to avoid locking)
CREATE INDEX IF NOT EXISTS idx_grn_ai_ext_grn_no ON grn_ai_extractions(grn_no);
CREATE INDEX IF NOT EXISTS idx_grn_ai_ext_po_id ON grn_ai_extractions(po_id);
CREATE INDEX IF NOT EXISTS idx_grn_ai_ext_supplier ON grn_ai_extractions(supplier_id);
CREATE INDEX IF NOT EXISTS idx_grn_ai_ext_match_status ON grn_ai_extractions(match_status);
CREATE INDEX IF NOT EXISTS idx_grn_ai_ext_approval_status ON grn_ai_extractions(approval_status);
CREATE INDEX IF NOT EXISTS idx_grn_ai_ext_items_extraction_id ON grn_ai_extraction_items(extraction_id);
CREATE INDEX IF NOT EXISTS idx_grn_ai_ext_items_po_item ON grn_ai_extraction_items(po_item_id);
CREATE INDEX IF NOT EXISTS idx_grn_ai_ext_items_match_flag ON grn_ai_extraction_items(match_flag);

-- Add approval rule for GRN AI matching if not exists
-- This rule handles threshold-based auto-approval for AI-extraction GRNs
INSERT INTO approval_matrix_rules
    (module_code, rule_name, condition_type, min_value, max_value, approver_level, approver_role_id, approver_user_id, allow_wa_approval, allow_desktop_approval, is_active)
SELECT
    'GRN_AI', 'Smart GRN Auto Approval - Low Value', 'AMOUNT_THRESHOLD', 0, 50000000, 1, NULL, NULL, false, true, true
WHERE NOT EXISTS (SELECT 1 FROM approval_matrix_rules WHERE module_code = 'GRN_AI' AND rule_name = 'Smart GRN Auto Approval - Low Value');

INSERT INTO approval_matrix_rules
    (module_code, rule_name, condition_type, min_value, max_value, approver_level, approver_role_id, approver_user_id, allow_wa_approval, allow_desktop_approval, is_active)
SELECT
    'GRN_AI', 'Smart GRN Approval - Medium Value', 'AMOUNT_THRESHOLD', 50000001, 500000000, 2, NULL, NULL, false, true, true
WHERE NOT EXISTS (SELECT 1 FROM approval_matrix_rules WHERE module_code = 'GRN_AI' AND rule_name = 'Smart GRN Approval - Medium Value');

INSERT INTO approval_matrix_rules
    (module_code, rule_name, condition_type, min_value, max_value, approver_level, approver_role_id, approver_user_id, allow_wa_approval, allow_desktop_approval, is_active)
SELECT
    'GRN_AI', 'Smart GRN Approval - High Value', 'AMOUNT_THRESHOLD', 500000001, 999999999999.99, 3, NULL, NULL, false, true, true
WHERE NOT EXISTS (SELECT 1 FROM approval_matrix_rules WHERE module_code = 'GRN_AI' AND rule_name = 'Smart GRN Approval - High Value');

-- Register menu: Smart GRN Multimodal under WAREHOUSE group (seq 4030)
UPDATE m_form_name
SET group_id = (SELECT id FROM m_form_group WHERE name = 'WAREHOUSE' AND seq = '4030')
WHERE title = 'Smart GRN Multimodal' AND group_id IS NULL;

-- Register menu: Smart GRN Multimodal under WAREHOUSE group (seq 4030)
-- Note: php_url should be just the filename, NOT 'views/' prefix (router.php adds views/ automatically)
UPDATE m_form_name
SET group_id = (SELECT id FROM m_form_group WHERE name = 'WAREHOUSE' AND seq = '4030')
WHERE title = 'Smart GRN Multimodal' AND group_id IS NULL;

INSERT INTO m_form_name
    (group_id, seq, title, php_url, js_url, remark, department_id, main_table, tna, active)
SELECT
    g.id, '4041', 'Smart GRN Multimodal', 'smart_grn.php', 'js/smart_grn.js',
    'AI-powered GRN extraction and matching with auto-approval', NULL, 'grn_ai_extractions', false, true
FROM m_form_group g
WHERE g.name = 'WAREHOUSE' AND g.seq = '4030'
AND NOT EXISTS (SELECT 1 FROM m_form_name WHERE title = 'Smart GRN Multimodal');

-- If the existing menu has wrong php_url, fix it now
UPDATE m_form_name SET php_url = 'smart_grn.php' WHERE title = 'Smart GRN Multimodal' AND php_url != 'smart_grn.php';

-- If the existing menu has NULL group_id, fix it now
UPDATE m_form_name SET group_id = 41 WHERE title = 'Smart GRN Multimodal' AND group_id IS NULL;

-- Grant access to admin user for Smart GRN module (access_level = 3 = read/write/delete)
-- Use a subquery to get form_id since it's just inserted
WITH smart_grn_form AS (
    SELECT id FROM m_form_name WHERE title = 'Smart GRN Multimodal'
)
INSERT INTO m_user_access_menu (user_id, form_id, access_level)
SELECT
    u.id, sgf.id, 3
FROM m_user_system u
CROSS JOIN smart_grn_form sgf
WHERE u.login_name = 'admin'
AND NOT EXISTS (
    SELECT 1 FROM m_user_access_menu mam
    WHERE mam.user_id = u.id AND mam.form_id = sgf.id
);

-- Note: If no 'admin' user exists, manually add access for existing users
-- Example: INSERT INTO m_user_access_menu (user_id, form_id, access_level) VALUES (15, (SELECT id FROM m_form_name WHERE title = 'Smart GRN Multimodal'), 3);

-- ============================================================================
-- Migration complete
-- ============================================================================
-- To verify:
-- 1. SELECT * FROM grn_ai_extractions;
-- 2. SELECT * FROM grn_ai_extraction_items;
-- 3. SELECT * FROM m_form_name WHERE title = 'Smart GRN Multimodal';
-- 4. SELECT * FROM m_user_access_menu WHERE form_id = (SELECT id FROM m_form_name WHERE title = 'Smart GRN Multimodal');
-- ============================================================================