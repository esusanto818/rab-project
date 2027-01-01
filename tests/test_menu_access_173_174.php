<?php
/**
 * Test script for menu access verification - Tahap 0 E2E
 * Tests menu IDs 173 (AI Provider Settings) and 174 (Approval Matrix)
 */

session_start();

echo "<pre>";
echo "===========================================\n";
echo "E2E TEST: Menu Access 173 & 174\n";
echo "Date: " . date('Y-m-d H:i:s') . "\n";
echo "===========================================\n\n";

require_once __DIR__ . '/../php-func/function.all.php';

$dbHost = getenv('RAB_DB_HOST') ?: '127.0.0.1';
$dbPort = getenv('RAB_DB_PORT') ?: '5432';
$dbName = getenv('RAB_DB_NAME') ?: 'proyekGMN_test';
$dbUser = getenv('RAB_DB_USER') ?: 'postgres';
$dbPass = getenv('RAB_DB_PASS') ?: '';

try {
    $pdo = new PDO("pgsql:host={$dbHost};port={$dbPort};dbname={$dbName}", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
} catch (Throwable $e) {
    echo "FAIL: Koneksi DB gagal: " . $e->getMessage() . "\n";
    exit(1);
}

// Test 1: Check admin access level for menu 173
echo "[TEST 1] Verify admin database access...\n";

$stmt = $pdo->prepare("SELECT access_level FROM m_user_access_menu WHERE user_id = 83 AND form_id = 173");
$stmt->execute();
$row = $stmt->fetch(PDO::FETCH_ASSOC);
$access173 = $row ? intval($row['access_level']) : 0;

$stmt = $pdo->prepare("SELECT access_level FROM m_user_access_menu WHERE user_id = 83 AND form_id = 174");
$stmt->execute();
$row = $stmt->fetch(PDO::FETCH_ASSOC);
$access174 = $row ? intval($row['access_level']) : 0;

echo "Admin access level for menu 173 (AI Provider): $access173\n";
echo "Admin access level for menu 174 (Approval Matrix): $access174\n";

if ($access173 >= 4 && $access174 >= 4) {
    echo "[PASS] Admin has full CRUD access (level 4) to both menus\n\n";
} else {
    echo "[FAIL] Admin does not have correct access level\n\n";
}

// Test 2: Check approval matrix rules don't have duplicates
echo "[TEST 2] Verify approval_matrix_rules has no duplicates...\n";

$stmt = $pdo->query("SELECT rule_name, COUNT(*) as cnt FROM approval_matrix_rules GROUP BY rule_name");
$rulesData = $stmt->fetchAll(PDO::FETCH_ASSOC);
$duplicates = [];
foreach ($rulesData as $rule) {
    if (intval($rule['cnt']) > 1) {
        $duplicates[] = $rule['rule_name'] . " appears " . $rule['cnt'] . " times";
    }
}

$stmt = $pdo->query("SELECT COUNT(*) as total FROM approval_matrix_rules");
$totalRow = $stmt->fetch(PDO::FETCH_ASSOC);
$total = $totalRow ? intval($totalRow['total']) : 0;

echo "Total rules: $total\n";
if (empty($duplicates)) {
    echo "[PASS] No duplicate rules found\n";
} else {
    echo "[FAIL] Duplicates found: " . implode(", ", $duplicates) . "\n";
}
echo "\n";

// Test 3: Check unique rules
echo "[TEST 3] Verify expected 4 unique approval rules...\n";
$stmt = $pdo->query("SELECT rule_name FROM approval_matrix_rules ORDER BY id");
$allRules = $stmt->fetchAll(PDO::FETCH_ASSOC);
$ruleNames = array_column($allRules, 'rule_name');

$expectedRules = ['GRN Up to 50J', 'GRN Above 50J', 'PO Up to 100J', 'PO Above 100J'];
$match = count(array_diff($expectedRules, $ruleNames)) === 0 && count(array_diff($ruleNames, $expectedRules)) === 0;

if ($match && count($ruleNames) === 4) {
    echo "[PASS] Found expected 4 unique rules:\n";
    foreach ($ruleNames as $r) {
        echo "  - $r\n";
    }
} else {
    echo "[FAIL] Unexpected rules count or content\n";
}
echo "\n";

// Test 4: Check SYS ADMIN (user_id=1) access
echo "[TEST 4] Verify SYS ADMIN access levels...\n";

$stmt = $pdo->prepare("SELECT access_level FROM m_user_access_menu WHERE user_id = 1 AND form_id = 173");
$stmt->execute();
$row = $stmt->fetch(PDO::FETCH_ASSOC);
$sysAdminAccess173 = $row ? intval($row['access_level']) : 0;

$stmt = $pdo->prepare("SELECT access_level FROM m_user_access_menu WHERE user_id = 1 AND form_id = 174");
$stmt->execute();
$row = $stmt->fetch(PDO::FETCH_ASSOC);
$sysAdminAccess174 = $row ? intval($row['access_level']) : 0;

echo "SYS ADMIN access level for menu 173: $sysAdminAccess173\n";
echo "SYS ADMIN access level for menu 174: $sysAdminAccess174\n";

if ($sysAdminAccess173 >= 3 && $sysAdminAccess174 >= 3) {
    echo "[PASS] SYS ADMIN has edit access (level >= 3) to both menus\n\n";
} else {
    echo "[FAIL] SYS ADMIN missing expected access\n\n";
}

// Summary
echo "===========================================\n";
echo "SUMMARY\n";
echo "===========================================\n";
echo "1. Admin access to menu 173 (level $access173): " . ($access173 == 4 ? 'PASS' : 'FAIL') . "\n";
echo "2. Admin access to menu 174 (level $access174): " . ($access174 == 4 ? 'PASS' : 'FAIL') . "\n";
echo "3. No duplicate approval rules: " . (empty($duplicates) ? 'PASS' : 'FAIL') . "\n";
echo "4. Exactly 4 unique approval rules: " . (count($ruleNames) === 4 ? 'PASS' : 'FAIL') . "\n";
echo "5. SYS ADMIN edit access: " . ($sysAdminAccess173 >= 3 && $sysAdminAccess174 >= 3 ? 'PASS' : 'FAIL') . "\n";
echo "===========================================\n";

// Store results for external consumption
file_put_contents(__DIR__ . '/test_menu_access_result.json', json_encode([
    'timestamp' => date('Y-m-d H:i:s'),
    'admin_access_173' => $access173,
    'admin_access_174' => $access174,
    'sysadmin_access_173' => $sysAdminAccess173,
    'sysadmin_access_174' => $sysAdminAccess174,
    'total_rules' => $total,
    'duplicate_rules' => $duplicates,
    'rules' => $ruleNames
], JSON_PRETTY_PRINT));

echo "Results saved to: test_menu_access_result.json\n";
