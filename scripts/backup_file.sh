#!/usr/bin/env bash
set -euo pipefail

if [[ $# -ne 1 ]]; then
  echo "Usage: $0 <project-relative-file>" >&2
  exit 2
fi

ROOT="$(git rev-parse --show-toplevel 2>/dev/null || pwd -P)"
ROOT="$(cd "$ROOT" && pwd -P)"
INPUT="$1"
[[ "$INPUT" != /* ]] || { echo "ERROR: use a project-relative path" >&2; exit 2; }
TARGET="$ROOT/$INPUT"
[[ -f "$TARGET" ]] || { echo "ERROR: target file not found: $INPUT" >&2; exit 2; }
REAL_TARGET="$(realpath "$TARGET")"
case "$REAL_TARGET" in
  "$ROOT"/*) ;;
  *) echo "ERROR: target resolves outside project root: $REAL_TARGET" >&2; exit 3 ;;
esac
case "$REAL_TARGET" in
  /home/myadmin/proyekgmn/*|/home/myadmin/proyekgmn)
    echo "ERROR: LIVE path is read-only; backup-for-patch refused" >&2; exit 4 ;;
esac
REL="${REAL_TARGET#"$ROOT"/}"
STAMP="$(date -u +%Y%m%dT%H%M%SZ)-$$"
DEST="$ROOT/tmp_bak/$STAMP/$REL.bak"
mkdir -p "$(dirname "$DEST")"
cp -p -- "$REAL_TARGET" "$DEST"
cmp -s -- "$REAL_TARGET" "$DEST" || { echo "ERROR: backup verification failed" >&2; exit 5; }
sha256sum "$DEST"
printf 'BACKUP_PATH=%s\n' "$DEST"
