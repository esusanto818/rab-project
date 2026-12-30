<?php
/**
 * ai_client.php - AI Client Helper Terpusat
 * ============================================================
 * Helper untuk request AI yang dinamis dengan konfigurasi dari database.
 * Mendukung: Gemini, OpenAI, Groq, Ollama, OpenRouter.
 *
 * Digunakan oleh:
 * - php-func/project.analysis.php (dash_call_gemini)
 * - php-crud/m.proyekCRD.php (mpCallGemini, mpCallChatGPT)
 *
 * Database: proyekGMN_test
 * ============================================================
 */

if (!defined('AI_CLIENT_VERSION')) define('AI_CLIENT_VERSION', '1.0.0');

/**
 * Clean AI response - Remove markdown fences, extract valid JSON block
 * Handles cases where AI outputs text before/after JSON block
 * @param string $response Raw AI response
 * @return string Cleaned JSON string
 */
if (!function_exists('clean_ai_response')) {
    function clean_ai_response(string $response): string {
        $raw = trim($response);

        // Remove markdown code fences (```json, ```, json, etc.)
        $raw = preg_replace('/^```[\w]*\s*/m', '', $raw);
        $raw = preg_replace('/\s*```$/m', '', $raw);

        // Remove common non-JSON prefixes/suffixes
        $raw = preg_replace('/^["\']?[\s\S]*?["\']?\s*```[\w]*\s*/m', '', $raw);

        // Extract JSON block: find first '{' and last '}'
        $start = strpos($raw, '{');
        $end = strrpos($raw, '}');

        if ($start !== false && $end !== false && $end > $start) {
            $raw = substr($raw, $start, $end - $start + 1);
        }

        return trim($raw);
    }
}

/**
 * Maskkan API key untuk tampilan (xxxx...)
 */
if (!function_exists('ai_mask_key')) {
    function ai_mask_key(string $key): string {
        if (empty($key)) return '****';
        $len = strlen($key);
        if ($len <= 4) return str_repeat('*', $len);
        return substr($key, 0, 4) . str_repeat('****', $len - 4);
    }
}

/**
 * Decrypt API key from database (AES-256-CBC)
 * Returns plain API key or empty string if decryption fails
 */
if (!function_exists('ai_decrypt_api_key')) {
    function ai_decrypt_api_key(string $encryptedKey): string {
        if (empty($encryptedKey)) return '';

        // Try to decode from base64
        $decoded = base64_decode($encryptedKey, true);

        // Jika hasil base64_decode diawali prefix API key standar (AIza, gsk_, nvapi-, sk-), kembalikan hasil decode
        if ($decoded !== false && preg_match('/^(AIza|gsk_|nvapi-|sk-|or-)/', $decoded)) {
            return trim($decoded);
        }
        // Check if this looks like encrypted data (contains IV + ciphertext)
        if ($decoded === false || strlen($decoded) < 48) {
            return trim($encryptedKey);
        }

        // Get cipher configuration
        $cipher = 'AES-256-CBC';
        $key = hash('sha256', $encryptedKey ?: getenv('APP_SECRET_KEY') ?: 'default-secret-key-change-me', true);

        // Extract IV (16 bytes) and ciphertext
        $iv = substr($decoded, 0, 16);
        $ciphertext = substr($decoded, 16);

        // Decrypt
        $decrypted = openssl_decrypt($ciphertext, $cipher, $key, OPENSSL_RAW_DATA, $iv);

        return $decrypted ?: '';
    }
}

/**
 * Dapatkan provider AI aktif dari database
 */
if (!function_exists('ai_get_active_provider')) {
    function ai_get_active_provider($db, string $preferred_code = null): ?array {
        $sql = "SELECT * FROM ai_provider_config WHERE is_active = true";
        $params = [];

        if (!empty($preferred_code)) {
            $sql .= " AND provider_code = :code";
            $params[':code'] = $preferred_code;
        }
        $sql .= " ORDER BY is_active DESC, updated_at DESC LIMIT 1";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }
}

/**
 * Dapatkan provider berdasarkan module override
 * Konfigurasi dapat di-override per module di tabel ai_provider_config
 */
if (!function_exists('ai_get_provider_for_module')) {
    function ai_get_provider_for_module($db, string $module_code, string $default_provider = 'gemini'): ?array {
        // Cek override di tabel (implementasi di masa depan)
        // Untuk sekarang, gunakan provider aktif
        return ai_get_active_provider($db, $default_provider) ?: ai_get_active_provider($db);
    }
}

/**
 * Request teks ke AI
 *
 * @param PDO $db Koneksi database
 * @param string $module_code Module pemanggil (untuk logging)
 * @param string $prompt Prompt teks
 * @param array $options Opsi: model, temperature, max_tokens, timeout
 * @param int $user_id User yang meminta (untuk logging)
 * @return array ['success' => bool, 'response' => string, 'provider' => string, 'model' => string, 'error' => string|null]
 */
if (!function_exists('ai_request')) {
    function ai_request($db, string $module_code, string $prompt, array $options = [], int $user_id = 0): array {
        $config = ai_get_provider_for_module($db, $module_code);

        if (!$config) {
            return [
                'success' => false,
                'response' => '',
                'provider' => '',
                'model' => '',
                'error' => 'Tidak ada provider AI yang aktif. Silakan konfigurasi di menu Konfigurasi AI.'
            ];
        }

        $provider = $config['provider_code'];
        $model = $options['model'] ?? $config['default_model'] ?? 'gemini-3.5-flash-lite';
        $temperature = $options['temperature'] ?? $config['temperature'] ?? 0.3;
        $maxTokens = $options['max_tokens'] ?? $config['max_tokens'] ?? 4096;
        $timeout = $options['timeout'] ?? $config['timeout_sec'] ?? 45;

        // Mendekripsi API key (asumsi sudah terenkripsi di DB)
        $encryptedKey = $config['api_key_encrypted'] ?? '';
        $apiKey = !empty($encryptedKey) ? ai_decrypt_api_key($encryptedKey) : '';

        if (empty($apiKey)) {
            // Provider-specific API key lookup (no cross-provider fallback)
            switch ($provider) {
                case 'gemini':
                    $apiKey = getenv('GOOGLE_API_KEY') ?: getenv('GEMINI_API_KEY') ?: '';
                    break;
                case 'openai':
                    $apiKey = getenv('OPENAI_API_KEY') ?: getenv('CHATGPT_API_KEY') ?: '';
                    break;
                case 'groq':
                    $apiKey = getenv('GROQ_API_KEY') ?: '';
                    break;
                case 'openrouter':
                    $apiKey = getenv('OPENROUTER_API_KEY') ?: '';
                    break;
                default:
                    $apiKey = getenv(strtoupper($provider) . '_API_KEY') ?: '';
            }
            if (empty($apiKey)) {
                error_log('[ai_request] Warning: API key not found for provider ' . $provider);
            }
        }

        if (empty($apiKey)) {
            return [
                'success' => false,
                'response' => '',
                'provider' => $provider,
                'model' => $model,
                'error' => 'API key tidak dikonfigurasi. Periksa menu Konfigurasi AI.'
            ];
        }

        $startTime = microtime(true);
        $response = null;
        $httpCode = 0;
        $errorMsg = '';

        try {
            switch ($provider) {
                case 'gemini':
                    $result = ai_call_gemini($apiKey, $model, $prompt, $temperature, $maxTokens, $timeout);
                    break;

                case 'openai':
                    $result = ai_call_openai($apiKey, $model, $prompt, $temperature, $maxTokens, $timeout);
                    break;

                case 'groq':
                    $result = ai_call_groq($apiKey, $model, $prompt, $temperature, $maxTokens, $timeout);
                    break;

                case 'ollama':
                    $result = ai_call_ollama($apiKey, $model, $prompt, $temperature, $maxTokens, $timeout);
                    break;

                default:
                    $result = ai_call_gemini($apiKey, $model, $prompt, $temperature, $maxTokens, $timeout);
            }

            $latency = (int)((microtime(true) - $startTime) * 1000);

            // Log request
            ai_log_request($db, [
                'module_code' => $module_code,
                'provider_code' => $provider,
                'model_used' => $model,
                'status' => $result['success'] ? 'SUCCESS' : 'ERROR',
                'latency_ms' => $latency,
                'error_message' => $result['error'] ?? '',
                'created_by' => $user_id,
                'request_payload' => json_encode(['prompt' => substr($prompt, 0, 1000)], JSON_UNESCAPED_UNICODE),
                'response_data' => $result['success'] ? json_encode(['response' => substr($result['response'], 0, 5000)], JSON_UNESCAPED_UNICODE) : null
            ]);

            return [
                'success' => $result['success'],
                'response' => $result['response'] ?? '',
                'provider' => $provider,
                'model' => $model,
                'error' => $result['error'] ?? null
            ];

        } catch (Exception $e) {
            $latency = (int)((microtime(true) - $startTime) * 1000);

            ai_log_request($db, [
                'module_code' => $module_code,
                'provider_code' => $provider,
                'model_used' => $model,
                'status' => 'ERROR',
                'latency_ms' => $latency,
                'error_message' => $e->getMessage(),
                'created_by' => $user_id
            ]);

            return [
                'success' => false,
                'response' => '',
                'provider' => $provider,
                'model' => $model,
                'error' => 'Error komunikasi AI: ' . $e->getMessage()
            ];
        }
    }
}

/**
 * Helper koneksi ke masing-masing provider
 */
if (!function_exists('ai_call_gemini')) {
    function ai_call_gemini(string $apiKey, string $model, string $prompt, float $temperature = 0.3, int $maxTokens = 4096, int $timeout = 45): array {
        $apiUrl = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $ch = curl_init($apiUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
                'contents' => [['parts' => [['text' => $prompt]]]],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                    'temperature' => $temperature,
                    'maxOutputTokens' => $maxTokens
                ]
            ]));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'x-goog-api-key: ' . $apiKey
            ]);
            curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);

            if ($httpCode === 200) {
                $apiResult = json_decode($response, true);
                $raw = $apiResult['candidates'][0]['content']['parts'][0]['text'] ?? '';
                return [
                    'success' => true,
                    'response' => trim(str_replace(['```json', '```'], '', $raw))
                ];
            }

            $lastErrorMsg = "Model {$model} (HTTP {$httpCode}): " . ($response ?: $curlError);
            if ($httpCode === 503 || $httpCode === 429) sleep(1); else break;
        }

        return [
            'success' => false,
            'error' => "Gagal terhubung ke Gemini API: {$lastErrorMsg}"
        ];
    }
}

if (!function_exists('ai_call_openai')) {
    function ai_call_openai(string $apiKey, string $model, string $prompt, float $temperature = 0.3, int $maxTokens = 4096, int $timeout = 45, string $baseUrl = ""): array {
        $base = rtrim(trim($baseUrl), "/");
        $apiUrl = $base !== "" ? (preg_match("#/chat/completions$#i", $base) ? $base : $base . "/chat/completions") : "https://openai.com";

        $ch = curl_init($apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => 'Anda adalah asisten AI Bahasa Indonesia. Berikan respons dalam Bahasa Indonesia yang baik dan benar.'],
                ['role' => 'user', 'content' => $prompt]
            ],
            'temperature' => $temperature,
            'max_tokens' => $maxTokens,
            'response_format' => ['type' => 'json_object']
        ]));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($httpCode === 200) {
            $apiResult = json_decode($response, true);
            $raw = $apiResult['choices'][0]['message']['content'] ?? '';
            return [
                'success' => true,
                'response' => trim(str_replace(['```json', '```'], '', $raw))
            ];
        }

        return [
            'success' => false,
            'error' => "Gagal terhubung ke OpenAI API (HTTP {$httpCode}): " . ($response ?: $curlError)
        ];
    }
}

if (!function_exists('ai_call_groq')) {
    function ai_call_groq(string $apiKey, string $model, string $prompt, float $temperature = 0.3, int $maxTokens = 4096, int $timeout = 45): array {
        $apiUrl = "https://api.groq.com/openai/v1/chat/completions";

        $ch = curl_init($apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => 'Anda adalah asisten AI Bahasa Indonesia. Berikan respons dalam Bahasa Indonesia yang baik dan benar.'],
                ['role' => 'user', 'content' => $prompt]
            ],
            'temperature' => $temperature,
            'max_tokens' => $maxTokens
        ]));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($httpCode === 200) {
            $apiResult = json_decode($response, true);
            $raw = $apiResult['choices'][0]['message']['content'] ?? '';
            return [
                'success' => true,
                'response' => trim($raw)
            ];
        }

        return [
            'success' => false,
            'error' => "Gagal terhubung ke Groq API (HTTP {$httpCode}): " . ($response ?: $curlError)
        ];
    }
}

if (!function_exists('ai_call_ollama')) {
    function ai_call_ollama(string $apiKey, string $model, string $prompt, float $temperature = 0.3, int $maxTokens = 4096, int $timeout = 45): array {
        $apiUrl = $apiKey; // Ollama biasanya pakai URL lokal seperti http://localhost:11434/api/generate

        $ch = curl_init($apiUrl . '/api/generate');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
            'model' => $model,
            'prompt' => $prompt,
            'temperature' => $temperature,
            'max_tokens' => $maxTokens,
            'stream' => false
        ]));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . ($apiKey ?: '')
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($httpCode === 200) {
            $apiResult = json_decode($response, true);
            $raw = $apiResult['response'] ?? '';
            return [
                'success' => true,
                'response' => trim($raw)
            ];
        }

        return [
            'success' => false,
            'error' => "Gagal terhubung ke Ollama API (HTTP {$httpCode}): " . ($response ?: $curlError)
        ];
    }
}

/**
 * Log request AI ke database
 */
if (!function_exists('ai_log_request')) {
    function ai_log_request($db, array $params): int {
        try {
            $stmt = $db->prepare("
                INSERT INTO ai_request_log
                    (module_code, provider_code, model_used, status, latency_ms, error_message,
                     created_by, request_payload, response_data, created_at)
                VALUES
                    (:module_code, :provider_code, :model_used, :status, :latency_ms, :error_message,
                     :created_by, :request_payload, :response_data, :created_at)
                RETURNING id
            ");
            $stmt->execute([
                ':module_code' => $params['module_code'] ?? null,
                ':provider_code' => $params['provider_code'] ?? '',
                ':model_used' => $params['model_used'] ?? '',
                ':status' => $params['status'] ?? 'SUCCESS',
                ':latency_ms' => $params['latency_ms'] ?? 0,
                ':error_message' => $params['error_message'] ?? null,
                ':created_by' => $params['created_by'] ?? 0,
                ':request_payload' => $params['request_payload'] ?? null,
                ':response_data' => $params['response_data'] ?? null,
                ':created_at' => date('Y-m-d H:i:s')
            ]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ? (int)$row['id'] : 0;
        } catch (Exception $e) {
            error_log('[ai_log_request] Error: ' . $e->getMessage());
            return 0;
        }
    }
}

/**
 * Test koneksi ke provider AI
 */
if (!function_exists('ai_test_connection')) {
    function ai_test_connection(array $config): array {
        if (empty($config['api_key_encrypted'])) {
            return ['success' => false, 'error' => 'API key tidak dikonfigurasi'];
        }

        // Test dengan prompt sederhana
        $testPrompt = '{"test": true, "message": "Koneksi AI berhasil"}';
        return ai_request(
            $GLOBALS['db'] ?? null,
            'TEST_CONNECTION',
            $testPrompt,
            ['model' => $config['default_model'], 'timeout' => 10],
            0
        );
    }
}

/**
 * Wrapper kompatibilitas untuk function existing yang sudah ada
 * File-file yang sudah ada: project.analysis.php, m.proyekCRD.php, function.all.php
 */

// Wrapper untuk dash_call_gemini (digunakan di project.analysis.php)
// Catatan: File project.analysis.php sudah DIMODIFIKASI untuk require ai_client.php
if (!function_exists('dash_call_gemini')) {
    function dash_call_gemini(string $prompt, int $timeout = 45): string {
        // Lazy load database connection
        $db = $GLOBALS['db'] ?? null;
        if (!$db && function_exists('app_pg_conninfo_value')) {
            // Try to create PDO connection
            $dbHost = getenv('RAB_DB_HOST') ?: '127.0.0.1';
            $dbPort = getenv('RAB_DB_PORT') ?: '5432';
            $dbUser = getenv('RAB_DB_USER') ?: 'postgres';
            $dbDatabase = getenv('RAB_DB_NAME') ?: 'proyekGMN';
            $dbPass = getenv('DB_PASSWORD') ?: '';

            $dsn = "pgsql:host={$dbHost};port={$dbPort};dbname={$dbDatabase}";
            try {
                $db = new PDO($dsn, $dbUser, $dbPass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            } catch (Exception $e) {
                // Fallback ke environment variable tanpa DB dependency
                $apiKey = getenv('GOOGLE_API_KEY');
                if (!$apiKey) throw new Exception('GOOGLE_API_KEY belum diset di environment server.');
                return ai_call_gemini_fallback($prompt, $timeout, $apiKey);
            }
            $GLOBALS['db'] = $db;
        }

        $result = ai_request($db, 'DASHBOARD_ANALYSIS', $prompt, ['timeout' => $timeout], $_SESSION['user_id'] ?? 0);
        if (!$result['success']) {
            throw new Exception($result['error']);
        }
        return $result['response'];
    }
}

/**
 * Fallback function untuk dash_call_gemini tanpa database
 */
function ai_call_gemini_fallback(string $prompt, int $timeout = 45, string $apiKey = ''): string {
    if (empty($apiKey)) {
        $apiKey = getenv('GOOGLE_API_KEY');
    }
    if (!$apiKey) throw new Exception('GOOGLE_API_KEY belum diset di environment server.');

    $candidateModels = ['gemini-3.6-flash', 'gemini-3.5-flash-lite'];
    $response = null; $httpCode = 0; $lastErrorMsg = '';

    foreach ($candidateModels as $model) {
        $apiUrl = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";
        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $ch = curl_init($apiUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
                'contents' => [['parts' => [['text' => $prompt]]]],
                'generationConfig' => ['responseMimeType' => 'application/json', 'temperature' => 0.3]
            ]));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'x-goog-api-key: ' . $apiKey]);
            curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($httpCode === 200) break 2;
            $lastErrorMsg = "Model {$model} (HTTP {$httpCode})";
            if ($httpCode === 503 || $httpCode === 429) sleep(1); else break;
        }
    }
    if ($httpCode !== 200) throw new Exception("Gagal terhubung ke Gemini API: {$lastErrorMsg}");
    $apiResult = json_decode($response, true);
    $raw = $apiResult['candidates'][0]['content']['parts'][0]['text'] ?? '';
    return trim(str_replace(['```json', '```'], '', $raw));
}

// Wrapper untuk mpCallGemini (digunakan di m.proyekCRD.php)
// Catatan: File m.proyekCRD.php sudah DIMODIFIKASI untuk require ai_client.php
if (!function_exists('mpCallGemini')) {
    function mpCallGemini($prompt, $timeout = 20) {
        global $db;
        if (!$db) {
            // Fallback ke environment variable
            $apiKey = getenv('GOOGLE_API_KEY');
            if ($apiKey) {
                return ai_call_gemini_fallback((string)$prompt, $timeout, $apiKey);
            }
            throw new Exception('GOOGLE_API_KEY tidak tersedia dan database tidak terhubung');
        }
        $opts = ['timeout' => max(120, (int)$timeout), 'max_tokens' => 32768];
        $result = ai_request_with_failover($db, 'M_PROYEK', (string)$prompt, $opts, (int)($_SESSION['user_id'] ?? 0));
        if (empty($result['success'])) {
            throw new Exception($result['error'] ?: 'Semua provider AI gagal dihubungi.');
        }
        $GLOBALS['mp_last_ai_meta'] = $result;
        return $result['response'];
    }
}

// Wrapper untuk mpCallChatGPT (digunakan di function.all.php)
// Catatan: File function.all.php sudah DIMODIFIKASI untuk require ai_client.php
if (!function_exists('mpCallChatGPT')) {
    function mpCallChatGPT($prompt, $timeout = 30) {
        global $db;
        if (!$db) {
            // Fallback ke environment variable
            $apiKey = getenv('OPENAI_API_KEY');
            if ($apiKey && $apiKey !== 'sk-proj-Lorem ipsum dolor sit amet, consectetur adipiscing elit. Morbi quis orci molestie elit scelerisque cursus.') {
                return ai_call_openai_fallback($prompt, $timeout, $apiKey);
            }
            throw new Exception('OPENAI_API_KEY tidak tersedia atau masih menggunakan placeholder');
        }
        $result = ai_request($db, 'FUNCTION_CHATGPT', (string)$prompt, ['provider' => 'openai', 'timeout' => $timeout], $_SESSION['user_id'] ?? 0);
        if (!$result['success']) {
            throw new Exception($result['error']);
        }
        return $result['response'];
    }
}

/**
 * Fallback function untuk OpenAI tanpa database
 */
function ai_call_openai_fallback(string $prompt, int $timeout = 30, string $apiKey = ''): string {
    if (empty($apiKey)) {
        $apiKey = getenv('OPENAI_API_KEY');
    }
    if (empty($apiKey) || strpos($apiKey, 'Lorem ipsum') !== false) {
        throw new Exception('OPENAI_API_KEY tidak dikonfigurasi dengan benar');
    }

    $apiUrl = "https://api.openai.com/v1/chat/completions";
    $model = 'gpt-4o-mini';

    $payload = [
        'model' => $model,
        'messages' => [
            ['role' => 'system', 'content' => 'Anda adalah asisten AI Bahasa Indonesia. Berikan respons dalam Bahasa Indonesia yang baik dan benar.'],
            ['role' => 'user', 'content' => (string)$prompt]
        ],
        'temperature' => 0.3,
        'max_tokens' => 4096,
        'response_format' => ['type' => 'json_object']
    ];

    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $apiKey
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) {
        throw new Exception("Gagal terhubung ke OpenAI API (HTTP {$httpCode}): " . $response);
    }

    $apiResult = json_decode($response, true);
    $raw = $apiResult['choices'][0]['message']['content'] ?? '';
    return trim(str_replace(['```json', '```'], '', $raw));
}

/**
 * Vision API - OCR & Document Analysis for GRN/Delivery Notes
 * Supports: PDF, JPG, PNG, WEBP
 * Returns structured JSON with extraction results
 */

/**
 * Vision extraction request - for document/image analysis
 * Extracts supplier info, delivery details, and item list
 * Prioritizes Gemini > Groq for Vision models (OpenAI not supported for vision in this context)
 *
 * @param PDO $db Database connection
 * @param string $imagePath Path to uploaded file (JPG, PNG, WEBP, PDF)
 * @param string $prompt AI prompt for extraction
 * @param array $options Vision model settings
 * @return array ['success' => bool, 'response' => string (JSON), 'error' => string|null, 'provider' => string]
 */
if (!function_exists('ai_vision_extract')) {
    function ai_vision_extract($db, string $imagePath, string $prompt, array $options = []): array {
        // Try to get active provider from database
        $config = ai_get_active_provider($db);

        // Priority: gemini first, then groq, then database provider
        $provider = 'gemini';
        $model = $options['model'] ?? null;

        if ($config) {
            $dbProvider = $config['provider_code'] ?? '';
            // Only allow vision-capable providers: gemini or groq
            if (in_array($dbProvider, ['gemini', 'groq'], true)) {
                $provider = $dbProvider;
            }
            if (empty($model)) {
                $model = $config['vision_model'] ?? $config['default_model'] ?? 'gemini-1.5-pro';
            }
        }

        // Override model if specified in options
        if (!empty($options['model'])) {
            $model = $options['model'];
        }

        // Log provider selection for debugging
        error_log("[ai_vision_extract] Using provider: $provider, model: $model, db_config: " . json_encode($config));

        // Only gemini or groq are supported for vision extraction
        $allowedProviders = ['gemini', 'groq'];
        if (!in_array($provider, $allowedProviders, true)) {
            $provider = 'gemini'; // Default fallback
            error_log("[ai_vision_extract] Warning: Invalid provider from DB, defaulting to gemini");
        }

        // Decrypt/get API key - provider-specific only (no cross-fallback to avoid wrong key usage)
        $encryptedKey = $config['api_key_encrypted'] ?? '';
        $apiKey = !empty($encryptedKey) ? ai_decrypt_api_key($encryptedKey) : '';
        if (empty($apiKey)) {
            // Try provider-specific env var first
            switch ($provider) {
                case 'gemini':
                    $apiKey = getenv('GOOGLE_API_KEY') ?: getenv('GEMINI_API_KEY') ?: '';
                    break;
                case 'openai':
                    $apiKey = getenv('OPENAI_API_KEY') ?: getenv('CHATGPT_API_KEY') ?: '';
                    break;
                case 'groq':
                    $apiKey = getenv('GROQ_API_KEY') ?: '';
                    break;
                case 'openrouter':
                    $apiKey = getenv('OPENROUTER_API_KEY') ?: '';
                    break;
                default:
                    $apiKey = getenv(strtoupper($provider) . '_API_KEY') ?: '';
            }
            // Only fall back to gemini env if provider supports it and no key configured
            if (empty($apiKey) && in_array($provider, ['gemini', 'groq', 'openrouter'], true)) {
                error_log('[ai_vision_extract] Warning: API key not found for provider ' . $provider);
            }
        }

        if (empty($apiKey)) {
            return ['success' => false, 'response' => '', 'error' => 'API key tidak dikonfigurasi'];
        }

        // Check file exists and type
        if (!file_exists($imagePath)) {
            return ['success' => false, 'response' => '', 'error' => 'File tidak ditemukan: ' . $imagePath];
        }

        $fileType = mime_content_type($imagePath);
        $allowedTypes = [
            'application/pdf',
            'image/jpeg', 'image/jpg',
            'image/png',
            'image/webp'
        ];

        if (!in_array($fileType, $allowedTypes, true)) {
            return [
                'success' => false,
                'response' => '',
                'raw_response' => '',
                'error' => 'Tipe file tidak didukung: ' . $fileType
            ];
        }

        // PDF files are not supported by vision APIs
        if ($fileType === 'application/pdf') {
            return [
                'success' => false,
                'response' => '',
                'raw_response' => '',
                'error' => 'File PDF tidak didukung oleh AI Vision. Mohon konversi ke gambar (JPG/PNG) terlebih dahulu.'
            ];
        }

        // Read file content
        $fileContent = file_get_contents($imagePath);
        if ($fileContent === false) {
            return ['success' => false, 'response' => '', 'error' => 'Gagal membaca file'];
        }

        // Call appropriate provider's vision API
        switch ($provider) {
            case 'gemini':
                $result = ai_call_gemini_vision($apiKey, $model, $prompt, $fileContent, $fileType);
                break;
            case 'groq':
                $result = ai_call_groq_vision($apiKey, $model, $prompt, $fileContent, $fileType);
                break;
            default:
                error_log("[ai_vision_extract] ERROR: Unexpected provider '$provider' - using gemini as fallback");
                $result = ai_call_gemini_vision($apiKey, $model, $prompt, $fileContent, $fileType);
        }

        return $result;
    }
}

/**
 * Call Gemini Vision API
 */
if (!function_exists('ai_call_gemini_vision')) {
    function ai_call_gemini_vision(string $apiKey, string $model, string $prompt, string $fileContent, string $fileType): array {
        $apiUrl = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        // Build multipart request for file upload
        $boundary = uniqid();
        $base64Content = base64_encode($fileContent);
        $mimeType = $fileType === 'application/pdf' ? 'application/pdf' :
                   (strpos($fileType, 'image/') === 0 ? $fileType : 'image/jpeg');

        $content = [
            'role' => 'user',
            'parts' => [
                ['text' => $prompt],
                [
                    'inline_data' => [
                        'mime_type' => $mimeType,
                        'data' => $base64Content
                    ]
                ]
            ]
        ];

        $payload = ['contents' => [$content]];

        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $ch = curl_init($apiUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'x-goog-api-key: ' . $apiKey
            ]);
            curl_setopt($ch, CURLOPT_TIMEOUT, 60);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);

            if ($httpCode === 200) {
                $apiResult = json_decode($response, true);
                $raw = $apiResult['candidates'][0]['content']['parts'][0]['text'] ?? '';
                $cleaned = clean_ai_response($raw);
                return [
                    'success' => true,
                    'response' => $cleaned,
                    'raw_response' => $raw
                ];
            }

            if ($httpCode === 503 || $httpCode === 429) sleep(1);
        }

        return [
            'success' => false,
            'error' => "Gemini Vision API gagal (HTTP {$httpCode}): " . ($response ?: $curlError),
            'raw_response' => $response ?: '',
            'http_code' => $httpCode
        ];
    }
}

/**
 * Call OpenAI Vision API (GPT-4V)
 */
if (!function_exists('ai_call_openai_vision')) {
    function ai_call_openai_vision(string $apiKey, string $model, string $prompt, string $fileContent, string $fileType): array {
        $apiUrl = "https://api.openai.com/v1/chat/completions";

        $mimeType = $fileType === 'application/pdf' ? 'application/pdf' :
                   (strpos($fileType, 'image/') === 0 ? $fileType : 'image/jpeg');
        $base64Image = base64_encode($fileContent);

        $payload = [
            'model' => $model,
            'messages' => [
                [
                    'role' => 'user',
                    'content' => [
                        ['type' => 'text', 'text' => $prompt],
                        ['type' => 'image_url', 'image_url' => ['url' => "data:" . $mimeType . ";base64," . $base64Image]]
                    ]
                ]
            ],
            'temperature' => 0.3,
            'max_tokens' => 4096,
            'response_format' => ['type' => 'json_object']
        ];

        $ch = curl_init($apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200) {
            $apiResult = json_decode($response, true);
            $raw = $apiResult['choices'][0]['message']['content'] ?? '';
            $cleaned = clean_ai_response($raw);
            return [
                'success' => true,
                'response' => $cleaned,
                'raw_response' => $raw
            ];
        }

        return [
            'success' => false,
            'error' => "OpenAI Vision API gagal (HTTP {$httpCode}): " . ($response ?: 'No response'),
            'raw_response' => $response ?: '',
            'http_code' => $httpCode
        ];
    }
}

/**
 * Call Groq Vision API
 */
if (!function_exists('ai_call_groq_vision')) {
    function ai_call_groq_vision(string $apiKey, string $model, string $prompt, string $fileContent, string $fileType): array {
        $apiUrl = "https://api.groq.com/openai/v1/chat/completions";

        $mimeType = $fileType === 'application/pdf' ? 'application/pdf' :
                   (strpos($fileType, 'image/') === 0 ? $fileType : 'image/jpeg');
        $base64Image = base64_encode($fileContent);

        $payload = [
            'model' => $model,
            'messages' => [
                [
                    'role' => 'user',
                    'content' => [
                        ['type' => 'text', 'text' => $prompt],
                        ['type' => 'image_url', 'image_url' => ['url' => "data:" . $mimeType . ";base64," . $base64Image]]
                    ]
                ]
            ],
            'temperature' => 0.3,
            'max_tokens' => 4096
        ];

        $ch = curl_init($apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200) {
            $apiResult = json_decode($response, true);
            $raw = $apiResult['choices'][0]['message']['content'] ?? '';
            $cleaned = clean_ai_response($raw);
            return [
                'success' => true,
                'response' => $cleaned,
                'raw_response' => $raw
            ];
        }

        return [
            'success' => false,
            'error' => "Groq Vision API gagal (HTTP {$httpCode}): " . ($response ?: 'No response'),
            'raw_response' => $response ?: '',
            'http_code' => $httpCode
        ];
    }
}

/**
 * Get open PO items for matching
 * @return array List of open PO items with details
 */
if (!function_exists('get_open_po_items_for_matching')) {
    function get_open_po_items_for_matching($db): array {
        // [FIX 2026-12-17] Updated to match actual DB schema:
        // - po_items.unit is VARCHAR (code like "PCS", "KG"), not bigint ID
        // - m_unit.code column does not exist, use poi.unit as UOM
        // - budget_items has no work_package_id column
        // - materials.material_name (not materials.name)
        // - m_suppliers.name (not m_suppliers.supplier_name)
        $sql = "
            SELECT
                poi.id AS po_item_id,
                po.po_number AS po_no,
                po.id AS po_id,
                m.material_code AS item_code,
                m.material_name AS item_name,
                poi.qty,
                poi.unit_price,
                COALESCE(NULLIF(poi.unit, ''), 'pcs') AS uom,
                po.supplier_id,
                sup.name AS supplier_name,
                poi.budget_item_id,
                NULL AS work_package_id,
                NULL AS work_package_no,
                bi.project_id,
                pr.name AS project_name
            FROM po_items poi
            JOIN purchase_orders po ON po.id = poi.po_id
            JOIN materials m ON m.id = poi.material_id
            LEFT JOIN m_suppliers sup ON sup.id = po.supplier_id
            LEFT JOIN budget_items bi ON bi.id = poi.budget_item_id
            LEFT JOIN projects pr ON pr.id = bi.project_id
            WHERE po.status IN ('Disetujui', 'Approved', 'Selesai')
            AND poi.qty > 0
            ORDER BY po.po_number, poi.id
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}

// ============================================================================
// END OF AI CLIENT - Extended for Vision API
// ============================================================================

if (!function_exists("ai_request_with_failover")) {
    function ai_request_with_failover($db, string $module_code, string $prompt, array $options = [], int $user_id = 0): array {
        $st = $db->query("SELECT * FROM ai_provider_config WHERE is_active = true ORDER BY CASE provider_code WHEN 'gemini' THEN 1 WHEN 'groq' THEN 2 WHEN 'openai' THEN 3 ELSE 4 END, updated_at DESC");
        $providers = $st ? $st->fetchAll(PDO::FETCH_ASSOC) : [];
        if (!$providers) {
            return ["success" => false, "response" => "", "provider" => "", "model" => "", "error" => "Tidak ada provider AI yang aktif di menu Konfigurasi AI (router?id=173)."];
        }
        $errors = [];
        foreach ($providers as $cfg) {
            $pCode = $cfg["provider_code"];
            $model = $options["model"] ?? $cfg["default_model"] ?? "";
            $temp = (float)($options["temperature"] ?? $cfg["temperature"] ?? 0.3);
            $maxTok = max((int)($options["max_tokens"] ?? 0), (int)($cfg["max_tokens"] ?? 4096));
            if ($pCode === "gemini" && $maxTok < 32768) $maxTok = 32768;
            if ($pCode !== "gemini" && $maxTok < 8192) $maxTok = 8192;
            $tout = max((int)($options["timeout"] ?? 0), (int)($cfg["timeout_sec"] ?? 45));
            $encKey = $cfg["api_key_encrypted"] ?? "";
            $apiKey = !empty($encKey) ? ai_decrypt_api_key($encKey) : "";
            if (empty($apiKey)) {
                $envMap = ["gemini" => "GOOGLE_API_KEY", "openai" => "OPENAI_API_KEY", "groq" => "GROQ_API_KEY", "openrouter" => "OPENROUTER_API_KEY"];
                $apiKey = getenv($envMap[$pCode] ?? (strtoupper($pCode) . "_API_KEY")) ?: "";
            }
            if (empty($apiKey)) { $errors[] = "{$pCode}: API key kosong"; continue; }
            $t0 = microtime(true);
            if ($pCode === "gemini") $res = ai_call_gemini($apiKey, $model, $prompt, $temp, $maxTok, $tout);
            elseif ($pCode === "openai") $res = ai_call_openai($apiKey, $model, $prompt, $temp, $maxTok, $tout, (string)($cfg["base_url"] ?? ""));
            elseif ($pCode === "groq") $res = ai_call_groq($apiKey, $model, $prompt, $temp, $maxTok, $tout);
            elseif ($pCode === "ollama") $res = ai_call_ollama($apiKey, $model, $prompt, $temp, $maxTok, $tout);
            else $res = ai_call_openai($apiKey, $model, $prompt, $temp, $maxTok, $tout, (string)($cfg["base_url"] ?? ""));
            $lat = (int)((microtime(true) - $t0) * 1000);
            ai_log_request($db, ["module_code" => $module_code, "provider_code" => $pCode, "model_used" => $model, "status" => !empty($res["success"]) ? "SUCCESS" : "ERROR", "latency_ms" => $lat, "error_message" => $res["error"] ?? "", "created_by" => $user_id]);
            if (!empty($res["success"]) && trim((string)($res["response"] ?? "")) !== "") {
                return ["success" => true, "response" => clean_ai_response((string)$res["response"]), "provider" => $pCode, "model" => $model, "error" => null, "fallback_notes" => $errors];
            }
            $errors[] = "{$pCode} ({$model}): " . ($res["error"] ?? "Respons kosong");
        }
        return ["success" => false, "response" => "", "provider" => "", "model" => "", "error" => "Semua provider AI gagal merespons:\n- " . implode("\n- ", $errors)];
    }
}
?>
