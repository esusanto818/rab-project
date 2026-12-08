---
description: Audit terarah read-only untuk scope yang disebut pengguna; baca checkpoint lama dan hindari audit berulang.
argument-hint: "[scope atau modul]"
---

## CSS-FIRST PROJECT PHASE GATE (MANDATORY)

Fase proyek saat ini adalah CSS-FIRST. Sampai pengguna secara
eksplisit menyatakan bahwa seluruh pekerjaan CSS telah selesai:

- Audit dan patch hanya boleh membahas CSS, theme, layout, grid,
  button, responsive, dan regresi visual.
- DILARANG memulai audit atau patch business logic, PHP, JavaScript
  fungsional, CRUD, endpoint, SQL, database, RBAC, security,
  accounting, atau integrasi backend.
- Command/agent yang tugasnya berada di luar fase CSS harus berhenti
  pada pemeriksaan ini, menjelaskan bahwa tugas ditunda, dan tidak
  menjalankan audit tersebut.
- Jika masalah CSS tampak membutuhkan perubahan non-CSS, catat bukti
  dan minta izin eksplisit. Jangan mengubah file non-CSS.
- Jangan menganggap approval patch sebagai pernyataan bahwa fase CSS
  telah selesai.
- Pernyataan selesai harus datang secara eksplisit dari pengguna.
- DEV-only, backup, scope approval, dan verifikasi tetap wajib.
- Baca CLAUDE.md dan checkpoint CSS sebelum pekerjaan; jangan
  mengulang audit yang sudah memiliki bukti memadai.


Jalankan `AUDIT_ONLY` untuk: `$ARGUMENTS`.

1. Verifikasi checkout yang sedang dibaca dan identitas DEV/LIVE; tidak ada write ke source atau DB.
2. Baca register/checkpoint yang relevan sebelum memindai.
3. Petakan scope dan dependency, pilih auditor minimum yang relevan.
4. Periksa maksimal 3–5 file per batch; catat bukti `path:line`, status, dan test yang diperlukan.
5. Deduplikasi dengan finding lama; jangan mengulang temuan VERIFIED tanpa bukti regresi baru.
6. Sajikan temuan dan patch plan; berhenti tanpa patch.
