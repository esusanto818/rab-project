#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="/home/myadmin/proyekgmn-dev"
BAK_DIR="$PROJECT_DIR/tmp_bak/fix_grid_tbar_$(date +%Y%m%d_%H%M%S)"
mkdir -p "$BAK_DIR"

cp "$PROJECT_DIR/js/subcon.progress.js" "$BAK_DIR/subcon.progress.js"
echo "[BAK] js/subcon.progress.js"

python3 - "$PROJECT_DIR/js/subcon.progress.js" <<'PYEOF'
import re, sys

path = sys.argv[1]
with open(path, "r", encoding="utf-8") as f:
    src = f.read()

# Hapus blok tbar: !document.getElementById('addData') ? [ ... ] : undefined,
src = re.sub(
    r"\s*tbar:\s*!document\.getElementById\('addData'\)\s*\?\s*\[.*?\]\s*:\s*undefined,\s*",
    "\n",
    src,
    flags=re.DOTALL
)

with open(path, "w", encoding="utf-8") as f:
    f.write(src)
PYEOF

if command -v node >/dev/null 2>&1; then
    node --check "$PROJECT_DIR/js/subcon.progress.js"
    echo "[OK] node --check lulus"
fi

echo "[DONE] Backup di: $BAK_DIR"
