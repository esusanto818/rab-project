#!/usr/bin/env bash
set -euo pipefail

if [[ $# -ne 2 ]]; then
  echo "Usage: $0 <exact-backup-path> <target-file>" >&2
  exit 2
fi
BACKUP="$1"
TARGET="$2"
[[ -f "$BACKUP" ]] || { echo "FAIL: backup not found: $BACKUP" >&2; exit 3; }
[[ -f "$TARGET" ]] || { echo "FAIL: target not found: $TARGET" >&2; exit 3; }
if cmp -s -- "$BACKUP" "$TARGET"; then
  echo "FAIL: no content change detected; refusing to report a verified patch" >&2
  exit 4
fi
TMP="$(mktemp)"
trap 'rm -f "$TMP"' EXIT
set +e
git diff --no-index --check -- "$BACKUP" "$TARGET" >"$TMP" 2>&1
RC=$?
set -e
if [[ -s "$TMP" ]]; then
  cat "$TMP" >&2
  echo "FAIL: whitespace/conflict-marker check reported issues" >&2
  exit 5
fi
# git diff --no-index returns 1 for a valid difference; empty output means no --check errors.
if [[ $RC -gt 1 ]]; then
  echo "FAIL: git diff check could not complete (exit $RC)" >&2
  exit 6
fi
echo "PASS: target differs from backup and git diff --check found no whitespace errors."
echo "BACKUP_SHA256=$(sha256sum "$BACKUP" | awk '{print $1}')"
echo "TARGET_SHA256=$(sha256sum "$TARGET" | awk '{print $1}')"
echo "NOTE: this verifies diff hygiene only; it does not prove functional correctness or approval."
