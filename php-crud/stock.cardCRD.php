<?php
require_once __DIR__ . '/../php-func/user.valid.php';
/**
* stock.cardCRD.php — Stock Card (kartu stok per item, per gudang / semua gudang)
* Output: baris "Saldo Awal" + mutasi periode + running balance, plus ringkasan.
* Action: card | lookup_warehouses | lookup_items | snapshot
*
* [FINAL FIX 2026-11-08]
* RULE:
*   - lookup_warehouses: HANYA gudang yang punya stok (ada di stock_movements)
*   - lookup_items: HANYA material yang punya stok di gudang terpilih
*     (pakai EXISTS stock_movements dengan filter warehouse_id)
*   - Posisi parameter: $1, $2, $3, ... (bukan :named) untuk pg_query_params()
*
* [2026-11-10]
*   - lookup_items kini mengirim qty_on_hand (sebelumnya dipakai UI tapi tidak pernah dikirim)
*   - action baru 'snapshot': data mentah 1 gudang untuk dipakai offline di HP
*/
ob_start();
ini_set('display_errors', '0');
require_once '../php-func/function.all.php';
require_once '../php-class/crudClass.php';
require_once '../php-func/function.stock.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }
$stockCardUserId = (int)($_SESSION['user_id'] ?? 0);
if ($stockCardUserId <= 0) {
    http_response_code(401);
    WhFail('Sesi berakhir, silakan login kembali.');
}
if ((int)($_SESSION['FormAccess'] ?? 0) < 1) {
    http_response_code(403);
    WhFail('Anda tidak memiliki hak akses untuk membaca kartu stok.');
}

$action = WhReq('action', 'card');

try {
    switch ($action) {
        case 'card':              CardLoad(); break;
        case 'lookup_warehouses': CardLookupWarehouses(); break;
        case 'lookup_items':      CardLookupItems(); break;
        case 'snapshot':          CardSnapshot(); break;
        default: throw new WhException('Action tidak dikenali.');
    }
} catch (WhException $e) {
    WhFail($e->getMessage());
} catch (Exception $e) {
    WhLog('stockcardCRD: ' . $e->getMessage());
    WhFail('Terjadi kesalahan pada server. Hubungi administrator.');
}

/* ------------------------------------------------------------------
 * [RULE 1] Hanya gudang yang memiliki stok (pernah ada mutasi)
 * ------------------------------------------------------------------ */
function CardLookupWarehouses() {
    $sql = "SELECT DISTINCT w.id, w.name 
            FROM warehouses w 
            WHERE w.active = true 
            AND EXISTS (
                SELECT 1 FROM stock_movements s 
                WHERE s.warehouse_id = w.id
            )
            ORDER BY w.name";
    
    $rows = WhRows($sql);
    
    // Tambahkan opsi "-- Semua Gudang --" di awal
    array_unshift($rows, array('id' => 0, 'name' => '-- Semua Gudang --'));
    
    WhJson(array('success' => true, 'totalCount' => count($rows), 'data' => $rows));
}

/* ------------------------------------------------------------------
 * [RULE 2] Material HANYA yang punya stok di gudang terpilih
 * warehouse_id WAJIB diisi (tidak boleh 0/kosong)
 * Posisi parameter: $1 = query, $2 = warehouse_id
 * ------------------------------------------------------------------ */
function CardLookupItems() {
    $wid = (int)WhReq('warehouse_id');
    $q   = trim(WhReq('query'));
    $wf1 = $wid > 0 ? " AND s2.warehouse_id = $2" : "";
    $wf2 = $wid > 0 ? " AND (a.warehouse_id = $2 OR a.warehouse_id IS NULL)" : "";
    $wf3 = $wid > 0 ? " AND s.warehouse_id = $2" : "";
    $sql = "SELECT m.id AS item_id, m.material_code, m.material_name, m.unit,
                   (SELECT COALESCE(SUM(CASE WHEN s2.movement_type='IN' THEN s2.qty ELSE -s2.qty END),0) FROM stock_movements s2 WHERE s2.item_id = m.id {$wf1}) AS qty_on_hand,
                   (SELECT COALESCE(SUM(GREATEST(a.qty_allocated - a.qty_issued, 0)),0) FROM project_material_allocations a WHERE a.material_id = m.id AND a.status = 'ACTIVE' {$wf2}) AS qty_allocated
            FROM materials m
            WHERE (m.material_name ILIKE $1 OR m.material_code ILIKE $1)
            AND EXISTS (SELECT 1 FROM stock_movements s WHERE s.item_id = m.id {$wf3})
            ORDER BY m.material_name LIMIT 100";
    $rows = WhRows($sql, $wid > 0 ? array('%' . $q . '%', $wid) : array('%' . $q . '%'));
    foreach ($rows as &$r) {
        $r['qty_on_hand'] = round((float)$r['qty_on_hand'], 4);
        $r['qty_allocated'] = round((float)$r['qty_allocated'], 4);
        $r['free_stock'] = round(max(0.0, $r['qty_on_hand'] - $r['qty_allocated']), 4);
    }
    unset($r);
    if ($q === '') array_unshift($rows, array('item_id' => 0, 'material_code' => 'ALL', 'material_name' => '-- Semua Barang --', 'unit' => 'All', 'qty_on_hand' => 0, 'qty_allocated' => 0, 'free_stock' => 0));
    WhJson(array('success' => true, 'totalCount' => count($rows), 'data' => $rows));
}
function CardLoad() {
    $itemId = (int)WhReq('item_id');
    $wid    = (int)WhReq('warehouse_id');
    $from   = WhDate(WhReq('date_from'), 'Tanggal awal');
    $to     = WhDate(WhReq('date_to'), 'Tanggal akhir');
    if ($from > $to) throw new WhException('Tanggal awal tidak boleh melebihi tanggal akhir.');

    if ($itemId < 1) {
        $wf = $wid > 0 ? " AND s.warehouse_id = $3" : "";
        $sql = "WITH sa AS (
                    SELECT s.item_id, s.warehouse_id,
                           SUM(CASE WHEN s.movement_date < $1 THEN (CASE WHEN s.movement_type='IN' THEN s.qty ELSE -s.qty END) ELSE 0 END) AS opening,
                           SUM(CASE WHEN s.movement_date BETWEEN $1 AND $2 AND s.movement_type='IN' THEN s.qty ELSE 0 END) AS qty_in,
                           SUM(CASE WHEN s.movement_date BETWEEN $1 AND $2 AND s.movement_type='OUT' THEN s.qty ELSE 0 END) AS qty_out,
                           SUM(CASE WHEN s.movement_type='IN' THEN s.qty ELSE -s.qty END) AS balance,
                           MAX(CASE WHEN s.movement_type='IN' THEN s.unit_cost ELSE 0 END) AS unit_cost,
                           COALESCE(STRING_AGG(DISTINCT bl.code || CASE WHEN COALESCE(bl.name,'')<>'' THEN ' (' || bl.name || ')' ELSE '' END, ', '), '-') AS bin_label,
                           (SELECT TRIM(CONCAT_WS(' ', NULLIF(s2.reference_type,''), NULLIF(s2.reference_no,''), CASE WHEN COALESCE(s2.remark,'')<>'' THEN '- ' || s2.remark END)) FROM stock_movements s2 WHERE s2.item_id = s.item_id AND s2.warehouse_id = s.warehouse_id ORDER BY s2.movement_date DESC, s2.id DESC LIMIT 1) AS last_doc_fix
                    FROM stock_movements s LEFT JOIN public.bin_locations bl ON bl.id = s.bin_location_id WHERE 1=1 {$wf} GROUP BY s.item_id, s.warehouse_id
                ), al AS (
                    SELECT a.material_id, a.warehouse_id,
                           STRING_AGG(DISTINCT COALESCE(p.name, 'Proyek #' || a.project_id) || ' (' || ROUND(GREATEST(a.qty_allocated - a.qty_issued, 0)::numeric, 2) || ')', ', ') AS project_name,
                           SUM(GREATEST(a.qty_allocated - a.qty_issued, 0)) AS qty_locked
                    FROM project_material_allocations a LEFT JOIN public.projects p ON p.id = a.project_id
                    WHERE a.status = 'ACTIVE' AND (a.qty_allocated - a.qty_issued) > 0.0001 GROUP BY a.material_id, a.warehouse_id
                )
                SELECT m.material_code, m.material_name, m.unit,
                       COALESCE(al.project_name, p2.name, 'Umum / Belum Dialokasikan') AS project_name,
                       w.name AS warehouse_name, sa.bin_label, sa.last_doc_fix, sa.opening, sa.qty_in, sa.qty_out, sa.balance,
                       COALESCE(al.qty_locked, 0) AS qty_allocated, GREATEST(sa.balance - COALESCE(al.qty_locked, 0), 0) AS free_stock, sa.unit_cost
                FROM sa JOIN materials m ON m.id = sa.item_id JOIN warehouses w ON w.id = sa.warehouse_id LEFT JOIN public.projects p2 ON p2.id = w.project_id
                LEFT JOIN al ON al.material_id = sa.item_id AND (al.warehouse_id = sa.warehouse_id OR al.warehouse_id IS NULL)
                WHERE ABS(sa.balance) > 0.0001 OR sa.qty_in > 0 OR sa.qty_out > 0
                ORDER BY m.material_name ASC, project_name ASC, w.name ASC";
        $rows = WhRows($sql, $wid > 0 ? array($from, $to, $wid) : array($from, $to));
        $data = array(); $tO = 0; $tI = 0; $tOut = 0; $tE = 0; $tA = 0; $tF = 0;
        foreach ($rows as $r) {
            $bal = round((float)$r['balance'], 4); $alc = round((float)$r['qty_allocated'], 4); $fr = round(max(0.0, $bal - $alc), 4);
            $tO += (float)$r['opening']; $tI += (float)$r['qty_in']; $tOut += (float)$r['qty_out']; $tE += $bal; $tA += $alc; $tF += $fr;
            $data[] = array('row_type' => 'SUMMARY', 'material_label' => $r['material_code'] . ' - ' . $r['material_name'] . ' (' . $r['unit'] . ')', 'project_name' => $r['project_name'], 'warehouse_name' => $r['warehouse_name'], 'bin_label' => ($r['bin_label'] ?: '-'), 'movement_date' => $to, 'reference_type' => '', 'reference_no' => trim((string)($r['last_doc_fix'] ?? '')), 'remark' => '', 'opening' => round((float)$r['opening'], 4), 'qty_in' => (float)$r['qty_in'], 'qty_out' => (float)$r['qty_out'], 'balance' => $bal, 'qty_allocated' => $alc, 'free_stock' => $fr, 'unit_cost' => (float)$r['unit_cost']);
        }
        WhJson(array('success' => true, 'totalCount' => count($data), 'data' => $data, 'allocations' => array(), 'summary' => array('opening' => round($tO, 4), 'total_in' => round($tI, 4), 'total_out' => round($tOut, 4), 'ending' => round($tE, 4), 'total_allocated' => round($tA, 4), 'free_stock' => round($tF, 4))));
        return;
    }

    $p1 = $wid > 0 ? array($itemId, $from, $wid) : array($itemId, $from);
    $p2 = $wid > 0 ? array($itemId, $from, $to, $wid) : array($itemId, $from, $to);
    $o = WhRow("SELECT COALESCE(SUM(CASE WHEN movement_type='IN' THEN qty ELSE -qty END),0) AS q FROM stock_movements WHERE item_id=$1 AND movement_date < $2" . ($wid > 0 ? " AND warehouse_id=$3" : ""), $p1);
    $balance = round((float)$o['q'], 4);
    $mv = WhRows("SELECT s.id, s.movement_date, s.movement_type, s.qty, s.unit_cost, s.reference_type, s.reference_no, s.remark, w.name AS warehouse_name, COALESCE(bl.code || CASE WHEN COALESCE(bl.name,'')<>'' THEN ' (' || bl.name || ')' ELSE '' END, '-') AS bin_label, m.material_code, m.material_name, COALESCE(p.name, 'Umum') AS project_name FROM stock_movements s JOIN warehouses w ON w.id=s.warehouse_id LEFT JOIN public.bin_locations bl ON bl.id=s.bin_location_id JOIN materials m ON m.id=s.item_id LEFT JOIN public.projects p ON p.id=w.project_id WHERE s.item_id=$1 AND s.movement_date BETWEEN $2 AND $3" . ($wid > 0 ? " AND s.warehouse_id=$4" : "") . " ORDER BY m.material_name ASC, project_name ASC, w.name ASC, s.movement_date ASC, s.id ASC", $p2);
    $allocRows = WhRows("SELECT COALESCE(p.name, 'Proyek #' || a.project_id) AS project_name, GREATEST(a.qty_allocated - a.qty_issued, 0) AS qty_locked FROM project_material_allocations a LEFT JOIN public.projects p ON p.id = a.project_id WHERE a.material_id = $1 AND a.status = 'ACTIVE' AND (a.qty_allocated - a.qty_issued) > 0.0001" . ($wid > 0 ? " AND (a.warehouse_id = $2 OR a.warehouse_id IS NULL)" : "") . " ORDER BY p.name ASC", $wid > 0 ? array($itemId, $wid) : array($itemId));
    $tLock = 0.0;
    foreach ($allocRows as &$ar) { $ar['qty_locked'] = round((float)$ar['qty_locked'], 4); $tLock = round($tLock + $ar['qty_locked'], 4); }
    unset($ar);
    $free = round(max(0.0, $balance - $tLock), 4);
    $data = array(array('row_type' => 'OPEN', 'material_label' => 'Saldo Awal', 'project_name' => '-', 'movement_date' => $from, 'reference_type' => '', 'reference_no' => '', 'warehouse_name' => '', 'bin_label' => '-', 'remark' => 'Saldo Awal', 'opening' => $balance, 'qty_in' => null, 'qty_out' => null, 'unit_cost' => null, 'balance' => $balance, 'qty_allocated' => $tLock, 'free_stock' => $free));
    $tI = 0; $tOut = 0;
    foreach ($mv as $r) {
        $q = (float)$r['qty']; $isIn = ($r['movement_type'] === 'IN');
        $balance = round($balance + ($isIn ? $q : -$q), 4);
        if ($isIn) $tI += $q; else $tOut += $q;
        $data[] = array('row_type' => 'MOV', 'material_label' => $r['material_code'] . ' - ' . $r['material_name'], 'project_name' => $r['project_name'], 'warehouse_name' => $r['warehouse_name'], 'bin_label' => ($r['bin_label'] ?: '-'), 'movement_date' => $r['movement_date'], 'reference_type' => $r['reference_type'], 'reference_no' => $r['reference_no'], 'remark' => $r['remark'], 'opening' => null, 'qty_in' => $isIn ? $q : null, 'qty_out' => $isIn ? null : $q, 'unit_cost' => (float)$r['unit_cost'], 'balance' => $balance, 'qty_allocated' => $tLock, 'free_stock' => max(0.0, round($balance - $tLock, 4)));
    }
    WhJson(array('success' => true, 'totalCount' => count($data), 'data' => $data, 'allocations' => $allocRows, 'summary' => array('opening' => (float)$o['q'], 'total_in' => round($tI, 4), 'total_out' => round($tOut, 4), 'ending' => $balance, 'total_allocated' => $tLock, 'free_stock' => $free)));
}

function CardSnapshot() {
    $wid = (int)WhReq('warehouse_id');
    if ($wid < 1) { throw new WhException('Gudang wajib dipilih.'); }

    $rawFrom = trim((string)WhReq('date_from'));
    $from = ($rawFrom === '') ? date('Y-m-d', strtotime('-90 days')) : WhDate($rawFrom, 'Tanggal awal');

    $wh = WhRow("SELECT name FROM warehouses WHERE id=$1", array($wid));
    if (!$wh) { throw new WhException('Gudang tidak ditemukan.'); }

    $items = WhRows("SELECT m.id AS item_id, m.material_code, m.material_name, m.unit,
                            COALESCE(SUM(CASE WHEN s.movement_type='IN' THEN s.qty ELSE -s.qty END),0) AS qty_on_hand,
                            COALESCE(SUM(CASE WHEN s.movement_date < $2
                                              THEN (CASE WHEN s.movement_type='IN' THEN s.qty ELSE -s.qty END)
                                              ELSE 0 END),0) AS opening
                     FROM materials m
                     JOIN stock_movements s ON s.item_id = m.id
                     WHERE s.warehouse_id = $1
                     GROUP BY m.id, m.material_code, m.material_name, m.unit
                     ORDER BY m.material_name", array($wid, $from));

    $mv = WhRows("SELECT s.id, s.item_id, s.movement_date, s.movement_type, s.qty, s.unit_cost,
                         s.reference_type, s.reference_no, s.remark
                  FROM stock_movements s
                  WHERE s.warehouse_id = $1 AND s.movement_date >= $2
                  ORDER BY s.movement_date, s.id
                  LIMIT 50001", array($wid, $from));

    if (count($mv) > 50000) {
        throw new WhException('Data terlalu besar. Pilih rentang sinkron yang lebih pendek (mis. 30 hari).');
    }

    foreach ($items as &$it) {
        $it['item_id']     = (int)$it['item_id'];
        $it['qty_on_hand'] = round((float)$it['qty_on_hand'], 4);
        $it['opening']     = round((float)$it['opening'], 4);
    }
    unset($it);
    foreach ($mv as &$r) {
        $r['id']        = (int)$r['id'];
        $r['item_id']   = (int)$r['item_id'];
        $r['qty']       = (float)$r['qty'];
        $r['unit_cost'] = (float)$r['unit_cost'];
    }
    unset($r);

    WhJson(array(
        'success'        => true,
        'warehouse_id'   => $wid,
        'warehouse_name' => $wh['name'],
        'date_from'      => $from,
        'generated_at'   => date('c'),
        'items'          => $items,
        'movements'      => $mv
    ));
}
