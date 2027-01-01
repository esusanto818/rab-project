-- Penilaian pelapor: berapa klaim yang fotonya dinyatakan tidak sesuai task oleh AI
CREATE OR REPLACE VIEW public.v_penilaian_foto_pelapor AS
SELECT l.reported_by AS user_id,
       COALESCE(e.employee_name, u.login_name) AS pelapor,
       COUNT(*) AS total_klaim,
       COUNT(*) FILTER (WHERE l.status = 'Ditolak AI (0%)') AS foto_tidak_sesuai,
       ROUND(100.0 * COUNT(*) FILTER (WHERE l.status = 'Ditolak AI (0%)') / COUNT(*), 1) AS persen_tidak_sesuai
  FROM public.project_progress_log l
  LEFT JOIN public.m_user_system u ON u.id = l.reported_by
  LEFT JOIN public.m_employee e ON e.id = u.employee_id
 GROUP BY l.reported_by, COALESCE(e.employee_name, u.login_name);
