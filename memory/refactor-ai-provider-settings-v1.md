---
name: refactor-ai-provider-settings-v1
description: Refactoring ai_provider_settings.js (id=173) to match m.fiscalconfig.js pattern
metadata:
  type: project
---

# Refactoring Status - Module 173: AI Provider Settings

## Progress
- [ ] Backup existing files
- [ ] Refactor js/ai_provider_settings.js to m.fiscalconfig.js pattern
- [ ] Add detail panel container (fiscalDtlContainer pattern)
- [ ] Add test connection button functionality
- [ ] Update views/ai_provider_settings.php with proper templates
- [ ] Verify backend CRD supports 'read' task
- [ ] Run PHP syntax check
- [ ] Create documentation

## Key Differences from Reference Pattern
1. AI Provider needs **Test Koneksi AI** button in toolbar
2. Form fields include: provider_code, provider_name, base_url, api_key, model configs
3. No delete functionality (delete disabled in current implementation)
4. Uses myNumberField for numeric fields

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