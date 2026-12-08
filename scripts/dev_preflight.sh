#!/usr/bin/env bash
set -euo pipefail
EXPECTED_DEV="${RAB_DEV_ROOT:-/home/myadmin/proyekgmn-dev}"
ROOT="$(git rev-parse --show-toplevel 2>/dev/null || pwd -P)"
ROOT="$(cd "$ROOT" && pwd -P)"
HERE="$(pwd -P)"
printf 'PWD_PHYSICAL=%s\nGIT_ROOT=%s\nEXPECTED_DEV=%s\n' "$HERE" "$ROOT" "$EXPECTED_DEV"
if [[ -d "$EXPECTED_DEV" ]]; then
  printf 'EXPECTED_DEV_REALPATH=%s\n' "$(realpath "$EXPECTED_DEV")"
else
  echo 'EXPECTED_DEV_REALPATH=NOT_FOUND'
fi
if git rev-parse --is-inside-work-tree >/dev/null 2>&1; then
  printf 'GIT_BRANCH=%s\n' "$(git branch --show-current)"
  git status --short
else
  echo 'GIT_STATUS=NOT_A_GIT_WORKTREE'
fi
case "$ROOT" in
  "$(realpath -m "$EXPECTED_DEV")") echo 'CHECKOUT_MATCH=EXPECTED_DEV_PATH' ;;
  *) echo 'CHECKOUT_MATCH=NOT_VERIFIED'; echo 'STOP: do not write until DEV checkout identity is proven.' >&2; exit 10 ;;
esac
case "$ROOT" in
  /home/myadmin/proyekgmn|/home/myadmin/proyekgmn/*)
    echo 'STOP: LIVE path detected; read-only only.' >&2; exit 11 ;;
esac
echo 'NOTE: this script does not verify document-root mapping or effective DB connection. Check php-func/function.all.php and the served DEV URL before DB tests or writes.'
