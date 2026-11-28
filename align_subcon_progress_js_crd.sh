#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="/home/myadmin/proyekgmn-dev"
BAK_DIR="$PROJECT_DIR/tmp_bak/align_subcon_js_crd_$(date +%Y%m%d_%H%M%S)"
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

backup_file "js/subcon.progress.js"
backup_file "php-crud/subcon.progressCRD.php"

python3 - "$PROJECT_DIR/js/subcon.progress.js" <<'PYEOF'
import sys

path = sys.argv[1]
with open(path, "r", encoding="utf-8") as f:
    src = f.read()

# 1. Perbaiki perhitungan lebar grid agar mengikuti lebar penuh kontainer/layar
old_get_w = """    function getGridTargetWidth() {
        var bodyW = (Ext && Ext.getBody && Ext.getBody().getViewSize)
            ? Ext.getBody().getViewSize().width
            : 0;
        var winW = window.innerWidth || document.documentElement.clientWidth || 1024;
        var w = Math.max(bodyW || 0, winW || 0);
        return Math.max(w - 16, 600);
    }"""

new_get_w = """    function getGridTargetWidth() {
        var wrapEl = document.getElementById('divMainGrid');
        var parentEl = (wrapEl && wrapEl.parentElement) ? wrapEl.parentElement : null;
        var parentW = parentEl ? parentEl.clientWidth : 0;
        var bodyW = (Ext && Ext.getBody && Ext.getBody().getViewSize)
            ? Ext.getBody().getViewSize().width
            : 0;
        var winW = window.innerWidth || document.documentElement.clientWidth || 1280;
        var baseW = Math.max(parentW || 0, bodyW || 0, winW || 0);
        return Math.max(baseW - 24, 800);
    }"""

if "function getGridTargetWidth()" in src:
    start = src.find("    function getGridTargetWidth()")
    end = src.find("    function fitGridToScreen(", start)
    if start != -1 and end != -1:
        src = src[:start] + new_get_w + "\n\n" + src[end:]

# 2. Bersihkan artefak komentar 'labelWidth: 130, //' jika sempat muncul
src = src.replace("labelWidth: 130, //", "labelWidth: 130,")

# 3. Pastikan GridPanel memakai autoWidth/lebar penuh dan kolom menyesuaikan lebar
if "viewConfig:" in src and "forceFit: true" not in src:
    src = src.replace("viewConfig: {", "viewConfig: {\n            forceFit: true,", 1)

# 4. Rapikan FormPanel & Window editor agar label, textarea, dan tombol tidak bertumpuk
editor_css = """
    var styleEl = document.createElement('style');
    styleEl.type = 'text/css';
    styleEl.innerHTML = [
        '#subconDraftWin .x-window-body { padding: 12px 14px; background: #1e242b; color: #f1f5f9; }',
        '#subconDraftWin .x-form-item { margin-bottom: 10px; }',
        '#subconDraftWin .x-form-item-label { color: #e2e8f0 !important; font-weight: 600; padding-top: 3px; }',
        '#subconDraftWin textarea.x-form-textarea { min-height: 120px; width: 100% !important; box-sizing: border-box; font-family: monospace; }',
        '#subconDraftWin .x-panel-btns-ct .x-btn { margin-left: 8px; }',
        '#subconDraftWin .x-panel-btns-ct .x-btn button { color: #ffffff !important; font-weight: 600; }'
    ].join('\\n');
    if (!document.getElementById('subconDraftWinStyle')) {
        styleEl.id = 'subconDraftWinStyle';
        document.getElementsByTagName('head')[0].appendChild(styleEl);
    }
"""

if "subconDraftWinStyle" not in src and "Ext.onReady(function () {" in src:
    src = src.replace("Ext.onReady(function () {", "Ext.onReady(function () {\n" + editor_css, 1)

src = src.replace("new Ext.Window({", "new Ext.Window({\n        id: 'subconDraftWin',\n        width: 540,\n        autoHeight: true,\n        modal: true,\n        layout: 'fit',\n        buttonAlign: 'right',", 1)

with open(path, "w", encoding="utf-8") as f:
    f.write(src)
PYEOF

echo "[OK] js/subcon.progress.js"

python3 - "$PROJECT_DIR/php-crud/subcon.progressCRD.php" <<'PYEOF'
import sys

path = sys.argv[1]
with open(path, "r", encoding="utf-8") as f:
    src = f.read()

# Samakan header JSON & normalisasi parameter input agar konsisten dengan project.progressCRD.php
if "header('Content-Type: application/json" not in src:
    target = "require_once '../php-class/crudClass.php';"
    helper = """require_once '../php-class/crudClass.php';
header('Content-Type: application/json; charset=utf-8');

function sc_json_out($payload) {
    echo json_encode($payload);
    exit;
}"""
    if target in src:
        src = src.replace(target, helper, 1)

with open(path, "w", encoding="utf-8") as f:
    f.write(src)
PYEOF

echo "[OK] php-crud/subcon.progressCRD.php"

if command -v php >/dev/null 2>&1; then
    php -l "$PROJECT_DIR/php-crud/subcon.progressCRD.php"
fi
if command -v node >/dev/null 2>&1; then
    node --check "$PROJECT_DIR/js/subcon.progress.js"
fi

echo "[DONE] Selesai. Backup di: $BAK_DIR"
