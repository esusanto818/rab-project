#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="/home/myadmin/proyekgmn-dev"
BAK_DIR="$PROJECT_DIR/tmp_bak/fix_subcon_grid_width_$(date +%Y%m%d_%H%M%S)"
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

python3 - "$PROJECT_DIR/js/subcon.progress.js" <<'PYEOF'
import sys

path = sys.argv[1]
with open(path, "r", encoding="utf-8") as f:
    src = f.read()

helper_code = """
    function getGridTargetWidth() {
        var wrapEl = document.getElementById('divMainGrid');
        var parentW = (wrapEl && wrapEl.parentElement) ? wrapEl.parentElement.clientWidth : 0;
        var viewW = (Ext && Ext.getBody && Ext.getBody().getViewSize)
            ? Ext.getBody().getViewSize().width
            : (window.innerWidth || document.documentElement.clientWidth || 1024);
        var w = parentW > 100 ? parentW : viewW;
        return Math.max(w - 2, 600);
    }

    function fitGridToScreen(grid) {
        if (!grid) return;
        var w = getGridTargetWidth();
        if (typeof grid.setWidth === 'function') {
            grid.setWidth(w);
        }
        if (grid.view && typeof grid.view.refresh === 'function') {
            grid.view.refresh(true);
        }
        if (typeof grid.doLayout === 'function') {
            grid.doLayout();
        }
    }
"""

if "function fitGridToScreen(" not in src:
    anchor = "Ext.onReady(function () {"
    if anchor in src:
        src = src.replace(anchor, anchor + "\n" + helper_code, 1)

# Pastikan konfigurasi grid memakai lebar dinamis dan layout responsif
if "autoExpandColumn" not in src:
    src = src.replace("new Ext.grid.GridPanel({", "new Ext.grid.GridPanel({\n        width: getGridTargetWidth(),\n        autoExpandColumn: 'subcontractor',", 1)

resize_hook = """
    Ext.EventManager.onWindowResize(function () {
        if (typeof mainGrid !== 'undefined' && mainGrid) {
            fitGridToScreen(mainGrid);
        }
    });
    if (typeof mainGrid !== 'undefined' && mainGrid) {
        fitGridToScreen(mainGrid);
        mainGrid.on('afterrender', function (g) {
            fitGridToScreen(g);
            setTimeout(function () { fitGridToScreen(g); }, 150);
        });
    }
"""

if "fitGridToScreen(" in src and "onWindowResize" not in src:
    idx = src.rfind("});")
    if idx != -1:
        src = src[:idx] + resize_hook + "\n" + src[idx:]

with open(path, "w", encoding="utf-8") as f:
    f.write(src)
PYEOF

echo "[OK] js/subcon.progress.js"

if command -v node >/dev/null 2>&1; then
    node --check "$PROJECT_DIR/js/subcon.progress.js"
fi

echo "[DONE] Selesai. Backup di: $BAK_DIR"
