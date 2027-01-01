DO $$
BEGIN
    -- Tambah constraint kuantitas budget_items >= 0
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'budget_items_qty_check') THEN
        ALTER TABLE budget_items ADD CONSTRAINT budget_items_qty_check CHECK (qty_plan >= 0);
    END IF;

    -- Tambah constraint harga satuan budget_items >= 0
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'budget_items_price_check') THEN
        ALTER TABLE budget_items ADD CONSTRAINT budget_items_price_check CHECK (unit_price_plan >= 0);
    END IF;

    -- Tambah constraint total biaya budget_items (qty*price) tidak perlu karena CHECK tidak bisa cross-column secara sederhana tanpa fungsi.
    -- Tapi untuk kuantitas dan harga satuan saja sudah cukup untuk mencegah anomali utama.
END $$;
