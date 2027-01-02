-- Sinkronisasi skema LIVE mengikuti TEST (hanya menambah / melonggarkan). Jalankan SEKALI.
BEGIN;

CREATE TABLE public.project_addendums (
    id integer NOT NULL,
    addendum_no character varying(32) NOT NULL,
    project_id integer NOT NULL,
    addendum_date date DEFAULT ('now'::text)::date NOT NULL,
    vo_type character varying(20) DEFAULT 'TAMBAH'::character varying NOT NULL,
    description text NOT NULL,
    amount_delta numeric(18,2) DEFAULT 0 NOT NULL,
    days_delta integer DEFAULT 0 NOT NULL,
    status character varying(20) DEFAULT 'DRAFT'::character varying NOT NULL,
    approved_by integer,
    approved_at timestamp without time zone,
    created_by integer,
    created_at timestamp without time zone DEFAULT now() NOT NULL
);

CREATE SEQUENCE public.project_addendums_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.project_addendums_id_seq OWNED BY public.project_addendums.id;

CREATE TABLE public.project_attachments (
    id integer NOT NULL,
    project_id integer NOT NULL,
    doc_category character varying(30) DEFAULT 'REFERENSI'::character varying NOT NULL,
    file_name character varying(255) NOT NULL,
    stored_name character varying(255) NOT NULL,
    file_ext character varying(20) NOT NULL,
    file_size bigint DEFAULT 0 NOT NULL,
    remark text,
    uploaded_by integer,
    created_at timestamp without time zone DEFAULT now() NOT NULL
);

CREATE SEQUENCE public.project_attachments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

ALTER SEQUENCE public.project_attachments_id_seq OWNED BY public.project_attachments.id;

ALTER TABLE ONLY public.project_addendums ALTER COLUMN id SET DEFAULT nextval('public.project_addendums_id_seq'::regclass);

ALTER TABLE ONLY public.project_attachments ALTER COLUMN id SET DEFAULT nextval('public.project_attachments_id_seq'::regclass);

ALTER TABLE ONLY public.project_addendums
    ADD CONSTRAINT project_addendums_addendum_no_key UNIQUE (addendum_no);

ALTER TABLE ONLY public.project_addendums
    ADD CONSTRAINT project_addendums_pkey PRIMARY KEY (id);

ALTER TABLE ONLY public.project_attachments
    ADD CONSTRAINT project_attachments_pkey PRIMARY KEY (id);

CREATE INDEX idx_project_addendums_pid ON public.project_addendums USING btree (project_id);

CREATE INDEX idx_project_attachments_pid ON public.project_attachments USING btree (project_id);

ALTER TABLE ONLY public.project_addendums
    ADD CONSTRAINT project_addendums_project_id_fkey FOREIGN KEY (project_id) REFERENCES public.projects(id) ON DELETE CASCADE;

ALTER TABLE ONLY public.project_attachments
    ADD CONSTRAINT project_attachments_project_id_fkey FOREIGN KEY (project_id) REFERENCES public.projects(id) ON DELETE CASCADE;

-- hak akses tabel baru, disalin dari test
ALTER TABLE public.project_addendums OWNER TO postgres;
ALTER TABLE public.project_addendums_id_seq OWNER TO postgres;
ALTER TABLE public.project_attachments OWNER TO postgres;
ALTER TABLE public.project_attachments_id_seq OWNER TO postgres;
GRANT SELECT ON TABLE public.project_addendums TO claude_audit;
GRANT SELECT ON TABLE public.project_attachments TO claude_audit;

SET search_path = public;
-- kolom baru (default pemilik barang = OWNED, sama dengan asumsi kode)
ALTER TABLE grn_dtl ADD COLUMN IF NOT EXISTS budget_item_id integer REFERENCES budget_items(id);
ALTER TABLE grn_hdr
  ADD COLUMN IF NOT EXISTS project_id integer REFERENCES projects(id),
  ADD COLUMN IF NOT EXISTS sj_photo_hash varchar(64),
  ADD COLUMN IF NOT EXISTS sj_photo_path text,
  ADD COLUMN IF NOT EXISTS sj_photo_uploaded_at timestamp,
  ADD COLUMN IF NOT EXISTS sj_photo_uploaded_by integer;
ALTER TABLE grn_hdr ALTER COLUMN po_id DROP NOT NULL;
ALTER TABLE grn_dtl ALTER COLUMN po_item_id DROP NOT NULL;
ALTER TABLE material_leftovers ADD COLUMN IF NOT EXISTS owner_type varchar(50) DEFAULT 'OWNED';
ALTER TABLE wh_receiving_hdr ADD COLUMN IF NOT EXISTS owner_type varchar(50) DEFAULT 'OWNED';
ALTER TABLE project_progress_log
  ADD COLUMN IF NOT EXISTS subcon_progress_id integer,
  ADD COLUMN IF NOT EXISTS task_id integer,
  ADD COLUMN IF NOT EXISTS task_percent_claimed numeric(6,2);
ALTER TABLE project_progress_log DROP CONSTRAINT IF EXISTS project_progress_log_status_check;
ALTER TABLE project_progress_log ADD CONSTRAINT project_progress_log_status_check CHECK (((status)::text = ANY (ARRAY[('Diajukan'::character varying)::text, ('Diverifikasi'::character varying)::text, ('Ditolak'::character varying)::text, ('Dibatalkan'::character varying)::text, ('Ditolak AI (0%)'::character varying)::text])));
ALTER TABLE project_tasks ADD COLUMN IF NOT EXISTS progress numeric(6,2) DEFAULT 0;
ALTER TABLE stock_movements ADD COLUMN IF NOT EXISTS bin_location_id integer REFERENCES bin_locations(id) ON DELETE SET NULL;
ALTER TABLE journal_lines ADD CONSTRAINT journal_lines_project_id_fkey FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL NOT VALID;
CREATE INDEX IF NOT EXISTS idx_journal_ref_type_id ON journal_entries (reference_type, reference_id);
ALTER TABLE budget_items ADD CONSTRAINT budget_items_price_check CHECK (unit_price_plan >= 0) NOT VALID;
ALTER TABLE budget_items ADD CONSTRAINT budget_items_qty_check CHECK (qty_plan >= 0) NOT VALID;

CREATE OR REPLACE FUNCTION public.fn_resolve_journal_project_id(p_journal_id bigint)
 RETURNS integer
 LANGUAGE plpgsql
AS $function$
DECLARE
  v_ref_type text;
  v_ref_id bigint;
  v_pid integer;
BEGIN
  SELECT reference_type::text, reference_id INTO v_ref_type, v_ref_id
  FROM public.journal_entries WHERE id = p_journal_id;

  IF v_ref_type IS NULL OR v_ref_id IS NULL THEN
    RETURN NULL;
  END IF;

  IF v_ref_type = 'material_out' THEN
    SELECT project_id INTO v_pid FROM public.material_out_header WHERE id = v_ref_id;
  ELSIF v_ref_type IN ('petty_cash', 'project_petty_cash') THEN
    SELECT project_id INTO v_pid FROM public.project_petty_cash WHERE id = v_ref_id;
  ELSIF v_ref_type = 'subcon_progress' THEN
    SELECT sc.project_id INTO v_pid
    FROM public.subcon_progress sp JOIN public.subcon_contracts sc ON sc.id = sp.contract_id
    WHERE sp.id = v_ref_id;
  ELSIF v_ref_type = 'subcon_payment' THEN
    SELECT sc.project_id INTO v_pid
    FROM public.subcon_payment_certificates spc
    JOIN public.subcon_inspections si ON si.id = spc.inspection_id
    JOIN public.subcon_progress sp ON sp.id = si.progress_id
    JOIN public.subcon_contracts sc ON sc.id = sp.contract_id
    WHERE spc.id = v_ref_id;
  ELSIF v_ref_type = 'project_invoice' THEN
    SELECT project_id INTO v_pid FROM public.project_invoices WHERE id = v_ref_id;
  END IF;

  RETURN v_pid;
END;
$function$
;
CREATE OR REPLACE FUNCTION public.fn_sync_journal_line_project_id()
 RETURNS trigger
 LANGUAGE plpgsql
AS $function$
BEGIN
  IF NEW.project_id IS NULL THEN
    NEW.project_id := public.fn_resolve_journal_project_id(NEW.journal_id);
  END IF;
  RETURN NEW;
END;
$function$
;
CREATE TRIGGER trg_sync_journal_line_project_id BEFORE INSERT OR UPDATE OF journal_id, project_id ON public.journal_lines FOR EACH ROW EXECUTE PROCEDURE public.fn_sync_journal_line_project_id();
-- biaya proyek: termasuk kas kecil dan retur sisa
CREATE OR REPLACE VIEW public.v_project_actual_cost AS
 WITH iss AS (
         SELECT h.project_id,
            sum((i.qty_out * i.unit_cost)) AS cost_material_raw
           FROM (public.material_out_header h
             JOIN public.material_out_items i ON ((i.material_out_id = h.id)))
          WHERE (((h.status)::text = 'posted'::text) AND (h.reversed_at IS NULL) AND ((COALESCE(h.issue_type, 'PROJECT'::character varying))::text = 'PROJECT'::text))
          GROUP BY h.project_id
        ), ret AS (
         SELECT h.project_id,
            sum((i.qty * i.unit_cost)) AS cost_retur
           FROM (public.material_leftover_header h
             JOIN public.material_leftover_items i ON ((i.header_id = h.id)))
          WHERE (((h.status)::text = 'posted'::text) AND (h.reversed_at IS NULL))
          GROUP BY h.project_id
        ), fin_exp AS (
         SELECT e.project_id,
            sum(e.amount) AS amt
           FROM public.financial_expenses e
          WHERE ((e.project_id IS NOT NULL) AND (upper((COALESCE(e.status, ''::character varying))::text) <> ALL (ARRAY['VOID'::text, 'CANCELLED'::text, 'CANCELED'::text, 'BATAL'::text, 'DIBATALKAN'::text])))
          GROUP BY e.project_id
        ), pc_exp AS (
         SELECT pc.project_id,
            sum(pc.total_amount) AS amt
           FROM public.project_petty_cash pc
          WHERE ((pc.project_id IS NOT NULL) AND (lower((COALESCE(pc.status, ''::character varying))::text) = ANY (ARRAY['approved'::text, 'posted'::text])))
          GROUP BY pc.project_id
        ), oth AS (
         SELECT COALESCE(f.project_id, pc.project_id) AS project_id,
            (COALESCE(f.amt, (0)::numeric) + COALESCE(pc.amt, (0)::numeric)) AS cost_expense
           FROM (fin_exp f
             FULL JOIN pc_exp pc ON ((pc.project_id = f.project_id)))
        ), sub_cert AS (
         SELECT sc.project_id,
            sum(spc.gross_amount) AS cost_subcon
           FROM (((public.subcon_payment_certificates spc
             JOIN public.subcon_inspections si ON ((si.id = spc.inspection_id)))
             JOIN public.subcon_progress sp ON ((sp.id = si.progress_id)))
             JOIN public.subcon_contracts sc ON ((sc.id = sp.contract_id)))
          WHERE ((spc.status)::text = 'APPROVED'::text)
          GROUP BY sc.project_id
        ), sub_fallback AS (
         SELECT sc.project_id,
            sum(sp.gross_amount) AS cost_subcon
           FROM (public.subcon_progress sp
             JOIN public.subcon_contracts sc ON ((sc.id = sp.contract_id)))
          WHERE ((sp.status)::text = 'Disetujui'::text)
          GROUP BY sc.project_id
        ), wip AS (
         SELECT r.project_id,
            sum(r.amount) AS hpp_released
           FROM public.project_wip_release r
          GROUP BY r.project_id
        )
 SELECT p.id AS project_id,
    p.name AS project_name,
    p.status AS project_status,
    COALESCE((p.progress)::integer, 0) AS progress,
    (COALESCE(p.budget, (0)::numeric) * COALESCE(NULLIF(p.budget_exch_rate, (0)::numeric), (1)::numeric)) AS budget_base_raw,
    COALESCE(NULLIF((p.budget * COALESCE(NULLIF(p.budget_exch_rate, (0)::numeric), (1)::numeric)), (0)::numeric), ( SELECT COALESCE(sum((b.qty_plan * b.unit_price_plan)), (0)::numeric) AS "coalesce"
           FROM public.budget_items b
          WHERE (b.project_id = p.id)), (0)::numeric) AS rab_budget,
    ((COALESCE(iss.cost_material_raw, (0)::numeric) - COALESCE(ret.cost_retur, (0)::numeric)))::numeric(18,2) AS cost_material,
    (COALESCE(oth.cost_expense, (0)::numeric))::numeric(18,2) AS cost_expense,
    (COALESCE(sub_cert.cost_subcon, sub_fallback.cost_subcon, (0)::numeric))::numeric(18,2) AS cost_subcon,
    ((((COALESCE(iss.cost_material_raw, (0)::numeric) - COALESCE(ret.cost_retur, (0)::numeric)) + COALESCE(oth.cost_expense, (0)::numeric)) + COALESCE(sub_cert.cost_subcon, sub_fallback.cost_subcon, (0)::numeric)))::numeric(18,2) AS cost_total,
    (COALESCE(wip.hpp_released, (0)::numeric))::numeric(18,2) AS hpp_released,
    (GREATEST(((COALESCE(iss.cost_material_raw, (0)::numeric) - COALESCE(ret.cost_retur, (0)::numeric)) - COALESCE(wip.hpp_released, (0)::numeric)), (0)::numeric))::numeric(18,2) AS wip_remaining
   FROM ((((((public.projects p
     LEFT JOIN iss ON ((iss.project_id = p.id)))
     LEFT JOIN ret ON ((ret.project_id = p.id)))
     LEFT JOIN oth ON ((oth.project_id = p.id)))
     LEFT JOIN sub_cert ON ((sub_cert.project_id = p.id)))
     LEFT JOIN sub_fallback ON ((sub_fallback.project_id = p.id)))
     LEFT JOIN wip ON ((wip.project_id = p.id)));
COMMIT;
