CREATE TABLE IF NOT EXISTS public.project_attachments (
    id SERIAL PRIMARY KEY,
    project_id INTEGER NOT NULL REFERENCES public.projects(id) ON DELETE CASCADE,
    doc_category VARCHAR(30) NOT NULL DEFAULT 'REFERENSI',
    file_name VARCHAR(255) NOT NULL,
    stored_name VARCHAR(255) NOT NULL,
    file_ext VARCHAR(20) NOT NULL,
    file_size BIGINT NOT NULL DEFAULT 0,
    remark TEXT NULL,
    uploaded_by INTEGER NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_project_attachments_pid ON public.project_attachments(project_id);
