<?php
/*
 * Document     : php-crud/subcon.progressCRD.php
 * Description  : Backend CRUD & Approval inspeksi prestasi subkontraktor.
 */
require_once __DIR__ . '/../php-func/user.valid.php';
require_once __DIR__ . '/../php-func/function.all.php';
require_once __DIR__ . '/../php-class/crudClass.php';

header('Content-Type: application/json; charset=utf-8');

function sc_respond($payload, $httpCode = 200) {
    if ($httpCode !== 200) {
        http_response_code($httpCode);
    }
    echo json_encode($payload);
    exit;
}

if (empty($_SESSION['user_id'])) {
    sc_respond(['success' => false, 'message' => 'Sesi berakhir, silakan login ulang.'], 401);
}

$task = $_REQUEST['task'] ?? '';
$db = new crud();
$userId = (int)$_SESSION['user_id'];
$formAccess = (int)($_SESSION['FormAccess'] ?? 0);

$scRequiredAccess = [
    'list_inspections'      => 1,
    'load_inspection'       => 1,
    'save_progress_draft'   => 2,
    'update_inspection_items' => 3,
    'approve_inspection'    => 3,
];

if (isset($scRequiredAccess[$task]) && $formAccess < $scRequiredAccess[$task]) {
    sc_respond(['success' => false, 'message' => 'Hak akses tidak mencukupi untuk operasi inspeksi ini.'], 403);
}

try {
    switch ($task) {
        case 'list_inspections':
            $spk_id = (int)($_REQUEST['spk_id'] ?? 0);
            $progress_id = (int)($_REQUEST['progress_id'] ?? 0);
            $status = trim((string)($_REQUEST['status'] ?? ''));

            $where = [];
            $params = [];
            if ($spk_id > 0) {
                $where[] = "sc.spk_id = :spk_id";
                $params[':spk_id'] = $spk_id;
            }
            if ($progress_id > 0) {
                $where[] = "si.progress_id = :progress_id";
                $params[':progress_id'] = $progress_id;
            }
            if ($status !== '') {
                $where[] = "si.status = :status";
                $params[':status'] = $status;
            }
            $whereSql = !empty($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

            $st = $db->prepare("
                SELECT si.*, sc.spk_id, sp.ref_no AS progress_no, sp.progress_date,
                       sc.spk_no AS contract_no, s.name AS subcon_name
                FROM subcon_inspections si
                JOIN subcon_progress sp ON sp.id = si.progress_id
                JOIN subcon_contracts sc ON sc.id = sp.contract_id
                JOIN subcontractors s ON s.id = sc.subcontractor_id
                {$whereSql}
                ORDER BY si.inspection_date DESC, si.id DESC
            ");
            $st->execute($params);
            $rows = $st->fetchAll(PDO::FETCH_ASSOC);
            sc_respond(['success' => true, 'data' => $rows, 'totalCount' => count($rows)]);

        case 'load_inspection':
            $inspection_id = (int)($_REQUEST['id'] ?? 0);
            if ($inspection_id <= 0) {
                sc_respond(['success' => false, 'message' => 'ID inspeksi tidak valid.']);
            }

            $stHdr = $db->prepare("
                SELECT si.*, sc.spk_id, sp.ref_no AS progress_no, sp.progress_date,
                       sc.spk_no AS contract_no, sc.contract_value, s.name AS subcon_name
                FROM subcon_inspections si
                JOIN subcon_progress sp ON sp.id = si.progress_id
                JOIN subcon_contracts sc ON sc.id = sp.contract_id
                JOIN subcontractors s ON s.id = sc.subcontractor_id
                WHERE si.id = :id
            ");
            $stHdr->execute([':id' => $inspection_id]);
            $hdr = $stHdr->fetch(PDO::FETCH_ASSOC);

            if (!$hdr) {
                sc_respond(['success' => false, 'message' => 'Data inspeksi tidak ditemukan.']);
            }

            $stDtl = $db->prepare("
                SELECT sii.*,
                       spqi.qty_claimed, spqi.unit_price_snapshot, spqi.amount_claimed,
                       swi.work_code, swi.description AS work_description, swi.unit,
                       swi.contract_qty AS work_contract_qty
                FROM subcon_inspection_items sii
                JOIN subcon_progress_qty_items spqi ON spqi.id = sii.progress_qty_item_id
                JOIN spk_work_items swi ON swi.id = spqi.work_item_id
                WHERE sii.inspection_id = :id
                ORDER BY sii.id ASC
            ");
            $stDtl->execute([':id' => $inspection_id]);
            $dtl = $stDtl->fetchAll(PDO::FETCH_ASSOC);

            sc_respond(['success' => true, 'data' => ['header' => $hdr, 'items' => $dtl]]);

        case 'save_progress_draft':
            $progress_id = (int)($_POST['progress_id'] ?? 0);
            $inspection_date = trim((string)($_POST['inspection_date'] ?? date('Y-m-d')));
            $itemsRaw = $_POST['items'] ?? '[]';
            $items = is_array($itemsRaw) ? $itemsRaw : json_decode((string)$itemsRaw, true);

            if ($progress_id <= 0 || !is_array($items) || empty($items)) {
                sc_respond(['success' => false, 'message' => 'Progress ID dan daftar item wajib diisi.']);
            }

            $db->beginTransaction();
            try {
                foreach ($items as $item) {
                    $pqii = (int)($item['progress_qty_item_id'] ?? 0);
                    $qi = (float)($item['qty_inspected'] ?? 0);
                    if ($pqii <= 0) {
                        continue;
                    }

                    $stCheck = $db->prepare("
                        SELECT swi.contract_qty,
                               (SELECT COALESCE(SUM(sii.qty_passed), 0)
                                FROM subcon_inspection_items sii
                                JOIN subcon_inspections si ON si.id = sii.inspection_id
                                WHERE sii.progress_qty_item_id = :pqii AND si.status = 'APPROVED') AS approved_qty
                        FROM subcon_progress_qty_items spqi
                        JOIN spk_work_items swi ON swi.id = spqi.work_item_id
                        WHERE spqi.id = :pqii
                    ");
                    $stCheck->execute([':pqii' => $pqii]);
                    $res = $stCheck->fetch(PDO::FETCH_ASSOC);

                    if (!$res) {
                        throw new Exception("Data work item tidak ditemukan untuk klaim.");
                    }
                    if (((float)$res['approved_qty'] + $qi) > (float)$res['contract_qty']) {
                        throw new Exception("Klaim melebihi kontrak! Kontrak: {$res['contract_qty']}, Ter-approve: {$res['approved_qty']}, Klaim ini: {$qi}");
                    }
                }

                $inspection_no = 'INS-' . date('Ymd') . '-' . str_pad((string)mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
                $stIns = $db->prepare("
                    INSERT INTO subcon_inspections (inspection_no, progress_id, inspection_date, status, created_by, created_at)
                    VALUES (:inspection_no, :progress_id, :inspection_date, 'DRAFT', :user_id, NOW())
                ");
                $stIns->execute([
                    ':inspection_no' => $inspection_no,
                    ':progress_id' => $progress_id,
                    ':inspection_date' => $inspection_date,
                    ':user_id' => $userId,
                ]);
                $newId = (int)$db->lastInsertId();

                $stItem = $db->prepare("
                    INSERT INTO subcon_inspection_items
                        (inspection_id, progress_qty_item_id, qty_inspected, qty_passed, qty_rejected, qty_rework, result, notes)
                    VALUES
                        (:inspection_id, :pqii, :qty_inspected, :qty_passed, :qty_rejected, :qty_rework, :result, :notes)
                ");
                foreach ($items as $item) {
                    $pqii = (int)($item['progress_qty_item_id'] ?? 0);
                    if ($pqii <= 0) {
                        continue;
                    }
                    $qtyInspected = (float)($item['qty_inspected'] ?? 0);
                    $qtyPassed = isset($item['qty_passed']) ? (float)$item['qty_passed'] : $qtyInspected;
                    $qtyRejected = (float)($item['qty_rejected'] ?? 0);
                    $qtyRework = (float)($item['qty_rework'] ?? 0);
                    $result = trim((string)($item['result'] ?? ($qtyRejected > 0 ? 'PARTIAL' : 'PASSED')));
                    $notes = trim((string)($item['notes'] ?? ''));

                    $stItem->execute([
                        ':inspection_id' => $newId,
                        ':pqii' => $pqii,
                        ':qty_inspected' => $qtyInspected,
                        ':qty_passed' => $qtyPassed,
                        ':qty_rejected' => $qtyRejected,
                        ':qty_rework' => $qtyRework,
                        ':result' => $result,
                        ':notes' => $notes,
                    ]);
                }

                $db->commit();
                sc_respond([
                    'success' => true,
                    'message' => "Draft inspeksi {$inspection_no} berhasil disimpan.",
                    'data' => ['id' => $newId, 'inspection_no' => $inspection_no]
                ]);
            } catch (Exception $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                sc_respond(['success' => false, 'message' => $e->getMessage()]);
            }

        case 'approve_inspection':
            $id = (int)($_POST['id'] ?? 0);
            $decision = strtolower(trim((string)($_POST['decision'] ?? 'approve')));
            $statusMap = [
                'approve' => 'APPROVED',
                'approved' => 'APPROVED',
                'reject' => 'REJECTED',
                'rejected' => 'REJECTED',
                'cancel' => 'CANCELLED',
                'cancelled' => 'CANCELLED',
            ];
            $nextStatus = $statusMap[$decision] ?? '';
            if ($id <= 0 || $nextStatus === '') {
                sc_respond(['success' => false, 'message' => 'Parameter keputusan inspeksi tidak valid.']);
            }

            $stUpd = $db->prepare("
                UPDATE subcon_inspections
                SET status = :status, updated_by = :user_id, updated_at = NOW()
                WHERE id = :id
            ");
            $stUpd->execute([
                ':status' => $nextStatus,
                ':user_id' => $userId,
                ':id' => $id,
            ]);
            sc_respond(['success' => true, 'message' => "Status inspeksi diperbarui menjadi {$nextStatus}."]);

                case 'get_progress_items':
            $progress_id = (int)($_REQUEST['progress_id'] ?? 0);
            if ($progress_id <= 0) {
                sc_respond(['success' => false, 'message' => 'Progress ID tidak valid.']);
            }
            // Mengambil item yang belum diinspeksi penuh dari progress_id tersebut
            $st = $db->prepare("
                SELECT 
                    spqi.id AS progress_qty_item_id,
                    swi.work_code,
                    swi.description AS work_description,
                    swi.unit,
                    swi.contract_qty AS work_contract_qty,
                    spqi.qty_claimed,
                    0 AS qty_inspected,
                    0 AS qty_passed,
                    0 AS qty_rejected,
                    0 AS qty_rework,
                    '-' AS result,
                    '' AS notes
                FROM subcon_progress_qty_items spqi
                JOIN spk_work_items swi ON swi.id = spqi.work_item_id
                WHERE spqi.progress_id = :progress_id
                ORDER BY swi.work_code ASC
            ");
            $st->execute([':progress_id' => $progress_id]);
            $items = $st->fetchAll(PDO::FETCH_ASSOC);
            
            if (empty($items)) {
                sc_respond(['success' => false, 'message' => 'Tidak ada item pekerjaan ditemukan untuk Progress ID ini.']);
            }
            sc_respond(['success' => true, 'data' => $items]);    



        default:
            sc_respond(['success' => false, 'message' => "Task '{$task}' tidak dikenali."]);
    }
} catch (Throwable $e) {
    if ($db && $db->inTransaction()) {
        $db->rollBack();
    }
    error_log('subcon.progressCRD.php error: ' . $e->getMessage());
    sc_respond(['success' => false, 'message' => 'Terjadi kesalahan pada server.'], 500);
}
