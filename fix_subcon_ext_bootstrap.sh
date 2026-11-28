#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="/home/myadmin/proyekgmn-dev"
BAK_DIR="$PROJECT_DIR/tmp_bak/fix_ext_bootstrap_$(date +%Y%m%d_%H%M%S)"
mkdir -p "$BAK_DIR"

cp "$PROJECT_DIR/js/subcon.progress.js" "$BAK_DIR/subcon.progress.js"
echo "[BAK] js/subcon.progress.js"

python3 - "$PROJECT_DIR/js/subcon.progress.js" <<'PYEOF'
import sys

path = sys.argv[1]
with open(path, "r", encoding="utf-8") as f:
    src = f.read()

marker = "Ext.onReady(function () {"
idx = src.find(marker)
if idx == -1:
    print("[ERR] Ext.onReady tidak ditemukan di js/subcon.progress.js")
    sys.exit(1)

header_comment = src[:idx].strip()
onready_body = src[idx:]

bootstrap_code = """(function () {
    function getBase() {
        var b = (typeof window.APP_BASE_URL !== 'undefined' && window.APP_BASE_URL)
            ? String(window.APP_BASE_URL)
            : '../';
        return (b.charAt(b.length - 1) === '/') ? b : (b + '/');
    }

    function loadScript(url, cb) {
        var scripts = document.getElementsByTagName('script');
        for (var i = 0; i < scripts.length; i++) {
            var s = scripts[i].getAttribute('src') || '';
            if (s.indexOf(url) !== -1) {
                if (cb) cb();
                return;
            }
        }
        var el = document.createElement('script');
        el.type = 'text/javascript';
        el.src = url;
        el.onload = function () { if (cb) cb(); };
        el.onerror = function () { if (cb) cb(); };
        (document.head || document.body || document.documentElement).appendChild(el);
    }

    function initSubconProgress() {
""" + "\n".join(("        " + ln if ln.strip() else "") for ln in onready_body.splitlines()) + """
    }

    if (window.Ext && typeof window.Ext.onReady === 'function') {
        initSubconProgress();
        return;
    }

    if (window.__subconExtBootstrapping) {
        var waitTimer = setInterval(function () {
            if (window.Ext && typeof window.Ext.onReady === 'function') {
                clearInterval(waitTimer);
                initSubconProgress();
            }
        }, 50);
        return;
    }

    window.__subconExtBootstrapping = true;
    var base = getBase();
    loadScript(base + 'ext-3.4.1/adapter/ext/ext-base.js', function () {
        loadScript(base + 'ext-3.4.1/ext-all.js', function () {
            var poll = 0;
            var iv = setInterval(function () {
                poll++;
                if (window.Ext && typeof window.Ext.onReady === 'function') {
                    clearInterval(iv);
                    initSubconProgress();
                } else if (poll > 120) {
                    clearInterval(iv);
                }
            }, 50);
        });
    });
})();
"""

final_src = (header_comment + "\n" if header_comment else "") + bootstrap_code
with open(path, "w", encoding="utf-8") as f:
    f.write(final_src)
PYEOF

if command -v node >/dev/null 2>&1; then
    node --check "$PROJECT_DIR/js/subcon.progress.js"
    echo "[OK] node --check lulus"
fi

echo "[DONE] Backup di: $BAK_DIR"
