#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="/home/myadmin/proyekgmn-dev"
BAK_DIR="$PROJECT_DIR/tmp_bak/fix_whdarkwin_exact_$(date +%Y%m%d_%H%M%S)"
mkdir -p "$BAK_DIR"

cp "$PROJECT_DIR/js/subcon.progress.js" "$BAK_DIR/subcon.progress.js"
echo "[BAK] js/subcon.progress.js"

python3 - "$PROJECT_DIR/js/subcon.progress.js" <<'PYEOF'
import re, sys

path = sys.argv[1]
with open(path, "r", encoding="utf-8") as f:
    src = f.read()

new_css_block = """    var scWinCssId = 'subcon-whdarkwin-fix-style';
    var oldSt = document.getElementById(scWinCssId);
    if (oldSt && oldSt.parentNode) {
        oldSt.parentNode.removeChild(oldSt);
    }
    var stEl = document.createElement('style');
    stEl.id = scWinCssId;
    stEl.type = 'text/css';
    stEl.innerHTML = [
        '.whDarkWin, .whDarkWin .x-window-bwrap, .whDarkWin .x-window-ml, .whDarkWin .x-window-mr, .whDarkWin .x-window-mc, .whDarkWin .x-panel-bwrap, .whDarkWin .x-panel-body { background-color: #18202a !important; background-image: none !important; color: #f1f5f9 !important; }',
        '.whDarkWin .x-window-tl, .whDarkWin .x-window-tr, .whDarkWin .x-window-tc, .whDarkWin .x-window-bl, .whDarkWin .x-window-br, .whDarkWin .x-window-bc { background-image: none !important; background-color: #11171f !important; }',
        '.whDarkWin .x-form-item { background: transparent !important; background-color: transparent !important; margin-bottom: 10px !important; }',
        '.whDarkWin .x-form-item-label { background: transparent !important; background-color: transparent !important; color: #f8fafc !important; font-weight: 600 !important; opacity: 1 !important; }',
        '.whDarkWin input.x-form-text, .whDarkWin textarea.x-form-field { background: #ffffff !important; background-color: #ffffff !important; background-image: none !important; color: #0f172a !important; border: 1px solid #94a3b8 !important; border-radius: 3px !important; opacity: 1 !important; }',
        '.whDarkWin .x-form-empty-field { color: #475569 !important; opacity: 1 !important; }',
        '.whDarkWin .x-form-text::placeholder, .whDarkWin textarea::placeholder { color: #475569 !important; opacity: 1 !important; }',
        '.whDarkWin .x-window-footer, .whDarkWin .x-panel-btns { background-color: #121821 !important; background-image: none !important; border-top: 1px solid #293548 !important; padding-top: 6px !important; }',
        '.whDarkWin table.x-btn { background: transparent !important; background-image: none !important; border: none !important; margin-left: 6px !important; }',
        '.whDarkWin .x-btn-tl, .whDarkWin .x-btn-tr, .whDarkWin .x-btn-tc, .whDarkWin .x-btn-ml, .whDarkWin .x-btn-mr, .whDarkWin .x-btn-mc, .whDarkWin .x-btn-bl, .whDarkWin .x-btn-br, .whDarkWin .x-btn-bc { background: none !important; background-image: none !important; border: none !important; padding: 0 !important; }',
        '.whDarkWin .x-btn-mc { background-color: #2563eb !important; border: 1px solid #3b82f6 !important; border-radius: 4px !important; padding: 4px 12px !important; }',
        '.whDarkWin button.x-btn-text { background: none !important; background-color: transparent !important; color: #ffffff !important; font-weight: 600 !important; font-size: 12px !important; line-height: 16px !important; height: auto !important; padding: 0 !important; margin: 0 !important; border: none !important; }'
    ].join('\\n');
    (document.head || document.body || document.documentElement).appendChild(stEl);
"""

# Ganti blok CSS lama jika ada, atau sisipkan setelah Ext.QuickTips.init();
css_pattern = re.compile(
    r"    var scWinCssId = 'subcon-whdarkwin-fix-style';.*?\(document\.head \|\| document\.body \|\| document\.documentElement\)\.appendChild\(stEl\);\n    \}\n",
    re.DOTALL
)
if css_pattern.search(src):
    src = css_pattern.sub(new_css_block + "\n", src, count=1)
elif "Ext.QuickTips.init();" in src:
    src = src.replace("Ext.QuickTips.init();", "Ext.QuickTips.init();\n" + new_css_block, 1)

# Rapikan formPanel di openDraftWindow agar latar dan label menyatu
src = src.replace(
    "labelStyle: 'color:#f1f5f9;font-weight:600;',\n            bodyStyle: 'padding:14px;background:#1b222c;color:#f8fafc;',",
    "labelStyle: 'color:#f8fafc;font-weight:600;background:transparent;',\n            bodyStyle: 'padding:14px;background:#18202a;color:#f1f5f9;',"
)

with open(path, "w", encoding="utf-8") as f:
    f.write(src)
PYEOF

if command -v node >/dev/null 2>&1; then
    node --check "$PROJECT_DIR/js/subcon.progress.js"
    echo "[OK] node --check lulus"
fi

echo "[DONE] Backup di: $BAK_DIR"
