#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="/home/myadmin/proyekgmn-dev"
LATEST_BAK_DIR=$(ls -td "$PROJECT_DIR"/tmp_bak/fix_dom_guards_* 2>/dev/null | head -n 1 || true)

if [ -z "$LATEST_BAK_DIR" ] || [ ! -f "$LATEST_BAK_DIR/subcon.progress.js" ]; then
    echo "[ERR] Backup fix_dom_guards_* tidak ditemukan."
    exit 1
fi

cp "$LATEST_BAK_DIR/subcon.progress.js" "$PROJECT_DIR/js/subcon.progress.js"
echo "[RESTORE] js/subcon.progress.js dari $LATEST_BAK_DIR"

python3 - "$PROJECT_DIR/js/subcon.progress.js" <<'PYEOF'
import sys

path = sys.argv[1]
with open(path, "r", encoding="utf-8") as f:
    src = f.read()

# Ganti pola assignment .onclick pada getElementById(...) secara aman baris demi baris
lines = src.splitlines(keepends=True)
out = []
i = 0
while i < len(lines):
    line = lines[i]
    stripped = line.lstrip()
    indent = line[:len(line) - len(stripped)]

    if "document.getElementById(" in stripped and ").onclick =" in stripped:
        eq_pos = line.find("=")
        el_part = line[:eq_pos].strip()
        # Ambil argumen di dalam document.getElementById(...)
        start_id = el_part.find("document.getElementById(") + len("document.getElementById(")
        end_id = el_part.rfind(")")
        id_arg = el_part[start_id:end_id].strip()

        rhs_first = line[eq_pos + 1:].lstrip()
        block = [indent + "var __btn_" + str(i) + " = document.getElementById(" + id_arg + ");\n",
                 indent + "if (__btn_" + str(i) + ") {\n",
                 indent + "    __btn_" + str(i) + ".onclick = " + rhs_first]
        i += 1
        while i < len(lines):
            cur = lines[i]
            block.append(indent + "    " + cur.lstrip())
            i += 1
            if cur.rstrip().endswith("});") or cur.rstrip().endswith(";"):
                break
        block.append(indent + "}\n")
        out.extend(block)
        continue

    out.append(line)
    i += 1

new_src = "".join(out)
new_src = new_src.replace(
    "document.getElementById('editorWdw').style.display = 'block';",
    "if (document.getElementById('editorWdw')) { document.getElementById('editorWdw').style.display = 'block'; }"
)
new_src = new_src.replace(
    'document.getElementById("editorFormHeaderText").innerHTML = "&nbsp;&nbsp;Buat Draft Inspeksi";',
    'if (document.getElementById("editorFormHeaderText")) { document.getElementById("editorFormHeaderText").innerHTML = "&nbsp;&nbsp;Buat Draft Inspeksi"; }'
)

with open(path, "w", encoding="utf-8") as f:
    f.write(new_src)
PYEOF

if command -v node >/dev/null 2>&1; then
    node --check "$PROJECT_DIR/js/subcon.progress.js"
    echo "[OK] node --check lulus"
fi
