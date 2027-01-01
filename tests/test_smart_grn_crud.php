<?php
/**
 * Smart GRN API E2E Test
 * Tests the CRD endpoints and verifies responses
 */

require_once __DIR__ . '/../php-func/function.all.php';

$baseUrl = 'http://127.0.0.1/rab-project/dev/php-crud/smart_grnCRD.php';
$testResults = [];

// Test 1: Session check - should return 401 without session
echo "=== Test 1: Session Required (Expected: 401) ===\n";
$ch = curl_init($baseUrl);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(['task' => 'read']));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode === 401) {
    echo "✓ PASS: Returns 401 without session\n";
    $testResults[] = ['test' => 'session_required', 'status' => 'PASS'];
} else {
    echo "✗ FAIL: Expected 401, got $httpCode\n";
    $testResults[] = ['test' => 'session_required', 'status' => 'FAIL', 'code' => $httpCode];
}

// Test 2: JSON parse check
echo "\n=== Test 2: JSON Response Format ===\n";
$decoded = json_decode($response, true);
if (json_last_error() === JSON_ERROR_NONE) {
    echo "✓ PASS: Response is valid JSON\n";
    if (isset($decoded['success']) && $decoded['success'] === false) {
        echo "✓ PASS: success = false as expected\n";
        $testResults[] = ['test' => 'json_format', 'status' => 'PASS'];
    } else {
        echo "✗ FAIL: Invalid structure\n";
        $testResults[] = ['test' => 'json_format', 'status' => 'FAIL'];
    }
} else {
    echo "✗ FAIL: Invalid JSON - " . json_last_error_msg() . "\n";
    $testResults[] = ['test' => 'json_format', 'status' => 'FAIL', 'error' => json_last_error_msg()];
}

// Test 3: Invalid task check
echo "\n=== Test 3: Invalid Task (Expected: 'Task tidak dikenali') ===\n";
$ch = curl_init($baseUrl);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(['task' => 'invalid_task_xyz']));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
$response = curl_exec($ch);
curl_close($ch);

$decoded = json_decode($response, true);
if (isset($decoded['success']) && $decoded['success'] === false && 
    strpos($decoded['message'], 'Task tidak dikenali') !== false) {
    echo "✓ PASS: Returns proper error for invalid task\n";
    $testResults[] = ['test' => 'invalid_task', 'status' => 'PASS'];
} else {
    echo "✗ FAIL: Unexpected response\n";
    echo "Response: " . json_encode($decoded) . "\n";
    $testResults[] = ['test' => 'invalid_task', 'status' => 'FAIL', 'response' => $decoded];
}

// Test 4: GET task validation
echo "\n=== Test 4: GET Task (Expected: 401 without session) ===\n";
$ch = curl_init($baseUrl);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(['task' => 'get', 'id' => 1]));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode === 401) {
    echo "✓ PASS: Returns 401 without session\n";
    $testResults[] = ['test' => 'get_task_auth', 'status' => 'PASS'];
} else {
    echo "✗ FAIL: Expected 401, got $httpCode\n";
    $testResults[] = ['test' => 'get_task_auth', 'status' => 'FAIL', 'code' => $httpCode];
}

// Output results
echo "\n=== TEST RESULTS SUMMARY ===\n";
foreach ($testResults as $result) {
    $status = $result['status'] === 'PASS' ? '✓' : '✗';
    echo "$status {$result['test']}: {$result['status']}\n";
}

// Save results
file_put_contents(__DIR__ . '/test_smart_grn_result.json', json_encode([
    'timestamp' => date('Y-m-d H:i:s'),
    'results' => $testResults,
    'passed' => count(array_filter($testResults, fn($r) => $r['status'] === 'PASS')),
    'failed' => count(array_filter($testResults, fn($r) => $r['status'] === 'FAIL'))
], JSON_PRETTY_PRINT));

echo "\nResults saved to test_smart_grn_result.json\n";
?>
