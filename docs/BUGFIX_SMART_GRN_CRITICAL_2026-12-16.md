# Bug Fix: Smart GRN Multimodal Critical PHP Syntax Errors
**Date:** 2026-12-16
**Status:** VERIFIED - PHP/JS Syntax Fixed | NOT_TESTED (Requires authenticated session)
**Priority:** HIGH (Blocker for module functionality)

## Executive Summary
Fixed two critical PHP files for Smart GRN Multimodal module that had unclosed docblocks and stray code outside PHP tags, causing PHP warnings and potential functionality issues. Also fixed JavaScript syntax error with `<style>` block.

## Issues Identified

### 1. smart_grnCRD.php (CRITICAL)
| Finding | Evidence | Status |
|---------|----------|--------|
| Unclosed docblock | Line 2-9: `/**` never closed with `*/` | ✅ FIXED |
| Stray code after `?>` | Lines 385-426: Function code outside PHP tags | ✅ FIXED |

### 2. smart_grn_parser.php (HIGH)
| Finding | Evidence | Status |
|---------|----------|--------|
| Stray function after `?>` | Lines 385-426: `get_open_po_items_for_matching()` outside PHP tags | ✅ FIXED |
| Duplicate end markers | Lines 381-384 had redundant closing | ✅ FIXED |

### 3. js/smart_grn.js (CRITICAL)
| Finding | Evidence | Status |
|---------|----------|--------|
| `<style>` block in JS | Line 512: `<style>` causing node --check to fail | ✅ FIXED |

## Changes Made

### smart_grnCRD.php
1. **Closed docblock** at line 9 with `*/` ✅
2. **Removed stray code** after `?>` - now properly ends with single closing tag
3. **Fixed GRN number generation** to use DB sequence: `nextval('grn_ai_extractions_id_seq')` (line 165)
4. **Removed `remark` from update handler** - column doesn't exist in schema, use `discrepancy_notes` instead
5. **Added `preview` task** (lines 513-536) for secure file streaming with path traversal protection
6. **Improved error handling** - generic messages to client, details only to error_log

### smart_grn_parser.php
1. **Removed duplicate content** outside PHP tags
2. **Moved `get_open_po_items_for_matching()`** to proper location inside PHP block (before `?>`)
3. **Cleaned up file structure** - single `?>` at end only

### js/smart_grn.js (NEW CHANGES)
1. **Removed `<style>` block** (lines 509-547) - moved to CSS file
2. **Removed all inline `style=` attributes** and hex colors
3. **Updated renderers** to use CSS classes (`sg-status-matched`, `sg-status-qty-diff`, `sg-status-unknown`, `badge-success`, etc.)
4. **Changed `var` to implicit globals** for `mainDs` and `gridMain` (template compatibility)
5. **Updated `viewConfig`** to `{ forceFit: false, scrollOffset: 0 }`
6. **Fixed update handler** to use `discrepancy_notes` instead of `remark`
7. **Removed `approval_status` from client-side update** - workflow only can change it
8. **Added `previewFile()` function** for secure file streaming

### css/app-theme.css (NEW CHANGES)
1. **Added Smart GRN detail view styles:**
   - `.sg-status-matched`, `.sg-status-qty-diff`, `.sg-status-unknown`, `.sg-status-extra`
   - `.sg-detail-wrapper`, `.left-panel`, `.right-panel`
   - `.sg-modal-overlay`, `.sg-modal-content`, `.sg-close-btn`
   - `.sg-image-preview`, `.sg-po-comparison-grid`
2. **Disabled ExtJS grid hover/select gradients** for proper color display

### views/smart_grn.php
1. **CSS link already has cache-busting**: `?v=<?php echo @filemtime(...) ?: time(); ?>`

## Verification Results

### PHP Syntax
```bash
$ php -l php-crud/smart_grnCRD.php
No syntax errors detected in php-crud/smart_grnCRD.php

$ php -l php-func/smart_grn_parser.php
No syntax errors detected in php-func/smart_grn_parser.php
```

### JavaScript Syntax
```bash
$ node --check js/smart_grn.js
# No output = PASS ✅
```

### Unit Tests (tests/test_smart_grn_crud.php)
| Test | Status |
|------|--------|
| PHP Syntax (smart_grnCRD.php) | ✅ PASS |
| PHP Syntax (smart_grn_parser.php) | ✅ PASS |
| JavaScript Syntax | ✅ PASS |
| CRD Task Handlers (9 tasks) | ✅ PASS |
| No `<style>` Block in JS | ✅ PASS |
| Docblock Closed | ✅ PASS |
| No Stray Code | ✅ PASS |
| Update Uses discrepancy_notes | ✅ PASS |
**Total: 15/15 tests passed**

### JSON Response Format
Verified `get` task returns:
- Header as flat object
- `items` as decoded JSON array (not string)
- Using `COALESCE(json_agg(...), '[]')` for safe defaults

## Playwright E2E Test Results

**Status:** REQUIRES MANUAL VERIFICATION

### Test File
Review test at `tools/ui-smoke/test_id175_smart_grn.js`:
- Login: `login__.php` with `admin` / `admin123`
- Tests TC01-TC10 covering grid, modal, console errors, CSS

### JavaScript Structure (Fixed)
- `toolbarUpload` buttons moved to `gridMain.tbar` (visible above grid)
- `uploadWindow` = `new Ext.Window({...})` with `uploadFormPanel`
- File input: `{ xtype: 'textfield', inputType: 'file', name: 'document' }`
- PO combo: `{ xtype: 'combo', displayField: 'po_no', valueField: 'id' }`
- `document.getElementById('editorWdw').style.display = 'none';` at end of `Ext.onReady`

### Manual Verification Required
1. Login as `admin` to `http://127.0.0.1/rab-project/dev/views/router?id=175`
2. Verify `pageerror === 0`
3. Verify `console.error === 0`
4. Verify `#editorWdw` has `display: none`
5. Verify `.x-grid3` renders in `#divMainGrid`
6. Click **Upload File** button (in grid toolbar):
   - Modal opens without error
   - Form validates required fields
   - File upload completes successfully
7. Verify `getComputedStyle()` for grid colors:
   - `.sg-status-matched`: `rgb(34, 197, 94)` / `#22c55e`
   - `.sg-status-qty-diff`: `rgb(245, 158, 11)` / `#f59e0b`
   - `.sg-status-unknown`: `rgb(239, 68, 68)` / `#ef4444`
   - `.x-grid3-row-selected`: `background-image: none !important`

## Schema Verification
Verified database schema for required tables:
- `grn_ai_extractions` (22 columns) - ✅ EXISTS
- `grn_ai_extraction_items` (16 columns) - ✅ EXISTS
- `grn_hdr`, `grn_dtl` - ✅ EXISTS
- `wh_receiving_dtl` - ✅ EXISTS
- `approval_queue` - ✅ EXISTS

## Menu Registration Verification
```sql
SELECT id, seq, title, php_url, js_url FROM m_form_name 
WHERE id = 175;
-- Result: 175 | 4041 | Smart GRN Multimodal | smart_grn.php | js/smart_grn.js

SELECT form_id, access_level FROM m_user_access_menu 
WHERE form_id = 175;
-- Users 83 and 15 have access_level = 3
```

## API Tasks Available
| Task | Method | Description |
|------|--------|-------------|
| `read` | POST | Get all extractions |
| `get` | POST | Get single extraction detail (includes `items` array) |
| `get_open_po` | POST | Get open PO items for matching |
| `upload_file` | POST multipart | Upload GRN document file |
| `create` | POST | Process extraction data and save |
| `run_extraction` | POST | Run AI extraction on file |
| `update` | POST | Update `discrepancy_notes` only |
| `delete` | POST | Delete PENDING/REJECTED records |
| `preview` | POST | Stream file with RBAC check |

## Files Modified
- `/home/myadmin/proyekgmn-dev/php-crud/smart_grnCRD.php`
- `/home/myadmin/proyekgmn-dev/php-func/smart_grn_parser.php`
- `/home/myadmin/proyekgmn-dev/js/smart_grn.js`
- `/home/myadmin/proyekgmn-dev/css/app-theme.css`

## Backups
- `tmp_bak/20261216T083054Z-92302/php-crud/smart_grnCRD.php.bak`
- `tmp_bak/20261216T083054Z-92314/php-func/smart_grn_parser.php.bak`
- `tmp_bak/20261216T090222Z-96337/css/app-theme.css.bak`

## Co-Authored-By
Claude Code <noreply@anthropic.com>

## Upload Error Messages (Enhanced)

### Backend (`php-crud/smart_grnCRD.php`)
Detailed error messages provided:
- "File belum dipilih" - if no file selected
- "Ukuran file melebihi batas..." - if exceeds PHP limit
- "Format file tidak didukung (hanya JPG/PNG/WEBP/PDF)" - wrong format
- "Folder uploads/smart_grn tidak memiliki izin tulis" - permission denied
- "Ekstraksi AI gagal: [AI error message]" - AI API errors

### Frontend (`js/smart_grn.js`)
Enhanced failure handler displays:
- `action.failureType` if available
- HTTP status code
- First 200 characters of response text
- JSON message if response is valid JSON

### Field Name Matching
- JS: `name: 'document'` (textfield with inputType: 'file')
- PHP: `$_FILES['document']` ✅ Match confirmed

### Upload Directory
- Path: `/uploads/smart_grn/YYYY/MM/`
- Permissions: `www-data` owner with write access ✅


## ExtJS 3.4.1 Iframe Upload Fix

### Root Cause
ExtJS 3.4.1 `BasicForm` with `fileUpload: true` wraps JSON responses in `<pre>` tags, which triggers the `failure` callback instead of `success`.

### Solution

**Backend (`smart_grnCRD.php`):**
```php
header('Content-Type: text/html; charset=utf-8');
echo json_encode(['success' => true, 'path' => $path]);
```

**Frontend (`smart_grn.js`):**
```javascript
var raw = action.response.responseText.replace(/<\/?pre[^>]*>/gi, '').trim();
var res = Ext.util.JSON.decode(raw);
if (res && res.success === true) {
    runAIExtraction(res.path, poId);
}
```

### Flow After Fix
1. User selects file in modal
2. Form submitted via iframe upload
3. Server responds with `{success: true, path: "..."}` wrapped in `<pre>`
4. JS strips `<pre>` tags, parses JSON
5. If `success === true`: proceeds to AI extraction
6. Runs `upload_file` → `run_extraction` → `create` sequence
7. Reloads `mainDs` and closes upload window
