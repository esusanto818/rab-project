# Skill: RAB DEV Playwright E2E

## Safety
- Target DEV only: `http://127.0.0.1/rab-project/dev/`.
- Never interact with LIVE.
- Use dedicated test accounts and isolated test records.
- Never use real financial transactions or production data.

## Tool discovery
Discover Playwright MCP tools and their schemas before use. Do not invent tool names or arguments.

## Test journey
After CSS closure approval, build tests for:
1. Login and role-based landing page.
2. Project creation and viewing.
3. RAB entry, edit and approval.
4. Purchase workflow.
5. Receiving and inventory.
6. Payment and deposit.
7. Leftover.
8. Financial reports.
9. Dashboard reconciliation.
10. Logout and access denial.

## Evidence
Record actual execution status, URL, test account role (not password), steps, assertions, console errors and failed network requests. Capture screenshots only when supported.

Do not report unexecuted tests as passed.

## Permanent UI/CSS verification rules (anti false-completion)
1. **Visual check wajib sebelum "selesai":** setiap klaim tugas UI/CSS selesai HARUS dibuktikan dengan menjalankan skill ini (atau Playwright ekuivalen) pada halaman target, lalu membaca `getComputedStyle()` elemen target (mis. `.x-grid3-row-over` / `.x-grid3-row-selected` / `table tbody tr:hover`) dan memastikan nilai aktual berubah ke warna yang dijanjikan. `NOT_TESTED` bukan status selesai.
2. **ExtJS specificity:** perubahan warna grid ExtJS 3.4.1 wajib menargetkan `.x-grid3-cell-inner` (plus `td` / `.x-grid3-cell`) untuk teks & latar sel, dan WAJIB `background-image: none !important` pada `.x-grid3-row-over` / `.x-grid3-row-selected` agar gradasi bawaan ExtJS tidak menimpa.
3. **Cache busting:** setiap mengubah CSS global (`app-theme.css`, `mainCSS.css`, `app-standard.css`, `grddetail.css`, dll.), perbarui versi/timestamp pada `<link rel="stylesheet">` di template PHP (`?v=<?php echo @filemtime(...); ?>`), jika tidak, browser tidak akan memuat CSS baru dan hasil visual check bisa menipu (false PASS dari cache lama).
