CREATE TABLE IF NOT EXISTS public.project_addendums (
    id SERIAL PRIMARY KEY,
    addendum_no VARCHAR(32) NOT NULL UNIQUE,
    project_id INTEGER NOT NULL REFERENCES public.projects(id) ON DELETE CASCADE,
    addendum_date DATE NOT NULL DEFAULT CURRENT_DATE,
    vo_type VARCHAR(20) NOT NULL DEFAULT 'TAMBAH',
    description TEXT NOT NULL,
    amount_delta NUMERIC(18,2) NOT NULL DEFAULT 0,
    days_delta INTEGER NOT NULL DEFAULT 0,
    status VARCHAR(20) NOT NULL DEFAULT 'DRAFT',
    approved_by INTEGER NULL,
    approved_at TIMESTAMP NULL,
    created_by INTEGER NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_project_addendums_pid ON public.project_addendums(project_id);
