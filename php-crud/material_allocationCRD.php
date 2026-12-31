<?php
require_once __DIR__ . '/../php-func/user.valid.php';
ini_set('display_errors', '0');
ob_start();
require_once __DIR__ . '/../php-func/function.all.php';
require_once __DIR__ . '/../php-class/crudClass.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json');

function sendJson($success, $data = [], $message = '', $extra = []) {
    $res = array_merge(['success' => $success, 'message' => $message], $extra);
    if ($success) {
        if (is_array($data) && isset($data['data'])) {
            $res['data'] = $data['data'];
            if (isset($data['totalCount'])) $res['totalCount'] = $data['totalCount'];
        } else {
            $res['data'] = $data;
        }
    }
    if (ob_get_length()) ob_clean();
    echo json_encode($res, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

$userId = (int)($_SESSION['user_id'] ?? 0);
if ($userId <= 0) { http_response_code(401); sendJson(false, [], 'Sesi berakhir.'); }

$task = $_REQUEST['task'] ?? '';
$access = (int)($_SESSION['FormAccess'] ?? 0);
$reqAccess = ($task === 'create' || $task === 'save_smart_allocation') ? 2 : (($task === 'update') ? 3 : (($task === 'delete') ? 4 : 1));
if ($access < $reqAccess) { http_response_code(403); sendJson(false, [], 'Hak akses tidak mencukupi.'); }

try {
    $db = new crud();

    switch ($task) {
        case 'read':
            $db->exec("
                WITH issued_tot AS (
                    SELECT moh.project_id, moi.material_id, COALESCE(SUM(moi.qty_out), 0) AS tot_out
                    FROM public.material_out_items moi
                    JOIN public.material_out_header moh ON moh.id = moi.material_out_id
                    WHERE moh.status = 'posted' AND moh.issue_type = 'PROJECT'
                    GROUP BY moh.project_id, moi.material_id
                )
                UPDATE public.project_material_allocations pma
                SET qty_issued = LEAST(pma.qty_allocated, it.tot_out),
                    status = CASE WHEN LEAST(pma.qty_allocated, it.tot_out) >= pma.qty_allocated - 0.00005 THEN 'ISSUED'
                                  WHEN LEAST(pma.qty_allocated, it.tot_out) > 0 THEN 'PARTIAL_ISSUED'
                                  ELSE pma.status END
                FROM issued_tot it
                WHERE pma.project_id = it.project_id AND pma.material_id = it.material_id
                  AND pma.status IN ('ACTIVE','PARTIAL_ISSUED') AND pma.qty_issued < LEAST(pma.qty_allocated, it.tot_out)
            ");
            $start = (int)($_REQUEST['start'] ?? 0);
            $limit = (int)($_REQUEST['limit'] ?? 250);
            $query = trim((string)($_REQUEST['query'] ?? ''));
            $where = '';
            $params = [];
            if ($query !== '') {
                $where = "WHERE (pma.allocation_no ILIKE :q OR p.name ILIKE :q OR m.material_name ILIKE :q OR m.material_code ILIKE :q)";
                $params[':q'] = '%' . $query . '%';
            }
            $cntStmt = $db->prepare("SELECT COUNT(*) FROM project_material_allocations pma LEFT JOIN public.projects p ON p.id = pma.project_id LEFT JOIN public.materials m ON m.id = pma.material_id {$where}");
            $cntStmt->execute($params);
            $totalCount = (int)$cntStmt->fetchColumn();

            $stmt = $db->prepare("
                SELECT pma.id, pma.allocation_no, pma.project_id, p.name AS project_name,
                       pma.budget_item_id, pma.material_id, m.material_code, m.material_name,
                       pma.warehouse_id, COALESCE(w.name, 'Semua Gudang Proyek') AS warehouse_name,
                       pma.qty_rab, pma.qty_allocated, pma.qty_issued,
                       GREATEST(pma.qty_allocated - pma.qty_issued, 0) AS qty_remaining,
                       GREATEST(0,
                           COALESCE((
                               SELECT SUM(CASE WHEN sm.movement_type = 'IN' THEN sm.qty ELSE -sm.qty END)
                               FROM public.stock_movements sm
                               WHERE sm.item_id = pma.material_id
                                 AND (pma.warehouse_id IS NULL OR sm.warehouse_id = pma.warehouse_id)
                           ), 0)
                           -
                           COALESCE((
                               SELECT SUM(GREATEST(a2.qty_allocated - a2.qty_issued, 0))
                               FROM public.project_material_allocations a2
                               WHERE a2.material_id = pma.material_id
                                 AND a2.status IN ('ACTIVE', 'PARTIAL_ISSUED', 'PENDING_APPROVAL')
                                 AND (pma.warehouse_id IS NULL OR a2.warehouse_id = pma.warehouse_id)
                           ), 0)
                       ) AS qty_inv_free,
                       COALESCE((
                           SELECT SUM(GREATEST(a2.qty_allocated - a2.qty_issued, 0))
                           FROM public.project_material_allocations a2
                           WHERE a2.material_id = pma.material_id
                             AND a2.status IN ('ACTIVE', 'PARTIAL_ISSUED', 'PENDING_APPROVAL')
                             AND (pma.warehouse_id IS NULL OR a2.warehouse_id = pma.warehouse_id)
                       ), 0) AS qty_inv_alloc,
                       COALESCE(NULLIF(pma.unit, ''), m.unit, '') AS unit,
                       pma.allocation_date, pma.notes, pma.status, pma.created_at
                FROM project_material_allocations pma
                LEFT JOIN public.projects p ON p.id = pma.project_id
                LEFT JOIN public.materials m ON m.id = pma.material_id
                LEFT JOIN public.warehouses w ON w.id = pma.warehouse_id
                {$where}
                ORDER BY pma.created_at DESC, pma.id DESC
                LIMIT :limit OFFSET :start
            ");
            foreach ($params as $k => $v) $stmt->bindValue($k, $v);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':start', $start, PDO::PARAM_INT);
            $stmt->execute();
            sendJson(true, ['data' => $stmt->fetchAll(PDO::FETCH_ASSOC), 'totalCount' => $totalCount]);
            break;

        case 'get_material_history': {
            $pid = (int)($_REQUEST['project_id'] ?? 0);
            $mid = (int)($_REQUEST['material_id'] ?? 0);
            if ($pid <= 0 || $mid <= 0) sendJson(true, ['items' => []]);

            $items = [];
            $queries = [
                [1, "SELECT COALESCE(po.po_date::text, '') AS trx_date, '1. PURCHASE ORDER (PO)' AS trx_type, po.po_number AS doc_no, COALESCE(sup.name, '-') AS ref_info, poi.qty::numeric AS qty, po.status AS doc_status, po.id AS doc_id FROM public.po_items poi JOIN public.purchase_orders po ON po.id = poi.po_id LEFT JOIN public.m_suppliers sup ON sup.id = po.supplier_id WHERE po.project_id = :pid AND poi.material_id = :mid"],
                [2, "SELECT COALESCE(gh.grn_date::text, '') AS trx_date, '2. GOODS RECEIPT (GRN)' AS trx_type, gh.ref_no AS doc_no, COALESCE(po.po_number, '-') AS ref_info, gd.qty_received::numeric AS qty, COALESCE(gh.status, 'open') AS doc_status, gh.id AS doc_id FROM public.grn_dtl gd JOIN public.grn_hdr gh ON gh.id = gd.grn_hdr_id JOIN public.po_items poi ON poi.id = gd.po_item_id JOIN public.purchase_orders po ON po.id = gh.po_id WHERE po.project_id = :pid AND poi.material_id = :mid"],
                [3, "SELECT COALESCE(wh.received_date::text, '') AS trx_date, '3. W/H RECEIVING' AS trx_type, wh.ref_no AS doc_no, COALESCE(w.name, '-') || COALESCE(' (Lot: ' || wd.lot_no || ')', '') AS ref_info, wd.qty_received::numeric AS qty, wh.status AS doc_status, wh.id AS doc_id FROM public.wh_receiving_dtl wd JOIN public.wh_receiving_hdr wh ON wh.id = wd.wh_receiving_hdr_id JOIN public.grn_dtl gd ON gd.id = wd.grn_dtl_id JOIN public.grn_hdr gh ON gh.id = gd.grn_hdr_id JOIN public.po_items poi ON poi.id = gd.po_item_id JOIN public.purchase_orders po ON po.id = gh.po_id LEFT JOIN public.warehouses w ON w.id = wh.warehouse_id WHERE po.project_id = :pid AND poi.material_id = :mid"],
                [4, "SELECT COALESCE(a.allocation_date::text, '') AS trx_date, '4. ALOKASI PROYEK' AS trx_type, a.allocation_no AS doc_no, COALESCE(w.name, '-') AS ref_info, a.qty_allocated::numeric AS qty, a.status AS doc_status, a.id AS doc_id FROM public.project_material_allocations a LEFT JOIN public.warehouses w ON w.id = a.warehouse_id WHERE a.project_id = :pid AND a.material_id = :mid"],
                [5, "SELECT COALESCE(sp.spk_date::text, '') AS trx_date, '5. SPK / WORK ORDER' AS trx_type, sp.spk_no AS doc_no, COALESCE(NULLIF(sp.foreman, ''), sp.spk_type, '-') AS ref_info, si.qty::numeric AS qty, sp.status AS doc_status, sp.id AS doc_id FROM public.spk_items si JOIN public.spk sp ON sp.id = si.spk_id WHERE sp.project_id = :pid AND si.material_id = :mid"],
                [6, "SELECT COALESCE(moh.issue_date::text, '') AS trx_date, '6. W/H ISSUING (KELUAR)' AS trx_type, moh.ref_no AS doc_no, COALESCE(w.name, '-') || COALESCE(' -> ' || NULLIF(moh.received_by_mandor, ''), '') AS ref_info, moi.qty_out::numeric AS qty, moh.status AS doc_status, moh.id AS doc_id FROM public.material_out_items moi JOIN public.material_out_header moh ON moh.id = moi.material_out_id LEFT JOIN public.warehouses w ON w.id = moh.warehouse_id WHERE moh.project_id = :pid AND moi.material_id = :mid"]
            ];
            foreach ($queries as $qItem) {
                try {
                    $st = $db->prepare($qItem[1]);
                    $st->execute([':pid' => $pid, ':mid' => $mid]);
                    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                        $r['sort_ord'] = $qItem[0];
                        $items[] = $r;
                    }
                } catch (Exception $e) {
                    error_log('[get_material_history][' . $qItem[0] . '] ' . $e->getMessage());
                }
            }
            usort($items, function ($a, $b) {
                if ($a['sort_ord'] !== $b['sort_ord']) return $a['sort_ord'] - $b['sort_ord'];
                $c = strcmp((string)$a['trx_date'], (string)$b['trx_date']);
                if ($c !== 0) return $c;
                return ((int)$a['doc_id']) - ((int)$b['doc_id']);
            });
            sendJson(true, ['items' => $items]);
            break;
        }

        case 'get_project_summary': {
            $pid = (int)($_REQUEST['project_id'] ?? 0);
            if ($pid <= 0) sendJson(true, ['project' => null, 'items' => []]);

            $stPrj = $db->prepare("SELECT id, name FROM public.projects WHERE id = :pid");
            $stPrj->execute([':pid' => $pid]);
            $prj = $stPrj->fetch(PDO::FETCH_ASSOC);

            $sql = "
                SELECT bi.id AS budget_item_id, bi.material_id, m.material_code, m.material_name,
                       COALESCE(NULLIF(bi.unit, ''), m.unit, '') AS unit,
                       COALESCE(bi.qty_plan, 0) AS qty_rab,
                       COALESCE((SELECT SUM(a.qty_allocated) FROM project_material_allocations a WHERE a.project_id = :pid AND a.budget_item_id = bi.id AND a.status IN ('ACTIVE','PENDING_PO','PO','PARTIAL_ISSUED','ISSUED','COMPLETED')), 0) AS qty_alloc,
                       COALESCE((SELECT SUM(a.qty_allocated) FROM project_material_allocations a WHERE a.project_id = :pid AND a.budget_item_id = bi.id AND a.status = 'ACTIVE'), 0) AS qty_active,
                       COALESCE((SELECT SUM(a.qty_allocated) FROM project_material_allocations a WHERE a.project_id = :pid AND a.budget_item_id = bi.id AND a.status = 'PENDING_PO'), 0) AS qty_pending_po,
                       COALESCE((SELECT MAX(a.id) FROM project_material_allocations a WHERE a.project_id = :pid AND a.budget_item_id = bi.id AND a.status = 'ACTIVE' AND (a.qty_allocated - a.qty_issued) > 0), 0) AS active_alloc_id,
                       COALESCE((SELECT SUM(poi.qty) FROM public.po_items poi JOIN public.purchase_orders po ON po.id = poi.po_id WHERE po.project_id = :pid AND poi.budget_item_id = bi.id AND po.status <> 'Dibatalkan'), 0) AS qty_po,
                       COALESCE((SELECT SUM(gd.qty_received) FROM public.grn_dtl gd JOIN public.grn_hdr gh ON gh.id = gd.grn_hdr_id JOIN public.po_items poi ON poi.id = gd.po_item_id JOIN public.purchase_orders po ON po.id = gh.po_id WHERE po.project_id = :pid AND poi.budget_item_id = bi.id AND COALESCE(LOWER(gh.status),'') NOT IN ('cancelled','canceled','dibatalkan','void','reversed')), 0) AS qty_grn,
                       COALESCE((SELECT SUM(wd.qty_received) FROM public.wh_receiving_dtl wd JOIN public.wh_receiving_hdr wh ON wh.id = wd.wh_receiving_hdr_id AND wh.status = 'posted' JOIN public.grn_dtl gd ON gd.id = wd.grn_dtl_id JOIN public.grn_hdr gh ON gh.id = gd.grn_hdr_id JOIN public.po_items poi ON poi.id = gd.po_item_id JOIN public.purchase_orders po ON po.id = gh.po_id WHERE po.project_id = :pid AND poi.budget_item_id = bi.id), 0) AS qty_wh_rcv,
                       GREATEST(
    COALESCE((SELECT SUM(a.qty_issued) FROM project_material_allocations a WHERE a.project_id = :pid AND a.budget_item_id = bi.id), 0),
    COALESCE((SELECT SUM(moi.qty_out) FROM public.material_out_items moi JOIN public.material_out_header moh ON moh.id = moi.material_out_id WHERE moh.project_id = :pid AND moi.material_id = bi.material_id AND moh.status = 'posted' AND moh.issue_type = 'PROJECT'), 0)
) AS qty_issued
                FROM public.budget_items bi
                JOIN public.materials m ON m.id = bi.material_id
                WHERE bi.project_id = :pid AND bi.category = 'Material' AND COALESCE(bi.qty_plan, 0) > 0
                ORDER BY m.material_name ASC
            ";
            $st = $db->prepare($sql);
            $st->execute([':pid' => $pid]);
            $rows = $st->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as &$r) {
                $r['qty_rab'] = (float)$r['qty_rab'];
                $r['qty_alloc'] = (float)$r['qty_alloc'];
                $r['qty_active'] = (float)$r['qty_active'];
                $r['qty_pending_po'] = (float)$r['qty_pending_po'];
                $r['qty_po'] = (float)$r['qty_po'];
                $r['qty_grn'] = (float)$r['qty_grn'];
                $r['qty_wh_rcv'] = (float)$r['qty_wh_rcv'];
                $r['qty_issued'] = (float)$r['qty_issued'];
                $r['qty_sisa_issue'] = max(0.0, $r['qty_active'] - $r['qty_issued']);
                $r['qty_sisa_rab'] = max(0.0, $r['qty_rab'] - $r['qty_alloc']);
                if ($r['qty_issued'] >= $r['qty_rab'] - 0.0001 && $r['qty_rab'] > 0) $r['stage'] = 'SELESAI ISSUE';
                elseif ($r['qty_sisa_issue'] > 0.0001) $r['stage'] = 'SIAP ISSUE';
                elseif ($r['qty_wh_rcv'] > 0.0001) $r['stage'] = 'DI GUDANG (W/H)';
                elseif ($r['qty_grn'] > 0.0001) $r['stage'] = 'TERIMA GRN';
                elseif ($r['qty_po'] > 0.0001) $r['stage'] = 'PROSES PO';
                elseif ($r['qty_pending_po'] > 0.0001) $r['stage'] = 'PERLU PO';
                else $r['stage'] = 'BELUM ALOKASI';
            }
            unset($r);
            sendJson(true, ['project' => $prj, 'items' => $rows]);
            break;
        }

        case 'get_projects':
            sendJson(true, $db->query("SELECT id, name FROM public.projects ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC));
            break;

        case 'get_warehouses':
            $pid = (int)($_REQUEST['project_id'] ?? 0);
            if ($pid > 0) {
                $stmt = $db->prepare("SELECT id, name FROM public.warehouses WHERE project_id = :pid OR project_id IS NULL ORDER BY name ASC");
                $stmt->execute([':pid' => $pid]);
            } else {
                $stmt = $db->query("SELECT id, name FROM public.warehouses ORDER BY name ASC");
            }
            sendJson(true, $stmt->fetchAll(PDO::FETCH_ASSOC));
            break;
        case 'get_project_materials':
            $pid = (int)($_REQUEST['project_id'] ?? 0);
            $exclId = (int)($_REQUEST['exclude_id'] ?? 0);
            if ($pid <= 0) sendJson(true, []);

            $stmt = $db->prepare("
                SELECT bi.id AS budget_item_id, bi.material_id, m.material_code, m.material_name,
                       COALESCE(NULLIF(bi.unit, ''), m.unit, '') AS unit,
                       GREATEST(0, COALESCE(bi.qty_plan, 0) - COALESCE((SELECT SUM(COALESCE(tm.qty_budget, 0)) FROM public.subcon_contract_tasks sct JOIN public.subcon_contracts sc ON sc.id = sct.contract_id JOIN public.project_tasks pt ON pt.id = sct.task_id JOIN public.task_materials tm ON tm.task_id = sct.task_id WHERE pt.project_id = bi.project_id AND tm.budget_item_id = bi.id AND COALESCE(sc.status, '') <> 'Dibatalkan' AND UPPER(COALESCE(sc.material_supply, '')) = 'INCLUDE'), 0)) AS qty_plan,
                       COALESCE((SELECT SUM(a.qty_allocated) FROM project_material_allocations a WHERE a.budget_item_id = bi.id AND a.status = 'ACTIVE' AND a.id <> :excl), 0) AS already_allocated,
                       COALESCE((SELECT SUM(CASE WHEN sm.movement_type = 'IN' THEN sm.qty ELSE -sm.qty END) FROM public.stock_movements sm JOIN public.warehouses w ON w.id = sm.warehouse_id WHERE sm.item_id = bi.material_id AND (w.project_id = :pid OR w.project_id IS NULL)), 0) AS stock_available
                FROM public.budget_items bi
                JOIN public.materials m ON m.id = bi.material_id
                WHERE bi.project_id = :pid AND bi.category = 'Material' AND COALESCE(bi.qty_plan, 0) > 0
                ORDER BY m.material_name ASC
            ");
            $stmt->execute([':pid' => $pid, ':excl' => $exclId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as &$r) {
                $r['qty_plan'] = (float)$r['qty_plan'];
                $r['already_allocated'] = (float)$r['already_allocated'];
                $r['remaining_quota'] = max(0.0, $r['qty_plan'] - $r['already_allocated']);
                $r['stock_available'] = max(0.0, (float)$r['stock_available']);
                $r['label'] = "{$r['material_name']} ({$r['material_code']}) - Sisa Kuota: {$r['remaining_quota']} {$r['unit']} | Stok: {$r['stock_available']}";
            }
            unset($r);
            sendJson(true, $rows);
            break;

        case 'create':
        case 'update':
            $id = (int)($_POST['id'] ?? 0);
            $pid = (int)($_POST['project_id'] ?? 0);
            $bid = (int)($_POST['budget_item_id'] ?? 0);
            $wid = (int)($_POST['warehouse_id'] ?? 0) ?: null;
            $qtyAlloc = round((float)($_POST['qty_allocated'] ?? 0), 3);
            $allocDate = trim((string)($_POST['allocation_date'] ?? date('Y-m-d')));
            $notes = trim((string)($_POST['notes'] ?? '')) ?: null;

            if ($pid <= 0 || $bid <= 0) sendJson(false, [], 'Proyek dan Material RAB wajib dipilih.');
            if ($qtyAlloc <= 0) sendJson(false, [], 'Qty Alokasi harus > 0.');

            $db->beginTransaction();
            try {
                $stBi = $db->prepare("SELECT bi.id, bi.material_id, GREATEST(0, COALESCE(bi.qty_plan, 0) - COALESCE((SELECT SUM(COALESCE(tm.qty_budget, 0)) FROM public.subcon_contract_tasks sct JOIN public.subcon_contracts sc ON sc.id = sct.contract_id JOIN public.project_tasks pt ON pt.id = sct.task_id JOIN public.task_materials tm ON tm.task_id = sct.task_id WHERE pt.project_id = bi.project_id AND tm.budget_item_id = bi.id AND COALESCE(sc.status, '') <> 'Dibatalkan' AND UPPER(COALESCE(sc.material_supply, '')) = 'INCLUDE'), 0)) AS qty_plan, COALESCE(NULLIF(bi.unit, ''), m.unit, '') AS unit, m.material_name FROM public.budget_items bi JOIN public.materials m ON m.id = bi.material_id WHERE bi.id = :bid AND bi.project_id = :pid");
                $stBi->execute([':bid' => $bid, ':pid' => $pid]);
                $bi = $stBi->fetch(PDO::FETCH_ASSOC);
                if (!$bi) throw new Exception('Item material tidak ditemukan pada RAB proyek ini.');

                $stUsed = $db->prepare("SELECT COALESCE(SUM(qty_allocated), 0) FROM project_material_allocations WHERE budget_item_id = :bid AND status IN ('ACTIVE', 'PENDING_APPROVAL', 'PENDING_PO', 'PO') AND id <> :id");
                $stUsed->execute([':bid' => $bid, ':id' => $id]);
                $sisaKuota = max(0.0, (float)$bi['qty_plan'] - (float)$stUsed->fetchColumn());
                if ($qtyAlloc > $sisaKuota + 0.0001) {
                    throw new Exception("Qty alokasi ({$qtyAlloc}) melebihi sisa kuota RAB ({$sisaKuota} {$bi['unit']}).");
                }

                if ($task === 'update' && $id > 0) {
                    $stCur = $db->prepare("SELECT allocation_no, qty_issued FROM project_material_allocations WHERE id = :id FOR UPDATE");
                    $stCur->execute([':id' => $id]);
                    $cur = $stCur->fetch(PDO::FETCH_ASSOC);
                    if (!$cur) throw new Exception('Data alokasi tidak ditemukan.');
                    if ($qtyAlloc < (float)$cur['qty_issued'] - 0.0001) {
                        throw new Exception("Qty alokasi tidak boleh < qty yang sudah di-issue ({$cur['qty_issued']}).");
                    }
                    $upd = $db->prepare("UPDATE project_material_allocations SET project_id = :pid, budget_item_id = :bid, material_id = :mid, warehouse_id = :wid, qty_rab = :qr, qty_allocated = :qa, unit = :u, allocation_date = CAST(:ad AS date), notes = :notes, updated_at = NOW() WHERE id = :id");
                    $upd->execute([':pid' => $pid, ':bid' => $bid, ':mid' => (int)$bi['material_id'], ':wid' => $wid, ':qr' => (float)$bi['qty_plan'], ':qa' => $qtyAlloc, ':u' => $bi['unit'], ':ad' => $allocDate, ':notes' => $notes, ':id' => $id]);
                    $db->commit();
                    sendJson(true, ['id' => $id], "Alokasi {$cur['allocation_no']} berhasil diperbarui.");
                } else {
                    $refNo = function_exists('CreateRefNoDb') ? CreateRefNoDb($db, 'project_material_allocations', 'allocation_no', 'ALC') : ('ALC-' . date('ym') . '-' . str_pad((string)rand(1, 99999), 5, '0', STR_PAD_LEFT));
                    $ins = $db->prepare("INSERT INTO project_material_allocations (allocation_no, project_id, budget_item_id, material_id, warehouse_id, qty_rab, qty_allocated, qty_issued, unit, allocation_date, notes, status, created_by) VALUES (:no, :pid, :bid, :mid, :wid, :qr, :qa, 0, :u, CAST(:ad AS date), :notes, 'ACTIVE', :uid) RETURNING id");
                    $ins->execute([':no' => $refNo, ':pid' => $pid, ':bid' => $bid, ':mid' => (int)$bi['material_id'], ':wid' => $wid, ':qr' => (float)$bi['qty_plan'], ':qa' => $qtyAlloc, ':u' => $bi['unit'], ':ad' => $allocDate, ':notes' => $notes, ':uid' => $userId]);
                    $newId = (int)$ins->fetchColumn();
                    $db->commit();
                    sendJson(true, ['id' => $newId, 'allocation_no' => $refNo], "Alokasi {$refNo} berhasil disimpan.");
                }
            } catch (Throwable $e) {
                if ($db->inTransaction()) $db->rollBack();
                sendJson(false, [], $e->getMessage());
            }
            break;

        case 'delete':
            $id = (int)($_POST['id'] ?? 0);
            $st = $db->prepare("SELECT allocation_no, qty_issued FROM project_material_allocations WHERE id = :id");
            $st->execute([':id' => $id]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row) sendJson(false, [], 'Data tidak ditemukan.');
            if ((float)$row['qty_issued'] > 0.0001) sendJson(false, [], "Alokasi {$row['allocation_no']} sudah memiliki transaksi Issue, tidak dapat dihapus.");
            $db->prepare("DELETE FROM project_material_allocations WHERE id = :id")->execute([':id' => $id]);
            sendJson(true, [], "Alokasi {$row['allocation_no']} berhasil dihapus.");
            break;

        case 'parse_smart_allocation': {
            $pid = (int)($_REQUEST['project_id'] ?? 0);
            $rawText = trim((string)($_REQUEST['prompt_text'] ?? ''));
            if ($rawText === '') sendJson(false, [], 'Teks permintaan alokasi tidak boleh kosong.');

            $allProjects = $db->query("SELECT id, name FROM public.projects ORDER BY LENGTH(name) DESC")->fetchAll(PDO::FETCH_ASSOC);
            $matchedProject = null;
            if ($pid > 0) {
                foreach ($allProjects as $pr) {
                    if ((int)$pr['id'] === $pid) { $matchedProject = $pr; break; }
                }
            }
            $workingText = $rawText;
            if (!$matchedProject) {
                $lowText = mb_strtolower($rawText);
                foreach ($allProjects as $pr) {
                    $pNameLow = mb_strtolower(trim((string)$pr['name']));
                    if ($pNameLow !== '' && mb_strpos($lowText, $pNameLow) !== false) {
                        $matchedProject = $pr;
                        $pid = (int)$pr['id'];
                        $workingText = preg_replace('/(?:untuk\s+|ke\s+|pada\s+)?(?:proyek\s+)?' . preg_quote($pr['name'], '/') . '/iu', ' ', $workingText);
                        break;
                    }
                }
            }
            if (!$matchedProject) {
                $stopWords = ['proyek','project','tolong','mohon','alokasikan','alokasi','semua','seluruh','material','matrerial','kebutuhan','rab','stok','cek','minta','kirimkan','siapkan','butuh','butuk','ambilkan','untuk','ke','pada','ini','dan','serta','sak','zak','batang','btg','kg','ton','m3','m2','m1','pcs','unit','roll','lembar','dus','box','kaleng','pail','liter','ltr'];
                preg_match_all('/[a-zA-Z0-9]+/u', mb_strtolower($rawText), $wMatches);
                $inputWords = [];
                foreach ($wMatches[0] ?? [] as $w) {
                    if (!in_array($w, $stopWords, true) && (mb_strlen($w) >= 2 || ctype_alpha($w))) {
                        $inputWords[] = $w;
                    }
                }
                $inputWords = array_values(array_unique($inputWords));
                $bestProj = null;
                $bestScore = 0;
                $matchedTokens = [];
                foreach ($allProjects as $pr) {
                    preg_match_all('/[a-zA-Z0-9]+/u', mb_strtolower((string)$pr['name']), $pMatches);
                    $projWords = array_values(array_unique($pMatches[0] ?? []));
                    $score = 0;
                    $curMatched = [];
                    foreach ($inputWords as $iw) {
                        foreach ($projWords as $pw) {
                            if ($iw === $pw) {
                                $score += (mb_strlen($iw) >= 2 ? 10 : 6);
                                $curMatched[] = $iw;
                            } elseif (mb_strlen($iw) >= 4 && mb_strlen($pw) >= 4 && levenshtein($iw, $pw) <= 1) {
                                $score += 7;
                                $curMatched[] = $iw;
                            } elseif (mb_strlen($iw) >= 4 && mb_strpos($pw, $iw) !== false) {
                                $score += 5;
                                $curMatched[] = $iw;
                            }
                        }
                    }
                    if ($score > $bestScore) {
                        $bestScore = $score;
                        $bestProj = $pr;
                        $matchedTokens = $curMatched;
                    }
                }
                if ($bestProj && $bestScore >= 10) {
                    $matchedProject = $bestProj;
                    $pid = (int)$matchedProject['id'];
                    foreach (array_unique($matchedTokens) as $mt) {
                        $workingText = preg_replace('/\b' . preg_quote($mt, '/') . '\b/iu', ' ', $workingText);
                    }
                }
            }
            if (!$matchedProject) {
                sendJson(false, ['need_project_select' => true, 'projects' => $allProjects], 'Nama proyek tidak terdeteksi di teks. Tulis nama proyek di teks (contoh: "Proyek Merr Surabaya butuh 50 sak semen") atau pilih proyek.');
            }

            $stRab = $db->prepare("
                SELECT
                    bi.id AS budget_item_id,
                    bi.material_id,
                    GREATEST(0, COALESCE(bi.qty_plan, 0) - COALESCE(sub_inc.qty_subcon, 0)) AS qty_plan,
                    COALESCE(bi.qty_plan, 0) AS qty_plan_gross,
                    COALESCE(sub_inc.qty_subcon, 0) AS qty_subcon_include,
                    COALESCE(NULLIF(bi.unit, ''), m.unit, '') AS unit,
                    m.material_code,
                    m.material_name,
                    COALESCE(al.used_qty, 0) AS already_allocated
                FROM public.budget_items bi
                JOIN public.materials m ON m.id = bi.material_id
                LEFT JOIN (
                    SELECT budget_item_id, SUM(qty_allocated) AS used_qty
                    FROM project_material_allocations
                    WHERE project_id = :pid AND status IN ('ACTIVE', 'PENDING_APPROVAL', 'PENDING_PO', 'PO')
                    GROUP BY budget_item_id
                ) al ON al.budget_item_id = bi.id
                LEFT JOIN (
                    SELECT tm.budget_item_id, SUM(COALESCE(tm.qty_budget, 0)) AS qty_subcon
                    FROM public.subcon_contract_tasks sct
                    JOIN public.subcon_contracts sc ON sc.id = sct.contract_id
                    JOIN public.project_tasks pt ON pt.id = sct.task_id
                    JOIN public.task_materials tm ON tm.task_id = sct.task_id
                    WHERE pt.project_id = :pid
                      AND COALESCE(sc.status, '') <> 'Dibatalkan'
                      AND UPPER(COALESCE(sc.material_supply, '')) = 'INCLUDE'
                    GROUP BY tm.budget_item_id
                ) sub_inc ON sub_inc.budget_item_id = bi.id
                WHERE bi.project_id = :pid
            ");
            $stRab->execute([':pid' => $pid]);
            $rabItems = $stRab->fetchAll(PDO::FETCH_ASSOC);

            $isAllMode = (bool)preg_match('/\b(semua|seluruh)\b/iu', $rawText);
            $parsedTokens = [];
            if ($isAllMode) {
                foreach ($rabItems as $ri) {
                    $rem = round(max(0.0, (float)$ri['qty_plan'] - (float)$ri['already_allocated']), 3);
                    if ($rem > 0.0001) {
                        $parsedTokens[] = [
                            'raw' => $ri['material_name'] . ' ' . $rem . ' ' . $ri['unit'],
                            'name' => $ri['material_name'],
                            'qty' => $rem,
                            'unit_hint' => $ri['unit']
                        ];
                    }
                }
                if (empty($parsedTokens)) {
                    sendJson(false, [], 'Semua material RAB proyek "' . $matchedProject['name'] . '" sudah teralokasi atau ditanggung subkon (INCLUDE).');
                }
            } else {
                $cleaned = preg_replace('/\b(tolong|mohon|alokasikan|alokasi|minta|kirimkan|siapkan|butuh|ambilkan|untuk|ke|pada|proyek|ini)\b/iu', ' ', $workingText);
                $segments = preg_split('/\s*(?:,|\n|;|\bdan\b|\bserta\b)\s*/iu', $cleaned);

                foreach ($segments as $seg) {
                    $seg = trim(preg_replace('/\s+/', ' ', $seg), " \t\n\r\0\x0B.-:");
                    if ($seg === '') continue;
                    if (preg_match('/^(.+?)\s+(\d+(?:[.,]\d+)?)\s*([a-zA-Z0-9\/._-]+)?$/u', $seg, $m)) {
                        $parsedTokens[] = ['raw' => $seg, 'name' => trim($m[1]), 'qty' => (float)str_replace(',', '.', $m[2]), 'unit_hint' => trim((string)($m[3] ?? ''))];
                    } elseif (preg_match('/^(\d+(?:[.,]\d+)?)\s*([a-zA-Z0-9\/._-]+)?\s+(.+)$/u', $seg, $m)) {
                        $parsedTokens[] = ['raw' => $seg, 'name' => trim($m[3]), 'qty' => (float)str_replace(',', '.', $m[1]), 'unit_hint' => trim((string)($m[2] ?? ''))];
                    }
                }
                if (empty($parsedTokens)) sendJson(false, [], 'Format item material tidak dikenali. Contoh: "Proyek Gedung A butuh semen 50 sak" atau "Alokasi semua material Gedung Wisma A".');
            }

            $warehouses = $db->query("SELECT id, name FROM public.warehouses ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
            $whMap = [];
            foreach ($warehouses as $w) $whMap[(int)$w['id']] = $w['name'];

            $previewItems = [];
            foreach ($parsedTokens as $tok) {
                $needle = mb_strtolower($tok['name']);
                $qtyReq = round((float)$tok['qty'], 3);
                $matches = [];
                foreach ($rabItems as $ri) {
                    $mName = mb_strtolower((string)$ri['material_name']);
                    $mCode = mb_strtolower((string)$ri['material_code']);
                    if ($mName === $needle || $mCode === $needle || strpos($mName, $needle) !== false || strpos($mCode, $needle) !== false) {
                        $matches[] = $ri;
                    }
                }
                if (empty($matches)) {
                    $stMat = $db->prepare("SELECT id AS material_id, material_code, material_name, COALESCE(unit, '') AS unit FROM public.materials WHERE material_name ILIKE :q OR material_code ILIKE :q LIMIT 3");
                    $stMat->execute([':q' => '%' . $tok['name'] . '%']);
                    $globalMats = $stMat->fetchAll(PDO::FETCH_ASSOC);
                    $previewItems[] = [
                        'raw_text' => $tok['raw'], 'material_id' => !empty($globalMats) ? (int)$globalMats[0]['material_id'] : 0,
                        'budget_item_id' => 0, 'material_code' => !empty($globalMats) ? $globalMats[0]['material_code'] : '-',
                        'material_name' => !empty($globalMats) ? $globalMats[0]['material_name'] : $tok['name'],
                        'unit' => !empty($globalMats) ? $globalMats[0]['unit'] : $tok['unit_hint'],
                        'qty_requested' => $qtyReq, 'qty_rab' => 0, 'remaining_rab' => 0,
                        'free_stock_total' => 0, 'allocatable_qty' => 0, 'shortage_pr_qty' => 0,
                        'warehouse_splits' => [], 'warehouse_summary' => 'Tidak ada stok bebas',
                        'is_over_rab' => true, 'status' => empty($globalMats) ? 'NOT_FOUND' : 'NOT_IN_RAB',
                        'note' => empty($globalMats) ? 'Material tidak ditemukan di master' : 'DITOLAK: Material tidak terdaftar di RAB proyek ini'
                    ];
                    continue;
                }

                $best = $matches[0];
                $mid = (int)$best['material_id'];
                $unit = (string)$best['unit'];

                $stPhys = $db->prepare("SELECT warehouse_id, COALESCE(SUM(CASE WHEN movement_type = 'IN' THEN qty ELSE -qty END), 0) AS phys FROM stock_movements WHERE item_id = :mid GROUP BY warehouse_id");
                $stPhys->execute([':mid' => $mid]);
                $physRows = $stPhys->fetchAll(PDO::FETCH_ASSOC);

                $stLock = $db->prepare("SELECT COALESCE(warehouse_id, 0) AS warehouse_id, COALESCE(SUM(GREATEST(qty_allocated - qty_issued, 0)), 0) AS locked FROM project_material_allocations WHERE material_id = :mid AND status IN ('ACTIVE', 'PENDING_APPROVAL') GROUP BY COALESCE(warehouse_id, 0)");
                $stLock->execute([':mid' => $mid]);
                $lockMap = [];
                $unassignedLock = 0.0;
                foreach ($stLock->fetchAll(PDO::FETCH_ASSOC) as $lr) {
                    $lWid = (int)$lr['warehouse_id'];
                    if ($lWid > 0) $lockMap[$lWid] = (float)$lr['locked'];
                    else $unassignedLock += (float)$lr['locked'];
                }

                $freePerWh = [];
                $freeTotal = 0.0;
                foreach ($physRows as $pr) {
                    $wId = (int)$pr['warehouse_id'];
                    $free = max(0.0, round((float)$pr['phys'] - ($lockMap[$wId] ?? 0.0), 3));
                    if ($unassignedLock > 0 && $free > 0) {
                        $deduct = min($free, $unassignedLock);
                        $free = round($free - $deduct, 3);
                        $unassignedLock = round($unassignedLock - $deduct, 3);
                    }
                    if ($free > 0) {
                        $freePerWh[] = ['warehouse_id' => $wId, 'warehouse_name' => $whMap[$wId] ?? ('Gudang #' . $wId), 'free_qty' => $free];
                        $freeTotal = round($freeTotal + $free, 3);
                    }
                }
                usort($freePerWh, function ($a, $b) { return $b['free_qty'] <=> $a['free_qty']; });

                $needToCover = $qtyReq;
                $splits = [];
                foreach ($freePerWh as $fw) {
                    if ($needToCover <= 0.0001) break;
                    $take = round(min($needToCover, $fw['free_qty']), 3);
                    if ($take > 0) {
                        $splits[] = ['warehouse_id' => $fw['warehouse_id'], 'warehouse_name' => $fw['warehouse_name'], 'qty' => $take];
                        $needToCover = round($needToCover - $take, 3);
                    }
                }
                $allocatableQty = round($qtyReq - $needToCover, 3);
                $shortagePrQty = round(max(0.0, $needToCover), 3);
                $whSummary = empty($splits) ? ('Stok bebas kosong (0 ' . $unit . ')') : (count($splits) === 1 ? ($splits[0]['warehouse_name'] . ' (' . $splits[0]['qty'] . ' ' . $unit . ')') : ('Tersebar di ' . count($splits) . ' gudang (' . implode(', ', array_map(function($x){ return $x['warehouse_name'].': '.$x['qty']; }, $splits)) . ' ' . $unit . ')'));

                $qtyRab = round((float)$best['qty_plan'], 3);
                $remRab = round(max(0.0, $qtyRab - (float)$best['already_allocated']), 3);
                $isOverRab = ($qtyReq > $remRab + 0.0001);
                if ($isOverRab) {
                    $allocatableQty = 0.0;
                    $shortagePrQty = 0.0;
                    $splits = [];
                    $whSummary = 'Ditolak (Melebihi Sisa RAB)';
                }
                $status = $isOverRab ? 'REJECTED_RAB' : ($shortagePrQty > 0 ? 'NEED_PR' : 'READY');
                $note = $isOverRab ? "DITOLAK: Permintaan ({$qtyReq} {$unit}) melebihi Sisa RAB ({$remRab} {$unit}). Harap sesuaikan qty." : ($status === 'NEED_PR' ? "Stok bebas tersedia {$allocatableQty} {$unit}, kurang {$shortagePrQty} {$unit} -> Ajukan PR" : (count($splits) > 1 ? 'Siap dialokasikan (sebaran multi-gudang)' : 'Siap dialokasikan (stok & RAB mencukupi)'));

                $previewItems[] = [
                    'raw_text' => $tok['raw'], 'material_id' => $mid, 'budget_item_id' => (int)$best['budget_item_id'],
                    'material_code' => $best['material_code'], 'material_name' => $best['material_name'], 'unit' => $unit,
                    'qty_requested' => $qtyReq, 'qty_rab' => $qtyRab, 'remaining_rab' => $remRab,
                    'free_stock_total' => $freeTotal, 'allocatable_qty' => $allocatableQty, 'shortage_pr_qty' => $shortagePrQty,
                    'warehouse_splits' => $splits, 'warehouse_summary' => $whSummary,
                    'is_over_rab' => $isOverRab, 'status' => $status, 'note' => $note
                ];
            }
            sendJson(true, ['project' => ['id' => (int)$matchedProject['id'], 'name' => $matchedProject['name']], 'items' => $previewItems], 'Proyek "' . $matchedProject['name'] . '" terdeteksi (' . count($previewItems) . ' item).');
            break;
        }

        case 'save_smart_allocation': {
            $pid = (int)($_POST['project_id'] ?? 0);
            $allocDate = trim((string)($_POST['allocation_date'] ?? date('Y-m-d')));
            $items = json_decode((string)($_POST['items'] ?? '[]'), true);
            if ($pid <= 0) sendJson(false, [], 'Proyek wajib terdeteksi atau dipilih.');
            if (!is_array($items) || empty($items)) sendJson(false, [], 'Daftar item alokasi kosong.');

            $db->beginTransaction();
            try {
                $createdActive = 0;
                $createdPending = 0;
                $prShortages = [];
                foreach ($items as $it) {
                    $mid = (int)($it['material_id'] ?? 0);
                    $bid = (int)($it['budget_item_id'] ?? 0) ?: null;
                    $unit = trim((string)($it['unit'] ?? ''));
                    $qtyReq = round((float)($it['qty_requested'] ?? 0), 3);
                    $shortagePr = round((float)($it['shortage_pr_qty'] ?? 0), 3);
                    $splits = is_array($it['warehouse_splits'] ?? null) ? $it['warehouse_splits'] : [];
                    if ($mid <= 0 || $qtyReq <= 0) continue;

                    if ($shortagePr > 0) $prShortages[] = ($it['material_name'] ?? ('Material #' . $mid)) . ' (' . $shortagePr . ' ' . $unit . ')';

                    $qtyRab = 0.0;
                    $isOverRab = true;
                    if ($bid) {
                        $stBi = $db->prepare("SELECT GREATEST(0, COALESCE(bi.qty_plan, 0) - COALESCE((SELECT SUM(COALESCE(tm.qty_budget, 0)) FROM public.subcon_contract_tasks sct JOIN public.subcon_contracts sc ON sc.id = sct.contract_id JOIN public.project_tasks pt ON pt.id = sct.task_id JOIN public.task_materials tm ON tm.task_id = sct.task_id WHERE pt.project_id = bi.project_id AND tm.budget_item_id = bi.id AND COALESCE(sc.status, '') <> 'Dibatalkan' AND UPPER(COALESCE(sc.material_supply, '')) = 'INCLUDE'), 0)) AS qty_plan, COALESCE(NULLIF(bi.unit, ''), m.unit, '') AS unit FROM public.budget_items bi JOIN public.materials m ON m.id = bi.material_id WHERE bi.id = :bid AND bi.project_id = :pid");
                        $stBi->execute([':bid' => $bid, ':pid' => $pid]);
                        $bi = $stBi->fetch(PDO::FETCH_ASSOC);
                        if ($bi) {
                            $qtyRab = (float)$bi['qty_plan'];
                            if ($unit === '') $unit = $bi['unit'];
                            $stUsed = $db->prepare("SELECT COALESCE(SUM(qty_allocated), 0) FROM project_material_allocations WHERE budget_item_id = :bid AND status IN ('ACTIVE', 'PENDING_APPROVAL', 'PENDING_PO', 'PO')");
                            $stUsed->execute([':bid' => $bid]);
                            $sisaKuota = max(0.0, $qtyRab - (float)$stUsed->fetchColumn());
                            $isOverRab = ($qtyReq > $sisaKuota + 0.0001);
                        }
                    }

                    if (!$bid || $isOverRab) { throw new Exception("Permintaan untuk " . ($it['material_name'] ?? 'material') . " melebihi sisa kuota RAB atau tidak terdaftar di RAB."); }
                    $isMultiWh = count($splits) > 1;

                    foreach ($splits as $sp) {
                        $spQty = round((float)($sp['qty'] ?? 0), 3);
                        if ($spQty <= 0) continue;
                        $spWid = !empty($sp['warehouse_id']) ? (int)$sp['warehouse_id'] : null;
                        $noteParts = ['[Smart-Alloc]'];
                        if ($isMultiWh) $noteParts[] = 'Sebaran multi-gudang (' . ($sp['warehouse_name'] ?? '') . ')';
                        if ($shortagePr > 0) $noteParts[] = 'Kekurangan ' . $shortagePr . ' ' . $unit . ' dicatat untuk PR/PO';
                        $noteParts[] = 'Alokasi stok bebas sesuai RAB';

                        $refNo = function_exists('CreateRefNoDb') ? CreateRefNoDb($db, 'project_material_allocations', 'allocation_no', 'ALC') : ('ALC-' . date('ym') . '-' . str_pad((string)rand(1, 99999), 5, '0', STR_PAD_LEFT));
                        $ins = $db->prepare("INSERT INTO project_material_allocations (allocation_no, project_id, budget_item_id, material_id, warehouse_id, qty_rab, qty_allocated, qty_issued, unit, allocation_date, notes, status, created_by) VALUES (:no, :pid, :bid, :mid, :wid, :qr, :qa, 0, :u, CAST(:ad AS date), :notes, 'ACTIVE', :uid)");
                        $ins->execute([':no' => $refNo, ':pid' => $pid, ':bid' => $bid, ':mid' => $mid, ':wid' => $spWid, ':qr' => $qtyRab, ':qa' => $spQty, ':u' => $unit, ':ad' => $allocDate, ':notes' => implode(' | ', $noteParts), ':uid' => $userId]);
                        $createdActive++;
                    }

                    if ($shortagePr > 0.0001) {
                        $refNo = function_exists('CreateRefNoDb') ? CreateRefNoDb($db, 'project_material_allocations', 'allocation_no', 'ALC') : ('ALC-' . date('ym') . '-' . str_pad((string)rand(1, 99999), 5, '0', STR_PAD_LEFT));
                        $bookNote = '[Smart-Alloc] Booked / Menunggu PO (Stok gudang kosong, diajukan ke Purchase Order)';
                        $insBook = $db->prepare("INSERT INTO project_material_allocations (allocation_no, project_id, budget_item_id, material_id, warehouse_id, qty_rab, qty_allocated, qty_issued, unit, allocation_date, notes, status, created_by) VALUES (:no, :pid, :bid, :mid, NULL, :qr, :qa, 0, :u, CAST(:ad AS date), :notes, 'PENDING_PO', :uid)");
                        $insBook->execute([':no' => $refNo, ':pid' => $pid, ':bid' => $bid, ':mid' => $mid, ':qr' => $qtyRab, ':qa' => $shortagePr, ':u' => $unit, ':ad' => $allocDate, ':notes' => $bookNote, ':uid' => $userId]);
                        $createdPending++;
                    }
                }
                $db->commit();
                $msg = "{$createdActive} alokasi stok bebas (ACTIVE) & {$createdPending} booking menunggu PO (PENDING_PO) berhasil disimpan.";
                if (!empty($prShortages)) $msg .= ' Item ke PO: ' . implode(', ', $prShortages) . '.';
                sendJson(true, ['active_count' => $createdActive, 'pending_count' => $createdPending, 'pr_shortages' => $prShortages], $msg);
            } catch (Throwable $ex) {
                $db->rollBack();
                throw $ex;
            }
            break;
        }

        default:
            sendJson(false, [], 'Task tidak dikenali.');
    }
} catch (Throwable $e) {
    error_log('[material_allocationCRD] ' . $e->getMessage());
    sendJson(false, [], 'Error: ' . $e->getMessage());
}
