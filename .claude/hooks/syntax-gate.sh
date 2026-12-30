#!/usr/bin/env bash
f=$(python3 -c 'import sys,json;print(json.load(sys.stdin).get("tool_input",{}).get("file_path",""))')
[ -z "$f" ] && exit 0
case "$f" in
  *.php)
    out=$(php -l "$f" 2>&1) || { echo "php -l GAGAL: $out" >&2; exit 2; } ;;
  *.js)
    case "$f" in */vendor/*|*.min.js) exit 0 ;; esac
    out=$(node --check "$f" 2>&1) || { echo "node --check GAGAL: $out" >&2; exit 2; }
    if grep -nE '^\s*</?style' "$f" >/dev/null; then
      echo "Tag <style> di dalam .js dilarang. Pindahkan ke css/app-theme.css" >&2; exit 2
    fi
    if grep -nE 'Ext\.ux\.|Ext\.form\.FileUploadField|Ext\.tab\.Panel' "$f" >/dev/null; then
      echo "Pola terlarang ExtJS 3.4.1 (Ext.ux / FileUploadField / Ext.tab.Panel)" >&2; exit 2
    fi
    if grep -nE '\bflex\s*:\s*[^0-9]' "$f" >/dev/null; then
      echo "Pola terlarang flex (bukan angka) dalam JS: mungkin ExtJS 3.4.1 flex yang tidak valid" >&2; exit 2
    fi ;;
esac
exit 0
