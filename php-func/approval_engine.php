<?php
/**
 * approval_engine.php - Approval Engine untuk Workflow Berjenjang
 * ============================================================
 * Evaluator & eksekutor untuk approval WA & Desktop
 *
 * Database: proyekGMN_test
 * ============================================================
 */

if (!defined('APPROVAL_ENGINE_VERSION')) define('APPROVAL_ENGINE_VERSION', '1.0.0');

/**
 * Buat antrian approval baru
 *
 * @param PDO $db Koneksi database
 * @param string $module_code Module (GRN, PO, CASH_ADVANCE, dll)
 * @param string $ref_table Tabel referensi
 * @param int $ref_id ID record referensi
 * @param array $payload Data yang perlu disetujui
 * @param int $user_id User yang mengajukan
 * @return array ['success' => bool, 'approval_id' => int|null, 'message' => string]
 */
if (!function_exists('approval_create_queue')) {
    function approval_create_queue($db, string $module_code, string $ref_table, int $ref_id, array $payload, int $user_id): array {
        // Dapatkan rule untuk modul
        $stmtRules = $db->prepare("
            SELECT approver_level, condition_type, min_value, max_value,
                   approver_role_id, approver_user_id, allow_wa_approval, allow_desktop_approval
            FROM approval_matrix_rules
            WHERE module_code = :module AND is_active = true
            ORDER BY approver_level ASC
        ");
        $stmtRules->execute([':module' => $module_code]);
        $rules = $stmtRules->fetchAll(PDO::FETCH_ASSOC);

        if (empty($rules)) {
            return ['success' => false, 'approval_id' => null, 'message' => "Tidak ada aturan approval untuk modul {$module_code}"];
        }

        // Hitung nilai yang dipengaruhi (amount dari payload)
        $amount = $payload['amount'] ?? $payload['total_amount'] ?? 0;
        $requiredLevels = [];

        foreach ($rules as $rule) {
            $match = false;
            switch ($rule['condition_type']) {
                case 'AMOUNT':
                    $minVal = (float)$rule['min_value'];
                    $maxVal = $rule['max_value'] !== null ? (float)$rule['max_value'] : PHP_FLOAT_MAX;
                    if ($amount >= $minVal && $amount < $maxVal) {
                        $match = true;
                    }
                    break;
                case 'ALL':
                    $match = true;
                    break;
            }

            if ($match) {
                $requiredLevels[] = $rule;
            }
        }

        if (empty($requiredLevels)) {
            // Default ke aturan pertama jika tidak ada match
            $requiredLevels = [$rules[0]];
        }

        $requiredMaxLevel = max(array_column($requiredLevels, 'approver_level'));

        // Buat record di approval_queue
        $db->beginTransaction();
        try {
            $stmt = $db->prepare("
                INSERT INTO approval_queue
                    (module_code, ref_table, ref_id, payload_json, current_level, required_max_level,
                     status, requested_by, created_at)
                VALUES
                    (:module_code, :ref_table, :ref_id, CAST(:payload AS jsonb), :current_level, :required_max_level,
                     'PENDING', :requested_by, NOW())
                RETURNING id
            ");

            $stmt->execute([
                ':module_code' => $module_code,
                ':ref_table' => $ref_table,
                ':ref_id' => $ref_id,
                ':payload' => json_encode($payload, JSON_UNESCAPED_UNICODE),
                ':current_level' => 1,
                ':required_max_level' => $requiredMaxLevel,
                ':requested_by' => $user_id
            ]);

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $approvalId = $row ? (int)$row['id'] : 0;

            $db->commit();

            return [
                'success' => true,
                'approval_id' => $approvalId,
                'message' => "Approval dibuat dengan level {$requiredMaxLevel}"
            ];
        } catch (Exception $e) {
            $db->rollBack();
            error_log('[approval_create_queue] ' . $e->getMessage());
            return ['success' => false, 'approval_id' => null, 'message' => 'Gagal membuat approval queue: ' . $e->getMessage()];
        }
    }
}

/**
 * Proses approval (Desktop atau WA)
 *
 * @param PDO $db Koneksi database
 * @param string $approval_token Token sekali pakai
 * @param string $decided_channel 'WA' atau 'DESKTOP'
 * @param int $user_id User yang memutuskan
 * @param string $note Catatan
 * @param bool $approve Ya/Tidak
 * @return array
 */
if (!function_exists('approval_process')) {
    function approval_process($db, string $approval_token, string $decided_channel, int $user_id, string $note = '', bool $approve = true): array {
        // Validasi token
        $channelFilter = $decided_channel === 'WA' ? 'allow_wa_approval' : 'allow_desktop_approval';
        $tokenExpiry = $channelFilter === 'allow_wa_approval' ? '+1 hour' : '+1 day';

        $stmt = $db->prepare("
            SELECT aq.id, aq.module_code, aq.ref_table, aq.ref_id, aq.current_level, aq.required_max_level,
                   aq.payload_json, aq.status,
                   rr.approver_level, rr.allow_wa_approval, rr.allow_desktop_approval
            FROM approval_queue aq
            JOIN approval_matrix_rules rr ON rr.module_code = aq.module_code AND rr.is_active = true
            WHERE aq.approval_token = :token
              AND aq.status = 'PENDING'
              AND aq.token_expires_at > NOW()
              AND (" . ($channelFilter === 'allow_wa_approval' ? "rr.allow_wa_approval = true" : "rr.allow_desktop_approval = true") . ")
            FOR UPDATE
        ");

        $stmt->execute([':token' => $approval_token]);
        $queue = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$queue) {
            return ['success' => false, 'message' => 'Token tidak valid atau approval sudah selesai'];
        }

        // Validasi level approver
        if ($queue['current_level'] !== $queue['approver_level']) {
            return ['success' => false, 'message' => 'Level approval tidak sesuai'];
        }

        $status = $approve ? 'APPROVED' : 'REJECTED';
        $nextLevel = $queue['current_level'] + 1;
        $isFinal = $nextLevel > $queue['required_max_level'];

        if ($isFinal && $approve) {
            $status = 'APPROVED';
        } else if (!$approve) {
            $status = 'REJECTED';
        }

        // Update approval_queue
        $stmtUpdate = $db->prepare("
            UPDATE approval_queue
            SET status = :status, decided_by = :decided_by, decided_channel = :channel,
                decided_note = :note, decided_at = NOW()
            WHERE id = :id
        ");

        $stmtUpdate->execute([
            ':status' => $status,
            ':decided_by' => $user_id,
            ':channel' => $decided_channel,
            ':note' => $note,
            ':id' => $queue['id']
        ]);

        return [
            'success' => true,
            'status' => $status,
            'is_final' => $isFinal && $approve,
            'next_level' => $isFinal ? null : $nextLevel,
            'message' => $approve ? 'Approval berhasil' : 'Approval ditolak'
        ];
    }
}

/**
 * Generate approval token untuk link WA
 */
if (!function_exists('approval_generate_token')) {
    function approval_generate_token(int $queue_id): string {
        $token = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));

        $db = $GLOBALS['db'] ?? null;
        if ($db) {
            $stmt = $db->prepare("
                UPDATE approval_queue
                SET approval_token = :token, token_expires_at = :expires
                WHERE id = :id
            ");
            $stmt->execute([
                ':token' => $token,
                ':expires' => $expiresAt,
                ':id' => $queue_id
            ]);
        }

        return $token;
    }
}

/**
 * Dapatkan daftar approval yang perlu ditangani
 */
if (!function_exists('approval_get_pending')) {
    function approval_get_pending($db, int $user_id = 0, string $module_code = ''): array {
        $sql = "
            SELECT aq.*, u.employee_name AS approver_name
            FROM approval_queue aq
            LEFT JOIN m_user u ON u.id = aq.requested_by
            WHERE aq.status = 'PENDING'
              AND aq.token_expires_at > NOW()
        ";
        $params = [];

        if ($module_code) {
            $sql .= " AND aq.module_code = :module";
            $params[':module'] = $module_code;
        }

        $sql .= " ORDER BY aq.created_at DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

/**
 * Callback WA approval endpoint
 */
if (!function_exists('wa_approval_callback')) {
    function wa_approval_callback($db, array $params): array {
        $token = $params['token'] ?? '';
        $action = $params['action'] ?? 'approve';
        $note = $params['note'] ?? 'Disetujui via WA';

        if (empty($token)) {
            return ['success' => false, 'message' => 'Token tidak ditemukan'];
        }

        return approval_process(
            $db,
            $token,
            'WA',
            $params['user_id'] ?? 0,
            $note,
            $action === 'approve'
        );
    }
}

/**
 * Get approver info untuk approval level
 */
if (!function_exists('approval_get_approver')) {
    function approval_get_approver($db, string $module_code, int $level): ?array {
        $stmt = $db->prepare("
            SELECT ar.*, u.employee_name AS approver_name
            FROM approval_matrix_rules ar
            LEFT JOIN m_user u ON u.id = ar.approver_user_id
            WHERE ar.module_code = :module AND ar.approver_level = :level
        ");
        $stmt->execute([':module' => $module_code, ':level' => $level]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

/**
 * Reset approval (batal/ulang)
 */
if (!function_exists('approval_reset')) {
    function approval_reset($db, int $queue_id, int $user_id): array {
        $stmt = $db->prepare("
            UPDATE approval_queue
            SET status = 'PENDING', current_level = 1, approval_token = NULL,
                token_expires_at = NULL, decided_by = NULL, decided_channel = NULL,
                decided_note = NULL, decided_at = NULL
            WHERE id = :id AND requested_by = :req_by
        ");
        $stmt->execute([':id' => $queue_id, ':req_by' => $user_id]);

        if ($stmt->rowCount() > 0) {
            return ['success' => true, 'message' => 'Approval di-reset'];
        }
        return ['success' => false, 'message' => 'Tidak ada yang di-reset'];
    }
}

// ============================================================================
// END OF APPROVAL ENGINE
// ============================================================================
?>