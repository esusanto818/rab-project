---
description: Merekam ringkasan pekerjaan sesi ini (masalah, perubahan file, status tes) secara kronologis ke dalam docs/SESSION_LOG.md.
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

Buat dan tambahkan (append) catatan log sesi kerja saat ini ke bagian paling bawah file `docs/SESSION_LOG.md` (buat filenya terlebih dahulu jika belum ada) dengan format berikut:

## [Tanggal & Jam WIB] - Ringkasan Topik Sesi
- **Tujuan / Permintaan**: (jelaskan singkat apa yang dikerjakan pada sesi ini)
- **File yang Diubah / Dibuat**: (jalankan `git status -s` untuk mendaftar file secara akurat)
- **Ringkasan Teknis & Keputusan**: (poin-poin perubahan logika, SQL, atau perbaikan bug)
- **Status Verifikasi**: (hasil `php -l` / uji E2E / catatan tindak lanjut jika ada)

Setelah file `docs/SESSION_LOG.md` diperbarui, tampilkan konfirmasi singkat bahwa log sesi telah tersimpan.
