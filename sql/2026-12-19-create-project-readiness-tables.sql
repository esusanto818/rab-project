-- SQL Migration: 2026-12-19-create-project-readiness-tables.sql
-- Kesiapan Proyek (Project Readiness)

-- Header checklist kesiapan per proyek
CREATE TABLE IF NOT EXISTS project_readiness_checks (
    id SERIAL PRIMARY KEY,
    project_id INTEGER NOT NULL REFERENCES projects(id),
    check_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status VARCHAR(20) DEFAULT 'DRAFT', -- DRAFT, READY, NOT_READY, APPROVED
    readiness_score DECIMAL(5,2) DEFAULT 0.00,
    notes TEXT,
    checked_by INTEGER REFERENCES m_user_system(id),
    approved_by INTEGER REFERENCES m_user_system(id),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Item detail checklist kesiapan
CREATE TABLE IF NOT EXISTS project_readiness_items (
    id SERIAL PRIMARY KEY,
    readiness_check_id INTEGER NOT NULL REFERENCES project_readiness_checks(id) ON DELETE CASCADE,
    category VARCHAR(50) NOT NULL, -- RAB, Material, SPK, Subkon, Perizinan, Peralatan
    item_name VARCHAR(100) NOT NULL,
    is_mandatory BOOLEAN DEFAULT TRUE,
    status VARCHAR(10) DEFAULT 'NA', -- PASS, WARN, FAIL, NA
    notes TEXT,
    auto_metric_value DECIMAL(10,2) DEFAULT 0.00
);

-- Indeks untuk performa
CREATE INDEX idx_readiness_check_project ON project_readiness_checks(project_id);
CREATE INDEX idx_readiness_items_check_id ON project_readiness_items(readiness_check_id);

-- Registrasi Menu
INSERT INTO m_form_name (group_id, seq, title, php_url, js_url, remark, active)
VALUES (41, '010', 'Kesiapan Proyek', 'project_readiness.php', '../js/project_readiness.js', 'Modul Evaluasi Kesiapan Proyek', true)
ON CONFLICT DO NOTHING;

-- Grant access to admin roles (role_id 1, 2 typically admin/management)
INSERT INTO m_role_access_menu (role_id, form_id, access_level)
SELECT r.id, f.id, 3
FROM m_user_role r, m_form_name f
WHERE r.id IN (1, 2) AND f.php_url = 'project_readiness.php'
ON CONFLICT DO NOTHING;

-- Grant access to current user for testing
INSERT INTO m_user_access_menu (user_id, form_id, access_level)
SELECT 15, id, 3 FROM m_form_name WHERE php_url = 'project_readiness.php'
ON CONFLICT DO NOTHING;
