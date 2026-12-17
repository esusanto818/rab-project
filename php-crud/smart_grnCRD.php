<?php
/**
 * Smart GRN Multimodal CRD - FINAL VERSION
 * ============================================================
 * Features: AI Vision, PO Auto-Match, 3-Way Match Display, Enhanced Validation
 * Database: proyekGMN_test
 * ============================================================
 */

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

// [FIX 2026-12-17] Extended file validation - case insensitive
function validate_grn_file_extended($file, $userId): array {
    if (!isset($file['tmp_name']) || !isset($file['name'])) {
        return ['success' => false, 'path' => null, 'error' => 'File tidak valid'];
    }

    $originalName = basename($file['name']);
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    // Case-insensitive extension check
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf'];
    if (!in_array($extension, $allowedExtensions, true)) {
        return ['success' => false, 'path' => null, 'error' => "Tipe file tidak didukung: {$extension}. Diizinkan: " . implode(', ', $allowedExtensions)];
    }

    // Validate file size (max 10MB)
    if ($file['size'] > 10 * 1024 * 1024) {
        return ['success' => false, 'path' => null, 'error' => 'File terlalu besar (maks 10MB). Ukuran: ' . round($file['size'] / 1024 / 1024, 2) . 'MB'];
    }

    // Check file content type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    // Extended MIME types (case-insensitive matching not possible for MIME, handled by finfo)
    $allowedMimeTypes = [
        'application/pdf',
        'image/jpeg', 'image/jpg', 'image/pjpeg', 'image/x-png',
        'image/png', 'image/webp', 'image/gif'
    ];

    if (!in_array($mimeType, $allowedMimeTypes, true)) {
        return ['success' => false, 'path' => null, 'error' => "Tipe MIME tidak didukung: {$mimeType}. Ekstensi: {$extension}"];
    }

    // Generate safe filename
    $datePath = date('Y/m');
    $uploadDir = BASE_PATH . '/uploads/smart_grn/' . $datePath;

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $safeFilename = 'grn_' . $userId . '_' . time() . '_' . uniqid() . '.' . $extension;
    $targetPath = $uploadDir . '/' . $safeFilename;

    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => false, 'path' => null, 'error' => 'Gagal menyimpan file'];
    }

    // Return relative path from BASE_PATH
    $relativePath = 'uploads/smart_grn/' . $datePath . '/' . $safeFilename;

    return ['success' => true, 'path' => $relativePath, 'error' => null, 'mime' => $mimeType, 'ext' => $extension];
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
                SELECT poi.id, po.po_number AS po_no,
                       m.material_code, m.material_name AS item_name,
                       poi.qty, poi.unit_price, poi.unit AS uom,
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

        // UPLOAD: Handle file upload with detailed error messages
        case 'upload_file':
            // Check if file was uploaded
            if (!isset($_FILES['document'])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'File belum dipilih']);
                exit;
            }

            $file = $_FILES['document'];

            // Check upload error code
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $errorMessages = [
                    UPLOAD_ERR_INI_SIZE   => 'Ukuran file melebihi batas upload_max_filesize PHP',
                    UPLOAD_ERR_FORM_SIZE  => 'Ukuran file melebihi batas MAX_FILE_SIZE di form',
                    UPLOAD_ERR_PARTIAL    => 'File hanya sebagian yang diunggah',
                    UPLOAD_ERR_NO_FILE    => 'File belum dipilih',
                    UPLOAD_ERR_NO_TMP_DIR => 'Folder temporary tidak tersedia',
                    UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file ke disk',
                    UPLOAD_ERR_EXTENSION  => 'Ekstensi PHP memblokir unggahan'
                ];
                $msg = $errorMessages[$file['error']] ?? 'Gagal mengunggah file (kode error: ' . $file['error'] . ')';
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => $msg, 'error_code' => $file['error']]);
                exit;
            }

            // Use the extended validation function
            $uploadResult = validate_grn_file_extended($file, $_SESSION['user_id']);
            if (!$uploadResult['success']) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => $uploadResult['error'],
                    'mime' => $uploadResult['mime'] ?? null,
                    'extension' => $uploadResult['ext'] ?? null
                ]);
                exit;
            }

            // ExtJS 3.4.1 iframe upload requires text/html content-type
            header('Content-Type: text/html; charset=utf-8');
            echo json_encode([
                'success' => true,
                'path' => $uploadResult['path'],
                'mime' => $uploadResult['mime'],
                'extension' => $uploadResult['extension']
            ]);
            break;

        // CREATE: Process extraction and save
        // [FIX 2026-12-17] PO resolution: AI-extracted reference > Manual input > NULL
        case 'create':
            $jsonInput = $_REQUEST['extraction_data'] ?? '';
            $manualPoId = isset($_REQUEST['po_id']) ? (int)$_REQUEST['po_id'] : null;
            $filePath = $_REQUEST['file_path'] ?? null;

            if (empty($jsonInput)) {
                echo json_encode(['success' => false, 'message' => 'Data ekstraksi tidak ditemukan']);
                exit;
            }

            $extractedData = json_decode($jsonInput, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                echo json_encode(['success' => false, 'message' => 'JSON invalid: ' . json_last_error_msg()]);
                exit;
            }

            // Priority 1: Resolve PO from AI extraction (po_reference) > Manual input > NULL
            $poResult = resolve_po_from_extraction($db, $extractedData, $manualPoId);
            $poId = $poResult['po_id'];  // null or valid int, NEVER 0
            $poNoFromAI = $poResult['po_no'];
            $supplierName = $extractedData['supplier_name'] ?? $poResult['supplier_name'];
            $supplierIdFromPO = $poResult['supplier_id'];

            // Match with PO
            $extractedItems = $extractedData['items'] ?? [];
            $matchResult = match_extracted_with_po($extractedItems, $db);
            $matchedItems = $matchResult['matched_items'];
            $discrepancies = $matchResult['discrepancies'];

            $matchStatus = calculate_match_status($discrepancies);
            $totalAmount = calculate_total_amount($matchedItems);
            $discrepancyNotes = generate_discrepancy_notes($discrepancies);

            // Get next GRN number using sequence
            $grnNoRes = $db->query("SELECT nextval('grn_ai_extractions_id_seq') AS id");
            $nextId = $grnNoRes ? pg_fetch_result($grnNoRes, 0, 'id') : (time());
            $grnNo = 'GRN-AI-' . date('ym') . '-' . str_pad((int)$nextId, 5, '0', STR_PAD_LEFT);

            // Evaluate approval based on rules
            $approvalInfo = evaluate_approval($totalAmount, $matchStatus, $db);
            $approvalStatus = $approvalInfo['status'];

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
                    ':grn_no' => $grnNo,
                    ':po_id' => $poId,  // NULL allowed
                    ':po_no' => $poNoFromAI ?? $extractedData['po_reference'] ?? null,
                    ':supplier_id' => $supplierIdFromPO ?? $extractedData['supplier_id'] ?? null,
                    ':supplier_name' => $supplierName,
                    ':delivery_note_no' => $extractedData['delivery_note_no'] ?? null,
                    ':delivery_date' => $extractedData['delivery_date'] ?? null,
                    ':file_path' => $filePath,
                    ':file_type' => $filePath ? pathinfo($filePath, PATHINFO_EXTENSION) : null,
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

                // Validate extraction ID before proceeding
                if (empty($extractionId)) {
                    $db->rollback();
                    throw new Exception('Gagal mendapatkan ID GRN setelah INSERT - ekstraksi batal');
                }

                // Insert matched items
                foreach ($matchedItems as $item) {
                    $itemSql = "
                        INSERT INTO grn_ai_extraction_items
                            (extraction_id, po_item_id, item_code,
                             item_name_extracted, item_name_matched,
                             qty_po, qty_extracted, qty_received,
                             uom, unit_price,
                             match_flag, confidence_score)
                        VALUES
                            (:extraction_id, :po_item_id, :item_code,
                             :item_name_extracted, :item_name_matched,
                             :qty_po, :qty_extracted, :qty_received,
                             :uom, :unit_price,
                             :match_flag, :confidence_score)
                    ";
                    $itemStmt = $db->prepare($itemSql);
                    $itemStmt->execute([
                        ':extraction_id' => $extractionId,
                        ':po_item_id' => $item['po_item_id'],  // NULL allowed
                        ':item_code' => $item['item_code'],
                        ':item_name_extracted' => $item['item_name_extracted'],
                        ':item_name_matched' => $item['item_name_matched'],
                        ':qty_po' => $item['po_qty'],
                        ':qty_extracted' => $item['extracted_qty'],
                        ':qty_received' => $item['qty_received'] ?? 0,
                        ':uom' => $item['uom'],
                        ':unit_price' => (float)$item['unit_price'],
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
                            'supplier_name' => $supplierName,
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
                    'po_id' => $poId,
                    'po_number' => $poNoFromAI ?? $extractedData['po_reference'] ?? null,
                    'match_status' => $matchStatus,
                    'approval_status' => $approvalStatus,
                    'total_amount' => $totalAmount,
                    'discrepancies_count' => count($discrepancies),
                    'approval_queue_id' => $queueEntry
                ]);

            } catch (Exception $e) {
                if ($db->inTransaction()) {
                    $db->rollback();
                }
                error_log('[smart_grnCRD] Error in create: ' . $e->getMessage());
                throw $e;
            }

            break;

        // RUN AI EXTRACTION: Process file and save
        case 'run_extraction':
            $filePath = $_REQUEST['file_path'] ?? '';
            $poId = (int)($_REQUEST['po_id'] ?? 0);

            if (empty($filePath)) {
                echo json_encode([
                    'success' => false,
                    'message' => 'File path tidak diberikan'
                ]);
                exit;
            }

            // Run AI extraction
            $fullPath = dirname(__DIR__) . '/' . $filePath;
            if (!file_exists($fullPath)) {
                echo json_encode([
                    'success' => false,
                    'message' => 'File tidak ditemukan: ' . $filePath
                ]);
                exit;
            }

            $fileMime = mime_content_type($fullPath);
            $prompt = str_replace('{file_info}', $filePath . ' (' . $fileMime . ')', GRN_EXTRACTION_PROMPT);
            $aiResult = ai_vision_extract($db, $fullPath, $prompt);

            if (!$aiResult['success']) {
                $errorDetail = $aiResult['error'] ?? 'Unknown error';
                $rawResponse = $aiResult['raw_response'] ?? '';
                $responseSnippet = '';
                if (!empty($rawResponse)) {
                    $responseSnippet = ' | Response: ' . substr($rawResponse, 0, 200);
                }
                echo json_encode([
                    'success' => false,
                    'message' => 'Ekstraksi AI gagal: ' . $errorDetail . $responseSnippet,
                    'provider' => $aiResult['provider'] ?? '',
                    'model' => $aiResult['model'] ?? '',
                    'raw_response' => $rawResponse
                ]);
                exit;
            }

            // Parse extracted data
            $extractedData = json_decode($aiResult['response'], true);
            if (empty($extractedData) || json_last_error() !== JSON_ERROR_NONE) {
                $rawResponse = $aiResult['response'] ?? '';
                echo json_encode([
                    'success' => false,
                    'message' => 'Response AI bukan JSON valid: ' . json_last_error_msg(),
                    'raw_response' => $rawResponse,
                    'response_snippet' => substr($rawResponse, 0, 500)
                ]);
                exit;
            }

            echo json_encode([
                'success' => true,
                'message' => 'Ekstraksi AI berhasil',
                'data' => $extractedData,
                'provider' => $aiResult['provider'] ?? '',
                'model' => $aiResult['model'] ?? '',
                'raw_response' => $aiResult['raw_response'] ?? ''
            ]);
            break;

        // UPDATE: Manual correction/verification - only qty_received and discrepancy_notes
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

            // Update discrepancy_notes only - cannot update approval_status via client
            $updateFields = [];
            $updateParams = [];

            if (isset($_REQUEST['discrepancy_notes'])) {
                $updateFields[] = 'discrepancy_notes = :discrepancy_notes';
                $updateParams[':discrepancy_notes'] = $_REQUEST['discrepancy_notes'];
            }

            // Note: Cannot update approval_status - only approval_queue workflow can change status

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

        // DELETE: Archive (soft delete) - only for PENDING_APPROVAL or REJECTED
        case 'delete':
            $id = (int)($_REQUEST['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
                exit;
            }

            // Check status - only allow delete for PENDING_APPROVAL or REJECTED
            $statusSql = "SELECT approval_status, file_path, approval_queue_id FROM grn_ai_extractions WHERE id = $id";
            $statusResult = $db->query($statusSql);
            grnPgOrFail($statusResult);

            if (pg_num_rows($statusResult) === 0) {
                echo json_encode(['success' => false, 'message' => 'Data tidak ditemukan']);
                exit;
            }

            $statusRow = pg_fetch_assoc($statusResult);
            if (!in_array($statusRow['approval_status'], ['PENDING_APPROVAL', 'REJECTED'])) {
                echo json_encode(['success' => false, 'message' => 'Hanya dapat menghapus data dengan status PENDING_APPROVAL atau REJECTED']);
                exit;
            }

            $queueId = $statusRow['approval_queue_id'] ?? null;
            $filePath = $statusRow['file_path'] ?? null;

            // Start transaction
            $db->beginTransaction();

            try {
                // Delete items first (CASCADE)
                $db->query("DELETE FROM grn_ai_extraction_items WHERE extraction_id = $id");

                // Cancel approval queue if exists
                if ($queueId) {
                    $db->query("UPDATE approval_queue SET status = 'CANCELLED', updated_at = NOW() WHERE id = $queueId");
                }

                // Delete file if exists
                if ($filePath) {
                    $fullPath = dirname(__DIR__) . '/' . $filePath;
                    if (file_exists($fullPath)) {
                        unlink($fullPath);
                    }
                }

                // Delete extraction
                $db->query("DELETE FROM grn_ai_extractions WHERE id = $id");

                $db->commit();

                echo json_encode(['success' => true, 'message' => 'Data berhasil dihapus']);
            } catch (Exception $e) {
                if ($db->inTransaction()) {
                    $db->rollback();
                }
                error_log('[smart_grnCRD] Error in delete: ' . $e->getMessage());
                throw $e;
            }

            break;

        // GET: Get single extraction detail
        case 'get':
            $id = (int)($_REQUEST['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
                exit;
            }

            // Get header
            $headerSql = "
                SELECT e.*
                FROM grn_ai_extractions e
                WHERE e.id = $id
            ";
            $headerResult = $db->query($headerSql);
            grnPgOrFail($headerResult);
            $header = pg_fetch_assoc($headerResult);

            if (!$header) {
                echo json_encode(['success' => false, 'message' => 'Data tidak ditemukan']);
                exit;
            }

            // Get items as array (decode JSON from server)
            $items = [];
            $itemsSql = "
                SELECT COALESCE(json_agg(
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
                ), '[]') AS items_json
                FROM grn_ai_extraction_items i
                WHERE i.extraction_id = $id
            ";
            $itemsResult = $db->query($itemsSql);
            if ($itemsResult) {
                $itemsJson = pg_fetch_result($itemsResult, 0, 'items_json');
                $items = $itemsJson ? json_decode($itemsJson, true) : [];
            }

            // Build final response with decoded items array
            $header['items'] = $items;

            echo json_encode(['success' => true, 'data' => $header]);
            break;

        // PREVIEW: Stream file with RBAC check
        case 'preview':
            $filePath = $_REQUEST['file_path'] ?? '';
            if (empty($filePath)) {
                echo json_encode(['success' => false, 'message' => 'File path tidak diberikan']);
                exit;
            }

            // Security: Reject path traversal attempts
            if (strpos($filePath, '..') !== false || strpos($filePath, '//') !== false) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Path tidak valid']);
                exit;
            }

            $fullPath = dirname(__DIR__) . '/' . $filePath;
            if (!file_exists($fullPath)) {
                echo json_encode(['success' => false, 'message' => 'File tidak ditemukan']);
                exit;
            }

            $mimeType = mime_content_type($fullPath);
            header('Content-Type: ' . $mimeType);
            readfile($fullPath);
            exit;

        default:
            echo json_encode(['success' => false, 'message' => 'Task tidak dikenali: ' . $task]);
    }

} catch (Exception $e) {
    error_log('[smart_grnCRD] Error: ' . $e->getMessage());
    $errorMessage = $e->getMessage();
    if (strpos($errorMessage, 'password') !== false || strpos($errorMessage, 'API key') !== false) {
        $errorMessage = 'Kesalahan database/internal. Lihat log server untuk detail.';
    }
    echo json_encode([
        'success' => false,
        'message' => $errorMessage,
        'error_type' => get_class($e)
    ]);
}

// ============================================================================
// END OF SMART GRN CRD
// ============================================================================
?>