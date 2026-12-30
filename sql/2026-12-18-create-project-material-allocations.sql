-- Create project_material_allocations table
CREATE TABLE IF NOT EXISTS public.project_material_allocations (
    id SERIAL PRIMARY KEY,
    project_id INT NOT NULL REFERENCES projects(id),
    material_id INT NOT NULL REFERENCES materials(id),
    qty_allocated NUMERIC(15,4) NOT NULL DEFAULT 0,
    qty_issued NUMERIC(15,4) NOT NULL DEFAULT 0,
    allocation_date DATE NOT NULL DEFAULT CURRENT_DATE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    created_by INT,
    updated_by INT,
    CONSTRAINT chk_qty_positive CHECK (qty_allocated >= 0 AND qty_issued >= 0),
    CONSTRAINT chk_qty_issued CHECK (qty_issued <= qty_allocated)
);

-- Create index for performance
CREATE INDEX IF NOT EXISTS idx_project_material_allocations_project ON public.project_material_allocations(project_id);
CREATE INDEX IF NOT EXISTS idx_project_material_allocations_material ON public.project_material_allocations(material_id);
CREATE INDEX IF NOT EXISTS idx_project_material_allocations_date ON public.project_material_allocations(allocation_date);