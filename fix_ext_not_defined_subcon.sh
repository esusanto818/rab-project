#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="/home/myadmin/proyekgmn-dev"
BAK_DIR="$PROJECT_DIR/tmp_bak/fix_ext_not_defined_$(date +%Y%m%d_%H%M%S)"
mkdir -p "$BAK_DIR"

cp "$PROJECT_DIR/js/subcon.progress.js" "$BAK_DIR/subcon.progress.js"
echo "[BAK] js/subcon.progress.js"

python3 - "$PROJECT_DIR/js/subcon.progress.js" <<'PYEOF'
import sys

path = sys.argv[1]
with open(path, "r", encoding="utf-8") as f:
    src = f.read()

wrapper_start = """(function () {
    function startSubconProgress() {
        Ext.onReady(function () {"""

loader_helper = """
    function ensureExtAndRun(runFn) {
        if (window.Ext && typeof window.Ext.onReady === 'function') {
            runFn();
            return;
        }
        var base = (typeof window.APP_BASE_URL !== 'undefined' && window.APP_BASE_URL)
            ? String(window.APP_BASE_URL)
            : '../';
        if (base.charAt(base.length - 1) !== '/') {
            base += '/';
        }

        function injectScript(url, cb) {
            var s = document.createElement('script');
            s.type = 'text/javascript';
            s.src = url;
            s.async = false;
            s.onload = function () { if (cb) cb(); };
            s.onerror = function () { if (cb) cb(); };
            (document.head || document.body || document.documentElement).appendChild(s);
        }

        var hasBase = false;
        var hasAll = false;
        var scripts = document.getElementsByTagName('script');
        for (var i = 0; i < scripts.length; i++) {
            var u = scripts[i].src || '';
            if (u.indexOf('ext-base.js') !== -1) hasBase = true;
            if (u.indexOf('ext-all.js') !== -1) hasAll = true;
        }

        var queue = [];
        if (!hasBase && !window.Ext) queue.push(base + 'ext-3.4.1/adapter/ext/ext-base.js');
        if (!hasAll && (!window.Ext || !window.Ext.grid)) queue.push(base + 'ext-3.4.1/ext-all.js');

        function step(idx) {
            if (idx < queue.length) {
                injectScript(queue[idx], function () { step(idx + 1); });
                return;
            }
            var tries = 0;
            var timer = setInterval(function () {
                tries++;
                if (window.Ext && typeof window.Ext.onReady === 'function') {
                    clearInterval(timer);
                    runFn();
                } else if (tries > 100) {
                    clearInterval(timer);
                }
            }, 50);
        }
        step(0);
    }

    ensureExtAndRun(startSubconProgress);
})();
"""

if "ensureExtAndRun" not in src and "Ext.onReady(function () {" in src:
    src = src.replace("Ext.onReady(function () {", wrapper_start, 1)
    idx = src.rfind("});")
    if idx != -1:
        src = src[:idx] + "        });\n    }\n" + loader_helper

with open(path, "w", encoding="utf-8") as f:
    f.write(src)
PYEOF

if command -v node >/dev/null 2>&1; then
    node --check "$PROJECT_DIR/js/subcon.progress.js"
fi

echo "[DONE] Selesai. Backup di: $BAK_DIR"
