<?php
require_once __DIR__ . '/../php-func/function.all.php';
require_once __DIR__ . '/../php-class/crudClass.php';

// Test pemanggilan list projects pada rabCRD.php logika query
$db = new crud();
$sql = "SELECT p.id, p.name, COALESCE(agg.material_count, 0) AS material_count, COALESCE(agg.total_budget_cost, 0) AS total_budget_cost
        FROM public.projects p
        LEFT JOIN (
            SELECT bi.project_id,
            COUNT(*) FILTER (WHERE COALESCE(bi.qty_plan,0) > 0) AS material_count,
            SUM(bi.qty_plan * bi.unit_price_plan) AS total_budget_cost
            FROM public.budget_items bi
            GROUP BY bi.project_id
        ) agg ON agg.project_id = p.id
        WHERE p.id = 1";
$st = $db->query($sql);
print_r($st->fetch(PDO::FETCH_ASSOC));
?>