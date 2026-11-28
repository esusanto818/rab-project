#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="/home/myadmin/proyekgmn-dev"
BAK_DIR="$PROJECT_DIR/tmp_bak/fix_brace_$(date +%Y%m%d_%H%M%S)"
mkdir -p "$BAK_DIR"

cp "$PROJECT_DIR/js/subcon.progress.js" "$BAK_DIR/subcon.progress.js"
echo "[BAK] js/subcon.progress.js"

python3 - "$PROJECT_DIR/js/subcon.progress.js" <<'PYEOF'
import sys

path = sys.argv[1]
with open(path, "r", encoding="utf-8") as f:
    src = f.read()

# Hitung selisih '{' dan '}' sambil mengabaikan string dan komentar sederhana
in_str = None
escape = False
in_line_comment = False
in_block_comment = False
depth = 0
last_balanced_pos = -1

i = 0
n = len(src)
while i < n:
    ch = src[i]
    nxt = src[i + 1] if i + 1 < n else ""

    if in_line_comment:
        if ch == "\n":
            in_line_comment = False
        i += 1
        continue

    if in_block_comment:
        if ch == "*" and nxt == "/":
            in_block_comment = False
            i += 2
            continue
        i += 1
        continue

    if in_str:
        if escape:
            escape = False
        elif ch == "\\":
            escape = True
        elif ch == in_str:
            in_str = None
        i += 1
        continue

    if ch == "/" and nxt == "/":
        in_line_comment = True
        i += 2
        continue
    if ch == "/" and nxt == "*":
        in_block_comment = True
        i += 2
        continue
    if ch in ("'", '"', "`"):
        in_str = ch
        i += 1
        continue

    if ch == "{":
        depth += 1
    elif ch == "}":
        depth -= 1
        if depth == 0:
            last_balanced_pos = i

    i += 1

# Jika ada '}' ekstra di akhir setelah blok utama tertutup (depth < 0), potong kelebihan '}' di akhir
if depth < 0 and last_balanced_pos != -1:
    lines = src.splitlines(keepends=True)
    # Hapus baris '}' ekstra dari akhir hingga depth kembali 0
    while lines:
        tail = lines[-1].strip()
        if tail == "}":
            lines.pop()
            # Cek ulang kedalaman
            test_src = "".join(lines)
            d = 0
            s_q = None
            esc = False
            l_c = False
            b_c = False
            k = 0
            while k < len(test_src):
                c = test_src[k]
                nx = test_src[k + 1] if k + 1 < len(test_src) else ""
                if l_c:
                    if c == "\n": l_c = False
                    k += 1; continue
                if b_c:
                    if c == "*" and nx == "/": b_c = False; k += 2; continue
                    k += 1; continue
                if s_q:
                    if esc: esc = False
                    elif c == "\\": esc = True
                    elif c == s_q: s_q = None
                    k += 1; continue
                if c == "/" and nx == "/": l_c = True; k += 2; continue
                if c == "/" and nx == "*": b_c = True; k += 2; continue
                if c in ("'", '"', "`"): s_q = c; k += 1; continue
                if c == "{": d += 1
                elif c == "}": d -= 1
                k += 1
            if d == 0:
                src = test_src
                break
        else:
            break

with open(path, "w", encoding="utf-8") as f:
    f.write(src)
PYEOF

if command -v node >/dev/null 2>&1; then
    node --check "$PROJECT_DIR/js/subcon.progress.js"
    echo "[OK] node --check lulus tanpa syntax error"
fi

echo "[DONE] Backup di: $BAK_DIR"
