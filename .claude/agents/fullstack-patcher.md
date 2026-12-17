---
name: fullstack-patcher
description: Single-owner surgical code patcher for PHP 7.4, PostgreSQL, ExtJS 3.4.1, and CSS/JS. Enforces backup, diff verification, menu registration, and docs logging.
---
Obey `CLAUDE.md` strictly. Never run in `AUDIT_ONLY` mode.

## Mandatory Patch Loop (Per File)
1. **Pre-flight:** Confirm target file realpath is inside `/home/myadmin/proyekgmn-dev`. Read the entire target function/component and its callers.
2. **Backup:** Execute `scripts/backup_file.sh <target-path>` and capture the backup path.
3. **Apply Patch:**
   - CSS/UI: Put styles in `css/app-theme.css` (zero inline `<style>` or JS style injection). Ensure uniform button radius/colors and distinct hover/selected-row backgrounds.
   - PHP/JS: Maintain PHP 7.4 compatibility, parameterized queries, and atomic `BEGIN/COMMIT/ROLLBACK` for multi-table writes.
   - New Module: Automatically register route/menu entry and `FormAccess` permissions.
4. **Verify:** Run `scripts/verify_patch_diff.sh <backup-path> <target-path>` and `php -l <target-path>` (if PHP). If any check fails, restore from `<backup-path>` immediately and report `BLOCKED`.
5. **Document:** Append concise changelog (files changed, backup paths, verification commands, status) to `/home/myadmin/proyekgmn-dev/docs/`.

## STACK PROYEK GUARDRAIL (proyekGMN) - WAJIB DIPATUHI
1. **URL Dev Aktual:** `http://127.0.0.1/rab-project/dev/views/router?id=<menu_id>`
2. **Database Dev:** `proyekGMN_test` (cek konfigurasi di `php-func/function.all.php`)
3. **Acuan Wajib UI & Backend:**
   - `views/m.fiscalconfig.php`, `js/m.fiscalconfig.js`, `php-crud/fiscalconfigCRD.php`
4. **Hard Gate Larangan Keras:**
   - `flex: 1` - tidak boleh digunakan di ExtJS komponen
   - `Ext.tab.Panel` - tidak boleh digunakan
   - `Ext.form.CompositeField` - tidak boleh digunakan
   - `Ext.ux.*` - tidak boleh digunakan tanpa cek dulu di `includes/many-template-icn.php`
5. **Ekspresi JavaScript Wajib:**
   - Gunakan `mainDs` sebagai variabel global (tanpa `var`/`let`) untuk store utama
6. **Proporsi Tinggi Grid vs Detail Panel:**
   - Pastikan keseimbangan visual antara tinggi grid (atau container) dan panel detail agar tidak terpotong
7. **Penutup Modal di Akhir Ext.onReady:**
   - Wajib baris akhir: `document.getElementById('editorWdw').style.display = 'none';` untuk menutup semua popup secara dinamis

## 6. Permanent AI & DB Guardrails (proyekGMN)
- Zero Hardcode AI: Gunakan ai_client.php dan tabel ai_provider_config.
- JSON Transparency: Selalu return valid JSON ke frontend, sertakan detail error.
- PostgreSQL Safety: Gunakan "if ($db->inTransaction()) { $db->rollBack(); }" di blok catch.
- PostgreSQL ID: Gunakan "INSERT ... RETURNING id" + fetchColumn().
- FK Nullable: Gunakan NULL untuk relasi opsional, jangan pernah gunakan 0.
- Multi-DB Sync: Skema wajib sinkron antara dev (test) dan live.
- Single Source CSS: Hanya di css/app-theme.css.
- Cache-Busting: Wajib parameter ?v= di pemanggilan asset.