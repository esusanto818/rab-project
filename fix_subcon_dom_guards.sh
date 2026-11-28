#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="/home/myadmin/proyekgmn-dev"
BAK_DIR="$PROJECT_DIR/tmp_bak/fix_dom_guards_$(date +%Y%m%d_%H%M%S)"
mkdir -p "$BAK_DIR"

cp "$PROJECT_DIR/js/subcon.progress.js" "$BAK_DIR/subcon.progress.js"
echo "[BAK] js/subcon.progress.js"

python3 - "$PROJECT_DIR/js/subcon.progress.js" <<'PYEOF'
import re, sys

path = sys.argv[1]
with open(path, "r", encoding="utf-8") as f:
    src = f.read()

# 1. Aman untuk document.getElementById(...).onclick = ...
src = re.sub(
    r'(document\.getElementById\([^\)]+\))\.onclick\s*=\s*(function\s*\([^\)]*\)\s*\{.*?\n\s*\});',
    r'(function(){ var __el = \1; if (__el) { __el.onclick = \2; } })();',
    src,
    flags=re.DOTALL
)
src = re.sub(
    r'(document\.getElementById\([^\)]+\))\.onclick\s*=\s*([^;\n]+);',
    r'(function(){ var __el = \1; if (__el) { __el.onclick = \2; } })();',
    src
)

# 2. Aman untuk document.getElementById(...).style.display = ...
src = re.sub(
    r'document\.getElementById\(([^\)]+)\)\.style\.display\s*=\s*([^;\n]+);',
    r'(function(){ var __e = document.getElementById(\1); if (__e) { __e.style.display = \2; } })();',
    src
)

# 3. Aman untuk document.getElementById(...).innerHTML = ...
src = re.sub(
    r'document\.getElementById\(([^\)]+)\)\.innerHTML\s*=\s*([^;\n]+);',
    r'(function(){ var __e = document.getElementById(\1); if (__e) { __e.innerHTML = \2; } })();',
    src
)

with open(path, "w", encoding="utf-8") as f:
    f.write(src)
PYEOF

if command -v node >/dev/null 2>&1; then
    node --check "$PROJECT_DIR/js/subcon.progress.js"
fi

echo "[DONE] Selesai. Backup di: $BAK_DIR"
