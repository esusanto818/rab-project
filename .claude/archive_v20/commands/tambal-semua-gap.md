---
description: Patch hanya finding ID yang secara eksplisit disetujui pengguna, maksimal 3 per batch.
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


Terapkan patch hanya untuk finding ID berikut: `$ARGUMENTS`.

1. Jangan gunakan default file temuan terbaru. Jika tidak ada ID eksplisit, berhenti dan minta pengguna menyebut ID.
2. Verifikasi setiap ID masih OPEN dan approval pengguna mencakup file serta perilaku yang akan diubah. Status OPEN bukan approval.
3. Jalankan DEV preflight dan baca dependency serta bukti finding.
4. Patch maksimal 3 finding per batch, satu file per siklus, backup setiap file dengan `scripts/backup_file.sh`, verifikasi dengan `scripts/verify_patch_diff.sh`, lalu regression test.
5. Jangan mengeksekusi DDL/DML/migrasi, commit, push, deploy, atau menulis ke LIVE.
6. Jangan tandai VERIFIED tanpa test penutup yang berhasil. Jika test gagal, hentikan batch.
