-- Migrasi untuk Alokasi Material <-> Warehouse Issue
-- Menambahkan kolom allocation_id ke material_out_items untuk pelacakan FIFO

ALTER TABLE public.material_out_items
ADD COLUMN IF NOT EXISTS allocation_id INT REFERENCES project_material_allocations(id) ON DELETE SET NULL;

CREATE INDEX IF NOT EXISTS idx_material_out_items_allocation ON public.material_out_items(allocation_id);
