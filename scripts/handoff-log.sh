#!/usr/bin/env bash
# Pemakaian: bash scripts/handoff-log.sh "model/sesi" "tugas" "hasil" "file" "verifikasi"
cd "$(git rev-parse --show-toplevel 2>/dev/null || pwd)"
f=docs/handoff/LOG.md
[ -f "$f" ] || { echo "LOG.md tidak ada"; exit 1; }
[ -n "$(tail -c1 "$f")" ] && echo >> "$f"
printf '%s | %s | %s | %s | %s | %s\n' "$(TZ=Asia/Jakarta date '+%Y-%m-%d %H:%M')" "$1" "$2" "$3" "$4" "$5" >> "$f"
tail -n 1 "$f"
