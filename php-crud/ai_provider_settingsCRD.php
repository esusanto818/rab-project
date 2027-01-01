<?php
/**
 * php-crud/ai_provider_settingsCRD.php
 * API CRUD untuk AI Provider Settings
 * Menu: AI Provider Settings (id=173)
 */
require_once __DIR__ . '/../php-func/user.valid.php';
require_once __DIR__ . '/../php-func/function.all.php';
require_once __DIR__ . '/../php-class/crudClass.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

// Check authentication - use the same pattern as other CRDs
if (empty($_SESSION['user_id']) || !is_numeric($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesi berakhir, silakan login ulang']);
    exit;
}

// Check access using FormAccess session variable
$access = (int)($_SESSION['FormAccess'] ?? 0);
if ($access < 1) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Akses ditolak']);
    exit;
}

$task = $_REQUEST['task'] ?? '';
$db = new crud();

function mpJson($payload) {
    if (ob_get_length()) ob_clean();
    echo json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

try {
    switch ($task) {

        case 'read':
            $stmt = $db->prepare("SELECT id, provider_code, provider_name, base_url, default_model, vision_model,
                                          temperature, max_tokens, timeout_sec, is_active, updated_by, updated_at
                                   FROM ai_provider_config ORDER BY provider_code");
            $stmt->execute();
            mpJson(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            break;

        case 'read_one':
            $id = (int)($_REQUEST['id'] ?? 0);
            $stmt = $db->prepare("SELECT * FROM ai_provider_config WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                mpJson(['success' => false, 'message' => 'Provider tidak ditemukan']);
            }
            mpJson(['success' => true, 'data' => $row]);
            break;

        case 'save':
            $id = (int)($_REQUEST['id'] ?? 0);
            $providerCode = strtolower(trim((string)($_REQUEST['provider_code'] ?? '')));
            $providerName = trim((string)($_REQUEST['provider_name'] ?? ''));
            $baseUrl = trim((string)($_REQUEST['base_url'] ?? ''));
            $defaultModel = trim((string)($_REQUEST['default_model'] ?? ''));
            $visionModel = trim((string)($_REQUEST['vision_model'] ?? ''));
            $temperature = (float)($_REQUEST['temperature'] ?? 0.3);
            $maxTokens = (int)str_replace([',', '.'], '', (string)($_REQUEST['max_tokens'] ?? 4096));
            $timeoutSec = (int)($_REQUEST['timeout_sec'] ?? 45);
            $rawActive = strtolower(trim((string)($_REQUEST['is_active'] ?? '')));
            $isActive = in_array($rawActive, ['1', 'true', 't', 'on', 'yes'], true);

            if ($providerCode === '' || $providerName === '') {
                mpJson(['success' => false, 'message' => 'Kode provider dan nama wajib diisi']);
            }

            $rawKey = trim((string)($_REQUEST['api_key'] ?? ''));
            $data = [
                'provider_code' => $providerCode,
                'provider_name' => $providerName,
                'base_url'      => $baseUrl,
                'default_model' => $defaultModel,
                'vision_model'  => $visionModel,
                'temperature'   => $temperature,
                'max_tokens'    => $maxTokens,
                'timeout_sec'   => $timeoutSec,
                'is_active'     => $isActive ? 't' : 'f',
                'updated_by'    => $_SESSION['user_id'],
                'updated_at'    => date('Y-m-d H:i:s')
            ];
            if ($rawKey !== '') {
                $data['api_key_encrypted'] = $rawKey;
            }

            if ($id > 0) {
                $db->update('ai_provider_config', $data, "id = {$id}");
                mpJson(['success' => true, 'message' => 'Provider berhasil diperbarui']);
            } else {
                if (!isset($data['api_key_encrypted'])) {
                    $data['api_key_encrypted'] = '';
                }
                $db->insert('ai_provider_config', $data);
                mpJson(['success' => true, 'message' => 'Provider berhasil ditambahkan']);
            }
            break;

        case 'test_connection':
            $providerId = (int)($_REQUEST['provider_id'] ?? 0);
            $testProvider = [];
            if ($providerId > 0) {
                $stmt = $db->prepare("SELECT * FROM ai_provider_config WHERE id = :id");
                $stmt->execute([':id' => $providerId]);
                $testProvider = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
            }

            $pCode   = strtolower(trim((string)($_REQUEST['provider_code'] ?? ($testProvider['provider_code'] ?? ''))));
            $pName   = trim((string)($_REQUEST['provider_name'] ?? ($testProvider['provider_name'] ?? $pCode)));
            $model   = trim((string)($_REQUEST['default_model'] ?? ($testProvider['default_model'] ?? '')));
            $baseUrl = trim((string)($_REQUEST['base_url'] ?? ($testProvider['base_url'] ?? '')));
            $rawKey  = trim((string)($_REQUEST['api_key'] ?? ''));

            require_once __DIR__ . '/../php-func/ai_client.php';
            $apiKey = $rawKey !== '' ? $rawKey : ai_decrypt_api_key((string)($testProvider['api_key_encrypted'] ?? ''));

            if ($apiKey === '' && $pCode !== 'ollama') {
                mpJson(['success' => false, 'error' => "API Key untuk {$pName} masih kosong."]);
            }
            if ($model === '') {
                mpJson(['success' => false, 'error' => "Default Model untuk {$pName} belum diisi."]);
            }

            $t0 = microtime(true);
            $promptTest = '{"status":"ok"}';
            if ($pCode === 'gemini') {
                $result = ai_call_gemini($apiKey, $model, $promptTest, 0.1, 32, 12);
            } elseif ($pCode === 'groq') {
                $result = ai_call_groq($apiKey, $model, $promptTest, 0.1, 32, 12);
            } elseif ($pCode === 'ollama') {
                $result = ai_call_ollama($apiKey, $model, $promptTest, 0.1, 32, 12);
            } else {
                $result = ai_call_openai($apiKey, $model, $promptTest, 0.1, 32, 12, $baseUrl);
            }
            $latMs = (int)round((microtime(true) - $t0) * 1000);

            if (!empty($result['success'])) {
                mpJson(['success' => true, 'message' => "Koneksi ke {$pName} ({$model}) berhasil dalam {$latMs} ms."]);
            } else {
                mpJson(['success' => false, 'error' => "[{$pName} / {$model} - {$latMs} ms] " . ($result['error'] ?? 'Gagal terhubung')]);
            }
            break;

        case 'delete':
            $id = (int)($_REQUEST['id'] ?? 0);
            $db->delete('ai_provider_config', "id = {$id}");
            mpJson(['success' => true, 'message' => 'Provider berhasil dihapus']);
            break;

        default:
            mpJson(['success' => false, 'message' => 'Task tidak dikenal']);
    }

} catch (Exception $e) {
    error_log('[ai_provider_settingsCRD] Error: ' . $e->getMessage());
    mpJson(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
