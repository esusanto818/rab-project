#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="/home/myadmin/proyekgmn-dev"
CRD_FILE="$PROJECT_DIR/php-crud/subcon.progressCRD.php"
BAK_DIR="$PROJECT_DIR/tmp_bak/fix_subcon_cols_$(date +%Y%m%d_%H%M%S)"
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

# Normalisasi dulu bila sebelumnya sudah di-alias agar tidak ganda
src = src.replace("sp.ref_no AS progress_no AS progress_no", "sp.ref_no AS progress_no")
src = src.replace("sp.progress_no", "sp.ref_no AS progress_no")
src = src.replace("sp.ref_no AS progress_no AS progress_no", "sp.ref_no AS progress_no")

src = src.replace("sc.contract_no AS contract_no", "sc.contract_no")
src = src.replace("sc.contract_no", "sc.spk_no AS contract_no")
src = src.replace("sc.spk_no AS contract_no AS contract_no", "sc.spk_no AS contract_no")

src = src.replace("s.subcon_name AS subcon_name", "s.subcon_name")
src = src.replace("s.subcon_name", "s.name AS subcon_name")
src = src.replace("s.name AS subcon_name AS subcon_name", "s.name AS subcon_name")

with open(path, "w", encoding="utf-8") as f:
    f.write(src)
PYEOF

echo "[OK] Kolom diselaraskan: sp.ref_no AS progress_no, sc.spk_no AS contract_no, s.name AS subcon_name"

if command -v php >/dev/null 2>&1; then
    php -l "$CRD_FILE"
fi

echo "[DONE] Selesai. Backup di: $BAK_DIR"
