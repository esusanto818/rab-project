#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="/home/myadmin/proyekgmn-dev"
CRD_FILE="$PROJECT_DIR/php-crud/subcon.progressCRD.php"
BAK_DIR="$PROJECT_DIR/tmp_bak/fix_subcon_schema_$(date +%Y%m%d_%H%M%S)"
mkdir -p "$BAK_DIR"

if [ ! -f "$CRD_FILE" ]; then
    echo "[ERR] File tidak ditemukan: $CRD_FILE"
    exit 1
fi

cp "$CRD_FILE" "$BAK_DIR/subcon.progressCRD.php"
echo "[BAK] $CRD_FILE -> $BAK_DIR/subcon.progressCRD.php"

python3 - "$CRD_FILE" <<'PYEOF'
import sys

path = sys.argv[1]
with open(path, "r", encoding="utf-8") as f:
    src = f.read()

src = src.replace("sp.progress_no", "sp.ref_no AS progress_no")
src = src.replace("sp.ref_no AS progress_no AS progress_no", "sp.ref_no AS progress_no")

with open(path, "w", encoding="utf-8") as f:
    f.write(src)
PYEOF

echo "[OK] Diperbarui: sp.progress_no -> sp.ref_no AS progress_no"

if command -v php >/dev/null 2>&1; then
    php -l "$CRD_FILE"
fi

echo "[DONE] Selesai. Backup di: $BAK_DIR"
