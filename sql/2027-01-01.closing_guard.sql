BEGIN;

-- 1. Tidak boleh ada jurnal baru/ubah di tahun yang sudah tutup buku
CREATE OR REPLACE FUNCTION public.fn_block_journal_closed_year() RETURNS trigger AS $$
BEGIN
    IF NEW.reference_type::text <> 'closing_entry' AND EXISTS (
        SELECT 1 FROM public.year_closing
         WHERE fiscal_year = EXTRACT(YEAR FROM NEW.journal_date)::int) THEN
        RAISE EXCEPTION 'Tanggal % ada di tahun buku yang sudah ditutup', NEW.journal_date;
    END IF;
    RETURN NEW;
END $$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_block_journal_closed_year ON public.journal_entries;
CREATE TRIGGER trg_block_journal_closed_year
    BEFORE INSERT OR UPDATE ON public.journal_entries
    FOR EACH ROW EXECUTE PROCEDURE public.fn_block_journal_closed_year();

-- 2. Kunci pergerakan stok di periode / tahun yang sudah ditutup
CREATE OR REPLACE FUNCTION public.fn_stock_date_locked(d date) RETURNS boolean AS $$
    SELECT EXISTS (SELECT 1 FROM public.accounting_periods
                    WHERE is_closed AND d BETWEEN start_date AND end_date)
        OR EXISTS (SELECT 1 FROM public.year_closing
                    WHERE fiscal_year = EXTRACT(YEAR FROM d)::int);
$$ LANGUAGE sql STABLE;

CREATE OR REPLACE FUNCTION public.fn_block_stock_closed_period() RETURNS trigger AS $$
BEGIN
    -- perubahan yang tidak menyentuh tanggal/qty/nilai (mis. bin, remark) tetap boleh
    IF TG_OP = 'UPDATE' THEN
        IF (OLD.movement_date, OLD.item_id, OLD.warehouse_id, OLD.movement_type, OLD.qty, OLD.unit_cost)
           IS NOT DISTINCT FROM
           (NEW.movement_date, NEW.item_id, NEW.warehouse_id, NEW.movement_type, NEW.qty, NEW.unit_cost) THEN
            RETURN NEW;
        END IF;
    END IF;
    IF TG_OP <> 'INSERT' THEN
        IF public.fn_stock_date_locked(OLD.movement_date) THEN
            RAISE EXCEPTION 'Stok tanggal % ada di periode tertutup', OLD.movement_date;
        END IF;
    END IF;
    IF TG_OP <> 'DELETE' THEN
        IF public.fn_stock_date_locked(NEW.movement_date) THEN
            RAISE EXCEPTION 'Stok tanggal % ada di periode tertutup', NEW.movement_date;
        END IF;
        RETURN NEW;
    END IF;
    RETURN OLD;
END $$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_stock_closed_period ON public.stock_movements;
CREATE TRIGGER trg_stock_closed_period
    BEFORE INSERT OR UPDATE OR DELETE ON public.stock_movements
    FOR EACH ROW EXECUTE PROCEDURE public.fn_block_stock_closed_period();

-- 3. Saldo per tanggal tidak boleh minus (OUT backdate, atau hapus IN yang sudah terpakai)
CREATE OR REPLACE FUNCTION public.fn_stock_asof_check() RETURNS trigger AS $$
DECLARE
    r public.stock_movements%ROWTYPE;
    v_date date;
    v_bal numeric;
BEGIN
    IF TG_OP = 'INSERT' THEN
        IF NEW.movement_type <> 'OUT' THEN RETURN NULL; END IF;
        r := NEW;
    ELSE
        IF OLD.movement_type <> 'IN' THEN RETURN NULL; END IF;
        r := OLD;
    END IF;

    SELECT t.movement_date, t.bal INTO v_date, v_bal
      FROM (SELECT movement_date,
                   SUM(SUM(CASE WHEN movement_type = 'IN' THEN qty ELSE -qty END))
                       OVER (ORDER BY movement_date) AS bal
              FROM public.stock_movements
             WHERE item_id = r.item_id AND warehouse_id = r.warehouse_id
             GROUP BY movement_date) t
     WHERE t.movement_date >= r.movement_date AND t.bal < -0.00005
     ORDER BY t.movement_date LIMIT 1;

    IF FOUND THEN
        RAISE EXCEPTION 'Stok item % gudang % akan minus (%) per tanggal %',
                        r.item_id, r.warehouse_id, v_bal, v_date;
    END IF;
    RETURN NULL;
END $$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_stock_asof ON public.stock_movements;
CREATE TRIGGER trg_stock_asof
    AFTER INSERT OR DELETE ON public.stock_movements
    FOR EACH ROW EXECUTE PROCEDURE public.fn_stock_asof_check();

COMMIT;
