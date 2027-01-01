---
description: Susun dan jalankan regression tests read-only atau terisolasi untuk file/modul yang berubah.
argument-hint: "[changed files, module, finding IDs]"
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


Lakukan regression analysis/testing untuk `$ARGUMENTS`.

- Temukan direct callers, consumers, CSS/JS/PHP dependencies, endpoint contracts, and neighboring modules.
- Prioritize tests by impact and blast radius; distinguish static, unit, integration, browser, and DB tests.
- Do not mutate shared data. Use rollback or uniquely owned test fixtures only after environment confirmation.
- Report exact commands, exit codes, test coverage, skipped tests, and residual risks.
- Do not modify application files in this command.
