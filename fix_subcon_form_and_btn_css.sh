#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="/home/myadmin/proyekgmn-dev"
BAK_DIR="$PROJECT_DIR/tmp_bak/fix_form_btn_css_$(date +%Y%m%d_%H%M%S)"
mkdir -p "$BAK_DIR"

cp "$PROJECT_DIR/js/subcon.progress.js" "$BAK_DIR/subcon.progress.js"
echo "[BAK] js/subcon.progress.js"

python3 - "$PROJECT_DIR/js/subcon.progress.js" <<'PYEOF'
import sys

path = sys.argv[1]
with open(path, "r", encoding="utf-8") as f:
    src = f.read()

css_inject = """    var scWinCssId = 'subcon-whdarkwin-fix-style';
    if (!document.getElementById(scWinCssId)) {
        var stEl = document.createElement('style');
        stEl.id = scWinCssId;
        stEl.type = 'text/css';
        stEl.innerHTML = [
            '.whDarkWin .x-panel-body, .whDarkWin .x-form-item { background-color: #1b222c !important; color: #f8fafc !important; }',
            '.whDarkWin .x-form-item-label { color: #f1f5f9 !important; font-weight: 600 !important; opacity: 1 !important; }',
            '.whDarkWin .x-form-text, .whDarkWin textarea.x-form-field { background-color: #ffffff !important; color: #0f172a !important; border: 1px solid #64748b !important; opacity: 1 !important; }',
            '.whDarkWin .x-form-empty-field { color: #64748b !important; opacity: 1 !important; }',
            '.whDarkWin .x-form-text::placeholder, .whDarkWin textarea::placeholder { color: #64748b !important; opacity: 1 !important; }',
            '.whDarkWin .x-window-f, .whDarkWin .x-panel-f { background-color: #151b23 !important; }',
            '.whDarkWin .x-btn { background: none !important; background-color: transparent !important; border: none !important; height: auto !important; }',
            '.whDarkWin .x-btn button, .whDarkWin .x-btn-text { color: #ffffff !important; font-weight: 600 !important; line-height: 18px !important; padding: 3px 10px !important; background-color: #2563eb !important; border: 1px solid #3b82f6 !important; border-radius: 4px !important; opacity: 1 !important; }'
        ].join('\\n');
        (document.head || document.body || document.documentElement).appendChild(stEl);
    }
"""

if "scWinCssId" not in src and "Ext.QuickTips.init();" in src:
    src = src.replace("Ext.QuickTips.init();", "Ext.QuickTips.init();\n" + css_inject, 1)

# Perbaiki juga labelStyle & bodyStyle pada formPanel di openDraftWindow agar kontras
src = src.replace(
    "labelStyle: 'color:#e2e8f0;font-weight:500;',\n            bodyStyle: 'padding:14px;background:#1e242b;color:#f1f5f9;',",
    "labelStyle: 'color:#f1f5f9;font-weight:600;',\n            bodyStyle: 'padding:14px;background:#1b222c;color:#f8fafc;',"
)

with open(path, "w", encoding="utf-8") as f:
    f.write(src)
PYEOF

if command -v node >/dev/null 2>&1; then
    node --check "$PROJECT_DIR/js/subcon.progress.js"
    echo "[OK] node --check lulus"
fi

echo "[DONE] Backup di: $BAK_DIR"
