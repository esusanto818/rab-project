-- 1. Create table project_material_allocations
CREATE TABLE IF NOT EXISTS project_material_allocations (
    id SERIAL PRIMARY KEY,
    allocation_no VARCHAR(50) UNIQUE NOT NULL,
    project_id INT REFERENCES projects(id) ON DELETE CASCADE,
    budget_item_id INT REFERENCES budget_items(id) ON DELETE SET NULL,
    material_id INT REFERENCES materials(id) ON DELETE RESTRICT,
    warehouse_id INT REFERENCES warehouses(id) ON DELETE SET NULL,
    qty_rab NUMERIC(15, 2) NOT NULL DEFAULT 0,
    qty_allocated NUMERIC(15, 2) NOT NULL DEFAULT 0,
    qty_issued NUMERIC(15, 2) NOT NULL DEFAULT 0,
    unit VARCHAR(20),
    allocation_date DATE DEFAULT CURRENT_DATE,
    notes TEXT,
    status VARCHAR(20) DEFAULT 'ACTIVE',
    created_by INT,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

CREATE INDEX idx_alloc_project ON project_material_allocations(project_id);
CREATE INDEX idx_alloc_material ON project_material_allocations(material_id);
