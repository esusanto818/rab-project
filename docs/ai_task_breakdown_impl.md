# Rencana Implementasi: AI Task Breakdown & Auto-Create Master

## 1. js/m.proyek.js
- Tambahkan validasi pada event listener tombol `customAiBtn` untuk mengecek `project_scope`.
- Jika kosong, `Ext.Msg.alert` dan fokus ke field `project_scope`.
- Pastikan variabel `aiBusy` dikelola dengan benar agar tidak terjadi klik ganda.

## 2. php-crud/m.proyekCRD.php
- Pada case `ai_generate_tasks`, tambahkan validasi `project_scope` (wajib).
- Pada `mpAnnotateTasks` & `save_ai_task_plan`, pastikan logic matching:
    - **Strict Unit & Spec Matching**: Gunakan `mpSimilarity` yang sudah ada pada nama material/biaya, namun tambahkan pengecekan `unit` dan `spec` di fungsi `mpResolveLine` atau `mpAnnotateTasks`.
    - **Auto-Insert Master**: Saat status `res['type'] === 'new'`, pastikan `mpNextMaterialCode` / `mpNextExpenseCode` dipanggil dan record baru di-INSERT ke `materials` / `expense_master` SEBELUM masuk ke RAB.
    - **Sanity Check**: Tambahkan pengecekan rentang harga (budget ceiling 85-95%) pada fungsi `mpPlafonFlags` / `mpPlanMeta`.

## 3. Verifikasi
- Backup: `scripts/backup_file.sh` (sudah dilakukan).
- Syntax: `php -l php-crud/m.proyekCRD.php` & `node --check js/m.proyek.js`.
- Logic matching: Buat test case di `tests/run_grid_wrap_static.php` (atau file baru) untuk memverifikasi logika matching `mpResolveLine` & harga.
- Visual: `rab-playwright-e2e` pada halaman proyek.
