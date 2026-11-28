#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="/home/myadmin/proyekgmn-dev"
BAK_DIR="$PROJECT_DIR/tmp_bak/fix_ext_clean_$(date +%Y%m%d_%H%M%S)"
mkdir -p "$BAK_DIR"

cp "$PROJECT_DIR/js/subcon.progress.js" "$BAK_DIR/subcon.progress.js"
echo "[BAK] js/subcon.progress.js"

python3 - "$PROJECT_DIR/js/subcon.progress.js" <<'PYEOF'
import sys

path = sys.argv[1]
with open(path, "r", encoding="utf-8") as f:
    src = f.read()

# Jika sudah dibungkus ensureExtAndRun, ambil isi di dalam Ext.onReady agar tidak double-wrap
if "ensureExtAndRun(" in src and "function startSubconProgress()" in src:
    s_marker = "function startSubconProgress() {\n        Ext.onReady(function () {"
    e_marker = "        });\n    }\n    function ensureExtAndRun("
    s_idx = src.find(s_marker)
    e_idx = src.find(e_marker)
    if s_idx != -1 and e_idx != -1:
        body = src[s_idx + len(s_marker):e_idx]
        lines = body.splitlines(keepends=True)
        src = "".join(ln[8:] if ln.startswith("        ") else ln for ln in lines).strip()
        # Hapus penutup '});' terakhir jika ada
        if src.endswith("});"):
            src = src[:-3].rstrip()

# Jika belum ada Ext.onReady di awal, bungkus rapi
if not src.lstrip().startswith("Ext.onReady("):
    lines = src.splitlines(keepends=True)
    indented = "".join(("    " + ln if ln.strip() else ln) for ln in lines)
    src = "Ext.onReady(function () {\n" + indented.rstrip() + "\n});\n"

# Bungkus seluruh file dengan loader aman untuk router.php
wrapped = """(function () {
    function runModule() {
""" + "\n".join(("        " + ln if ln.strip() else "") for ln in src.splitlines()) + """
    }

    function getBaseUrl() {
        var b = (typeof window.APP_BASE_URL !== 'undefined' && window.APP_BASE_URL)
            ? String(window.APP_BASE_URL)
            : '../';
        if (b.charAt(b.length - 1) !== '/') {
            b += '/';
        }
        return b;
    }

    function loadScriptSeq(urls, idx, done) {
        if (idx >= urls.length) {
            if (done) done();
            return;
        }
        var existing = document.querySelectorAll('script[src]');
        for (var i = 0; i < existing.length; i++) {
            if ((existing[i].getAttribute('src') || '').indexOf(urls[idx]) !== -1) {
                loadScriptSeq(urls, idx + 1, done);
                return;
            }
        }
        var s = document.createElement('script');
        s.type = 'text/javascript';
        s.src = urls[idx];
        s.onload = function () { loadScriptSeq(urls, idx + 1, done); };
        s.onerror = function () { loadScriptSeq(urls, idx + 1, done); };
        (document.head || document.body || document.documentElement).appendChild(s);
    }

    function ensureReady() {
        if (window.Ext && typeof window.Ext.onReady === 'function') {
            runModule();
            return;
        }
        var base = getBaseUrl();
        var queue = [];
        if (!window.Ext) {
            queue.push(base + 'ext-3.4.1/adapter/ext/ext-base.js');
            queue.push(base + 'ext-3.4.1/ext-all.js');
        } else if (!window.Ext.grid) {
            queue.push(base + 'ext-3.4.1/ext-all.js');
        }

        loadScriptSeq(queue, 0, function () {
            var tries = 0;
            var iv = setInterval(function () {
                tries++;
                if (window.Ext && typeof window.Ext.onReady === 'function') {
                    clearInterval(iv);
                    runModule();
                } else if (tries > 120) {
                    clearInterval(iv);
                }
            }, 50);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', ensureReady);
    } else {
        ensureReady();
    }
})();
"""

with open(path, "w", encoding="utf-8") as f:
    f.write(wrapped)
PYEOF

if command -v node >/dev/null 2>&1; then
    node --check "$PROJECT_DIR/js/subcon.progress.js"
    echo "[OK] node --check lulus"
fi

echo "[DONE] Backup di: $BAK_DIR"
