<?php
/**
 * php-crud/ai_provider_settingsCRD.php
 * ============================================================
 * API CRUD untuk AI Provider Settings
 * Menu: Konfigurasi AI
 * ============================================================
 */
require_once __DIR__ . '/../php-func/user.valid.php';

header('Content-Type: application/json');

// Check authentication
if (empty($_SESSION['user_id']) || !is_numeric($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesi berakhir, silakan login ulang']);
    exit;
}

// Check access
if (!check_module_access('ai_provider_settings.php', $_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Akses ditolak']);
    exit;
}

$task = $_POST['task'] ?? $_REQUEST['task'] ?? '';
$db = new crud();

function mpJson($payload) {
    if (ob_get_length()) ob_clean();
    echo json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

try {
    switch ($task) {

        case 'read':
            $data = $db->fetchAll("SELECT id, provider_code, provider_name, base_url, default_model, vision_model,
                                          temperature, max_tokens, timeout_sec, is_active, updated_by, updated_at
                                   FROM ai_provider_config ORDER BY provider_code");
            mpJson(['success' => true, 'data' => $data]);
            break;

        case 'read_one':
            $id = (int)($_POST['id'] ?? 0);
            $row = $db->fetchOne("SELECT * FROM ai_provider_config WHERE id = :id", [':id' => $id], 'get_provider');
            if (!$row) {
                mpJson(['success' => false, 'message' => 'Provider tidak ditemukan']);
            }
            mpJson(['success' => true, 'data' => $row]);
            break;

        case 'save':
            $id = (int)($_POST['id'] ?? 0);
            $providerCode = $_POST['provider_code'] ?? '';
            $providerName = $_POST['provider_name'] ?? '';
            $baseUrl = $_POST['base_url'] ?? '';
            $defaultModel = $_POST['default_model'] ?? '';
            $visionModel = $_POST['vision_model'] ?? '';
            $temperature = (float)($_POST['temperature'] ?? 0.3);
            $maxTokens = (int)($_POST['max_tokens'] ?? 4096);
            $timeoutSec = (int)($_POST['timeout_sec'] ?? 45);
            $isActive = $_POST['is_active'] ?? '0' === '1';

            // Validate provider code
            $validProviders = ['gemini', 'openai', 'groq', 'ollama'];
            if (!in_array($providerCode, $validProviders, true)) {
                mpJson(['success' => false, 'message' => 'Provider code tidak valid']);
            }

            // Enkripsi API key
            $apiKeyEncrypted = null;
            if (!empty($_POST['api_key'])) {
                $apiKeyEncrypted = base64_encode($_POST['api_key']);
            }

            if ($id > 0) {
                // Update
                $db->update('ai_provider_config', [
                    'provider_name' => $providerName,
                    'base_url' => $baseUrl,
                    'api_key_encrypted' => $apiKeyEncrypted,
                    'default_model' => $defaultModel,
                    'vision_model' => $visionModel,
                    'temperature' => $temperature,
                    'max_tokens' => $maxTokens,
                    'timeout_sec' => $timeoutSec,
                    'is_active' => $isActive ? 't' : 'f',
                    'updated_by' => $_SESSION['user_id'],
                    'updated_at' => date('Y-m-d H:i:s')
                ], "id = {$id}");
                mpJson(['success' => true, 'message' => 'Provider berhasil diperbarui']);
            } else {
                // Insert
                $result = $db->insert('ai_provider_config', [
                    'provider_code' => $providerCode,
                    'provider_name' => $providerName,
                    'base_url' => $baseUrl,
                    'api_key_encrypted' => $apiKeyEncrypted,
                    'default_model' => $defaultModel,
                    'vision_model' => $visionModel,
                    'temperature' => $temperature,
                    'max_tokens' => $maxTokens,
                    'timeout_sec' => $timeoutSec,
                    'is_active' => $isActive ? 't' : 'f',
                    'updated_by' => $_SESSION['user_id'],
                    'updated_at' => date('Y-m-d H:i:s')
                ]);
                if ($result) {
                    mpJson(['success' => true, 'message' => 'Provider berhasil ditambahkan']);
                } else {
                    mpJson(['success' => false, 'message' => 'Gagal menyimpan provider']);
                }
            }
            break;

        case 'test_connection':
            $providerId = (int)($_POST['provider_id'] ?? 0);
            $testProvider = $db->fetchOne("SELECT * FROM ai_provider_config WHERE id = :id", [':id' => $providerId], 'get_provider');

            if (!$testProvider) {
                mpJson(['success' => false, 'error' => 'Provider tidak ditemukan']);
            }

            // Decode API key
            $apiKey = $testProvider['api_key_encrypted'];
            if ($apiKey) {
                $apiKey = base64_decode($apiKey);
            }

            if (empty($apiKey)) {
                mpJson(['success' => false, 'error' => 'API Key tidak dikonfigurasi']);
            }

            // Test koneksi
            require_once __DIR__ . '/../php-func/ai_client.php';
            $result = ai_call_gemini($apiKey, $testProvider['default_model'], '{"test": true}' , 0.3, 10, 30);

            if ($result['success']) {
                mpJson(['success' => true, 'message' => 'Koneksi OK']);
            } else {
                mpJson(['success' => false, 'error' => $result['error']]);
            }
            break;

        case 'delete':
            $id = (int)($_POST['id'] ?? 0);
            $db->delete('ai_provider_config', "id = {$id}");
            mpJson(['success' => true, 'message' => 'Provider berhasil dihapus']);
            break;

        case 'toggle_active':
            $id = (int)($_POST['id'] ?? 0);
            $isActive = $_POST['is_active'] ?? '0' === '1' ? 't' : 'f';
            $db->query("UPDATE ai_provider_config SET is_active = '{$isActive}', updated_at = NOW() WHERE id = {$id}");
            mpJson(['success' => true, 'message' => 'Status provider diperbarui']);
            break;

        default:
            mpJson(['success' => false, 'message' => 'Task tidak dikenal']);
    }

} catch (Exception $e) {
    error_log('[ai_provider_settingsCRD] Error: ' . $e->getMessage());
    mpJson(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
