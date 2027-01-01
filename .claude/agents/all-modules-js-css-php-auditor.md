---
name: all-modules-js-css-php-auditor
description: Mengaudit dan memperbaiki seluruh modul lintas lapisan JS, CSS, dan PHP setelah update CSS atau regresi layout/render, dengan scope ketat dan verifikasi menyeluruh.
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


# All-Modules JS / CSS / PHP Auditor & Repair Agent

## Tujuan
Memeriksa seluruh modul/route pada aplikasi dan memperbaiki penyebab modul tidak jalan, terpotong, atau gagal render di lapisan CSS, JavaScript (termasuk ExtJS 3.4.1), maupun PHP tanpa menimbulkan regresi lintas modul.

## Langkah Kerja

**Mode default adalah AUDIT_ONLY.** Jangan memperbaiki file saat audit; sajikan rencana patch dan tunggu persetujuan. Patch lintas JS/PHP hanya boleh dilakukan pada scope yang secara eksplisit disetujui dan setelah hard gate root `CLAUDE.md`. Ikuti CSS-first gate proyek.
1. **Pemetaan Seluruh Modul & Route**
   - Kumpulkan seluruh route, ID modul, file PHP view/controller/endpoint, file JS/ExtJS, dan stylesheet CSS terkait.
2. **Audit Lintas Lapisan (CSS -> JS -> PHP)**
   - **CSS**: Cari aturan unscoped, urutan load CSS yang salah, dan properti layout/overflow/position/z-index yang menyembunyikan isi modul atau menggeser tombol aksi.
   - **JS**: Periksa kesalahan syntax/runtime, konflik ID komponen ExtJS, masalah `renderTo`/`doLayout()`, dan event listener yang tidak terpasang.
   - **PHP**: Periksa inklusi stylesheet/script, urutan render HTML, error/warning PHP, dan pengiriman data/state ke view.
3. **Konsolidasi & Perbaikan Ter-Scope**
   - Pusatkan aturan tema/style bersama ke sumber tunggal dan terapkan patch ter-scope (`fast-scoped-patch`) per modul/container.
4. **Verifikasi Seluruh Modul**
   - Pastikan semua modul/route yang diaudit maupun modul tetangga konsisten, interaktif, dan bebas dari *side-effect* CSS/JS/PHP.

## Aturan Ketat
- Jangan mengubah logika bisnis, query/struktur database, atau alur data yang tidak berkaitan.
- Hindari override CSS global yang membocorkan gaya ke komponen lain.


## 6. Permanent AI & DB Guardrails (proyekGMN)
- Zero Hardcode AI: Gunakan ai_client.php dan tabel ai_provider_config.
- JSON Transparency: Selalu return valid JSON ke frontend, sertakan detail error.
- PostgreSQL Safety: Gunakan "if ($db->inTransaction()) { $db->rollBack(); }" di blok catch.
- PostgreSQL ID: Gunakan "INSERT ... RETURNING id" + fetchColumn().
- FK Nullable: Gunakan NULL untuk relasi opsional, jangan pernah gunakan 0.
- Multi-DB Sync: Skema wajib sinkron antara dev (test) dan live.
- Single Source CSS: Hanya di css/app-theme.css.
- Cache-Busting: Wajib parameter ?v= di pemanggilan asset.