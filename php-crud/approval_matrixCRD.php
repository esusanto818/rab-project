<?php
/**
 * php-crud/approval_matrixCRD.php
 * API CRUD untuk Approval Matrix Rules & Queue
 * Menu: Matriks Approval (id=174)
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

        // --- RULES ---

        case 'read_rules':
            $stmt = $db->prepare("SELECT * FROM approval_matrix_rules ORDER BY module_code, approver_level");
            $stmt->execute();
            mpJson(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            break;

        case 'read_one_rule':
            $id = (int)($_REQUEST['id'] ?? 0);
            $stmt = $db->prepare("SELECT * FROM approval_matrix_rules WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                mpJson(['success' => false, 'message' => 'Aturan tidak ditemukan']);
            }
            mpJson(['success' => true, 'data' => $row]);
            break;

        case 'save_rule':
            $id = (int)($_REQUEST['id'] ?? 0);
            $moduleCode = $_REQUEST['module_code'] ?? '';
            $ruleName = $_REQUEST['rule_name'] ?? '';
            $conditionType = $_REQUEST['condition_type'] ?? 'AMOUNT';
            $minValue = (float)($_REQUEST['min_value'] ?? 0);
            $maxValue = $_REQUEST['max_value'] !== '' && $_REQUEST['max_value'] !== null ? (float)$_REQUEST['max_value'] : null;
            $approverLevel = (int)($_REQUEST['approver_level'] ?? 1);
            $allowWa = $_REQUEST['allow_wa_approval'] ?? '0' === '1';
            $allowDesktop = $_REQUEST['allow_desktop_approval'] ?? '1' === '1';
            $isActive = $_REQUEST['is_active'] ?? '0' === '1';

            if (empty($moduleCode) || empty($ruleName)) {
                mpJson(['success' => false, 'message' => 'Modul dan nama aturan wajib diisi']);
            }

            if ($id > 0) {
                $db->update('approval_matrix_rules', [
                    'module_code' => $moduleCode,
                    'rule_name' => $ruleName,
                    'condition_type' => $conditionType,
                    'min_value' => $minValue,
                    'max_value' => $maxValue,
                    'approver_level' => $approverLevel,
                    'allow_wa_approval' => $allowWa ? 't' : 'f',
                    'allow_desktop_approval' => $allowDesktop ? 't' : 'f',
                    'is_active' => $isActive ? 't' : 'f'
                ], "id = {$id}");
                mpJson(['success' => true, 'message' => 'Aturan berhasil diperbarui']);
            } else {
                $db->insert('approval_matrix_rules', [
                    'module_code' => $moduleCode,
                    'rule_name' => $ruleName,
                    'condition_type' => $conditionType,
                    'min_value' => $minValue,
                    'max_value' => $maxValue,
                    'approver_level' => $approverLevel,
                    'allow_wa_approval' => $allowWa ? 't' : 'f',
                    'allow_desktop_approval' => $allowDesktop ? 't' : 'f',
                    'is_active' => $isActive ? 't' : 'f',
                    'created_by' => $_SESSION['user_id'],
                    'created_at' => date('Y-m-d H:i:s')
                ]);
                mpJson(['success' => true, 'message' => 'Aturan berhasil ditambahkan']);
            }
            break;

        case 'delete_rule':
            $id = (int)($_REQUEST['id'] ?? 0);
            $db->delete('approval_matrix_rules', "id = {$id}");
            mpJson(['success' => true, 'message' => 'Aturan berhasil dihapus']);
            break;

        // --- QUEUE ---

        case 'read_queue':
            $stmt = $db->prepare("
                SELECT aq.*, u.login_name AS requester_name
                FROM approval_queue aq
                LEFT JOIN m_user_system u ON u.id = aq.requested_by
                ORDER BY aq.created_at DESC
            ");
            $stmt->execute();
            mpJson(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            break;

        case 'read_pending':
            $stmt = $db->prepare("
                SELECT aq.*, u.login_name AS requester_name
                FROM approval_queue aq
                LEFT JOIN m_user_system u ON u.id = aq.requested_by
                WHERE aq.status = 'PENDING' AND aq.token_expires_at > NOW()
                ORDER BY aq.created_at DESC
            ");
            $stmt->execute();
            mpJson(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            break;

        case 'approve':
            // Simplified approval - in production, use approval_engine.php properly
            $queueId = (int)($_REQUEST['queue_id'] ?? 0);
            $note = $_REQUEST['note'] ?? 'Disetujui via Desktop';

            $stmt = $db->prepare("
                UPDATE approval_queue
                SET status = 'APPROVED', decided_by = :decided_by, decided_channel = 'DESKTOP',
                    decided_note = :note, decided_at = NOW()
                WHERE id = :id AND status = 'PENDING'
            ");
            $stmt->execute([
                ':decided_by' => $_SESSION['user_id'],
                ':note' => $note,
                ':id' => $queueId
            ]);

            if ($stmt->rowCount() > 0) {
                mpJson(['success' => true, 'message' => 'Approval berhasil']);
            } else {
                mpJson(['success' => false, 'message' => 'Tidak ada yang dapat disetujui']);
            }
            break;

        case 'reject':
            $queueId = (int)($_REQUEST['queue_id'] ?? 0);
            $note = $_REQUEST['note'] ?? 'Ditolak';

            $stmt = $db->prepare("
                UPDATE approval_queue
                SET status = 'REJECTED', decided_by = :decided_by, decided_channel = 'DESKTOP',
                    decided_note = :note, decided_at = NOW()
                WHERE id = :id AND status = 'PENDING'
            ");
            $stmt->execute([
                ':decided_by' => $_SESSION['user_id'],
                ':note' => $note,
                ':id' => $queueId
            ]);

            if ($stmt->rowCount() > 0) {
                mpJson(['success' => true, 'message' => 'Approval ditolak']);
            } else {
                mpJson(['success' => false, 'message' => 'Tidak ada yang dapat ditolak']);
            }
            break;

        default:
            mpJson(['success' => false, 'message' => 'Task tidak dikenal']);
    }

} catch (Exception $e) {
    error_log('[approval_matrixCRD] Error: ' . $e->getMessage());
    mpJson(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
