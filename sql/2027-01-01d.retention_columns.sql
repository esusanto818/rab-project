ALTER TYPE public.reference_type ADD VALUE IF NOT EXISTS 'project_invoice_retention';
ALTER TABLE public.journal_lines ADD COLUMN IF NOT EXISTS project_id integer;
CREATE INDEX IF NOT EXISTS idx_journal_lines_project ON public.journal_lines(project_id);
