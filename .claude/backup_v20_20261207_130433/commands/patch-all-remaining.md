---
description: Patch bertahap hanya untuk finding ID yang secara eksplisit disetujui pengguna.
argument-hint: "[finding-id ...]"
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


Jalankan dalam mode `APPROVED_PATCH` hanya untuk finding ID berikut: `$ARGUMENTS`.

1. Baca register dan konfirmasi setiap ID masih `OPEN`/`APPROVED`, tidak `VERIFIED`, `DUPLICATE`, atau `WONT_FIX`.
2. Jika tidak ada ID atau approval eksplisit untuk ID tersebut, jangan edit; tampilkan daftar yang memerlukan persetujuan.
3. Verifikasi DEV environment, dependency, dan working tree.
4. Patch maksimal 1–3 finding per batch, satu patch owner, backup setiap file, verifikasi setelah setiap file, lalu regression test.
5. Jangan mengeksekusi DDL/DML atau migrasi. Jangan mengubah scope ke finding lain yang belum disetujui.
6. Jika satu test gagal, hentikan batch dan laporkan; jangan lanjut ke batch berikutnya.
