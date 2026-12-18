# RAB Engineering System — Master Policy (v2.1.0)
> Stack: PHP 7.4, PostgreSQL, ExtJS 3.4.1 & Tailwind/Vanilla JS | DEV: `/home/myadmin/proyekgmn-dev` (branch `dev`, DB `proyekGMN_test`) | LIVE: `/home/myadmin/proyekgmn` (DB `proyekGMN`).

## 1. Authority & Hard Gates
Order: (1) Safety -> (2) User Explicit Request -> (3) This `CLAUDE.md` -> (4) Active Skill -> (5) Agent -> (6) Command.
- **LIVE IS STRICTLY READ-ONLY:** Never write, migrate, seed, chmod, or mutate `/home/myadmin/proyekgmn`, production URLs, or `proyekGMN`.
- **Pre-Write Verification:** Before any write/test, verify `pwd -P`, branch `dev`, real path inside `/home/myadmin/proyekgmn-dev`, and DB config in `php-func/function.all.php` (`proyekGMN_test`). Stop if ambiguous.
- **No Hallucination:** Never invent schema, routes, files, or `PASS`/`SAFE` claims without runtime/file evidence. Use `VERIFIED`, `NOT_TESTED`, `OPEN`, or `BLOCKED`.

## 2. Execution Modes (Declare in Every Response)
- **`AUDIT_ONLY`** (Default for all `audit-*`, check, review, inspect): Read-only. Zero source edits. Output structured findings (`ID | Severity | path:line | Evidence | Proposed Fix`) + patch plan, then STOP.
- **`APPROVED_PATCH`**: Only after user explicitly approves finding IDs/files. Apply minimum coherent patch. Stop if scope expands.
- **`IMPLEMENTATION`**: Only for explicitly requested new features. Schema/SQL migrations may be drafted in `sql/` but NEVER auto-executed.

## 3. Active Phase Gate: CSS-FIRST
Until the user explicitly declares the CSS phase complete:
- Prioritize `css/app-theme.css`, layout, grid wrap, uniform button shapes/colors, light/dark palette contrast, hover/selected-row backgrounds, and modal states.
- Keep CSS strictly separated from JS files; consolidate embedded CSS into `css/app-theme.css`.
- Do NOT touch PHP/SQL/RBAC/business logic unless reporting an underlying root cause for user approval.

## 4. Mandatory Patch & Feature Protocol
1. **Backup First:** Run `scripts/backup_file.sh <relative-path>` before editing any existing file.
2. **Surgical Edit:** Read full target block/callers. Make minimal anchored edits. Avoid full-file rewrites.
3. **Verify Diff & Syntax:** Run `scripts/verify_patch_diff.sh <backup-path> <target-path>` + `php -l` / JS syntax check immediately after each file edit.
4. **Auto-Menu Registration:** Whenever creating a new module/page, automatically register it in the application's menu system and `FormAccess` (`php-func/user.valid.php`) so it is never missed.
5. **Mandatory Docs:** Save all audit reports, patch summaries, and feature docs in `/home/myadmin/proyekgmn-dev/docs/` (never outside `docs/`).

## 5. RAB Domain & Token Efficiency
- **PHP 7.4 Compatible:** No PHP 8+ syntax (`match`, `str_contains`, union types). Preserve file's existing DB style (PDO vs `pg_query_params`).
- **ERP Invariants:** Preserve atomic transactions, RAB budget limits, GRN approval boundary, stock ledger, retention, period locks, and balanced double-entry journals.
- **Batch Limit:** Inspect/patch max 3–5 files per batch. Exclude `vendor/`, minified assets, and backups. Use single patch owner (no parallel file writers).

## 5b. UI/CSS Completion & Verification Rules (permanen — anti "false completion")
- **No Visual Claim Without Visual Proof:** DILARANG menyatakan tugas UI/CSS selesai (status `NOT_TESTED` tidak dihitung selesai) sebelum menjalankan verifikasi visual aktual via Playwright (skill `rab-playwright-e2e`) pada halaman target, dan memastikan `getComputedStyle()` pada elemen target benar-benar berubah ke nilai yang dijanjikan (mis. hover grid = `rgb(24, 53, 44)` / `#18352c`, teks `rgb(110, 231, 183)` / `#6ee7b7`; selected = `rgb(59, 29, 38)` / `#3b1d26`, teks `rgb(248, 113, 113)` / `#f87171`).
- **ExtJS Specificity Rule:** Setiap perubahan warna grid ExtJS 3.4.1 WAJIB menargetkan `.x-grid3-cell-inner` (dan `td`/`.x-grid3-cell`) untuk warna teks/latar sel, serta menonaktifkan `background-image: none !important` pada `.x-grid3-row-over` / `.x-grid3-row-selected` agar gradasi/gif bawaan ExtJS tidak menimpa warna.
- **Cache Busting Wajib:** Setiap kali memodifikasi file CSS global (`css/app-theme.css`, `css/mainCSS.css`, `css/app-standard.css`, `css/grddetail.css`, dll.), WAJIB memperbarui parameter versi/timestamp pada `<link rel="stylesheet">` di template PHP (views/router.php, includes/many-template-icn.php, dan semua views/*.php) — gunakan pola `?v=<?php echo @filemtime(__DIR__ . '/../css/app-theme.css') ?: time(); ?>` agar browser langsung memuat CSS terbaru tanpa hard-reload manual.

## 5c. Dashboard Freeze Rules (Fase 1 Penguncian & Pembersihan CSS)
- **Satu-satunya file dashboard aktif:** `views/dashboard.php`. Semua varian dan cadangan (`views/dashboardV1.php`, `views/dashboardQ.php`, `views/dashboard.cldweb.php`, `views/dashboard.latest.php`, `views/dashboardlatest.qw.php`, `views/dashboard*.bak*`, `views/router.php.bak*`, `includes/*.bak*`) dipindahkan ke `docs/_archive_views/` dan **DILARANG** digunakan sebagai referensi implementasi atau dipulihkan ke `views/`.
- **Palet hex dashboard berstatus FROZEN:** Definisi tunggal berada di `css/app-theme.css` di bawah komentar `/* [FROZEN DASHBOARD PALETTE - DO NOT MODIFY HEX VALUES] */`. Nilai yang dikunci:
  - `--bg-deep: #060b16` | `--bg-deeper: #040812` | `--bg-card: #0c1426` | `--bg-inner: #111c33`
  - `--accent: #0284c7` | `--accent-2: #38bdf8` | `--text-main: #f8fafc` | `--text-sub: #94a3b8`
  - `--border-soft: rgba(56, 189, 248, 0.15)` | `--border-strong: rgba(56, 189, 248, 0.3)`
  - `--hover-bg: #16233d` | `--hover-bg-strong: #1e2f52` | `--hover-text: #ffffff`
- **Haram diubah palet hex dashboard saat audit modul lain.** Jika suatu modul membutuhkan penyesuaian warna, harus menggunakan variabel CSS yang sudah ada atau meminta persertujuan pengguna terlebih dahulu. Light Theme (`[data-theme="light"]`) tetap utuh dan tidak terkena freeze ini.
  
## 6. Permanent AI & DB Guardrails
- **Zero Hardcode AI:** DILARANG keras hardcode API Key atau konfigurasi model. Gunakan tabel `ai_provider_config` atau environment variables via `ai_client.php`.
- **JSON Transparency:** AI response wajib dikembalikan sebagai valid JSON ke frontend. Jika gagal, kirim detail error (`message`, `provider`, `model`) agar transparan ke user.
- **PostgreSQL Transaction Safety:** Gunakan `if ($db->inTransaction()) { $db->rollBack(); }` di blok `catch` untuk mencegah error "no active transaction" dan menjaga kejelasan error SQL asli.
- **PostgreSQL RETURNING id:** Gunakan `INSERT ... RETURNING id` dan `fetchColumn()` (bukan `lastInsertId()`) untuk mengambil ID baru secara akurat pada tabel PostgreSQL.
- **Foreign Key Integrity:** Gunakan `NULL` untuk relasi opsional (mis. `po_id`), JANGAN pernah mengirim `0` karena akan memicu FK violation.
- **Multi-DB Sync:** Pastikan skema dan data krusial (menu, rules) sinkron antara `proyekGMN_test` and `proyekGMN` (LIVE).
- **Single Source CSS:** Seluruh styling baru wajib masuk ke `css/app-theme.css`, dilarang menaruh blok `<style>` di views atau styling manual di JS.
- **Mandatory Cache-Busting:** Gunakan pola `?v=<?php echo @filemtime(...) ?: time(); ?>` pada setiap pemanggilan JS/CSS di file `.php` agar perubahan UI langsung terlihat.
- **Guardrails & Pelajaran Teknis (Sesuai Handover 18 Des 2026):**
  1. **Template View Standar:** Wajib meng-include `../php-func/user.valid.php` dan `../includes/many-template-icn.php`, memuat `../css/app-theme.css`, set `window.formAccess`, memuat `/rab-project/dev/js/<modul>.js`, serta mengisi `#menu` dan `#mainHeaderText`.
  2. **Standar Halaman Cetak:** Wajib mendaftarkan mapping file `.print.php` ke view induknya pada array `$endpointAliases` di `php-func/user.valid.php`. Jangan memuat `../css/app-theme.css` pada halaman cetak mandiri (`*.print.php`).
  3. **Standar ExtJS 3.4.1:** Wajib menutup `#editorWdw` di akhir `Ext.onReady`, gunakan variabel global `mainDs`, dan path AJAX wajib memakai `'../php-crud/<modul>CRD.php'`.
  4. **Standar Backend PHP & PostgreSQL:** `new crud()` PDO (dilarang `pg_*` query untuk CRUD), `session_start()` di awal, gunakan `ob_start`/`ob_clean` sebelum JSON response. Tabel/Kolom harus sesuai `proyekGMN_test` (periksa schema jika perlu).
  5. **Global Helper Collision Check:** Wajib `if (!function_exists('<nama_fungsi>'))` sebelum mendefinisikan fungsi global.
  6. **Schema Impact Check:** Jalankan `grep` sebelum perubahan database untuk memastikan modul lintas-domain tidak terputus.
  7. **Registrasi Menu:** Wajib mengisi `m_form_name`, `m_role_access_menu`, **dan** `m_user_access_menu` untuk setiap fitur baru.


<!-- HANDOFF-RULES -->
## Handoff antar AI (WAJIB)
- Sebelum mengerjakan tugas apa pun: baca `docs/handoff/STATUS.md` dan 15 baris
  terakhir `docs/handoff/LOG.md`, jalankan `bash scripts/handoff-stamp.sh`, beri
  ringkasan 3 baris ke pengguna. (Detail: skill `handoff`, atau perintah `/status`.)
- Setelah tugas selesai, atau sebelum berhenti: perbarui STATUS.md dan tambah
  satu baris LOG.md HANYA lewat `bash scripts/handoff-log.sh "<model>" "<tugas>" "<hasil>" "<file>" "<verifikasi>"`.
  Jangan mengetik tanggal/jam manual; jam "Terakhir diperbarui" salin dari
  `bash scripts/handoff-stamp.sh`. (Perintah `/handoff`.)
- Kalau STATUS.md bertentangan dengan kode, percaya kode dan catat selisihnya.
- Jangan menulis "selesai" atau "terverifikasi" tanpa bukti (file:baris/perintah).
