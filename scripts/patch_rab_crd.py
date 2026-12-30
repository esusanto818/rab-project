import re

with open('/home/myadmin/proyekgmn-dev/php-crud/rabCRD.php', 'r') as f:
    code = f.read()

old_agg = """            LEFT JOIN (
                SELECT bi.project_id,
                COUNT(*) FILTER (WHERE COALESCE(bi.qty_plan,0) > 0 AND bi.category = 'Material') AS material_count,
                SUM(bi.qty_plan * bi.unit_price_plan) FILTER (WHERE bi.category = 'Material') AS total_budget_cost,
                SUM(COALESCE(u.actual_cost, 0)) AS total_actual_cost,
                MAX(CASE WHEN bi.category = 'Material' THEN
                    CASE
                        WHEN COALESCE(u.qty_out,0) > bi.qty_plan * (1 + COALESCE(bi.tolerance_pct,0)/100) THEN 3
                        WHEN COALESCE(u.qty_out,0) > bi.qty_plan THEN 2
                        ELSE 1
                    END
                ELSE 1 END) AS status_rank
                FROM public.budget_items bi
                LEFT JOIN usage u ON u.project_id = bi.project_id AND u.material_id = bi.material_id
            LEFT JOIN exp_usage eu ON eu.project_id = bi.project_id AND eu.budget_item_id = bi.id
                WHERE bi.category = 'Material'
                GROUP BY bi.project_id
            ) agg ON agg.project_id = p.id"""

new_agg = """            LEFT JOIN (
                SELECT bi.project_id,
                COUNT(*) FILTER (WHERE COALESCE(bi.qty_plan,0) > 0) AS material_count,
                SUM(bi.qty_plan * bi.unit_price_plan) AS total_budget_cost,
                SUM(COALESCE(u.actual_cost, 0) + COALESCE(eu.actual_cost, 0)) AS total_actual_cost,
                MAX(CASE
                    WHEN COALESCE(u.qty_out,0) > bi.qty_plan * (1 + COALESCE(bi.tolerance_pct,0)/100) THEN 3
                    WHEN COALESCE(u.qty_out,0) > bi.qty_plan THEN 2
                    ELSE 1
                END) AS status_rank
                FROM public.budget_items bi
                LEFT JOIN usage u ON u.project_id = bi.project_id AND u.material_id = bi.material_id
                LEFT JOIN exp_usage eu ON eu.project_id = bi.project_id AND eu.budget_item_id = bi.id
                GROUP BY bi.project_id
            ) agg ON agg.project_id = p.id"""

if old_agg in code:
    code = code.replace(old_agg, new_agg)
    with open('/home/myadmin/proyekgmn-dev/php-crud/rabCRD.php', 'w') as f:
        f.write(code)
    print("rabCRD.php successfully patched.")
else:
    print("Pattern not found.")
