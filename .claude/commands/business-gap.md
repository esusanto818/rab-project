---
description: Audit logika bisnis lintas modul RAB-Project secara bertahap dan hemat token tanpa mengubah kode.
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


Jalankan audit logika bisnis untuk cakupan: **$ARGUMENTS** (jika kosong, audit seluruh alur inti ERP secara bertahap per modul).

Gunakan agent `business-gap-analyst` dengan skill `token-budget-guard` dan `erp-business-invariants`.
Patuhi **AUDIT FIRST — NO PATCH** (`CLAUDE.md` §10):
1. Periksa satu sub-alur bisnis per siklus (RAB -> PO/GRN -> SPK/Subkon -> Progress/Retensi -> Invoice/AR/AP/Jurnal).
2. Gunakan `rg` terarah; hindari membaca seluruh file besar sekaligus.
3. Segera tulis temuan (Finding ID, Severity, File:Baris, Bukti, Dampak, Rekomendasi) ke file laporan di `docs/` setelah tiap sub-alur selesai.
4. Setelah seluruh sub-alur selesai, tampilkan ringkasan prioritas dan berhenti menunggu persetujuan developer.
