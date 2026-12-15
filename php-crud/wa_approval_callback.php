<?php
/**
 * php-crud/wa_approval_callback.php
 * ============================================================
 * Callback endpoint untuk approval via WhatsApp
 * URL: /api/wa/callback?token=...&action=approve|reject
 * ============================================================
 */
require_once __DIR__ . '/../php-func/function.all.php';

header('Content-Type: application/json');

// Log untuk audit trail
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function logWaCallback($db, $token, $action, $data) {
    error_log("[WA_CALLBACK] token={$token} action={$action} data=" . json_encode($data));
}

try {
    $token = $_GET['token'] ?? $_POST['token'] ?? '';
    $action = $_GET['action'] ?? $_POST['action'] ?? '';
    $note = $_GET['note'] ?? $_POST['note'] ?? 'Disetujui via WhatsApp';

    // Validasi input
    if (empty($token) || strlen($token) !== 64) {
        logWaCallback($db, $token, 'invalid_token', $_POST);
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Token tidak valid']);
        exit;
    }

    if (!in_array($action, ['approve', 'reject'], true)) {
        logWaCallback($db, $token, 'invalid_action', $_POST);
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Action tidak valid']);
        exit;
    }

    $db = new crud();

    // Set app.username untuk audit trail
    if (isset($_SESSION['username'])) {
        $db->query("SELECT set_config('app.username', '" . pg_escape_string($db, $_SESSION['username']) . "', true)");
    }

    // Dapatkan approval record
    $stmt = $db->prepare("
        SELECT aq.*, u.employee_name AS approver_name
        FROM approval_queue aq
        LEFT JOIN m_user u ON u.id = aq.requested_by
        WHERE aq.approval_token = :token
          AND aq.status = 'PENDING'
          AND aq.token_expires_at > NOW()
          AND aq.allow_wa_approval = 't' OR aq.allow_wa_approval IS NULL
        FOR UPDATE
    ");
    $stmt->execute([':token' => $token]);
    $approval = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$approval) {
        logWaCallback($db, $token, 'not_found', $_POST);
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Approval tidak ditemukan atau sudah kadaluarsa']);
        exit;
    }

    // Proses approval/reject
    $status = $action === 'approve' ? 'APPROVED' : 'REJECTED';
    $decidedBy = $_SESSION['user_id'] ?? 0;

    // Jika ada user diwa_approval atau diatur di profile
    $waUserId = null;
    if (!empty($_POST['user_id'])) {
        $waUserId = (int)$_POST['user_id'];
        $decidedBy = $waUserId;
    }

    $stmt = $db->prepare("
        UPDATE approval_queue
        SET status = :status,
            decided_by = :decided_by,
            decided_channel = 'WA',
            decided_note = :note,
            decided_at = NOW()
        WHERE id = :id
    ");

    $stmt->execute([
        ':status' => $status,
        ':decided_by' => $decidedBy,
        ':note' => $note,
        ':id' => $approval['id']
    ]);

    logWaCallback($db, $token, $action, $_POST);

    // Response untuk webhook
    $response = [
        'success' => true,
        'message' => $action === 'approve' ? 'Approval disetujui' : 'Approval ditolak',
        'approval_id' => $approval['id'],
        'status' => $status
    ];

    // Jika ada halaman dashboard yang perlu refresh via websocket/polling
    echo json_encode($response);

} catch (Exception $e) {
    error_log('[wa_approval_callback] Error: ' . $e->getMessage());

    if (isset($db)) {
        logWaCallback($db, $token ?? '', $action ?? '', $_POST);
    }

    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error internal server'
    ]);
}
