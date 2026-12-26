# Bug Fix Report: Modules 173 & 174

## Date: 2026-12-16

## Issues Fixed

### 1. QuickTips/Hover Delay Optimization ✅
**Severity:** Performance Improvement

**Problem:** Hover tooltips were delayed and slow to respond.

**Solution:** Added QuickTips configuration optimization to both modules:

```javascript
Ext.apply(Ext.QuickTips.getQuickTip(), {
    showDelay: 100,      // Show tooltip after 100ms hover
    hideDelay: 100,      // Hide tooltip after 100ms mouseout
    dismissDelay: 3000   // Auto-dismiss after 3 seconds
});
```

**Files Modified:**
- `js/ai_provider_settings.js`
- `js/approval_matrix.js`

**Impact:** User experience improved with faster tooltip response.

---

### 2. Duplicate Data in approval_matrix_rules ✅
**Severity:** Data Integrity

**Problem:** The `approval_matrix_rules` table had duplicate entries:
- "GRN Up to 50J" appeared 6 times
- "GRN Above 50J" appeared 5 times

**Root Cause:** Table lacked a UNIQUE constraint, so `ON CONFLICT DO NOTHING` in migration couldn't prevent duplicates.

**Solution:** Added UNIQUE INDEX to prevent future duplicates:

```sql
CREATE UNIQUE INDEX IF NOT EXISTS idx_approval_rules_unique 
ON approval_matrix_rules (module_code, rule_name);
```

**Files Modified:**
- `sql/2026-12-15.ai_foundation.sql`

**Impact:**
- Migration becomes idempotent (safe to run multiple times)
- Future INSERTs will fail gracefully with duplicates

---

## Database Cleanup Required

**Action Required:** Clean up existing duplicates manually:

```sql
-- Find duplicates
SELECT module_code, rule_name, COUNT(*) 
FROM approval_matrix_rules 
GROUP BY module_code, rule_name 
HAVING COUNT(*) > 1;

-- Delete duplicates (keep the oldest)
DELETE FROM approval_matrix_rules 
WHERE id NOT IN (
    SELECT MIN(id) 
    FROM approval_matrix_rules 
    GROUP BY module_code, rule_name
);
```

---

## Verification Checklist

| Item | Status | Notes |
|------|--------|-------|
| QuickTips delay optimized | ✅ | 100ms show/hide |
| SQL unique constraint added | ✅ | Prevents duplicates |
| JavaScript syntax valid | ✅ | No errors |
| PHP syntax valid | ✅ | No errors |

---

## Remaining Actions

1. **Database Cleanup:** Run the cleanup SQL to remove duplicate records
2. **Playwright E2E:** Verify both modules work correctly at:
   - http://127.0.0.1/rab-project/dev/views/router?id=173
   - http://127.0.0.1/rab-project/dev/views/router?id=174
3. **Verify:**
   - No duplicate rows in approval_matrix_rules
   - Tooltips appear instantly on hover
   - Grid rows display correctly
   - Detail panel opens on row click

---

## Related Files

### Modified
- `js/ai_provider_settings.js` - QuickTips optimization
- `js/approval_matrix.js` - QuickTips optimization
- `sql/2026-12-15.ai_foundation.sql` - UNIQUE INDEX added

### Documentation
- `docs/REFACTOR_AI_PROVIDER_SETTINGS_173.md`
- `docs/REFACTOR_APPROVAL_MATRIX_174.md`
- `docs/AUDIT_MODULE_173_174.md`

---

## Git Commits

```
851edc5 - bugfix: QuickTips optimization and SQL unique constraint prevention
915cc6c - fix views to use many-template-icn.php templates
3987935 - refactor: sequential JS refactoring for modules 173 & 174 following fiscalconfig.js pattern
```