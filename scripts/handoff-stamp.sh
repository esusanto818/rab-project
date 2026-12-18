#!/usr/bin/env bash
# Cetak cap waktu + branch + commit + status kotor, supaya AI tidak menebak.
cd "$(git rev-parse --show-toplevel 2>/dev/null || pwd)"
TS=$(TZ=Asia/Jakarta date '+%Y-%m-%d %H:%M')
BR=$(git rev-parse --abbrev-ref HEAD 2>/dev/null || echo '-')
HS=$(git rev-parse --short HEAD 2>/dev/null || echo '-')
N=$(git status --short 2>/dev/null | wc -l | tr -d ' ')
echo "Waktu: ${TS} WIB | Branch: ${BR} @ ${HS} | File belum commit: ${N}"
