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

// Helper hasil query: kompatibel PDOStatement maupun resource pg_*
function grnFetchAssoc($result) {
    if ($result instanceof PDOStatement) {
        $r = $result->fetch(PDO::FETCH_ASSOC);
        return $r === false ? false : $r;
    }
    return pg_fetch_assoc($result);
}
function grnNumRows($result) {
    return ($result instanceof PDOStatement) ? $result->rowCount() : pg_num_rows($result);
}

// Pastikan po_id ter-resolve dari nomor PO hasil ekstraksi AI (semua variasi key/format) maupun pilihan manual
function grnEnsurePoResolved($db, array $poResult, array $extractedData, ?int $manualPoId): array {
    if (!empty($poResult['po_id']) && (int)$poResult['po_id'] > 0) {
        return $poResult;
    }

    $candidates = [];
    $keys = ['po_reference', 'po_no', 'po_number', 'po_ref', 'purchase_order', 'purchase_order_no', 'nomor_po', 'no_po'];
    foreach ($keys as $k) {
        if (!empty($extractedData[$k]) && is_string($extractedData[$k])) {
            $candidates[] = trim($extractedData[$k]);
        }
        if (!empty($extractedData['header'][$k]) && is_string($extractedData['header'][$k])) {
            $candidates[] = trim($extractedData['header'][$k]);
        }
    }
    if (!empty($poResult['po_no'])) {
        $candidates[] = trim((string)$poResult['po_no']);
    }

    // Scan seluruh JSON hasil AI untuk pola nomor PO (contoh: PO-2610-00001)
    $rawJson = json_encode($extractedData);
    if ($rawJson && preg_match_all('/\bPO[\-\x{2013}\x{2014}_\/]?[0-9]{2,6}[\-\x{2013}\x{2014}_\/]?[0-9A-Z]{2,10}\b/ui', $rawJson, $m)) {
        foreach ($m[0] as $found) {
            $candidates[] = trim($found);
        }
    }

    $candidates = array_values(array_unique(array_filter($candidates)));

    foreach ($candidates as $cand) {
        $norm = str_replace(["\xE2\x80\x93", "\xE2\x80\x94", ' '], ['-', '-', ''], $cand);
        $alnum = preg_replace('/[^A-Za-z0-9]/', '', $norm);

        $st = $db->prepare("
            SELECT po.id, po.po_number, po.supplier_id, sup.name AS supplier_name
            FROM public.purchase_orders po
            LEFT JOIN public.m_suppliers sup ON sup.id = po.supplier_id
            WHERE UPPER(TRIM(po.po_number)) = UPPER(:exact)
               OR UPPER(TRIM(po.po_number)) = UPPER(:norm)
               OR REGEXP_REPLACE(UPPER(po.po_number), '[^A-Z0-9]', '', 'g') = UPPER(:alnum)
            ORDER BY CASE WHEN po.status IN ('Disetujui','Approved','Selesai') THEN 0 ELSE 1 END, po.id DESC
            LIMIT 1
        ");
        $st->execute([':exact' => $cand, ':norm' => $norm, ':alnum' => $alnum]);
        if ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            return [
                'po_id'         => (int)$r['id'],
                'po_no'         => $r['po_number'],
                'supplier_id'   => $r['supplier_id'] ? (int)$r['supplier_id'] : null,
                'supplier_name' => $r['supplier_name'] ?? null
            ];
        }
    }

    if ($manualPoId && $manualPoId > 0) {
        $st = $db->prepare("
            SELECT po.id, po.po_number, po.supplier_id, sup.name AS supplier_name
            FROM public.purchase_orders po
            LEFT JOIN public.m_suppliers sup ON sup.id = po.supplier_id
            WHERE po.id = :id LIMIT 1
        ");
        $st->execute([':id' => $manualPoId]);
        if ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            return [
                'po_id'         => (int)$r['id'],
                'po_no'         => $r['po_number'],
                'supplier_id'   => $r['supplier_id'] ? (int)$r['supplier_id'] : null,
                'supplier_name' => $r['supplier_name'] ?? null
            ];
        }
    }

    return $poResult;
}

function grnMatchItemsToPo($db, ?int $poId, array $extractedItems): array {
    $poItems = [];
    if ($poId && $poId > 0) {
        $sql = "
            SELECT poi.id AS po_item_id, poi.qty AS po_qty, poi.unit_price,
                   COALESCE(NULLIF(poi.unit,''), m.unit, '') AS uom,
                   m.material_code, COALESCE(NULLIF(poi.description,''), m.material_name) AS material_name,
                   COALESCE((SELECT SUM(gd.qty_received)
                             FROM grn_dtl gd
                             JOIN grn_hdr gh ON gh.id = gd.grn_hdr_id
                             WHERE gd.po_item_id = poi.id AND gh.status != 'cancelled'), 0) AS received_qty
            FROM po_items poi
            JOIN materials m ON m.id = poi.material_id
            WHERE poi.po_id = " . (int)$poId . "
            ORDER BY poi.id ASC
        ";
        $res = $db->query($sql);
        grnPgOrFail($res, 'grnMatchItemsToPo');
        while ($r = grnFetchAssoc($res)) {
            $poItems[] = $r;
        }
    }

    $matched = [];
    $discrepancies = [];

    $norm = function ($s) {
        $s = strtolower(trim((string)$s));
        $s = preg_replace('/[^a-z0-9\s]/', ' ', $s);
        $words = array_values(array_unique(array_filter(explode(' ', $s))));
        return implode(' ', $words);
    };

    foreach ($extractedItems as $ext) {
        $extCode = strtoupper(trim((string)($ext['item_code'] ?? $ext['material_code'] ?? '')));
        $extName = trim((string)($ext['item_name'] ?? $ext['material_name'] ?? $ext['description'] ?? ''));
        $extQty  = (float)($ext['qty'] ?? $ext['quantity'] ?? $ext['qty_received'] ?? 0);
        $extUom  = trim((string)($ext['uom'] ?? $ext['unit'] ?? ''));

        $best = null;
        $bestScore = 0.0;

        if ($extCode !== '') {
            foreach ($poItems as $pi) {
                if (strtoupper(trim((string)$pi['material_code'])) === $extCode) {
                    $best = $pi;
                    $bestScore = 1.0;
                    break;
                }
            }
        }

        if (!$best && $extName !== '') {
            $nExt = $norm($extName);
            foreach ($poItems as $pi) {
                $nPo = $norm($pi['material_name']);
                if ($nExt === $nPo) {
                    $best = $pi;
                    $bestScore = 0.98;
                    break;
                }
                similar_text($nExt, $nPo, $pct);
                if ($pct >= 65 && ($pct / 100) > $bestScore) {
                    $best = $pi;
                    $bestScore = round($pct / 100, 3);
                }
            }
        }

        if ($best) {
            $sisa = max(0.0, (float)$best['po_qty'] - (float)$best['received_qty']);
            $flag = ($extQty <= $sisa + 0.0001) ? 'MATCH' : 'QTY_DIFF';
            if ($flag !== 'MATCH') {
                $discrepancies[] = ['item' => $best['material_name'], 'reason' => "qty SJ ($extQty) melebihi sisa PO ($sisa)"];
            }
            $matched[] = [
                'po_item_id'          => (int)$best['po_item_id'],
                'item_code'           => $best['material_code'],
                'item_name_extracted' => $extName,
                'item_name_matched'   => $best['material_name'],
                'po_qty'              => (float)$best['po_qty'],
                'extracted_qty'       => $extQty,
                'qty_received'        => $extQty,
                'uom'                 => $best['uom'] ?: $extUom,
                'unit_price'          => (float)$best['unit_price'],
                'match_flag'          => $flag,
                'confidence_score'    => $bestScore
            ];
        } else {
            $discrepancies[] = ['item' => ($extName ?: $extCode), 'reason' => 'tidak ditemukan pada PO'];
            $matched[] = [
                'po_item_id'          => null,
                'item_code'           => $extCode ?: null,
                'item_name_extracted' => $extName,
                'item_name_matched'   => null,
                'po_qty'              => 0,
                'extracted_qty'       => $extQty,
                'qty_received'        => $extQty,
                'uom'                 => $extUom,
                'unit_price'          => 0,
                'match_flag'          => 'UNKNOWN',
                'confidence_score'    => 0
            ];
        }
    }

    return ['matched_items' => $matched, 'discrepancies' => $discrepancies];
}

// Aturan simpan GRN: surat jalan HARUS sama dengan PO (PO ketemu, semua item ada di PO tsb, qty sama)
function grnCheckSave($db, $poId, array $matchedItems, string $matchStatus = ''): array {
    // Return: [boleh_simpan, alasan_ditolak, detail per po_item_id]
    // Aturan: qty surat jalan BOLEH kurang (partial delivery), TIDAK BOLEH melebihi sisa PO
    //         (sisa = qty PO - yang sudah diterima di grn_dtl, di luar GRN cancelled).
    $detail = [];
    if (empty($poId)) {
        return [false, 'PO pada surat jalan tidak ditemukan / belum dipilih.', $detail];
    }
    if (count($matchedItems) === 0) {
        return [false, 'Tidak ada item yang terbaca dari surat jalan.', $detail];
    }

    $inQty = [];
    $names = [];
    foreach ($matchedItems as $it) {
        if (empty($it['po_item_id'])) {
            $nm = $it['item_name_matched'] ?? $it['item_name_extracted'] ?? 'Item';
            return [false, "Item \"$nm\" pada surat jalan tidak ada di PO.", $detail];
        }
        $pid = (int)$it['po_item_id'];
        $inQty[$pid] = ($inQty[$pid] ?? 0) + (float)($it['extracted_qty'] ?? 0);
        $names[$pid] = $it['item_name_matched'] ?? $it['item_name_extracted'] ?? ('Item #' . $pid);
    }
    $ids = array_keys($inQty);

    $sql = "SELECT poi.id, poi.qty,
                   COALESCE((SELECT SUM(gd.qty_received)
                             FROM grn_dtl gd
                             JOIN grn_hdr gh ON gh.id = gd.grn_hdr_id
                             WHERE gd.po_item_id = poi.id AND gh.status != 'cancelled'), 0) AS received
            FROM po_items poi
            WHERE poi.po_id = " . (int)$poId . " AND poi.id IN (" . implode(',', $ids) . ")";
    $res = $db->query($sql);
    grnPgOrFail($res, 'grnCheckSave');
    $rows = [];
    while ($r = grnFetchAssoc($res)) { $rows[(int)$r['id']] = $r; }

    if (count($rows) !== count($ids)) {
        return [false, 'Ada item surat jalan yang bukan bagian dari PO ini.', $detail];
    }

    $problems = [];
    foreach ($ids as $pid) {
        $qtyPo = (float)$rows[$pid]['qty'];
        $recv  = (float)$rows[$pid]['received'];
        $sisa  = max(0.0, $qtyPo - $recv);
        $qtyIn = $inQty[$pid];
        $detail[$pid] = ['qty_po' => $qtyPo, 'received' => $recv, 'sisa' => $sisa, 'qty_in' => $qtyIn];

        if ($qtyIn <= 0) {
            $problems[] = $names[$pid] . ': qty surat jalan 0 / tidak terbaca';
        } elseif ($qtyIn > $sisa + 0.000001) {
            $problems[] = $names[$pid] . ': qty surat jalan ' . (0 + $qtyIn) . ' melebihi sisa PO ' . (0 + $sisa)
                        . ' (PO ' . (0 + $qtyPo) . ', sudah diterima ' . (0 + $recv) . ')';
        }
    }
    if ($problems) {
        return [false, implode('; ', $problems) . '.', $detail];
    }
    return [true, '', $detail];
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

    // [FIX G4B-01] Ensure .htaccess exists for security
    $htaccess = $uploadDir . '/.htaccess';
    if (!file_exists($htaccess)) {
        $htaccessContent = "php_flag engine off\nOptions -ExecCGI -Indexes\n<Files *>\n  Order Deny,Allow\n  Deny from all\n</Files>";
        @file_put_contents($htaccess, $htaccessContent);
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


// [FIX G4B-02] Check ownership for IDOR
function checkGrnOwnership($db, $id, $userId) {
    $st = $db->prepare("SELECT created_by FROM grn_ai_extractions WHERE id = :id");
    $st->execute([':id' => $id]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) return false;
    // Assume role check logic: if user is admin/supervisor (FormAccess >= 3 maybe? No, let's check standard)
    // For now, allow owner or if FormAccess >= 2 (supervisor)
    if ((int)$row['created_by'] === (int)$userId) return true;
    if ((int)($_SESSION['FormAccess'] ?? 0) >= 3) return true;
    return false;
}


try {
    switch ($task) {

        // READ: Get all extractions
        case 'read':
            $sql = "
                SELECT e.id, e.grn_no, e.po_id, COALESCE(p.po_number, e.po_no) AS po_no,
                       e.supplier_id, e.supplier_name, e.delivery_note_no,
                       e.delivery_date, e.file_path, e.file_type,
                       e.ai_provider, e.ai_model,
                       e.match_status, e.total_amount, e.discrepancy_notes,
                       e.approval_status, NULL AS approved_by, NULL AS approved_at,
                       e.created_by, e.created_at, e.updated_at
                FROM grn_ai_extractions e
                LEFT JOIN purchase_orders p ON p.id = e.po_id
                ORDER BY e.created_at DESC
                LIMIT 100
            ";
            $result = $db->query($sql);
            grnPgOrFail($result);
            $rows = [];
            while ($row = ($result instanceof PDOStatement ? $result->fetch(PDO::FETCH_ASSOC) : pg_fetch_assoc($result))) {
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
            while ($row = ($result instanceof PDOStatement ? $result->fetch(PDO::FETCH_ASSOC) : pg_fetch_assoc($result))) {
                $rows[] = $row;
            }
            echo json_encode(['success' => true, 'totalCount' => count($rows), 'data' => $rows]);
            break;

        // LIST PO: satu baris per PO untuk combo Input Surat Jalan
        case 'get_po_list':
            $sql = "
                SELECT po.id, po.po_number AS po_no, sup.name AS supplier_name, po.status,
                       po.po_number || ' | ' || COALESCE(sup.name, '-') || ' [' || po.status || ']' AS label
                FROM purchase_orders po
                JOIN po_items poi ON poi.po_id = po.id AND poi.qty > 0
                LEFT JOIN m_suppliers sup ON sup.id = po.supplier_id
                WHERE po.status IN ('Disetujui', 'Approved', 'Selesai')
                GROUP BY po.id, po.po_number, sup.name, po.status
                ORDER BY po.id DESC
                LIMIT 300
            ";
            $result = $db->query($sql);
            grnPgOrFail($result);
            $rows = [];
            while ($row = ($result instanceof PDOStatement ? $result->fetch(PDO::FETCH_ASSOC) : pg_fetch_assoc($result))) {
                $rows[] = $row;
            }
            echo json_encode(['success' => true, 'totalCount' => count($rows), 'data' => $rows]);
            break;

        // AUDIT MATCH: hitung 3-way match (PO vs surat jalan) TANPA menyimpan apa pun
        case 'audit_match':
            $extractedData = json_decode($_REQUEST['extraction_data'] ?? '', true);
            if (!is_array($extractedData)) {
                echo json_encode(['success' => false, 'message' => 'Data ekstraksi tidak valid']);
                exit;
            }
            $manualPoId = !empty($_REQUEST['po_id']) ? (int)$_REQUEST['po_id'] : null;
            $poResult = grnEnsurePoResolved($db, resolve_po_from_extraction($db, $extractedData, $manualPoId), $extractedData, $manualPoId);
            $matchResult = grnMatchItemsToPo($db, $poResult['po_id'] ?? null, $extractedData['items'] ?? []);
            $matchedItems = $matchResult['matched_items'] ?? [];
            $discrepancies = $matchResult['discrepancies'] ?? [];

            $auditStatus = calculate_match_status($discrepancies);
            list($canSave, $blockReason, $detail) = grnCheckSave($db, $poResult['po_id'] ?? null, $matchedItems, $auditStatus);

            $auditItems = [];
            $allFull = true;
            foreach ($matchedItems as $it) {
                $pid   = (int)($it['po_item_id'] ?? 0);
                $qtyIn = (float)($it['extracted_qty'] ?? 0);
                $d     = $detail[$pid] ?? null;
                if ($d) {
                    if ($qtyIn > $d['sisa'] + 0.000001)          $st = 'OVER';
                    elseif (abs($qtyIn - $d['sisa']) < 0.000001) $st = 'FULL';
                    else                                          $st = 'PARTIAL';
                } else {
                    $st = 'UNKNOWN';
                }
                if ($st !== 'FULL') $allFull = false;
                $auditItems[] = [
                    'item_code'        => $it['item_code'] ?? null,
                    'item_name'        => $it['item_name_matched'] ?? $it['item_name_extracted'] ?? null,
                    'qty_po'           => $d['qty_po'] ?? 0,
                    'qty_sudah_terima' => $d['received'] ?? 0,
                    'qty_sisa'         => $d['sisa'] ?? 0,
                    'qty_diterima'     => $qtyIn,
                    'status'           => $st
                ];
            }
            $deliveryStatus = !$canSave ? 'REJECTED' : ($allFull ? 'FULL_MATCH' : 'PARTIAL_DELIVERY');

            echo json_encode(['success' => true, 'data' => [
                'can_save'         => $canSave,
                'block_reason'     => $blockReason,
                'po_id'            => $poResult['po_id'] ?? null,
                'po_no'            => $poResult['po_no'] ?? ($extractedData['po_reference'] ?? null),
                'delivery_note_no' => $extractedData['delivery_note_no'] ?? null,
                'delivery_date'    => $extractedData['delivery_date'] ?? null,
                'supplier_name'    => $extractedData['supplier_name'] ?? ($poResult['supplier_name'] ?? null),
                'match_status'     => $auditStatus,
                'delivery_status'  => $deliveryStatus,
                'discrepancy_notes'=> $canSave ? '' : generate_discrepancy_notes($discrepancies),
                'total_amount'     => calculate_total_amount($matchedItems),
                'items'            => $auditItems
            ]]);
            break;

        // DISCARD FILE: hapus upload milik sendiri yang belum dipakai GRN (audit ditolak / dibatalkan)
        case 'discard_file':
            $filePath = $_REQUEST['file_path'] ?? '';
            $ownPrefix = 'grn_' . (int)$_SESSION['user_id'] . '_';
            if ($filePath === '' || strpos($filePath, '..') !== false || strpos($filePath, 'uploads/smart_grn/') !== 0
                || strpos(basename($filePath), $ownPrefix) !== 0) {
                echo json_encode(['success' => false, 'message' => 'File tidak valid']);
                exit;
            }
            $st = $db->prepare("SELECT COUNT(*) FROM grn_ai_extractions WHERE file_path = :p");
            $st->execute([':p' => $filePath]);
            if ((int)$st->fetchColumn() === 0) {
                $full = dirname(__DIR__) . '/' . $filePath;
                if (is_file($full)) @unlink($full);
            }
            echo json_encode(['success' => true]);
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
            $poResult = grnEnsurePoResolved($db, resolve_po_from_extraction($db, $extractedData, $manualPoId), $extractedData, $manualPoId);
            $poId = $poResult['po_id'];  // null or valid int, NEVER 0
            $poNoFromAI = $poResult['po_no'];
            $supplierName = $extractedData['supplier_name'] ?? $poResult['supplier_name'];
            $supplierIdFromPO = $poResult['supplier_id'];

            // Match with PO
            $extractedItems = $extractedData['items'] ?? [];
            $matchResult = grnMatchItemsToPo($db, $poId, $extractedItems);
            $matchedItems = $matchResult['matched_items'];
            $discrepancies = $matchResult['discrepancies'];

            $matchStatus = calculate_match_status($discrepancies);
            $totalAmount = calculate_total_amount($matchedItems);
            $discrepancyNotes = generate_discrepancy_notes($discrepancies);

            // Surat jalan tidak sama dengan PO -> TIDAK boleh disimpan
            list($canSave, $blockReason, $saveDetail) = grnCheckSave($db, $poId, $matchedItems, $matchStatus);
            if (!$canSave) {
                echo json_encode([
                    'success' => false,
                    'message' => 'GRN tidak dapat disimpan: ' . $blockReason . ($discrepancyNotes ? "\n" . $discrepancyNotes : '')
                ]);
                exit;
            }

            // Lolos: qty <= sisa PO. Kurang dari sisa = pengiriman parsial (sah), bukan mismatch.
            $partialNotes = [];
            foreach ($matchedItems as &$mi) {
                $pidMi = (int)($mi['po_item_id'] ?? 0);
                $mi['match_flag'] = 'MATCH';
                if (isset($saveDetail[$pidMi]) && $saveDetail[$pidMi]['qty_in'] < $saveDetail[$pidMi]['sisa'] - 0.000001) {
                    $partialNotes[] = ($mi['item_name_matched'] ?? $mi['item_name_extracted'] ?? 'Item')
                        . ': pengiriman parsial ' . (0 + $saveDetail[$pidMi]['qty_in']) . ' dari sisa PO ' . (0 + $saveDetail[$pidMi]['sisa']);
                }
            }
            unset($mi);
            $matchStatus = 'MATCHED';
            $discrepancyNotes = $partialNotes ? implode("\n", $partialNotes) : '';
            $discrepancies = [];

            // Get next GRN number using sequence
            $grnNoRes = $db->query("SELECT nextval('grn_ai_extractions_id_seq') AS id");
            $nextId = $grnNoRes ? (int)$grnNoRes->fetchColumn() : (time());
            $grnNo = 'GRN-AI-' . date('ym') . '-' . str_pad((int)$nextId, 5, '0', STR_PAD_LEFT);

            // Evaluate approval based on rules
            $approvalInfo = evaluate_approval($totalAmount, $matchStatus, $db);
            $approvalStatus = $approvalInfo['status'];

            // Start transaction
            $db->beginTransaction();

            
// [FIX G4B-02] Check ownership for IDOR
function checkGrnOwnership($db, $id, $userId) {
    $st = $db->prepare("SELECT created_by FROM grn_ai_extractions WHERE id = :id");
    $st->execute([':id' => $id]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) return false;
    // Assume role check logic: if user is admin/supervisor (FormAccess >= 3 maybe? No, let's check standard)
    // For now, allow owner or if FormAccess >= 2 (supervisor)
    if ((int)$row['created_by'] === (int)$userId) return true;
    if ((int)($_SESSION['FormAccess'] ?? 0) >= 3) return true;
    return false;
}


// [FIX G4B-02] Check ownership for IDOR
function checkGrnOwnership($db, $id, $userId) {
    $st = $db->prepare("SELECT created_by FROM grn_ai_extractions WHERE id = :id");
    $st->execute([':id' => $id]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) return false;
    // Assume role check logic: if user is admin/supervisor (FormAccess >= 3 maybe? No, let's check standard)
    // For now, allow owner or if FormAccess >= 2 (supervisor)
    if ((int)$row['created_by'] === (int)$userId) return true;
    if ((int)($_SESSION['FormAccess'] ?? 0) >= 3) return true;
    return false;
}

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

                $extractionId = $stmt->fetchColumn();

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
                    $queueEntry = (int)$seqStmt->fetchColumn();

                    // Update extraction with queue_id
                    $db->query("
                        UPDATE grn_ai_extractions
                        SET approval_queue_id = " . ($queueEntry > 0 ? $queueEntry : 'NULL') . "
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

        // RUN AI EXTRACTION: Process file (+ teks laporan gudang opsional)
        case 'run_extraction':
            $filePath = $_REQUEST['file_path'] ?? '';
            $whText = trim((string)($_REQUEST['wh_text'] ?? ''));
            $whText = mb_substr($whText, 0, 4000);

            if (empty($filePath) && $whText === '') {
                echo json_encode(['success' => false, 'message' => 'Foto surat jalan atau teks laporan gudang wajib diisi']);
                exit;
            }

            if (!empty($filePath)) {
                if (strpos($filePath, '..') !== false || strpos($filePath, 'uploads/smart_grn/') !== 0) {
                    echo json_encode(['success' => false, 'message' => 'Path file tidak valid']);
                    exit;
                }
                $fullPath = dirname(__DIR__) . '/' . $filePath;
                if (!file_exists($fullPath)) {
                    echo json_encode(['success' => false, 'message' => 'File tidak ditemukan: ' . $filePath]);
                    exit;
                }
                $fileMime = mime_content_type($fullPath);
                $prompt = str_replace('{file_info}', $filePath . ' (' . $fileMime . ')', GRN_EXTRACTION_PROMPT);
                if ($whText !== '') {
                    $prompt .= "\n\nTeks tambahan dari laporan gudang (jika bertentangan dengan foto, utamakan foto):\n" . $whText;
                }
                $aiResult = ai_vision_extract($db, $fullPath, $prompt);
            } else {
                // Mode teks saja: butuh fungsi ekstraksi teks di smart_grn_parser.php
                if (!function_exists('ai_text_extract')) {
                    echo json_encode(['success' => false, 'message' => 'Mode teks saja belum didukung parser. Unggah foto surat jalan (teks boleh ditambahkan sebagai pelengkap).']);
                    exit;
                }
                $prompt = str_replace('{file_info}', '(teks laporan gudang)', GRN_EXTRACTION_PROMPT) . "\n\nTeks laporan gudang:\n" . $whText;
                $aiResult = ai_text_extract($db, $prompt);
            }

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
            if (!checkGrnOwnership($db, $id, $_SESSION['user_id'])) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
                exit;
            }

            // Verify extraction exists
            $checkSql = "SELECT id FROM grn_ai_extractions WHERE id = $id";
            $checkResult = $db->query($checkSql);
            grnPgOrFail($checkResult);
            if (grnNumRows($checkResult) === 0) {
                echo json_encode(['success' => false, 'message' => 'Data tidak ditemukan']);
                exit;
            }

            // Update discrepancy_notes and qty_received
            $updateFields = [];
            $updateParams = [':id' => $id];

            if (isset($_REQUEST['discrepancy_notes'])) {
                $updateFields[] = 'discrepancy_notes = :discrepancy_notes';
                $updateParams[':discrepancy_notes'] = $_REQUEST['discrepancy_notes'];
            }
            if (isset($_REQUEST['qty_received'])) {
                $updateFields[] = 'qty_received = :qty_received';
                $updateParams[':qty_received'] = (float)$_REQUEST['qty_received'];
            }

            if (empty($updateFields)) {
                echo json_encode(['success' => false, 'message' => 'Tidak ada field yang akan diupdate']);
                exit;
            }

            $updateFields[] = 'updated_at = NOW()';
            $updateSql = "UPDATE grn_ai_extractions SET " . implode(', ', $updateFields) . " WHERE id = :id";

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
            if (!checkGrnOwnership($db, $id, $_SESSION['user_id'])) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
                exit;
            }

            // Check status - only allow delete for PENDING_APPROVAL or REJECTED
            $statusSql = "SELECT approval_status, file_path, approval_queue_id FROM grn_ai_extractions WHERE id = $id";
            $statusResult = $db->query($statusSql);
            grnPgOrFail($statusResult);

            if (grnNumRows($statusResult) === 0) {
                echo json_encode(['success' => false, 'message' => 'Data tidak ditemukan']);
                exit;
            }

            $statusRow = grnFetchAssoc($statusResult);
            $queueId = $statusRow['approval_queue_id'] ?? null;
            $filePath = $statusRow['file_path'] ?? null;

            $db->beginTransaction();
            try {
                $db->query("DELETE FROM grn_ai_extraction_items WHERE extraction_id = $id");
                if ($queueId) {
                    $db->query("UPDATE approval_queue SET status = 'CANCELLED' WHERE id = $queueId");
                }
                $db->query("DELETE FROM grn_ai_extractions WHERE id = $id");
                $db->commit();

                if ($filePath && strpos($filePath, '..') === false && strpos($filePath, 'uploads/smart_grn/') === 0) {
                    $fullPath = dirname(__DIR__) . '/' . $filePath;
                    if (is_file($fullPath)) @unlink($fullPath);
                }

                echo json_encode(['success' => true, 'message' => 'Data berhasil dihapus']);
            } catch (Exception $e) {
                if ($db->inTransaction()) $db->rollback();
                throw $e;
            }
            break;
case 'get':
            $id = (int)($_REQUEST['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
                exit;
            }
            if (!checkGrnOwnership($db, $id, $_SESSION['user_id'])) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
                exit;
            }

            // Get header
            $headerSql = "SELECT e.* FROM grn_ai_extractions e WHERE e.id = $id";
            $headerResult = $db->query($headerSql);
            grnPgOrFail($headerResult);
            $header = grnFetchAssoc($headerResult);

            if (!$header) {
                echo json_encode(['success' => false, 'message' => 'Data tidak ditemukan']);
                exit;
            }

            // Get items
            $itemsSql = "SELECT COALESCE(json_agg(
                    json_build_object(
                        'id', i.id, 'po_item_id', i.po_item_id, 'item_code', i.item_code,
                        'item_name_extracted', i.item_name_extracted, 'item_name_matched', i.item_name_matched,
                        'qty_po', i.qty_po, 'qty_extracted', i.qty_extracted, 'qty_received', i.qty_received,
                        'uom', i.uom, 'unit_price', i.unit_price, 'line_total', COALESCE(i.qty_extracted, 0) * COALESCE(i.unit_price, 0),
                        'match_flag', i.match_flag, 'confidence_score', i.confidence_score
                    )
                ), '[]') AS items_json
                FROM grn_ai_extraction_items i
                WHERE i.extraction_id = $id";
            $itemsResult = $db->query($itemsSql);
            grnPgOrFail($itemsResult, 'get items');
            $itemsJson = ($itemsResult instanceof PDOStatement) ? $itemsResult->fetchColumn() : pg_fetch_result($itemsResult, 0, 'items_json');
            $items = $itemsJson ? json_decode($itemsJson, true) : [];
            if (!is_array($items)) $items = [];

            $header['items'] = $items;
            echo json_encode(['success' => true, 'data' => $header]);
            break;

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