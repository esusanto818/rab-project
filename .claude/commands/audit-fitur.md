---
description: Audit menyeluruh pada satu modul spesifik (UI ExtJS, kontrak API, RBAC user.valid.php, transaksi PHP, dan integrasi DB) tanpa mengubah kode.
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


Lakukan audit mendalam pada modul: **$ARGUMENTS**

Gunakan hanya agent yang relevan dari `db-code-auditor`, `security-auditor-patcher`, dan `contract-debugger` dengan berpedoman pada root `CLAUDE.md` (AUDIT_ONLY) serta skill `extjs-341-patterns` dan `rbac-endpoint-guard`. `security-auditor-patcher` hanya melakukan analisis selama command audit ini.

Periksa secara spesifik:
1. **Pintu Masuk UI & ExtJS 3.4.1:** Apakah tombol aksi terlihat jelas, apakah memakai `EditorGridPanel` (bukan `EditorGridModel`), apakah checkbox grid berfungsi real-time, dan apakah `editorWdw`/`popWdw` tertutup saat awal load.
2. **RBAC & `user.valid.php`:** Apakah file CRD terdaftar di `$endpointAliases` dan menu terdaftar di `m_form_name`.
3. **Kontrak API & PHP 7.4:** Kecocokan parameter & JSON key (`totalCount`/`totalRecord`/`data`), kompatibilitas PHP 7.4, dan transaksi atomik `BEGIN`/`COMMIT`/`ROLLBACK`.
4. **Integrasi Lintas Modul:** Dampak ke stok, budget RAB/RAP, jurnal, dan saldo piutang/hutang.

Simpan hasil temuan berstruktur ke `docs/` dan **BERHENTI tanpa mengubah source code** sampai developer menyetujui rencana patch.
