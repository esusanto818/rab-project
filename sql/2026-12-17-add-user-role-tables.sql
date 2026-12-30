-- ============================================================================
-- Migration: 2026-12-17 - Add User Role Tables for RBAC
-- Required for User System module (router?id=8, m.user.systemCRD.php)
-- Database: proyekGMN_test
-- ============================================================================

-- Create m_role table
CREATE TABLE IF NOT EXISTS m_role (
    id SERIAL PRIMARY KEY,
    role_code VARCHAR(50) NOT NULL UNIQUE,
    role_name VARCHAR(100) NOT NULL,
    description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

-- Create m_role_access_menu table
CREATE TABLE IF NOT EXISTS m_role_access_menu (
    id SERIAL PRIMARY KEY,
    role_id INTEGER NOT NULL REFERENCES m_role(id) ON DELETE CASCADE,
    form_id INTEGER NOT NULL REFERENCES m_form_name(id) ON DELETE CASCADE,
    access_level INTEGER NOT NULL CHECK (access_level BETWEEN 1 AND 4),
    created_at TIMESTAMP DEFAULT NOW(),
    UNIQUE(role_id, form_id)
);

-- Create indexes
CREATE INDEX IF NOT EXISTS idx_m_role_is_active ON m_role(is_active);
CREATE INDEX IF NOT EXISTS idx_m_role_access_role_id ON m_role_access_menu(role_id);
CREATE INDEX IF NOT EXISTS idx_m_role_access_form_id ON m_role_access_menu(form_id);

-- Seed default roles
-- Role 1: Admin (Full access to all forms)
INSERT INTO m_role (role_code, role_name, description, is_active)
SELECT 'ADMIN', 'Administrator', 'Full system administrator - access to all modules', TRUE
WHERE NOT EXISTS (SELECT 1 FROM m_role WHERE role_code = 'ADMIN');

-- Create admin role access to all active forms
INSERT INTO m_role_access_menu (role_id, form_id, access_level)
SELECT r.id, f.id, 4
FROM m_role r
CROSS JOIN m_form_name f
WHERE r.role_code = 'ADMIN' AND f.active = TRUE
AND NOT EXISTS (
    SELECT 1 FROM m_role_access_menu ram
    WHERE ram.role_id = r.id AND ram.form_id = f.id
);

-- Role 2: User (Read-only access to their assigned forms)
INSERT INTO m_role (role_code, role_name, description, is_active)
SELECT 'USER', 'User', 'Standard user - read access to assigned forms', TRUE
WHERE NOT EXISTS (SELECT 1 FROM m_role WHERE role_code = 'USER');

-- Grant access to common forms for USER role (read access = level 1)
INSERT INTO m_role_access_menu (role_id, form_id, access_level)
SELECT
    (SELECT id FROM m_role WHERE role_code = 'USER'),
    id, 1
FROM m_form_name
WHERE active = TRUE
AND id IN (SELECT id FROM m_form_name WHERE title ILIKE '%GRN%' OR title ILIKE '%Purchase%' OR title ILIKE '%PO%')
AND NOT EXISTS (SELECT 1 FROM m_role_access_menu ram WHERE ram.form_id = m_form_name.id AND ram.role_id = (SELECT id FROM m_role WHERE role_code = 'USER'));

-- Update existing users to have role_id if not set
-- Note: This assumes m_user_system has no role_id column yet
-- If role_id column exists, map users to appropriate roles

-- ============================================================================
-- Verification:
-- SELECT role_code, role_name, is_active FROM m_role;
-- SELECT r.role_name, f.title, a.access_level FROM m_role_access_menu a
--   JOIN m_role r ON r.id = a.role_id
--   JOIN m_form_name f ON f.id = a.form_id
--   WHERE r.role_code = 'ADMIN'
-- LIMIT 10;
-- ============================================================================