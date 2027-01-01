---
description: Perbaiki halaman kosong / angka 0 / data tidak tampil / "Aksi tidak ditemukan" (kontrak frontend dan backend). Cepat, edit minimal, tanpa dokumen panjang.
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

Gunakan sub-agent `contract-debugger` untuk memperbaiki masalah: **$ARGUMENTS**

Aturan eksekusi:
1. Jika `$ARGUMENTS` tidak menyebut halaman/URL, tanyakan satu hal saja: path view atau URL yang bermasalah.
2. Ikuti protokol `contract-debugger` secara berurutan: reproduksi, peta kontrak, bandingkan bentuk respons, cek fungsi/id/konstanta yang hilang, cek riwayat git, edit minimal, verifikasi dengan bukti.
3. Jangan membuat migrasi SQL, modul baru, pendaftaran menu, atau dokumen How-To. Cukup satu entri di `docs/SESSION_LOG.md`.
4. Jangan menulis ulang file eksisting secara penuh; gunakan edit terarah.
5. Akhiri dengan tabel kontrak (sebelum/sesudah), daftar file yang diubah, dan hal yang belum terverifikasi.
