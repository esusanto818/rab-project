#!/usr/bin/env bash
# Kembalikan satu patch: bash 99_rollback.sh <folder backup>
source "$(dirname "$(realpath "$0")")/lib.sh"
src="${1:-}"; [ -d "$src" ] || { ls -1 backups/patch_audit; die "beri path folder backup"; }
src="$(realpath "$src")"; (cd "$src" && find . -type f) | while read -r f; do cp -p "$src/$f" "$ROOT/$f"; echo "dikembalikan: $f"; done
