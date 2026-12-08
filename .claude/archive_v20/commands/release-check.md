---
description: Periksa kesiapan release secara read-only; tidak melakukan deployment atau perubahan LIVE.
argument-hint: "[release candidate / branch / scope]"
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


Jalankan release readiness review untuk `$ARGUMENTS` tanpa deploy.

Periksa working tree, branch/commit, migration inventory, backups, syntax checks, regression results, secrets, config differences, rollback plan, and open critical/high findings. Verifikasi bukti; tandai item yang tidak dapat diuji sebagai NOT_TESTED. Jangan mengubah LIVE, menjalankan migration, membuat release tag, push, atau deploy.
