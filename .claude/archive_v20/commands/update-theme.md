---
description: Terapkan perubahan tema/CSS hanya pada scope yang diminta pengguna setelah verifikasi DEV dan backup; tidak mengubah business logic.
argument-hint: "[tema, modul, atau masalah CSS]"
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


Pengguna meminta update tema/CSS untuk scope: `$ARGUMENTS`. Ini adalah permintaan patch hanya untuk scope tersebut, bukan izin merombak seluruh UI.

1. Verifikasi DEV dan baca checkpoint audit CSS yang sudah ada.
2. Petakan stylesheet/selector dan modul terdampak; pertahankan `css/app-theme.css` sebagai SSOT bila memang digunakan oleh target.
3. Jangan mengubah PHP/JS/business logic kecuali diperlukan dan disetujui secara eksplisit; jika penyebab berada di luar CSS, berhenti dan laporkan.
4. Backup setiap file existing dengan `scripts/backup_file.sh`; edit minimal dan jalankan `scripts/verify_patch_diff.sh` setelah tiap file.
5. Regression-check modul tetangga dan theme states; catat item NOT_TESTED.
