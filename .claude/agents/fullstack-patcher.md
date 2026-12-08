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
