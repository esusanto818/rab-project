---
description: Pemeriksaan gerbang pra-deploy (cek sintaks PHP, sisa debug var_dump/console.log, kebersihan Git, dan catatan rilis).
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

Lakukan **Pre-Deployment Gatekeeper Check** sebelum kode di-commit atau di-push ke GitHub:

1. Jalankan `git status -s` dan `git diff --stat` untuk mendata seluruh file yang berubah atau baru dibuat.
2. Jalankan `php -l` pada seluruh file `.php` yang berubah untuk memastikan tidak ada *syntax error*.
3. Pindai file yang berubah terhadap sisa kode debug (`var_dump`, `print_r`, `die(`, `console.log`) maupun potensi kebocoran kredensial/password.
4. Jika tersedia skrip validasi proyek seperti `./cek.deploy.sh` atau `./cek_rule_dipakai_kode.sh`, jalankan untuk verifikasi tambahan.
5. Susun ringkasan perubahan siap pakai untuk pesan `git commit` dan pembaruan `AUDIT_CHANGELOG.md` (jangan jalankan `git commit` secara otomatis).
