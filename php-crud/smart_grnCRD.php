<?php
/**
 * Smart GRN Multimodal CRD
 * ============================================================
 * Backend CRUD controller for Smart GRN extraction and matching.
 * Supports: file upload, AI extraction, PO matching, auto-approval
 * Database: proyekGMN_test
 * ============================================================

require_once __DIR__ . '/../php-func/user.valid.php';
require_once __DIR__ . '/../php-func/function.all.php';
require_once __DIR__ . '/../php-func/smart_grn_parser.php';

session_start();
header('Content-Type: application/json');

// Error handling
$task = $_REQUEST['task'] ?? '';
$db = new crud();

// Security: Validate session
if (empty($_SESSION['user_id']) || !is_numeric($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesi berakhir, silakan login kembali.']);
    exit;
}

$grnAccess = (int)($_SESSION['FormAccess'] ?? 0);
$requiredAccess = 1;
if (in_array($task, ['create', 'update', 'delete'], true)) $requiredAccess = 2;
if ($grnAccess < $requiredAccess) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Hak akses tidak mencukupi.']);
    exit;
}

// Helper function for database errors
function grnPgOrFail($result, $context = '') {
    if ($result === false) {
        $err = pg_last_error();
        error_log('[smart_grnCRD] ' . $context . ': ' . $err);
        throw new Exception('Terjadi kesalahan database. Silakan hubungi administrator.');
    }
    return $result;
}

try {
    switch ($task) {

        // READ: Get all extractions
        case 'read':
            $sql = "
                SELECT e.id, e.grn_no, e.po_id, p.po_number AS po_no,
                       e.supplier_id, e.supplier_name, e.delivery_note_no,
                       e.delivery_date, e.file_path, e.file_type,
                       e.ai_provider, e.ai_model,
                       e.match_status, e.total_amount, e.discrepancy_notes,
                       e.approval_status, e.approved_by, e.approved_at,
                       e.created_by, e.created_at, e.updated_at
                FROM grn_ai_extractions e
                LEFT JOIN purchase_orders p ON p.id = e.po_id
                ORDER BY e.created_at DESC
                LIMIT 100
            ";
            $result = $db->query($sql);
            grnPgOrFail($result);
            $rows = [];
            while ($row = pg_fetch_assoc($result)) {
                $rows[] = $row;
            }
            echo json_encode(['success' => true, 'totalCount' => count($rows), 'data' => $rows]);
            break;

        // LIST: Get open PO items for matching
        case 'get_open_po':
            $sql = "
                SELECT poi.id, po.po_number, m.material_code, m.name AS item_name,
                       poi.qty, poi.unit_price, poi.uom,
                       sup.name AS supplier_name, po.supplier_id,
                       (SELECT COALESCE(SUM(gd.qty_received), 0)
                        FROM grn_dtl gd
                        JOIN grn_hdr ghdr ON ghdr.id = gd.grn_hdr_id
                        WHERE gd.po_item_id = poi.id AND ghdr.status != 'cancelled') AS already_received,
                       poi.qty - COALESCE((SELECT SUM(gd.qty_received)
                        FROM grn_dtl gd
                        JOIN grn_hdr ghdr ON ghdr.id = gd.grn_hdr_id
                        WHERE gd.po_item_id = poi.id AND ghdr.status != 'cancelled'), 0) AS remaining_qty
                FROM po_items poi
                JOIN purchase_orders po ON po.id = poi.po_id
                JOIN materials m ON m.id = poi.material_id
                LEFT JOIN m_suppliers sup ON sup.id = po.supplier_id
                WHERE po.status IN ('Disetujui', 'Approved', 'Selesai')
                AND poi.qty > 0
                ORDER BY po.po_number
                LIMIT 500
            ";
            $result = $db->query($sql);
            grnPgOrFail($result);
            $rows = [];
            while ($row = pg_fetch_assoc($result)) {
                $rows[] = $row;
            }
            echo json_encode(['success' => true, 'totalCount' => count($rows), 'data' => $rows]);
            break;

        // UPLOAD: Handle file upload
        case 'upload_file':
            if (!isset($_FILES['document']) || $_FILES['document']['error'] !== UPLOAD_ERR_OK) {
                echo json_encode(['success' => false, 'message' => 'Gagal mengunggah file.']);
                exit;
            }

            $uploadResult = upload_grn_file($_FILES['document'], $_SESSION['user_id']);
            if (!$uploadResult['success']) {
                echo json_encode(['success' => false, 'message' => $uploadResult['error']]);
                exit;
            }

            echo json_encode(['success' => true, 'path' => $uploadResult['path']]);
            break;

        // CREATE: Process extraction and save
        case 'create':
            $jsonInput = $_REQUEST['extraction_data'] ?? '';
            $poId = (int)($_REQUEST['po_id'] ?? 0);
            $grnNo = $_REQUEST['grn_no'] ?? null;

            if (empty($jsonInput)) {
                echo json_encode(['success' => false, 'message' => 'Data ekstraksi tidak ditemukan']);
                exit;
            }

            $extractedData = json_decode($jsonInput, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                echo json_encode(['success' => false, 'message' => 'JSON invalid: ' . json_last_error_msg()]);
                exit;
            }

            // Get supplier info from PO if not in extraction
            if ($poId > 0) {
                $supRes = $db->query("SELECT supplier_id, supplier_name FROM purchase_orders WHERE id = $poId");
                grnPgOrFail($supRes);
                $poRow = pg_fetch_assoc($supRes);
                if ($poRow) {
                    if (empty($extractedData['supplier_name'])) {
                        $extractedData['supplier_name'] = $poRow['supplier_name'];
                    }
                }
            }

            // Match with PO
            $extractedItems = $extractedData['items'] ?? [];
            $matchResult = match_extracted_with_po($extractedItems, $db);
            $matchedItems = $matchResult['matched_items'];
            $discrepancies = $matchResult['discrepancies'];

            $matchStatus = calculate_match_status($discrepancies);
            $totalAmount = calculate_total_amount($matchedItems);
            $discrepancyNotes = generate_discrepancy_notes($discrepancies);
            $approvalStatus = ($matchStatus === 'MATCHED') ? 'AUTO_APPROVED' : 'PENDING_APPROVAL';

            // Start transaction
            $db->beginTransaction();

            try {
                // Insert extraction record
                $insertSql = "
                    INSERT INTO grn_ai_extractions
                        (grn_no, po_id, po_no, supplier_id, supplier_name,
                         delivery_note_no, delivery_date, file_path, file_type,
                         ai_provider, ai_model, raw_ai_json, extracted_json,
                         match_status, total_amount, discrepancy_notes, approval_status,
                         created_by, created_at, updated_at)
                    VALUES
                        (:grn_no, :po_id, :po_no, :supplier_id, :supplier_name,
                         :delivery_note_no, :delivery_date, :file_path, :file_type,
                         :ai_provider, :ai_model, :raw_ai_json, :extracted_json,
                         :match_status, :total_amount, :discrepancy_notes, :approval_status,
                         :created_by, NOW(), NOW())
                    RETURNING id
                ";

                $stmt = $db->prepare($insertSql);
                $stmt->execute([
                    ':grn_no' => $grnNo ?: ('GRN-AI-' . date('ym') . '-' . str_pad((int)pg_fetch_result($db->query("SELECT COALESCE(MAX(id), 0) FROM grn_ai_extractions"), 0, 0) + 1, 5, '0', STR_PAD_LEFT)),
                    ':po_id' => $poId,
                    ':po_no' => $extractedData['po_reference'] ?? null,
                    ':supplier_id' => $extractedData['supplier_id'] ?? null,
                    ':supplier_name' => $extractedData['supplier_name'] ?? null,
                    ':delivery_note_no' => $extractedData['delivery_note_no'] ?? null,
                    ':delivery_date' => $extractedData['delivery_date'] ?? null,
                    ':file_path' => $_REQUEST['file_path'] ?? null,
                    ':file_type' => pathinfo($_REQUEST['file_path'] ?? '', PATHINFO_EXTENSION),
                    ':ai_provider' => $_REQUEST['ai_provider'] ?? 'gemini',
                    ':ai_model' => $_REQUEST['ai_model'] ?? 'gemini-1.5-pro',
                    ':raw_ai_json' => json_encode($extractedData),
                    ':extracted_json' => json_encode($extractedData),
                    ':match_status' => $matchStatus,
                    ':total_amount' => $totalAmount,
                    ':discrepancy_notes' => $discrepancyNotes ?: null,
                    ':approval_status' => $approvalStatus,
                    ':created_by' => $_SESSION['user_id']
                ]);

                $extractionId = pg_fetch_result($stmt, 0, 'id');

                // Insert matched items
                foreach ($matchedItems as $item) {
                    $itemSql = "
                        INSERT INTO grn_ai_extraction_items
                            (extraction_id, po_item_id, item_code,
                             item_name_extracted, item_name_matched,
                             qty_po, qty_extracted, qty_received,
                             uom, unit_price, line_total,
                             match_flag, confidence_score)
                        VALUES
                            (:extraction_id, :po_item_id, :item_code,
                             :item_name_extracted, :item_name_matched,
                             :qty_po, :qty_extracted, :qty_received,
                             :uom, :unit_price, :line_total,
                             :match_flag, :confidence_score)
                    ";
                    $itemStmt = $db->prepare($itemSql);
                    $itemStmt->execute([
                        ':extraction_id' => $extractionId,
                        ':po_item_id' => $item['po_item_id'],
                        ':item_code' => $item['item_code'],
                        ':item_name_extracted' => $item['item_name_extracted'],
                        ':item_name_matched' => $item['item_name_matched'],
                        ':qty_po' => $item['po_qty'],
                        ':qty_extracted' => $item['extracted_qty'],
                        ':qty_received' => $item['qty_received'],
                        ':uom' => $item['uom'],
                        ':unit_price' => $item['unit_price'],
                        ':line_total' => $item['line_total'] ?? ($item['extracted_qty'] * $item['unit_price']),
                        ':match_flag' => $item['match_flag'],
                        ':confidence_score' => $item['confidence_score']
                    ]);
                }

                $db->commit();

                // Create approval queue entry if needed
                $queueEntry = null;
                if ($approvalStatus === 'PENDING_APPROVAL') {
                    $seqSql = "
                        INSERT INTO approval_queue
                            (module_code, ref_table, ref_id, payload_json,
                             status, current_level, required_max_level, requested_by)
                        VALUES
                            ('GRN_AI', 'grn_ai_extractions', :ref_id, :payload,
                             'PENDING', 1, 1, :requested_by)
                        RETURNING id
                    ";
                    $seqStmt = $db->prepare($seqSql);
                    $seqStmt->execute([
                        ':ref_id' => $extractionId,
                        ':payload' => json_encode([
                            'grn_no' => $grnNo,
                            'supplier_name' => $extractedData['supplier_name'],
                            'total_amount' => $totalAmount,
                            'match_status' => $matchStatus,
                            'discrepancies' => $discrepancies
                        ]),
                        ':requested_by' => $_SESSION['user_id']
                    ]);
                    $queueEntry = pg_fetch_result($seqStmt, 0, 'id');

                    // Update extraction with queue_id
                    $db->query("
                        UPDATE grn_ai_extractions
                        SET approval_queue_id = $queueEntry
                        WHERE id = $extractionId
                    ");
                }

                $msg = "GRN AI extraction disimpan (status: $approvalStatus)";
                if ($matchStatus !== 'MATCHED') {
                    $msg .= '. Item tidak cocok: ' . count($discrepancies) . ' item perlu verifikasi.';
                }

                echo json_encode([
                    'success' => true,
                    'message' => $msg,
                    'id' => (int)$extractionId,
                    'grn_no' => $grnNo,
                    'match_status' => $matchStatus,
                    'approval_status' => $approvalStatus,
                    'total_amount' => $totalAmount,
                    'discrepancies_count' => count($discrepancies),
                    'approval_queue_id' => $queueEntry
                ]);

            } catch (Exception $e) {
                $db->rollback();
                throw $e;
            }

            break;

        // RUN AI EXTRACTION: Process file and save
        case 'run_extraction':
            $filePath = $_REQUEST['file_path'] ?? '';
            $poId = (int)($_REQUEST['po_id'] ?? 0);

            if (empty($filePath)) {
                echo json_encode(['success' => false, 'message' => 'File path tidak diberikan']);
                exit;
            }

            // Run AI extraction
            $fullPath = BASE_PATH . '/' . $filePath;
            if (!file_exists($fullPath)) {
                echo json_encode(['success' => false, 'message' => 'File tidak ditemukan: ' . $filePath]);
                exit;
            }

            $fileMime = mime_content_type($fullPath);
            $prompt = str_replace('{file_info}', $filePath . ' (' . $fileMime . ')', GRN_EXTRACTION_PROMPT);
            $aiResult = ai_vision_extract($db, $fullPath, $prompt);

            if (!$aiResult['success']) {
                echo json_encode(['success' => false, 'message' => 'Ekstraksi AI gagal: ' . ($aiResult['error'] ?? 'Unknown error')]);
                exit;
            }

            // Parse extracted data
            $extractedData = json_decode($aiResult['response'], true);
            if (empty($extractedData) || json_last_error() !== JSON_ERROR_NONE) {
                echo json_encode(['success' => false, 'message' => 'Response AI bukan JSON valid']);
                exit;
            }

            echo json_encode([
                'success' => true,
                'message' => 'Ekstraksi AI berhasil',
                'data' => $extractedData
            ]);
            break;

        // UPDATE: Manual correction/verification
        case 'update':
            $id = (int)($_REQUEST['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
                exit;
            }

            // Verify extraction exists
            $checkSql = "SELECT id FROM grn_ai_extractions WHERE id = $id";
            $checkResult = $db->query($checkSql);
            grnPgOrFail($checkResult);
            if (pg_num_rows($checkResult) === 0) {
                echo json_encode(['success' => false, 'message' => 'Data tidak ditemukan']);
                exit;
            }

            // Update fields
            $updateFields = [];
            $updateParams = [];

            if (isset($_REQUEST['remark'])) {
                $updateFields[] = 'remark = :remark';
                $updateParams[':remark'] = $_REQUEST['remark'];
            }

            if (isset($_REQUEST['approval_status'])) {
                $status = $_REQUEST['approval_status'];
                if (!in_array($status, ['AUTO_APPROVED', 'PENDING_APPROVAL', 'APPROVED', 'REJECTED'])) {
                    echo json_encode(['success' => false, 'message' => 'Status approval tidak valid']);
                    exit;
                }
                $updateFields[] = 'approval_status = :approval_status';
                $updateParams[':approval_status'] = $status;
                if ($status === 'APPROVED') {
                    $updateFields[] = 'approved_by = :approved_by';
                    $updateParams[':approved_by'] = $_SESSION['user_id'];
                }
            }

            if (empty($updateFields)) {
                echo json_encode(['success' => false, 'message' => 'Tidak ada field yang akan diupdate']);
                exit;
            }

            $updateFields[] = 'updated_at = NOW()';
            $updateSql = "UPDATE grn_ai_extractions SET " . implode(', ', $updateFields) . " WHERE id = $id";

            $stmt = $db->prepare($updateSql);
            $stmt->execute($updateParams);

            echo json_encode(['success' => true, 'message' => 'Data berhasil diupdate']);
            break;

        // DELETE: Archive (soft delete)
        case 'delete':
            $id = (int)($_REQUEST['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
                exit;
            }

            // Check for dependent records
            $checkSql = "
                SELECT COUNT(*)
                FROM wh_receiving_dtl wrd
                JOIN wh_receiving_hdr wrh ON wrh.id = wrd.wh_receiving_hdr_id
                JOIN grn_dtl gd ON gd.id = wrd.grn_dtl_id
                WHERE gd.po_item_id IN (
                    SELECT po_item_id FROM grn_ai_extraction_items WHERE extraction_id = $id
                )
            ";
            $checkResult = $db->query($checkSql);
            grnPgOrFail($checkResult);
            $hasDependent = (int)pg_fetch_result($checkResult, 0, 0) > 0;

            if ($hasDependent) {
                echo json_encode(['success' => false, 'message' => 'Data memiliki dependensi WH Receiving. Tidak dapat dihapus.']);
                exit;
            }

            // Delete items first
            $db->query("DELETE FROM grn_ai_extraction_items WHERE extraction_id = $id");

            // Delete extraction
            $db->query("DELETE FROM grn_ai_extractions WHERE id = $id");

            echo json_encode(['success' => true, 'message' => 'Data berhasil dihapus']);
            break;

        // GET: Get single extraction detail
        case 'get':
            $id = (int)($_REQUEST['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
                exit;
            }

            $sql = "
                SELECT e.*, array_agg(
                    json_build_object(
                        'id', i.id,
                        'po_item_id', i.po_item_id,
                        'item_code', i.item_code,
                        'item_name_extracted', i.item_name_extracted,
                        'item_name_matched', i.item_name_matched,
                        'qty_po', i.qty_po,
                        'qty_extracted', i.qty_extracted,
                        'qty_received', i.qty_received,
                        'uom', i.uom,
                        'unit_price', i.unit_price,
                        'line_total', i.line_total,
                        'match_flag', i.match_flag,
                        'confidence_score', i.confidence_score
                    )
                ) AS items
                FROM grn_ai_extractions e
                LEFT JOIN grn_ai_extraction_items i ON i.extraction_id = e.id
                WHERE e.id = $id
                GROUP BY e.id
            ";

            $result = $db->query($sql);
            grnPgOrFail($result);
            $row = pg_fetch_assoc($result);

            if (!$row) {
                echo json_encode(['success' => false, 'message' => 'Data tidak ditemukan']);
                exit;
            }

            echo json_encode(['success' => true, 'data' => $row]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Task tidak dikenali: ' . $task]);
    }

} catch (Exception $e) {
    error_log('[smart_grnCRD] Error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

// ============================================================================
// END OF SMART GRN CRD
// ============================================================================
?>
