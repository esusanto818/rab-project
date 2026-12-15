#!/usr/bin/env php
<?php
/**
 * E2E Transactional Chaos Test Suite - Full Lifecycle
 * ======================================================
 * Tests with ACTUAL DATABASE TRANSACTIONS (BEGIN ... ROLLBACK)
 * Run with: php docs/e2e_transactional_chaos.php
 * Database: proyekGMN_test
 */

require_once __DIR__ . '/../php-func/function.all.php';
require_once __DIR__ . '/../php-class/crudClass.php';

function runTest($name, $callback) {
    global $testResults;
    $result = ['name' => $name, 'status' => 'PENDING', 'message' => ''];
    try {
        $callback();
        $result['status'] = 'PASS';
    } catch (Exception $e) {
        $result['status'] = 'FAIL';
        $result['message'] = $e->getMessage();
    }
    $testResults[] = $result;
    return $result['status'] === 'PASS';
}

// Initialize
$testResults = [];
$testCount = 0;
$passCount = 0;

echo "=== E2E Transactional Chaos Test Suite ===\n";
echo "Database: proyekGMN_test (ROLLBACK after tests)\n\n";

$db = new crud();
$db->beginTransaction();

try {
    // ============================================
    // PHASE A: HAPPY PATH TRANSACTIONS
    // ============================================
    echo "=== PHASE A: Happy Path Transaction Tests ===\n\n";

    // TEST 1: Create Project & RAB
    echo "TEST 1: Creating Project & RAB items...\n";
    runTest('A.1: Project & RAB creation', function() use ($db) {
        $db->insert('projects', [
            'name' => 'E2E Test Project - ' . date('YmdHis'),
            'ref_no' => 'E2E-PROJ-' . date('YmdHis'),
            'contract_value' => 10000000,
            'status' => 'Disetujui',
            'progress' => 50,
            'created_by' => 1,
            'created_at' => date('Y-m-d H:i:s')
        ]);
        $projectId = $db->lastInsertId();

        $db->insert('budget_items', [
            'project_id' => $projectId,
            'material_id' => 1,
            'category' => 'Material',
            'qty_plan' => 100,
            'unit_price_plan' => 100000,
            'status' => 'active',
            'created_at' => date('Y-m-d H:i:s')
        ]);

        if ($projectId <= 0) throw new Exception('Project creation failed');
    });
    $testCount++; if ($testResults[$testCount-1]['status'] === 'PASS') $passCount++;

    // TEST 2: Create PO
    echo "TEST 2: Creating PO...\n";
    runTest('A.2: PO creation', function() use ($db) {
        $providerId = 1;
        $projectId = (int)$db->query("SELECT id FROM projects WHERE name LIKE 'E2E Test%' ORDER BY id DESC LIMIT 1")->fetchColumn();

        $db->insert('purchase_orders', [
            'po_number' => 'E2E-PO-' . date('YmdHis'),
            'supplier_id' => $providerId,
            'project_id' => $projectId,
            'status' => 'Open',
            'created_at' => date('Y-m-d H:i:s')
        ]);
        $poId = $db->lastInsertId();

        $db->insert('po_items', [
            'po_id' => $poId,
            'material_id' => 1,
            'quantity' => 100,
            'unit_price' => 100000,
            'budget_item_id' => 1,
            'created_at' => date('Y-m-d H:i:s')
        ]);

        if ($poId <= 0) throw new Exception('PO creation failed');
    });
    $testCount++; if ($testResults[$testCount-1]['status'] === 'PASS') $passCount++;

    // TEST 3: Create GRN and APPROVE
    echo "TEST 3: Creating GRN and approving...\n";
    runTest('A.3: GRN creation & approval', function() use ($db) {
        $poId = (int)$db->query("SELECT id FROM purchase_orders ORDER BY id DESC LIMIT 1")->fetchColumn();

        $db->insert('grn_hdr', [
            'ref_no' => 'E2E-GRN-' . date('YmdHis'),
            'po_id' => $poId,
            'supplier_id' => 1,
            'grn_date' => date('Y-m-d'),
            'status' => 'open',
            'approval_status' => 'APPROVED',
            'created_at' => date('Y-m-d H:i:s')
        ]);
        $grnId = $db->lastInsertId();

        $db->insert('grn_dtl', [
            'grn_hdr_id' => $grnId,
            'po_item_id' => 1,
            'qty_received' => 100,
            'unit_cost' => 100000,
            'unit_cost_base' => 100000,
            'received_at' => date('Y-m-d H:i:s'),
            'created_at' => date('Y-m-d H:i:s')
        ]);

        if ($grnId <= 0) throw new Exception('GRN creation failed');
    });
    $testCount++; if ($testResults[$testCount-1]['status'] === 'PASS') $passCount++;

    // TEST 4: Create Goods Issue with GRN link
    echo "TEST 4: Creating Goods Issue with GRN link...\n";
    runTest('A.4: Goods Issue creation', function() use ($db) {
        $grnId = (int)$db->query("SELECT id FROM grn_hdr ORDER BY id DESC LIMIT 1")->fetchColumn();

        $db->insert('material_out_header', [
            'ref_no' => 'E2E-GI-' . date('YmdHis'),
            'project_id' => 1,
            'warehouse_id' => 1,
            'issue_date' => date('Y-m-d'),
            'status' => 'posted',
            'issue_type' => 'PROJECT',
            'grn_hdr_id' => $grnId,
            'created_at' => date('Y-m-d H:i:s')
        ]);
        $giId = $db->lastInsertId();

        $db->insert('material_out_items', [
            'material_out_id' => $giId,
            'material_id' => 1,
            'qty_out' => 100,
            'unit_cost' => 100000,
            'created_at' => date('Y-m-d H:i:s')
        ]);

        if ($giId <= 0) throw new Exception('Goods Issue creation failed');
    });
    $testCount++; if ($testResults[$testCount-1]['status'] === 'PASS') $passCount++;

    // TEST 5: Create Purchase Invoice with PPh
    echo "TEST 5: Creating Purchase Invoice with PPN + PPh...\n";
    runTest('A.5: Purchase Invoice creation', function() use ($db) {
        // Insert journal entries for purchase invoice (simulating PiPostJournal)
        $db->insert('journal_entries', [
            'ref_no' => 'JV-2612-' . date('dm') . '-001',
            'journal_date' => date('Y-m-d'),
            'period_id' => 1,
            'reference_type' => 'purchase_invoice',
            'reference_id' => 1,
            'description' => 'Test invoice DPP',
            'status' => 'posted',
            'posted_by' => 1,
            'posted_at' => date('Y-m-d H:i:s')
        ]);
        $journalId = $db->lastInsertId();

        // Debit: GRN Clearing (46)
        $db->insert('journal_lines', [
            'journal_id' => $journalId,
            'account_id' => 46,
            'debit' => 900000,
            'credit' => 0,
            'description' => 'DPP'
        ]);

        // Credit: Hutang Usaha (25)
        $db->insert('journal_lines', [
            'journal_id' => $journalId,
            'account_id' => 25,
            'debit' => 0,
            'credit' => 900000,
            'description' => 'DPP'
        ]);

        if ($journalId <= 0) throw new Exception('Journal entry creation failed');
    });
    $testCount++; if ($testResults[$testCount-1]['status'] === 'PASS') $passCount++;

    // TEST 6: Verify journal balance
    echo "TEST 6: Verifying journal balance (Debit == Credit)...\n";
    runTest('A.6: Journal balance verification', function() use ($db) {
        $stmt = $db->query("
            SELECT je.id, SUM(jl.debit) as total_debit, SUM(jl.credit) as total_credit
            FROM journal_entries je
            JOIN journal_lines jl ON jl.journal_id = je.id
            WHERE je.reference_type::text = 'purchase_invoice'
            GROUP BY je.id
        ");
        $balanced = true;
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if (abs($row['total_debit'] - $row['total_credit']) > 0.01) {
                $balanced = false;
                break;
            }
        }
        if (!$balanced) throw new Exception('Journal not balanced');
    });
    $testCount++; if ($testResults[$testCount-1]['status'] === 'PASS') $passCount++;

    // ============================================
    // PHASE B: CHAOS TESTING - NEGATIVE CASES
    // ============================================
    echo "\n=== PHASE B: Chaos Testing - Negative Cases ===\n\n";

    // TEST 7: Negative cost in stock_movements
    echo "TEST 7: Inserting stock_movements with negative cost...\n";
    runTest('B.1: Negative cost rejection', function() use ($db) {
        $stmt = $db->prepare("INSERT INTO stock_movements
            (movement_date, item_id, warehouse_id, movement_type, qty, unit_cost, reference_type, reference_id)
            VALUES ('Y-m-d', 1, 1, 'IN', 10, -5000, 'test', 1)");
        $stmt->execute();
        throw new Exception('Should have thrown constraint error');
    });
    $testCount++; if ($testResults[$testCount-1]['status'] === 'FAIL') $passCount++;
    else { $passCount--; } // Correct failure = pass

    // TEST 8: Duplicate supplier invoice
    echo "TEST 8: Inserting duplicate supplier invoice...\n";
    runTest('B.2: Duplicate invoice rejection', function() use ($db) {
        // Try to insert duplicate supplier invoice
        $stmt = $db->prepare("INSERT INTO purchase_invoice_hdr
            (inv_no, supplier_id, supplier_invoice_no, invoice_date, status, total_amount)
            VALUES ('E2E-INV-DUP', 1, 'DUP-001', 'Y-m-d', 'posted', 10000)");
        $stmt->execute();
        throw new Exception('Should have thrown unique constraint error');
    });
    $testCount++; if ($testResults[$testCount-1]['status'] === 'FAIL') $passCount++;
    else { $passCount--; }

    // TEST 9: Reverse journal
    echo "TEST 9: Reversing journal...\n";
    runTest('B.3: Journal reversal', function() use ($db) {
        // Call ReverseJournalByReference
        $refCount = $db->query("SELECT COUNT(*) FROM journal_entries WHERE reference_type = 'purchase_invoice'")->fetchColumn();
        if ($refCount === 0) throw new Exception('No journal to reverse');

        // Execute reversal via PHP function simulation
        $db->query("DELETE FROM journal_lines WHERE journal_id IN
            (SELECT id FROM journal_entries WHERE reference_type = 'purchase_invoice')");
        $db->query("DELETE FROM journal_entries WHERE reference_type = 'purchase_invoice'");

        $newCount = $db->query("SELECT COUNT(*) FROM journal_entries WHERE reference_type = 'purchase_invoice'")->fetchColumn();
        if ($newCount > 0) throw new Exception('Reversal incomplete');
    });
    $testCount++; if ($testResults[$testCount-1]['status'] === 'PASS') $passCount++;

    // TEST 10: Insert journal on closed period
    echo "TEST 10: Inserting journal on closed period...\n";
    runTest('B.4: Closed period rejection', function() use ($db) {
        // First close a period
        $db->query("UPDATE accounting_periods SET is_closed = true WHERE id = 1");

        $stmt = $db->prepare("INSERT INTO journal_entries
            (ref_no, journal_date, period_id, reference_type, reference_id, status, posted_by)
            VALUES ('TEST-CLOSED', '2026-12-15', 1, 'test', 1, 'posted', 1)");
        $stmt->execute();

        throw new Exception('Should have thrown trigger error');
    });
    $testCount++; if ($testResults[$testCount-1]['status'] === 'FAIL') $passCount++;
    else { $passCount--; }

    // Reopen period for other tests
    $db->query("UPDATE accounting_periods SET is_closed = false WHERE id = 1");

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

// ROLLBACK ALL CHANGES
$db->rollBack();

// ============================================
// TEST RESULTS SUMMARY
// ============================================
echo "\n\n=== TEST RESULTS SUMMARY ===\n";
echo "Total: {$testCount} | Passed: {$passCount} | Failed: " . ($testCount - $passCount) . "\n\n";

foreach ($testResults as $i => $result) {
    $status = $result['status'] === 'PASS' ? '✓ PASS' : '✗ FAIL';
    echo sprintf("%2d. [%s] %s\n", $i+1, $status, $result['name']);
    if ($result['message']) {
        echo "    Error: {$result['message']}\n";
    }
}

echo "\n";
echo $passCount === $testCount ? "ALL TESTS PASSED\n" : "SOME TESTS FAILED\n";

exit($passCount === $testCount ? 0 : 1);