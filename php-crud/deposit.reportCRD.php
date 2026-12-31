<?php
require_once __DIR__ . '/../php-func/user.valid.php';
require_once __DIR__ . '/../php-func/function.all.php';
require_once __DIR__ . '/../php-class/crudClass.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Session expired.']);
    exit;
}

$db = new crud();
$task = $_POST['task'] ?? $_REQUEST['task'] ?? 'read_summary';
$partyType = strtolower(trim((string)($_POST['party_type'] ?? $_REQUEST['party_type'] ?? 'customer')));

function dep_has_columns($db, string $table, array $cols): bool {
    $st = $db->prepare("SELECT column_name FROM information_schema.columns WHERE table_schema = 'public' AND table_name = :t");
    $st->execute([':t' => $table]);
    $existing = $st->fetchAll(PDO::FETCH_COLUMN);
    if (!$existing) return false;
    foreach ($cols as $c) {
        if (!in_array($c, $existing, true)) return false;
    }
    return true;
}

try {
    if ($task === 'read_summary') {
        $rows = [];
        $grandTotal = 0.0;
        if ($partyType === 'customer') {
            $sql = "SELECT c.id AS party_id, c.name AS party_name,
                           COALESCE(SUM(pp.excess_amount), 0) AS total_in,
                           COALESCE(SUM(pp.deposit_applied), 0) AS total_out,
                           (COALESCE(SUM(pp.excess_amount), 0) - COALESCE(SUM(pp.deposit_applied), 0)) AS current_balance,
                           MAX(pp.payment_date) AS last_movement_date
                      FROM public.project_payments pp
                      JOIN public.clients c ON c.id = pp.client_id
                     WHERE (COALESCE(pp.excess_amount, 0) > 0 OR COALESCE(pp.deposit_applied, 0) > 0)
                     GROUP BY c.id, c.name
                     ORDER BY current_balance DESC, c.name ASC";
            foreach ($db->query($sql)->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $bal = round((float)$r['current_balance'], 2);
                $grandTotal += $bal;
                $rows[] = [
                    'party_id' => (int)$r['party_id'],
                    'party_name' => (string)$r['party_name'],
                    'total_in' => round((float)$r['total_in'], 2),
                    'total_out' => round((float)$r['total_out'], 2),
                    'current_balance' => $bal,
                    'last_movement_date' => $r['last_movement_date'] ? date('d/m/Y', strtotime($r['last_movement_date'])) : '-',
                ];
            }
        }
        else {
            if (dep_has_columns($db, 'supplier_payments', ['supplier_id', 'excess_amount', 'deposit_applied', 'payment_date'])) {
                $sql = "SELECT s.id AS party_id, s.name AS party_name,
                               COALESCE(SUM(sp.excess_amount), 0) AS total_in,
                               COALESCE(SUM(sp.deposit_applied), 0) AS total_out,
                               (COALESCE(SUM(sp.excess_amount), 0) - COALESCE(SUM(sp.deposit_applied), 0)) AS current_balance,
                               MAX(sp.payment_date) AS last_movement_date
                          FROM public.supplier_payments sp
                          JOIN public.suppliers s ON s.id = sp.supplier_id
                         WHERE (COALESCE(sp.excess_amount, 0) > 0 OR COALESCE(sp.deposit_applied, 0) > 0)
                         GROUP BY s.id, s.name
                         ORDER BY current_balance DESC, s.name ASC";
                foreach ($db->query($sql)->fetchAll(PDO::FETCH_ASSOC) as $r) {
                    $bal = round((float)$r['current_balance'], 2);
                    $grandTotal += $bal;
                    $rows[] = [
                        'party_id' => (int)$r['party_id'],
                        'party_name' => (string)$r['party_name'],
                        'total_in' => round((float)$r['total_in'], 2),
                        'total_out' => round((float)$r['total_out'], 2),
                        'current_balance' => $bal,
                        'last_movement_date' => $r['last_movement_date'] ? date('d/m/Y', strtotime($r['last_movement_date'])) : '-',
                    ];
                }
            }
        }
        echo json_encode(['success' => true, 'totalCount' => count($rows), 'data' => $rows, 'grand_total_balance' => round($grandTotal, 2)]);
        exit;
    }

    if ($task === 'read_mutation') {
        $partyId = (int)($_POST['party_id'] ?? $_REQUEST['party_id'] ?? 0);
        if ($partyId <= 0) { echo json_encode(['success' => true, 'data' => []]); exit; }
        $mutations = [];
        if ($partyType === 'customer') {
            $stmt = $db->prepare("SELECT id, payment_date AS raw_date, payment_no AS ref_no, excess_amount, deposit_applied, notes
                                    FROM public.project_payments
                                   WHERE client_id = :pid AND (COALESCE(excess_amount, 0) > 0 OR COALESCE(deposit_applied, 0) > 0)
                                   ORDER BY payment_date ASC, id ASC");
            $stmt->execute([':pid' => $partyId]);
            $running = 0.0;
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $in = round((float)$r['excess_amount'], 2);
                $out = round((float)$r['deposit_applied'], 2);
                $dt = $r['raw_date'] ? date('d/m/Y', strtotime($r['raw_date'])) : '-';
                $note = !empty($r['notes']) ? ' (' . $r['notes'] . ')' : '';
                if ($in > 0) {
                    $running = round($running + $in, 2);
                    $mutations[] = ['journal_date' => $dt, 'ref_no' => $r['ref_no'], 'description' => 'Lebih bayar pembayaran ' . $r['ref_no'] . $note, 'movement' => $in, 'running_balance' => $running];
                }
                if ($out > 0) {
                    $running = round($running - $out, 2);
                    $mutations[] = ['journal_date' => $dt, 'ref_no' => $r['ref_no'], 'description' => 'Pemakaian deposit ' . $r['ref_no'] . $note, 'movement' => -$out, 'running_balance' => $running];
                }
            }
        }
        else {
            if (dep_has_columns($db, 'supplier_payments', ['supplier_id', 'excess_amount', 'deposit_applied', 'payment_date'])) {
                $stmt = $db->prepare("SELECT id, payment_date AS raw_date, payment_no AS ref_no, excess_amount, deposit_applied
                                        FROM public.supplier_payments
                                       WHERE supplier_id = :pid AND (COALESCE(excess_amount, 0) > 0 OR COALESCE(deposit_applied, 0) > 0)
                                       ORDER BY payment_date ASC, id ASC");
                $stmt->execute([':pid' => $partyId]);
                $running = 0.0;
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                    $in = round((float)$r['excess_amount'], 2);
                    $out = round((float)$r['deposit_applied'], 2);
                    $dt = $r['raw_date'] ? date('d/m/Y', strtotime($r['raw_date'])) : '-';
                    if ($in > 0) {
                        $running = round($running + $in, 2);
                        $mutations[] = ['journal_date' => $dt, 'ref_no' => $r['ref_no'], 'description' => 'Deposit supplier ' . $r['ref_no'], 'movement' => $in, 'running_balance' => $running];
                    }
                    if ($out > 0) {
                        $running = round($running - $out, 2);
                        $mutations[] = ['journal_date' => $dt, 'ref_no' => $r['ref_no'], 'description' => 'Pemakaian deposit supplier ' . $r['ref_no'], 'movement' => -$out, 'running_balance' => $running];
                    }
                }
            }
        }
        echo json_encode(['success' => true, 'data' => $mutations]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Task tidak dikenal.']);
} catch (Throwable $e) {
    error_log('[deposit.reportCRD] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Gagal memuat laporan deposit.']);
}
