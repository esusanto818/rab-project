---
name: surgical-patching
description: Enforces minimal, reversible, backup-verified edits to prevent broken modules or context drift.
---
## Rules for Surgical Patching
1. **Scope Lock:** Touch ONLY lines directly required to resolve the approved Finding ID or feature spec. Do not reformat unrelated blocks or rename existing variables/endpoints.
2. **Context Window Guard:** Never read entire large files (>400 lines) blindly. Use `grep -n` to locate target functions, then read +/- 40 lines around the target.
3. **Separation of Concerns:** Never embed `<style>` tags or inline CSS inside `.php` or `.js` files. Route all theme/color/button rules to `css/app-theme.css`.
4. **Atomic Rollback Ready:** Every modified file MUST have a corresponding entry in `scripts/backup_file.sh` output and pass `scripts/verify_patch_diff.sh` before moving to the next file in the batch (max 3–5 files per batch).
