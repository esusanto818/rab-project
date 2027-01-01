<?php
require_once __DIR__ . "/../php-func/user.valid.php";
ini_set("display_errors", "0");
ob_start();
require_once __DIR__ . "/../php-func/function.all.php";
require_once __DIR__ . "/../php-class/crudClass.php";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header("Content-Type: application/json");

function sendJson($ok, $data = [], $msg = "", $extra = []) {
    $res = array_merge(["success" => $ok, "message" => $msg], $extra);
    if ($ok) {
        $res["data"] = (is_array($data) && isset($data["data"])) ? $data["data"] : $data;
        if (is_array($data) && isset($data["totalCount"])) $res["totalCount"] = $data["totalCount"];
    }
    if (ob_get_length()) ob_clean();
    echo json_encode($res, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if ((int)($_SESSION["user_id"] ?? 0) <= 0) { http_response_code(401); sendJson(false, [], "Sesi berakhir."); }
if ((int)($_SESSION["FormAccess"] ?? 0) < 1) { http_response_code(403); sendJson(false, [], "Hak akses ditolak."); }

try {
    $db = new crud();
    $action = $_REQUEST["action"] ?? "";
    $task   = $_REQUEST["task"] ?? "";

    // 1. Sublist Task Per Proyek via public.task_materials
    if ($action === "get_project_tasks") {
        $pid = (int)($_REQUEST["project_id"] ?? 0);
        if ($pid <= 0) sendJson(true, ["data" => [], "totalCount" => 0]);

        $sql = "
            WITH pma_agg AS (
                SELECT bi2.id AS budget_item_id,
                       COALESCE(SUM(CASE WHEN UPPER(COALESCE(pma.status, 'ACTIVE')) NOT IN ('CANCELLED', 'VOID', 'DRAFT') THEN pma.qty_allocated ELSE 0 END), 0) AS alloc_bi,
                       COALESCE(SUM(CASE WHEN UPPER(COALESCE(pma.status, 'ACTIVE')) NOT IN ('CANCELLED', 'VOID', 'DRAFT') THEN pma.qty_issued ELSE 0 END), 0) AS iss_bi
                FROM public.budget_items bi2
                LEFT JOIN public.project_material_allocations pma
                  ON pma.project_id = bi2.project_id
                 AND (pma.budget_item_id = bi2.id OR (pma.budget_item_id IS NULL AND pma.material_id = bi2.material_id))
                WHERE bi2.project_id = :pid
                GROUP BY bi2.id
            ),
            ret_agg AS (
                SELECT mli.material_id, COALESCE(SUM(mli.qty), 0) AS ret_mat
                FROM public.material_leftover_items mli
                JOIN public.material_leftover_header mlh ON mlh.id = mli.header_id
                WHERE mlh.project_id = :pid AND LOWER(COALESCE(mlh.status, '')) = 'posted'
                GROUP BY mli.material_id
            ),
            tm_calc AS (
                SELECT tm.task_id,
                       tm.id AS tm_id,
                       COALESCE(tm.qty_budget, 0) AS qty_req,
                       LEAST(COALESCE(tm.qty_budget, 0), COALESCE(pa.alloc_bi, 0)) AS qty_alloc_task,
                       LEAST(COALESCE(tm.qty_budget, 0), COALESCE(pa.iss_bi, 0)) AS qty_iss_task,
                       COALESCE(ra.ret_mat, 0) AS qty_ret_mat
                FROM public.task_materials tm
                JOIN public.project_tasks pt ON pt.id = tm.task_id
                JOIN public.budget_items bi ON bi.id = tm.budget_item_id
                LEFT JOIN pma_agg pa ON pa.budget_item_id = bi.id
                LEFT JOIN ret_agg ra ON ra.material_id = bi.material_id
                WHERE pt.project_id = :pid AND COALESCE(tm.active, true) = true AND COALESCE(tm.qty_budget, 0) > 0
            ),
            agg_task AS (
                SELECT task_id,
                       COUNT(*) AS total_item_rab,
                       SUM(CASE WHEN qty_alloc_task >= qty_req THEN 1 ELSE 0 END) AS item_siap,
                       SUM(qty_alloc_task) AS qty_alokasi,
                       SUM(qty_iss_task) AS qty_issued,
                       SUM(qty_ret_mat) AS qty_retur
                FROM tm_calc
                GROUP BY task_id
            )
            SELECT t.id AS task_id,
                   ROW_NUMBER() OVER (PARTITION BY t.project_id ORDER BY t.start_date ASC, t.id ASC)::text AS task_code,
                   t.task_name,
                   COALESCE(t.status, 'Belum Mulai') AS task_status,
                   CASE WHEN COALESCE(t.status, '') = 'Selesai' THEN 100
                        WHEN COALESCE(t.status, '') = 'Berjalan' THEN 50
                        ELSE 0 END AS progress_pct,
                   COALESCE(a.total_item_rab, 0)::int AS total_item_rab,
                   COALESCE(a.item_siap, 0)::int AS item_siap,
                   COALESCE(a.qty_alokasi, 0)::numeric AS qty_alokasi,
                   COALESCE(a.qty_issued, 0)::numeric AS qty_issued,
                   COALESCE(a.qty_retur, 0)::numeric AS qty_retur,
                   CASE
                       WHEN COALESCE(a.total_item_rab, 0) = 0 THEN 'NON-MATERIAL'
                       WHEN COALESCE(a.item_siap, 0) >= COALESCE(a.total_item_rab, 0) THEN 'SIAP'
                       WHEN COALESCE(a.qty_alokasi, 0) > 0 THEN 'PARSIAL'
                       ELSE 'BELUM'
                   END AS material_readiness
            FROM public.project_tasks t
            LEFT JOIN agg_task a ON a.task_id = t.id
            WHERE t.project_id = :pid
            ORDER BY t.start_date ASC, t.id ASC
        ";
        $st = $db->prepare($sql);
        $st->execute([":pid" => $pid]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        sendJson(true, ["data" => $rows, "totalCount" => count($rows)]);
    }
    // 2. Grid Utama: Daftar Proyek Aktif & Status Kesiapan Material
    if ($task === "read") {
        $q = trim((string)($_REQUEST["query"] ?? ""));
        $stFilter = trim((string)($_REQUEST["status_filter"] ?? ""));
        $where = ["COALESCE(p.status, '') <> 'Selesai'"];
        $params = [];
        if ($q !== "") { $where[] = "(p.name ILIKE :q OR COALESCE(p.location, '') ILIKE :q)"; $params[":q"] = "%{$q}%"; }
        $sql = "WITH rab AS (
            SELECT bi.project_id, bi.id AS budget_item_id, bi.material_id, COALESCE(bi.qty_plan, 0) AS qty_rab,
                   COALESCE(SUM(CASE WHEN UPPER(COALESCE(pma.status, 'ACTIVE')) NOT IN ('CANCELLED', 'VOID', 'DRAFT') THEN pma.qty_allocated ELSE 0 END), 0) AS qty_alloc,
                   COALESCE(SUM(CASE WHEN UPPER(COALESCE(pma.status, 'ACTIVE')) NOT IN ('CANCELLED', 'VOID', 'DRAFT') THEN pma.qty_issued ELSE 0 END), 0) AS qty_iss
            FROM public.budget_items bi LEFT JOIN public.project_material_allocations pma ON pma.project_id = bi.project_id AND (pma.budget_item_id = bi.id OR (pma.budget_item_id IS NULL AND pma.material_id = bi.material_id))
            WHERE LOWER(COALESCE(bi.category, '')) = 'material' AND COALESCE(bi.qty_plan, 0) > 0
            GROUP BY bi.project_id, bi.id, bi.material_id, bi.qty_plan
        ), agg AS (
            SELECT project_id, COUNT(*) AS total_items, SUM(qty_rab) AS total_qty_rab, SUM(LEAST(qty_alloc, qty_rab)) AS capped_alloc,
                   SUM(qty_alloc) AS total_qty_allocated, SUM(qty_iss) AS total_qty_issued,
                   SUM(GREATEST(qty_rab - qty_alloc, 0)) AS total_qty_shortage, SUM(CASE WHEN qty_alloc >= qty_rab THEN 1 ELSE 0 END) AS items_ready
            FROM rab GROUP BY project_id
        ), base AS (
            SELECT p.id, p.name AS project_name, COALESCE(p.location, '-') AS location, COALESCE(p.status, 'Aktif') AS project_status, p.start_date, p.end_date,
                   COALESCE(a.total_items, 0)::int AS total_items, COALESCE(a.items_ready, 0)::int AS items_ready,
                   COALESCE(a.total_qty_rab, 0)::numeric AS total_qty_rab, COALESCE(a.total_qty_allocated, 0)::numeric AS total_qty_allocated,
                   COALESCE(a.total_qty_issued, 0)::numeric AS total_qty_issued, COALESCE(a.total_qty_shortage, 0)::numeric AS total_qty_shortage,
                   CASE WHEN COALESCE(a.total_items, 0) = 0 THEN 0 WHEN a.total_qty_rab > 0 THEN ROUND((a.capped_alloc * 100.0 / a.total_qty_rab)::numeric, 2) ELSE 0 END AS readiness_pct,
                   CASE WHEN COALESCE(a.total_items, 0) = 0 THEN 'BELUM ADA RAB' WHEN COALESCE(a.total_qty_allocated, 0) <= 0 THEN 'BELUM SAMA SEKALI' WHEN a.items_ready >= a.total_items AND a.total_qty_shortage <= 0 THEN 'SIAP' ELSE 'PARSIAL' END AS readiness_status
            FROM public.projects p LEFT JOIN agg a ON a.project_id = p.id WHERE " . implode(" AND ", $where) . "
        ) SELECT * FROM base " . ($stFilter !== "" ? "WHERE readiness_status = :sf " : "") . "
        ORDER BY CASE readiness_status WHEN 'PARSIAL' THEN 1 WHEN 'BELUM SAMA SEKALI' THEN 2 WHEN 'SIAP' THEN 3 ELSE 4 END, project_name ASC";
        if ($stFilter !== "") $params[":sf"] = $stFilter;
        $st = $db->prepare($sql);
        $st->execute($params);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        sendJson(true, ["data" => $rows, "totalCount" => count($rows)]);
    }

    // 3. Grid Detail: Rincian Material Per Task (task_materials) atau Per Proyek (budget_items)
    if ($task === "read_detail") {
        $pid = (int)($_REQUEST["project_id"] ?? 0);
        $tid = (int)($_REQUEST["task_id"] ?? 0);
        if ($pid <= 0) sendJson(true, ["data" => [], "totalCount" => 0]);

        if ($tid > 0) {
            $sql = "WITH stk AS (
                SELECT item_id, COALESCE(SUM(balance_qty), 0) AS stock_available
                FROM public.view_stock_balance GROUP BY item_id
            ), pma_agg AS (
                SELECT bi2.id AS budget_item_id,
                       COALESCE(SUM(CASE WHEN UPPER(COALESCE(pma.status, 'ACTIVE')) NOT IN ('CANCELLED', 'VOID', 'DRAFT') THEN pma.qty_allocated ELSE 0 END), 0) AS alloc_bi,
                       COALESCE(SUM(CASE WHEN UPPER(COALESCE(pma.status, 'ACTIVE')) NOT IN ('CANCELLED', 'VOID', 'DRAFT') THEN pma.qty_issued ELSE 0 END), 0) AS iss_bi
                FROM public.budget_items bi2
                LEFT JOIN public.project_material_allocations pma
                  ON pma.project_id = bi2.project_id
                 AND (pma.budget_item_id = bi2.id OR (pma.budget_item_id IS NULL AND pma.material_id = bi2.material_id))
                WHERE bi2.project_id = :pid
                GROUP BY bi2.id
            )
            SELECT bi.id AS budget_item_id, bi.material_id,
                   COALESCE(m.material_code, '-') AS material_code,
                   COALESCE(m.material_name, bi.item_name, '-') AS material_name,
                   COALESCE(bi.unit, m.unit, '-') AS unit,
                   COALESCE(tm.qty_budget, 0)::numeric AS qty_rab,
                   LEAST(COALESCE(tm.qty_budget, 0), COALESCE(pa.alloc_bi, 0))::numeric AS qty_allocated,
                   LEAST(COALESCE(tm.qty_budget, 0), COALESCE(pa.iss_bi, 0))::numeric AS qty_issued,
                   GREATEST(COALESCE(tm.qty_budget, 0) - COALESCE(pa.alloc_bi, 0), 0)::numeric AS qty_shortage,
                   COALESCE(stk.stock_available, 0)::numeric AS stock_available
            FROM public.task_materials tm
            JOIN public.budget_items bi ON bi.id = tm.budget_item_id
            LEFT JOIN public.materials m ON m.id = bi.material_id
            LEFT JOIN pma_agg pa ON pa.budget_item_id = bi.id
            LEFT JOIN stk ON stk.item_id = bi.material_id
            WHERE tm.task_id = :tid AND bi.project_id = :pid AND COALESCE(tm.active, true) = true
            ORDER BY qty_shortage DESC, material_name ASC";
            $st = $db->prepare($sql);
            $st->execute([":pid" => $pid, ":tid" => $tid]);
        } else {
            $sql = "WITH stk AS (
                SELECT item_id, COALESCE(SUM(balance_qty), 0) AS stock_available
                FROM public.view_stock_balance GROUP BY item_id
            )
            SELECT bi.id AS budget_item_id, bi.material_id,
                   COALESCE(m.material_code, '-') AS material_code,
                   COALESCE(m.material_name, bi.item_name, '-') AS material_name,
                   COALESCE(bi.unit, m.unit, '-') AS unit,
                   COALESCE(bi.qty_plan, 0)::numeric AS qty_rab,
                   COALESCE(SUM(CASE WHEN UPPER(COALESCE(pma.status, 'ACTIVE')) NOT IN ('CANCELLED', 'VOID', 'DRAFT') THEN pma.qty_allocated ELSE 0 END), 0)::numeric AS qty_allocated,
                   COALESCE(SUM(CASE WHEN UPPER(COALESCE(pma.status, 'ACTIVE')) NOT IN ('CANCELLED', 'VOID', 'DRAFT') THEN pma.qty_issued ELSE 0 END), 0)::numeric AS qty_issued,
                   GREATEST(COALESCE(bi.qty_plan, 0) - COALESCE(SUM(CASE WHEN UPPER(COALESCE(pma.status, 'ACTIVE')) NOT IN ('CANCELLED', 'VOID', 'DRAFT') THEN pma.qty_allocated ELSE 0 END), 0), 0)::numeric AS qty_shortage,
                   COALESCE(stk.stock_available, 0)::numeric AS stock_available
            FROM public.budget_items bi
            LEFT JOIN public.materials m ON m.id = bi.material_id
            LEFT JOIN public.project_material_allocations pma ON pma.project_id = bi.project_id AND (pma.budget_item_id = bi.id OR (pma.budget_item_id IS NULL AND pma.material_id = bi.material_id))
            LEFT JOIN stk ON stk.item_id = bi.material_id
            WHERE bi.project_id = :pid AND LOWER(COALESCE(bi.category, '')) = 'material' AND COALESCE(bi.qty_plan, 0) > 0
            GROUP BY bi.id, bi.material_id, m.material_code, m.material_name, bi.item_name, bi.unit, m.unit, bi.qty_plan, stk.stock_available
            ORDER BY qty_shortage DESC, material_name ASC";
            $st = $db->prepare($sql);
            $st->execute([":pid" => $pid]);
        }

        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$r) {
            $r["item_status"] = ((float)$r["qty_shortage"] <= 0) ? "SIAP" : (((float)$r["qty_allocated"] > 0) ? "PARSIAL" : "BELUM");
        }
        sendJson(true, ["data" => $rows, "totalCount" => count($rows)]);
    }

    sendJson(false, [], "Task tidak dikenali.");
} catch (Throwable $e) {
    error_log("[project_readinessCRD] " . $e->getMessage());
    sendJson(false, [], "Error: " . $e->getMessage());
}
