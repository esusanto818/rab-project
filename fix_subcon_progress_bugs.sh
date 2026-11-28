#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="/home/myadmin/proyekgmn-dev"
BAK_DIR="$PROJECT_DIR/tmp_bak/fix_subcon_bugs_$(date +%Y%m%d_%H%M%S)"
mkdir -p "$BAK_DIR"

backup_file() {
    local rel="$1"
    local src="$PROJECT_DIR/$rel"
    if [ -f "$src" ]; then
        mkdir -p "$BAK_DIR/$(dirname "$rel")"
        cp "$src" "$BAK_DIR/$rel"
        echo "[BAK] $rel"
    fi
}

# 1. Perbaiki sp.spk_id -> sc.spk_id pada php-crud/subcon.progressCRD.php
if [ -f "$PROJECT_DIR/php-crud/subcon.progressCRD.php" ]; then
    backup_file "php-crud/subcon.progressCRD.php"
    python3 - "$PROJECT_DIR/php-crud/subcon.progressCRD.php" <<'PYEOF'
import sys

path = sys.argv[1]
with open(path, "r", encoding="utf-8") as f:
    src = f.read()

src = src.replace("sp.spk_id", "sc.spk_id")
src = src.replace("$where[] = \"sp.spk_id", "$where[] = \"sc.spk_id")

with open(path, "w", encoding="utf-8") as f:
    f.write(src)
PYEOF
    echo "[OK] php-crud/subcon.progressCRD.php (sp.spk_id -> sc.spk_id)"
fi

# 2. Hindari memanggil editDataDisable() / mainBtnDisable() / mainBtnEnable() bila tombol toolbar tidak ada
if [ -f "$PROJECT_DIR/js/subcon.progress.js" ]; then
    backup_file "js/subcon.progress.js"
    python3 - "$PROJECT_DIR/js/subcon.progress.js" <<'PYEOF'
import sys

path = sys.argv[1]
with open(path, "r", encoding="utf-8") as f:
    src = f.read()

old_block = """    // Hubungkan tombol toolbar bila tersedia di halaman
    var addBtn = document.getElementById('addData');
    if (addBtn) {
        addBtn.onclick = function () { openCreateDraftWindow(); };
    }
    if (typeof editDataDisable === 'function') editDataDisable();
    if (typeof mainBtnDisable === 'function') mainBtnDisable('#deleteData');
    if (typeof mainBtnEnable === 'function') mainBtnEnable('#addData');"""

new_block = """    // Hubungkan tombol toolbar hanya bila elemen toolbar tersedia di DOM
    var addBtn = document.getElementById('addData');
    var editBtn = document.getElementById('editData');
    var delBtn = document.getElementById('deleteData');
    if (addBtn) {
        addBtn.onclick = function () { openCreateDraftWindow(); };
        if (typeof mainBtnEnable === 'function') mainBtnEnable('#addData');
    }
    if (editBtn && typeof editDataDisable === 'function') {
        editDataDisable();
    }
    if (delBtn && typeof mainBtnDisable === 'function') {
        mainBtnDisable('#deleteData');
    }"""

if old_block in src:
    src = src.replace(old_block, new_block)

with open(path, "w", encoding="utf-8") as f:
    f.write(src)
PYEOF
    echo "[OK] js/subcon.progress.js (guard tombol toolbar sebelum memanggil helper mainFunction.js)"
fi

if command -v php >/dev/null 2>&1 && [ -f "$PROJECT_DIR/php-crud/subcon.progressCRD.php" ]; then
    php -l "$PROJECT_DIR/php-crud/subcon.progressCRD.php"
fi
if command -v node >/dev/null 2>&1 && [ -f "$PROJECT_DIR/js/subcon.progress.js" ]; then
    node --check "$PROJECT_DIR/js/subcon.progress.js"
fi

echo "[DONE] Perbaikan selesai. Backup di: $BAK_DIR"