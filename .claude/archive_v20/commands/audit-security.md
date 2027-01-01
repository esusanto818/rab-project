---
description: Audit keamanan read-only (SQLi, Auth/Session, XSS, validasi server) pada modul target; tidak mengubah kode.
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

Lakukan **Security Audit ONLY** pada file atau modul: **$ARGUMENTS**.

Mode wajib `AUDIT_ONLY`. Gunakan `security-auditor-patcher` hanya untuk analisis, bukan patch. Periksa kerentanan yang relevan, catat bukti `path:line`, skenario eksploitasi, dampak, severity, dan test case negatif. Jangan membuat payload yang menyerang sistem eksternal atau produksi. Simpan laporan bila diminta, lalu berhenti.

Untuk memperbaikan, sajikan daftar file/finding dan tunggu persetujuan. Setelah disetujui, gunakan `/patch-approved` dengan finding ID dan scope yang disetujui.
