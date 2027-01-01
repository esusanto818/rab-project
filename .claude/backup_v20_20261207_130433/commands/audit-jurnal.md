---
description: Mengaudit keseimbangan jurnal (Debit == Kredit), validasi tutup buku, dan pemetaan akun COA pada modul transaksi atau skrip SQL.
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

Lakukan **Audit Akuntansi & Integritas Jurnal** pada modul atau file: **$ARGUMENTS**

Jalankan langkah berikut secara berurutan:
1. Periksa alur pembentukan jurnal pada file backend (`/php-crud/`) maupun fungsi/trigger SQL terkait **$ARGUMENTS**.
2. Cocokkan pemetaan kode akun dengan tabel konfigurasi database via MCP `postgres` (`SELECT` only) untuk memastikan tidak ada kode akun mati atau *hardcoded*.
3. Verifikasi apakah transaksi sudah dilindungi penguncian baris (`FOR UPDATE`), validasi periode tutup buku (`accounting_periods`), dan pengecekan `Total Debit == Total Kredit`.
4. Sajikan laporan temuan akuntansi beserta rekomendasi dan test case. Jangan menambal kode atau data dalam mode audit.
