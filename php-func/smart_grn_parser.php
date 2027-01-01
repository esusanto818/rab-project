<?php
/**
 * Smart GRN Parser - AI Vision Helper
 * ============================================================
 * Helper for AI-powered GRN (Goods Receipt Note) extraction and matching.
 * Supports: PDF, JPG, PNG, WEBP files
 * Database: proyekGMN_test
 * ============================================================

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

require_once __DIR__ . '/function.all.php';
require_once __DIR__ . '/ai_client.php';

/**
 * GRN extraction prompt template for AI
 */
if (!defined('GRN_EXTRACTION_PROMPT')) {
    define('GRN_EXTRACTION_PROMPT', '
 Anda adalah asisten AI untuk ekstraksi data Surat Jalan/GRN (Goods Receipt Note).

 File yang akan dianalisis: {file_info}

 Instructions:
   1. Ekstrak SUPPLIER_NAME ( nama perusahaan supplier)
   2. Ekstrak DELIVERY_NOTE_NO (nomor surat jalan / delivery note dari supplier)
   3. Ekstrak DELIVERY_DATE (tanggal penerimaan sesuai surat jalan, format YYYY-MM-DD)
   4. Ekstrak PO_REFERENCE (nomor Purchase Order yang disebutkan)
   5. Ekstrak ITEMS_LIST (daftar barang dengan):
      - ITEM_NAME: nama material/barang
      - QTY: jumlah yang diterima
      - UOM: satuan (pcs, kg, liter, dll)
      - CONDITION_NOTES: catatan tentang kondisi barang (opsional)
      - UNIT_PRICE: harga per unit jika ada (opsional)

 Return hasil dalam format JSON STRUKTURAL dengan struktur:
 {
   "supplier_name": "Nama Supplier",
   "delivery_note_no": "NO-DO-123",
   "delivery_date": "2024-01-15",
   "po_reference": "PO-24-0001",
   "items": [
     {
       "item_name": "Nama Material",
       "qty": 100,
       "uom": "pcs",
       "condition_notes": "",
       "unit_price": 50000
     }
   ]
 }

 Jika tidak dapat mengekstrak informasi, isi dengan null atau string "NOT_FOUND".
');
}

/**
 * Allowed file types for GRN upload
 */
const GRN_ALLOWED_FILE_TYPES = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

/**
 * Secure file upload for GRN documents
 * @param array $file $_FILES entry
 * @param string $userId User ID for folder path
 * @return array ['success' => bool, 'path' => string|null, 'error' => string|null]
 */
function upload_grn_file($file, $userId): array {
    if (!isset($file['tmp_name']) || !isset($file['name'])) {
        return ['success' => false, 'path' => null, 'error' => 'File tidak valid'];
    }

    $originalName = basename($file['name']);
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    if (!in_array($extension, GRN_ALLOWED_FILE_TYPES, true)) {
        return ['success' => false, 'path' => null, 'error' => 'Tipe file tidak didukung: ' . $extension];
    }

    // Validate file size (max 10MB)
    if ($file['size'] > 10 * 1024 * 1024) {
        return ['success' => false, 'path' => null, 'error' => 'File terlalu besar (maks 10MB)'];
    }

    // Check file content type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $allowedMimeTypes = [
        'application/pdf',
        'image/jpeg', 'image/jpg',
        'image/png',
        'image/webp'
    ];

    if (!in_array($mimeType, $allowedMimeTypes, true)) {
        return ['success' => false, 'path' => null, 'error' => 'Tipe MIME tidak didukung'];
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

    return ['success' => true, 'path' => $relativePath, 'error' => null];
}

/**
 * Extract GRN data from uploaded file using AI Vision
 * @param string $filePath Path to uploaded file (relative to BASE_PATH)
 * @param PDO $db Database connection
 * @return array ['success' => bool, 'data' => array|null, 'raw_response' => string, 'error' => string|null]
 */
function extract_grn_data($filePath, $db): array {
    $fullPath = BASE_PATH . '/' . $filePath;

    if (!file_exists($fullPath)) {
        return ['success' => false, 'data' => null, 'raw_response' => '', 'error' => 'File tidak ditemukan'];
    }

    // Prepare prompt with file info
    $fileMime = mime_content_type($fullPath);
    $prompt = str_replace('{file_info}', $filePath . ' (' . $fileMime . ')', GRN_EXTRACTION_PROMPT);

    // Call vision API
    $result = ai_vision_extract($db, $fullPath, $prompt);

    if (!$result['success']) {
        return [
            'success' => false,
            'data' => null,
            'raw_response' => '',
            'error' => $result['error'] ?? 'Ekstraksi AI gagal'
        ];
    }

    // Parse JSON response
    $extractedData = json_decode($result['response'], true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        return [
            'success' => false,
            'data' => null,
            'raw_response' => $result['response'],
            'error' => 'Response AI bukan JSON valid: ' . json_last_error_msg()
        ];
    }

    return [
        'success' => true,
        'data' => $extractedData,
        'raw_response' => $result['response'],
        'error' => null
    ];
}

/**
 * Match extracted items with open PO items
 * @param array $extractedItems Items from AI extraction
 * @param PDO $db Database connection
 * @return array ['matched_items' => array, 'discrepancies' => array]
 */
function match_extracted_with_po(array $extractedItems, $db): array {
    $matchedItems = [];
    $discrepancies = [];

    // Get all open PO items for matching
    $poItems = get_open_po_items_for_matching($db);

    foreach ($extractedItems as $extractedItem) {
        $itemName = trim(strtolower($extractedItem['item_name'] ?? ''));
        $extractedQty = (float)($extractedItem['qty'] ?? 0);

        $bestMatch = null;
        $bestScore = 0;

        foreach ($poItems as $poItem) {
            $poItemName = trim(strtolower($poItem['item_name'] ?? ''));
            $poQty = (float)($poItem['qty'] ?? 0);

            // Calculate match score (simple fuzzy matching)
            $nameSimilar = similar_text($itemName, $poItemName, $score);

            // Boost score if key words match
            $keywords = ['besi', 'bata', 'semen', 'atap', 'logam', 'besi', 'logam'];
            $keywordMatch = 0;
            foreach ($keywords as $kw) {
                if (strpos($itemName, $kw) !== false && strpos($poItemName, $kw) !== false) {
                    $keywordMatch += 10;
                }
            }

            $totalScore = $score + $keywordMatch;

            if ($totalScore > 70 && $totalScore > $bestScore) {
                $bestMatch = $poItem;
                $bestScore = $totalScore;
            }
        }

        if ($bestMatch) {
            $poQty = (float)($bestMatch['qty'] ?? 0);
            // Normalize unit_price - handle string/numeric conversion
            $unitPrice = $bestMatch['unit_price'] ?? 0;
            if (is_string($unitPrice)) {
                $unitPrice = (float)str_replace([',', ' ', 'r', 'p', ','], ['', '', '', '', ''], $unitPrice);
            }
            $unitPrice = (float)$unitPrice;
            $qtyMatch = $extractedQty == $poQty ? 'MATCH' :
                       (abs($extractedQty - $poQty) / max($poQty, $extractedQty, 1) > 0.1 ? 'QTY_DIFF' : 'MATCH');

            $matchedItem = [
                'extraction_item' => $extractedItem,
                'po_item_id' => $bestMatch['po_item_id'],
                'item_code' => $bestMatch['item_code'],
                'item_name_extracted' => $extractedItem['item_name'],
                'item_name_matched' => $bestMatch['item_name'],
                'po_qty' => $poQty,
                'extracted_qty' => $extractedQty,
                'uom' => $bestMatch['uom_code'] ?? 'pcs',
                'unit_price' => $unitPrice,
                'qty_received' => 0, // Initialize for database insert
                'line_total' => null, // Will be calculated if needed
                'match_flag' => $qtyMatch,
                'confidence_score' => round($totalScore / 100, 4)
            ];

            $matchedItems[] = $matchedItem;

            if ($qtyMatch !== 'MATCH') {
                $discrepancies[] = [
                    'po_item_id' => $bestMatch['po_item_id'],
                    'po_no' => $bestMatch['po_no'],
                    'item_name' => $bestMatch['item_name'],
                    'po_qty' => $poQty,
                    'extracted_qty' => $extractedQty,
                    'difference' => $extractedQty - $poQty,
                    'note' => $qtyMatch === 'QTY_DIFF' ? 'Jumlah tidak sama' : 'Item tidak dikenal'
                ];
            }
        } else {
            // Item not found in any PO
            $itemUnitPrice = $extractedItem['unit_price'] ?? 0;
            if (is_string($itemUnitPrice)) {
                $itemUnitPrice = (float)str_replace([',', ' ', 'r', 'p', ','], ['', '', '', '', ''], $itemUnitPrice);
            }
            $matchedItem = [
                'extraction_item' => $extractedItem,
                'po_item_id' => null,
                'item_code' => null,
                'item_name_extracted' => $extractedItem['item_name'],
                'item_name_matched' => null,
                'po_qty' => 0,
                'extracted_qty' => $extractedQty,
                'uom' => $extractedItem['uom'] ?? 'pcs',
                'unit_price' => (float)$itemUnitPrice,
                'qty_received' => 0, // Initialize for database insert
                'line_total' => null, // Will be calculated if needed
                'match_flag' => 'ITEM_UNKNOWN',
                'confidence_score' => 0.1
            ];

            $matchedItems[] = $matchedItem;

            $discrepancies[] = [
                'po_item_id' => null,
                'po_no' => 'N/A',
                'item_name' => $extractedItem['item_name'],
                'po_qty' => 0,
                'extracted_qty' => $extractedQty,
                'difference' => $extractedQty,
                'note' => 'Item tidak ditemukan di dalam PO terbuka'
            ];
        }
    }

    return ['matched_items' => $matchedItems, 'discrepancies' => $discrepancies];
}

/**
 * Calculate match status based on discrepancies
 * @param array $discrepancies List of discrepancies
 * @return string MATCHED, PARTIAL_MISMATCH, or UNMATCHED
 */
function calculate_match_status(array $discrepancies): string {
    if (empty($discrepancies)) {
        return 'MATCHED';
    }

    $hasQtyDiff = false;
    $hasUnknownItem = false;

    foreach ($discrepancies as $d) {
        if ($d['item_name'] === 'N/A' || $d['po_no'] === 'N/A') {
            $hasUnknownItem = true;
        }
        if ($d['difference'] != 0 && $d['po_qty'] > 0) {
            $hasQtyDiff = true;
        }
    }

    if ($hasUnknownItem || $hasQtyDiff) {
        return 'PARTIAL_MISMATCH';
    }

    return 'UNMATCHED';
}

/**
 * Calculate total amount from matched items
 * @param array $matchedItems Matched items with quantities and prices
 * @return float Total amount
 */
function calculate_total_amount(array $matchedItems): float {
    $total = 0;
    foreach ($matchedItems as $item) {
        $total += ($item['extracted_qty'] ?? 0) * ($item['unit_price'] ?? 0);
    }
    return round($total, 2);
}

/**
 * Generate discrepancy notes for database
 * @param array $discrepancies List of discrepancies
 * @return string Combined notes
 */
function generate_discrepancy_notes(array $discrepancies): string {
    $notes = [];
    foreach ($discrepancies as $d) {
        if ($d['difference'] != 0) {
            $notes[] = $d['item_name'] . ': selisih ' . ($d['difference'] > 0 ? '+' : '') . $d['difference'];
        } else {
            $notes[] = $d['item_name'] . ': tidak dikenal di PO';
        }
    }
    return implode('; ', $notes);
}

/**
 * Evaluate approval based on rules
 * @param float $totalAmount Total GRN amount
 * @param string $matchStatus Match status
 * @return array ['status' => string, 'queue_id' => int|null, 'rule_id' => int]
 */
function evaluate_approval($totalAmount, string $matchStatus, $db = null): array {
    if ($db === null && isset($GLOBALS['db'])) {
        $db = $GLOBALS['db'];
    }

    $amount = (float)$totalAmount;

    // Check for discrepancies that require manual approval
    if ($matchStatus === 'PARTIAL_MISMATCH' || $matchStatus === 'UNMATCHED') {
        return ['status' => 'PENDING_APPROVAL', 'queue_id' => null, 'rule_id' => null];
    }

    // Auto-approval based on amount thresholds
    $rules = [
        ['id' => null, 'max' => 50000000, 'status' => 'AUTO_APPROVED', 'approver_level' => 1],
        ['id' => null, 'max' => 500000000, 'status' => 'PENDING_APPROVAL', 'approver_level' => 2],
        ['id' => null, 'max' => 999999999999.99, 'status' => 'PENDING_APPROVAL', 'approver_level' => 3],
    ];

    foreach ($rules as $rule) {
        if ($amount <= $rule['max']) {
            if ($rule['status'] === 'AUTO_APPROVED') {
                return ['status' => 'AUTO_APPROVED', 'queue_id' => null, 'rule_id' => null];
            } else {
                // Create approval queue entry
                return ['status' => 'PENDING_APPROVAL', 'queue_id' => null, 'rule_id' => null];
            }
        }
    }

    return ['status' => 'PENDING_APPROVAL', 'queue_id' => null, 'rule_id' => null];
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

/**
 * Find PO by reference number (from AI extraction)
 * @param PDO $db Database connection
 * @param string|null $poReference PO number from AI extraction (normalized)
 * @return array|null ['po_id' => int, 'po_number' => string, 'supplier_id' => int, 'supplier_name' => string] or null
 */
if (!function_exists('find_po_by_reference')) {
    function find_po_by_reference($db, ?string $poReference): ?array {
        if (empty($poReference)) {
            return null;
        }

        // Normalize: trim whitespace and convert to uppercase for comparison
        $normalizedRef = strtoupper(trim($poReference));

        // Try to find the PO - only match if PO is in valid status
        $sql = "
            SELECT
                po.id AS po_id,
                po.po_number AS po_number,
                po.supplier_id,
                sup.name AS supplier_name
            FROM purchase_orders po
            LEFT JOIN m_suppliers sup ON sup.id = po.supplier_id
            WHERE UPPER(TRIM(po.po_number)) = UPPER(TRIM($1))
            AND po.status IN ('Disetujui', 'Approved', 'Selesai')
            LIMIT 1
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute([$normalizedRef]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }
}

/**
 * Resolve PO ID with priority: AI-extracted > Manual input > NULL
 * @param PDO $db Database connection
 * @param array $extractedData AI extraction data containing po_reference
 * @param int|null $manualPoId PO ID from manual user input (optional)
 * @return array ['po_id' => int|null, 'po_no' => string|null, 'supplier_name' => string|null, 'supplier_id' => int|null]
 */
if (!function_exists('resolve_po_from_extraction')) {
    function resolve_po_from_extraction($db, array $extractedData, ?int $manualPoId = null): array {
        $result = ['po_id' => null, 'po_no' => null, 'supplier_name' => null, 'supplier_id' => null];

        // Priority 1: Get PO reference from AI extraction
        $poReference = $extractedData['po_reference'] ?? null;

        if (!empty($poReference)) {
            // Try to find PO automatically from extracted reference
            $poInfo = find_po_by_reference($db, $poReference);
            if ($poInfo) {
                $result['po_id'] = (int)$poInfo['po_id'];
                $result['po_no'] = $poInfo['po_number'];
                $result['supplier_name'] = $poInfo['supplier_name'];
                $result['supplier_id'] = (int)$poInfo['supplier_id'];
                return $result;
            }
        }

        // Priority 2: Use manual PO input (override) if provided and AI didn't find
        if ($manualPoId !== null && $manualPoId > 0) {
            $sql = "SELECT id, po_number, supplier_id, supplier_name FROM purchase_orders WHERE id = $manualPoId AND status IN ('Disetujui', 'Approved', 'Selesai') LIMIT 1";
            $stmt = $db->query($sql);
            $poRow = pg_fetch_assoc($stmt);
            if ($poRow) {
                $result['po_id'] = (int)$poRow['id'];
                $result['po_no'] = $poRow['po_number'];
                $result['supplier_name'] = $poRow['supplier_name'];
                $result['supplier_id'] = (int)$poRow['supplier_id'];
                return $result;
            }
        }

        // Priority 3: PO not found - return NULL (never return 0)
        return $result;
    }
}

// ============================================================================
// END OF SMART GRN PARSER
// ============================================================================
?>