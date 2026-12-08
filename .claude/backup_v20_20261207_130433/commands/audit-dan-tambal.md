---
description: Audit gabungan bisnis, keamanan, kontrak, dan UI secara read-only; menghasilkan rencana patch yang memerlukan persetujuan terpisah.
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

Lakukan audit gabungan untuk modul/alur **$ARGUMENTS** dalam mode `AUDIT_ONLY`.

1. Petakan scope, environment, modul hulu/hilir, dan bukti sebelumnya.
2. Jalankan hanya auditor relevan; audit DB tetap SELECT-only.
3. Gabungkan dan deduplikasi findings; setiap finding harus punya ID, severity, lokasi, bukti, dampak, dan test case.
4. Buat rencana patch terurut berdasarkan dependency dan risiko; pisahkan source patch dari usulan migrasi.
5. Jangan mengubah source, schema, data, atau konfigurasi. Jangan menjalankan migration.
6. Berhenti dan tunggu persetujuan eksplisit. Setelah disetujui, gunakan `/patch-approved` untuk finding ID yang disebut pengguna.
