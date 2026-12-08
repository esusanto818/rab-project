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
