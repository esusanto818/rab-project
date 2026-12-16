---
name: refactor-approval-matrix-v2
description: Refactoring approval_matrix.js (id=174) to match m.fiscalconfig.js pattern
metadata:
  type: project
---

# Refactoring Status - Module 174: Approval Matrix

## Progress
- [ ] Backup existing files
- [ ] Refactor js/approval_matrix.js to m.fiscalconfig.js pattern
- [ ] Add detail panel container (fiscalDtlContainer pattern)
- [ ] Implement grid + detail + editor form pattern
- [ ] Update views/approval_matrix.php with proper templates
- [ ] Update approval_matrixCRD.php to support 'read' and 'list' tasks
- [ ] Run PHP syntax check
- [ ] Create documentation

## Key Differences from Reference Pattern
1. Uses TabPanel for two tabs: "Aturan Approval" and "Queue Approval"
2. Different field structure for approval rules (module_code, condition_type, min/max_value, approver_level, WA/Desktop channels)
3. Currently uses ArrayStore instead of regular Store
4. Need to integrate with proper CRUD endpoints

## Why: 
Following the established pattern from m.fiscalconfig.js ensures consistency across the application and maintainability. The pattern includes global store, detail panel, and editor form in a single file.

## How to Apply:
Follow the fiscalconfig.js structure exactly for:
- Global mainDs store declaration
- Detail panel container under divMainGrid
- stdForm editor with proper field types
- Toolbar with action button handlers
- Form access checks via getFormAccess()
- Clean closure with editor/display states