---
description: Audit CSS/theme/layout lintas modul secara read-only dengan prioritas CSS-first RAB-Project.
argument-hint: "[modul, route, atau all-modules]"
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


Audit CSS-only untuk `$ARGUMENTS` dalam mode `AUDIT_ONLY`.

- Prioritaskan `css/app-theme.css`, `css/app-standard.css`, stylesheet modul, urutan load, inline style, selector specificity, hover, selected row, zebra, grid header/cell, modal, button, overflow, responsive, dan theme state.
- Petakan setiap selector ke modul/route yang benar-benar menggunakannya. Periksa cascade dan computed style bila browser evidence tersedia.
- Jangan ubah JS/PHP/CRUD/SQL. Jika akar masalah diduga berada di JS/PHP, catat sebagai dependency/blocker dan minta izin.
- Baca audit register dan status temuan sebelumnya; jangan ulang scan yang sudah selesai.
- Laporkan file:baris, selector, computed/visual evidence, dampak, rekomendasi patch scoped, dan regression targets.
- Berhenti menunggu persetujuan patch.
