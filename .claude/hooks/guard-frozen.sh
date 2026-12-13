#!/usr/bin/env bash
# PreToolUse hook: blok edit ke file yang ada di .claude/frozen-views.txt.
# Exit 2 = blok, pesan di stderr dibaca Claude.
ROOT="${CLAUDE_PROJECT_DIR:-$(pwd)}"
LIST="$ROOT/.claude/frozen-views.txt"
[ -f "$LIST" ] || exit 0
HOOK_INPUT="$(cat)" python3 - "$ROOT" "$LIST" <<'PY'
import json, os, re, sys, shlex, fnmatch

root, lst = sys.argv[1], sys.argv[2]
try:
    d = json.loads(os.environ.get("HOOK_INPUT") or "{}")
except Exception:
    sys.exit(0)

tool = d.get("tool_name", "")
ti = d.get("tool_input") or {}
pats = [l.strip() for l in open(lst) if l.strip() and not l.lstrip().startswith("#")]

def rel(p):
    p = p if os.path.isabs(p) else os.path.join(root, p)
    return os.path.relpath(os.path.abspath(p), root)

def frozen(r):
    return any(fnmatch.fnmatch(r, p) for p in pats)

def block(what):
    sys.stderr.write(
        "BLOCKED: %s dikunci di .claude/frozen-views.txt (view sudah jadi). "
        "Jangan ubah. Tulis saran perbaikan di docs/anomaly-report.md saja.\n" % what)
    sys.exit(2)

if tool in ("Edit", "Write", "MultiEdit", "NotebookEdit"):
    fp = ti.get("file_path") or ti.get("notebook_path") or ""
    if fp and frozen(rel(fp)):
        block(rel(fp))

elif tool == "Bash":
    cmd = ti.get("command", "")
    if re.search(r"\bgit\s+(checkout|restore|reset|stash|clean|apply)\b", cmd):
        block("operasi git yang menimpa working tree (jalankan manual, bukan lewat Claude)")
    # target redirect: > file, >> file (abaikan 2>&1 dan >&)
    for m in re.finditer(r"(?<![0-9&])>>?\s*([^\s&|;<>]+)", cmd):
        if frozen(rel(m.group(1))):
            block(rel(m.group(1)))
    writers = re.search(r"\b(sed\s+-[a-zA-Z]*i|perl\s+-[a-zA-Z]*i|tee|mv|cp|rm|truncate|patch|install)\b", cmd)
    if writers:
        try:
            toks = shlex.split(cmd)
        except Exception:
            toks = cmd.split()
        for t in toks:
            if t.startswith("-"):
                continue
            if frozen(rel(t)):
                block(rel(t))
sys.exit(0)
PY
