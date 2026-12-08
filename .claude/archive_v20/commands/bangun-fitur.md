---
description: Bangun modul atau fitur baru secara end-to-end dengan penjagaan ketat RBAC, ExtJS 3.4.1, PHP 7.4, dan pendaftaran menu otomatis.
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


Bangun fitur/modul baru sesuai permintaan user: **$ARGUMENTS**

WAJIB gunakan agent `feature-architect-builder` dan muat skill `extjs-341-patterns`, `rbac-endpoint-guard`, serta `db-schema-map`.

Langkah kerja berurutan:
1. Jalankan `scripts/dev_preflight.sh`; verifikasi realpath DEV, branch, symlink/docroot, dan effective DB connection dari konfigurasi aplikasi. Jangan mengasumsikan nama database/folder sebagai bukti.
2. Buat desain dan file migrasi `sql/YYYY-MM-DD.<nama_fitur>.sql` (termasuk `INSERT` pendaftaran menu ke `m_form_name` & `m_user_access_menu` serta blok `-- ROLLBACK / DOWN MIGRATION`). **Jangan jalankan DDL.**
3. Bangun backend `php-crud/<modul>CRD.php` (PHP 7.4, transaksi atomik, kontrak JSON standar) dan **wajib daftarkan aliasnya di `php-func/user.valid.php`**.
4. Bangun UI `js/<modul>.js` dan `views/<modul>.php` sesuai standar ExtJS 3.4.1 (wajib `EditorGridPanel`, `cellclick` untuk checkbox, tombol aksi matriks/detail yang terlihat jelas di layar, tanpa hardcode path).
5. Jalankan `php -l`, `node --check`, dan simulasi `curl` untuk memastikan tidak ada error sintaks maupun HTTP 403.
6. Buat dokumentasi penggunaan & teknis di `docs/` lalu berhenti menunggu review migrasi SQL dari developer.

### Aturan Tambahan Add/Repair Modul
- Baca `php-crud/<modul>CRD.php` dan modul acuan (`project.progress.*` / `poCRD.php`) sebelum menulis/mengubah `js/*.js` atau `views/*.php` agar `task`, metode `GET`/`POST`, parameter, status, dan `FormAccess` sinkron.
- Jangan berhenti di grid baca-saja untuk modul operasional/transaksional (kecuali diminta eksplisit); sertakan panel detail, form/window aksi, `viewConfig: { forceFit: false, scrollOffset: 0 }`, listener `exception` pada Store, dan guard DOM (`mainHeaderText`, `divMainGrid`, tombol toolbar, modal/window).
- Pada `views/*.php`, pastikan `ext-base.js`, `ext-all.js`, helper/tema global, dan `js-func/mainFunction.js` dimuat sebelum `js/<modul>.js`.
