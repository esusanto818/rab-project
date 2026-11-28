---
name: extjs-341-patterns
description: Build and maintain ExtJS 3.4.1 frontend modules and views in rab-project with strict backend contract alignment, complete operational UI (grid + detail/form/actions), safe DOM guards, and consistent script load order. Use when creating or repairing ExtJS modules (js/*.js and views/*.php).
---

# ExtJS 341 Patterns

## Pre-Edit & Add-Module Checklist
- Always inspect `php-crud/<modul>CRD.php` first to match `task` names, HTTP methods (`$_GET` vs `$_POST`), request parameters, JSON response shape (`data`/`totalCount` or nested), status values, and `FormAccess` levels before writing or editing `js/*.js` or `views/*.php`.
- Align workflow structure and completeness with reference modules (`project.progress.js` and `poCRD.php`).
- Do not stop at a read-only list grid for operational/transactional modules unless explicitly requested as a read-only view; provide detail panel below the main grid, form/window input or edit with validation, status/permission-aware action buttons, and `refreshAll()` refreshing both grid and detail.
- In `views/*.php`, load `ext-base.js`, `ext-all.js`, shared theme/core helpers, and `js-func/mainFunction.js` **before** `js/<modul>.js`.

## ExtJS 3.4.1 & DOM Conventions
- Declare all `var` variables at the top of each function; never rely on hoisting or accidental globals.
- Every `Ext.data.Store` / `JsonStore` must attach an `exception` listener and use centralized request handling with JSON parsing validation.
- Use `viewConfig: { forceFit: false, scrollOffset: 0 }` for multi-column/operational grids and `Ext.grid.EditorGridPanel` (never `EditorGridModel`) for inline grid editing.
- Handle `Ext.grid.CheckColumn` toggles via grid `cellclick` events, not non-existent `CheckColumn` `click` events.
- Guard DOM lookups (`mainHeaderText`, `divMainGrid`, `#addData`, `#popOK`, `#popWdw`, `#editorWdw`) before reading properties or attaching handlers.
- Keep styling in `css/app-theme.css` and uniform button classes (`btn-primary`, `btn-dark`, `btn-danger`, `btn-slate`); avoid inline `<style>` or `style:` attributes in JS.
