-- ============================================================================
-- Verification Script for AI Foundation Migration
-- Run this AFTER executing sql/2026-12-15.ai_foundation.sql
-- Database: proyekGMN_test
-- ============================================================================

-- 1. Verify tables exist
SELECT 'ai_provider_config' as table_name, EXISTS (
    SELECT 1 FROM information_schema.tables WHERE table_schema = 'public' AND table_name = 'ai_provider_config'
) as exists;

SELECT 'ai_request_log' as table_name, EXISTS (
    SELECT 1 FROM information_schema.tables WHERE table_schema = 'public' AND table_name = 'ai_request_log'
) as exists;

SELECT 'approval_matrix_rules' as table_name, EXISTS (
    SELECT 1 FROM information_schema.tables WHERE table_schema = 'public' AND table_name = 'approval_matrix_rules'
) as exists;

SELECT 'approval_queue' as table_name, EXISTS (
    SELECT 1 FROM information_schema.tables WHERE table_schema = 'public' AND table_name = 'approval_queue'
) as exists;

-- 2. Verify columns in m_user_system
SELECT 'm_user_system.whatsapp_no' as column_name, EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = 'public' AND table_name = 'm_user_system' AND column_name = 'whatsapp_no'
) as exists;

-- 3. Verify menus exist in m_form_name (structure: id, group_id, seq, title, php_url, js_url, remark, active)
SELECT 'ai_provider_settings.php' as menu_url, EXISTS (
    SELECT 1 FROM m_form_name WHERE php_url = 'ai_provider_settings.php'
) as exists;

SELECT 'approval_matrix.php' as menu_url, EXISTS (
    SELECT 1 FROM m_form_name WHERE php_url = 'approval_matrix.php'
) as exists;

-- 4. Verify AI & Otomasi group exists in m_form_group
SELECT 'AI & Otomasi group' as group_check, EXISTS (
    SELECT 1 FROM m_form_group WHERE seq = 999 AND name = 'AI & Otomasi'
) as exists;

-- 5. Verify user access in m_user_access_menu (structure: id, user_id, form_id, access_level)
SELECT 'ai_provider_settings access for user 1' as access_check, EXISTS (
    SELECT 1 FROM m_user_access_menu a
    INNER JOIN m_form_name f ON a.form_id = f.id
    WHERE a.user_id = 1 AND f.php_url = 'ai_provider_settings.php' AND a.access_level = 3
) as exists;

SELECT 'approval_matrix access for user 1' as access_check, EXISTS (
    SELECT 1 FROM m_user_access_menu a
    INNER JOIN m_form_name f ON a.form_id = f.id
    WHERE a.user_id = 1 AND f.php_url = 'approval_matrix.php' AND a.access_level = 3
) as exists;

-- 6. Verify role access in m_role_access_menu
SELECT 'ai_provider_settings access for role 1' as role_access, EXISTS (
    SELECT 1 FROM m_role_access_menu r
    INNER JOIN m_form_name f ON r.form_id = f.id
    WHERE r.role_id = 1 AND f.php_url = 'ai_provider_settings.php' AND r.access_level = 3
) as exists;

SELECT 'approval_matrix access for role 1' as role_access, EXISTS (
    SELECT 1 FROM m_role_access_menu r
    INNER JOIN m_form_name f ON r.form_id = f.id
    WHERE r.role_id = 1 AND f.php_url = 'approval_matrix.php' AND r.access_level = 3
) as exists;

-- 7. Count records
SELECT 'ai_provider_config' as table_name, COUNT(*) as count FROM ai_provider_config
UNION ALL
SELECT 'ai_request_log', COUNT(*) FROM ai_request_log
UNION ALL
SELECT 'approval_matrix_rules', COUNT(*) FROM approval_matrix_rules
UNION ALL
SELECT 'approval_queue', COUNT(*) FROM approval_queue;

-- 8. Check default providers seeded
SELECT provider_code, provider_name, is_active, default_model
FROM ai_provider_config
ORDER BY provider_code;

-- 9. Check approval rules count (should be 4)
SELECT COUNT(*) as rule_count FROM approval_matrix_rules;