<?php
require_once __DIR__ . '/../php-func/function.all.php';
require_once __DIR__ . '/../php-class/crudClass.php';

$db = new crud();
$sql = "SELECT p.id, p.name,
        COALESCE(agg.item_count, 0) AS material_count,
        COALESCE(agg.total_budget_cost, 0) AS total_budget_cost,
        CASE
            WHEN COALESCE(agg.total_budget_cost, 0) > COALESCE(p.budget, 0) * COALESCE(NULLIF(p.budget_exch_rate, 0), 1) THEN 'OVERBUDGET'
            WHEN COALESCE(agg.total_budget_cost, 0) > 0 THEN 'ON TRACK'
            ELSE 'NO BUDGET'
        END AS rab_status
        FROM public.projects p
        LEFT JOIN (
            SELECT bi.project_id,
            COUNT(*) AS item_count,
            SUM(bi.qty_plan * bi.unit_price_plan) AS total_budget_cost
            FROM public.budget_items bi
            GROUP BY bi.project_id
        ) agg ON agg.project_id = p.id
        WHERE p.id = 1";
$st = $db->query($sql);
print_r($st->fetch(PDO::FETCH_ASSOC));
?>