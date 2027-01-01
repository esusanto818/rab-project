---
name: surgical-patching
description: Mandatory safe patch workflow for existing files: approval, backup, minimal edit, per-file verification, and controlled rollback.
---
# Surgical Patching

Follow root `CLAUDE.md` section 6. Every existing file must be backed up regardless of line count with `scripts/backup_file.sh <relative-path>`. Preserve exact returned backup path. Edit one file at a time and immediately run `scripts/verify_patch_diff.sh <backup> <target>`. Do not patch from partial context. Do not use broad replacements without unique anchors/assertions. Do not overwrite user changes. No blanket reset/checkout. Stop on verification failure or scope expansion. Run relevant tests and review the entire diff, including ignored/untracked files.
