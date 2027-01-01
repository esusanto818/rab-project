BEGIN;
CREATE OR REPLACE VIEW public.v_project_actual_cost AS
WITH iss AS (
  SELECT h.project_id, SUM(i.qty_out * i.unit_cost) AS cost_material_raw
  FROM material_out_header h JOIN material_out_items i ON i.material_out_id = h.id
  WHERE h.status::text = 'posted' AND h.reversed_at IS NULL AND COALESCE(h.issue_type, 'PROJECT') = 'PROJECT'
  GROUP BY h.project_id
), ret AS (
  SELECT h.project_id, SUM(i.qty * i.unit_cost) AS cost_retur
  FROM material_leftover_header h JOIN material_leftover_items i ON i.header_id = h.id
  WHERE h.status::text = 'posted' AND h.reversed_at IS NULL
  GROUP BY h.project_id
), fin_exp AS (
  SELECT e.project_id, SUM(e.amount) AS amt FROM financial_expenses e
  WHERE e.project_id IS NOT NULL AND upper(COALESCE(e.status,'')) <> ALL (ARRAY['VOID','CANCELLED','CANCELED','BATAL','DIBATALKAN'])
  GROUP BY e.project_id
), pc_exp AS (
  SELECT pc.project_id, SUM(pc.total_amount) AS amt FROM project_petty_cash pc
  WHERE pc.project_id IS NOT NULL AND lower(COALESCE(pc.status,'')) IN ('approved','posted')
  GROUP BY pc.project_id
), oth AS (
  SELECT COALESCE(f.project_id, pc.project_id) AS project_id, COALESCE(f.amt,0)+COALESCE(pc.amt,0) AS cost_expense
  FROM fin_exp f FULL OUTER JOIN pc_exp pc ON pc.project_id = f.project_id
), sub_cert AS (
  SELECT sc.project_id, SUM(spc.gross_amount) AS cost_subcon FROM subcon_payment_certificates spc
  JOIN subcon_inspections si ON si.id=spc.inspection_id JOIN subcon_progress sp ON sp.id=si.progress_id JOIN subcon_contracts sc ON sc.id=sp.contract_id
  WHERE spc.status='APPROVED' GROUP BY sc.project_id
), sub_fallback AS (
  SELECT sc.project_id, SUM(sp.gross_amount) AS cost_subcon FROM subcon_progress sp
  JOIN subcon_contracts sc ON sc.id=sp.contract_id WHERE sp.status='Disetujui' GROUP BY sc.project_id
), wip AS (
  SELECT r.project_id, SUM(r.amount) AS hpp_released FROM project_wip_release r GROUP BY r.project_id
)
SELECT p.id AS project_id, p.name AS project_name, p.status AS project_status, COALESCE(p.progress::integer,0) AS progress,
  COALESCE(p.budget,0)*COALESCE(NULLIF(p.budget_exch_rate,0),1) AS budget_base_raw,
  COALESCE(NULLIF(p.budget*COALESCE(NULLIF(p.budget_exch_rate,0),1),0),(SELECT COALESCE(SUM(b.qty_plan*b.unit_price_plan),0) FROM budget_items b WHERE b.project_id=p.id),0) AS rab_budget,
  (COALESCE(iss.cost_material_raw,0)-COALESCE(ret.cost_retur,0))::numeric(18,2) AS cost_material,
  COALESCE(oth.cost_expense,0)::numeric(18,2) AS cost_expense,
  COALESCE(sub_cert.cost_subcon,sub_fallback.cost_subcon,0)::numeric(18,2) AS cost_subcon,
  ((COALESCE(iss.cost_material_raw,0)-COALESCE(ret.cost_retur,0))+COALESCE(oth.cost_expense,0)+COALESCE(sub_cert.cost_subcon,sub_fallback.cost_subcon,0))::numeric(18,2) AS cost_total,
  COALESCE(wip.hpp_released,0)::numeric(18,2) AS hpp_released,
  GREATEST((COALESCE(iss.cost_material_raw,0)-COALESCE(ret.cost_retur,0))-COALESCE(wip.hpp_released,0),0)::numeric(18,2) AS wip_remaining
FROM projects p LEFT JOIN iss ON iss.project_id=p.id LEFT JOIN ret ON ret.project_id=p.id LEFT JOIN oth ON oth.project_id=p.id
LEFT JOIN sub_cert ON sub_cert.project_id=p.id LEFT JOIN sub_fallback ON sub_fallback.project_id=p.id LEFT JOIN wip ON wip.project_id=p.id;
COMMIT;
