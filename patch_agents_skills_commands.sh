#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="/home/myadmin/proyekgmn-dev"
CLAUDE_DIR="$PROJECT_DIR/.claude"
BAK_DIR="$PROJECT_DIR/tmp_bak/patch_unified_$(date +%Y%m%d_%H%M%S)"
mkdir -p "$BAK_DIR"

echo "[INFO] Project dir : $PROJECT_DIR"
echo "[INFO] Claude dir  : $CLAUDE_DIR"
echo "[INFO] Backup dir  : $BAK_DIR"

backup_file() {
    local src="$1"
    local label="$2"
    if [ -f "$src" ]; then
        mkdir -p "$BAK_DIR/$(dirname "$label")"
        cp "$src" "$BAK_DIR/$label"
        echo "[BAK] $label"
    fi
}

# 0. Pindahkan folder skills di root (jika sempat dibuat) ke .claude/skills lalu bersihkan root
if [ -d "$PROJECT_DIR/skills" ]; then
    mkdir -p "$CLAUDE_DIR/skills"
    cp -rn "$PROJECT_DIR/skills/"* "$CLAUDE_DIR/skills/" 2>/dev/null || true
    rm -rf "$PROJECT_DIR/skills"
    echo "[CLEAN] Dipindahkan ke $CLAUDE_DIR/skills dan folder root skills/ dihapus"
fi

mkdir -p "$CLAUDE_DIR/skills/extjs-341-patterns" "$CLAUDE_DIR/skills/erp-business-invariants"

# 1. Samakan gaya & struktur skills/extjs-341-patterns/SKILL.md
backup_file "$CLAUDE_DIR/skills/extjs-341-patterns/SKILL.md" "claude/skills/extjs-341-patterns/SKILL.md"
cat <<'EOF' > "$CLAUDE_DIR/skills/extjs-341-patterns/SKILL.md"
---
name: extjs-341-patterns
description: Build and maintain ExtJS 3.4.1 frontend modules and views in rab-project with strict backend contract alignment, complete operational UI (grid + detail/form/actions), safe DOM guards, and consistent script load order. Use when creating or repairing ExtJS modules (js/*.js and views/*.php).
---

# ExtJS 341 Patterns

## Pre-Edit & Add-Module Checklist
- Always inspect `php-crud/<modul>CRD.php` first to match `task` names, HTTP methods (`$_GET` vs `$_POST`), request parameters, JSON response shape (`data`/`totalCount` or nested), status values, and `FormAccess` levels before writing or editing `js/*.js` or `views/*.php`.
- Align workflow structure and completeness with reference modules (`project.progress.js` and `poCRD.php`).
- Do not stop at a read-only list grid for operational/transactional modules unless explicitly requested as a read-only view; provide detail panel below the main grid, form/window input or edit with validation, status/permission-aware action buttons, and `refreshAll()` refreshing both grid and detail.
- In `views/*.php`, load `ext-base.js`, `ext-all.js`, shared theme/core helpers, and `js-func/mainFunction.js` **before** `js/<modul>.js`.

## ExtJS 3.4.1 & DOM Conventions
- Declare all `var` variables at the top of each function; never rely on hoisting or accidental globals.
- Every `Ext.data.Store` / `JsonStore` must attach an `exception` listener and use centralized request handling with JSON parsing validation.
- Use `viewConfig: { forceFit: false, scrollOffset: 0 }` for multi-column/operational grids and `Ext.grid.EditorGridPanel` (never `EditorGridModel`) for inline grid editing.
- Handle `Ext.grid.CheckColumn` toggles via grid `cellclick` events, not non-existent `CheckColumn` `click` events.
- Guard DOM lookups (`mainHeaderText`, `divMainGrid`, `#addData`, `#popOK`, `#popWdw`, `#editorWdw`) before reading properties or attaching handlers.
- Keep styling in `css/app-theme.css` and uniform button classes (`btn-primary`, `btn-dark`, `btn-danger`, `btn-slate`); avoid inline `<style>` or `style:` attributes in JS.
EOF
echo "[OK] .claude/skills/extjs-341-patterns/SKILL.md"

# 2. Samakan gaya & struktur skills/erp-business-invariants/SKILL.md
backup_file "$CLAUDE_DIR/skills/erp-business-invariants/SKILL.md" "claude/skills/erp-business-invariants/SKILL.md"
cat <<'EOF' > "$CLAUDE_DIR/skills/erp-business-invariants/SKILL.md"
---
name: erp-business-invariants
description: Enforce ERP workflow, status transition, authorization, audit trail, and data integrity invariants when adding or repairing backend endpoints and transactional modules in rab-project. Use when designing or fixing *CRD.php endpoints, approval/inspection/progress workflows, or SQL/transaction logic.
---

# ERP Business Invariants

## Contract & Authorization Alignment
- Keep `task` names, `GET`/`POST` parameter names, JSON response keys, and status enums (`DRAFT`, `APPROVED`, `REJECTED`, `CANCELLED` or domain-specific statuses) consistent across `php-crud/*CRD.php`, `js/*.js`, and `views/*.php`.
- Update all callers across the workspace in the same change whenever a `task` or parameter changes.
- Enforce session checks (`$_SESSION['user_id']`), per-task `$_SESSION['FormAccess']` thresholds (read vs draft/submit vs edit/verify/approve), and `POST` method checks on mutating actions.

## PHP 7.4, SQL & Transaction Invariants
- Target PHP 7.4 compatibility; never use PHP 8+-only functions or syntax.
- Use parameterized queries (`PDO` `prepare/execute` or `pg_query_params`) with explicit validation; avoid raw user-input SQL string concatenation.
- Wrap header-detail changes, status transitions, and balance/quantity/progress updates inside `BEGIN ... COMMIT / ROLLBACK` with `FOR UPDATE` row locks.
- Enforce cumulative quantity/percentage caps, prevent unauthorized self-approval where disallowed, require remarks on rejection/cancellation, preserve audit snapshots/history without ad-hoc mutation of past records, and return clean JSON `{success, message, data}` without leaking raw SQL or stack traces.
EOF
echo "[OK] .claude/skills/erp-business-invariants/SKILL.md"

# 3. Samakan CLAUDE.md: tambah aturan add/repair modul & hilangkan duplikasi bagian 13
if [ -f "$PROJECT_DIR/CLAUDE.md" ]; then
    backup_file "$PROJECT_DIR/CLAUDE.md" "CLAUDE.md"
    python3 - "$PROJECT_DIR/CLAUDE.md" <<'PYEOF'
import sys

path = sys.argv[1]
with open(path, "r", encoding="utf-8") as f:
    text = f.read()

section_15 = """
## 15. ATURAN WAJIB ADD MODUL & REPAIR MODUL (SSOT)
1. **Wajib Baca Backend & Modul Acuan Dulu:** Sebelum menulis/mengubah `js/<modul>.js` atau `views/<modul>.php`, wajib baca `php-crud/<modul>CRD.php` (daftar `case $task`, metode `GET`/`POST`, field JSON, enum status, dan level `FormAccess`) serta samakan pola dengan modul acuan (`project.progress.*` / `poCRD.php`).
2. **Dilarang Berhenti di Grid Read-Only:** Kecuali diminta eksplisit sebagai tampilan baca-saja, modul operasional/transaksional wajib memiliki grid utama (`viewConfig: { forceFit: false, scrollOffset: 0 }` + listener `exception` pada Store), panel detail/form/window aksi yang sinkron dengan backend, serta null-check/guard DOM (`mainHeaderText`, `divMainGrid`, tombol toolbar, modal/window).
3. **Urutan Script View:** Di `views/<modul>.php`, muat `ext-base.js`, `ext-all.js`, helper/tema global, dan `js-func/mainFunction.js` **sebelum** `js/<modul>.js`.
"""

if "## 15. ATURAN WAJIB ADD MODUL & REPAIR MODUL (SSOT)" not in text:
    text = text.rstrip() + "\n" + section_15

# Hapus bagian ## 13 duplikat kedua jika muncul lebih dari sekali
marker = "## 13. HARD GATE VERIFIKASI PATCH & ANTI-REGRESI (WAJIB)"
p1 = text.find(marker)
if p1 != -1:
    p2 = text.find(marker, p1 + len(marker))
    if p2 != -1:
        # Cari heading level-2 berikutnya setelah p2
        rest = text[p2 + len(marker):]
        import re
        m_next = re.search(r"\n##\s+", rest)
        if m_next:
            end_p2 = p2 + len(marker) + m_next.start()
            text = text[:p2].rstrip() + "\n\n" + text[end_p2 + 1:]
        else:
            text = text[:p2].rstrip() + "\n"

with open(path, "w", encoding="utf-8") as f:
    f.write(text)
PYEOF
    echo "[OK] CLAUDE.md disamakan (Section 15 ditambahkan & duplikasi Section 13 dibersihkan)"
fi

# 4. Sisipkan aturan add/repair modul secara terstruktur di dalam file .claude/agents & .claude/commands
python3 - "$CLAUDE_DIR" "$BAK_DIR" <<'PYEOF'
import os, shutil, sys

claude_dir, bak_dir = sys.argv[1], sys.argv[2]

rule_bullets = [
    "- Baca `php-crud/<modul>CRD.php` dan modul acuan (`project.progress.*` / `poCRD.php`) sebelum menulis/mengubah `js/*.js` atau `views/*.php` agar `task`, metode `GET`/`POST`, parameter, status, dan `FormAccess` sinkron.",
    "- Jangan berhenti di grid baca-saja untuk modul operasional/transaksional (kecuali diminta eksplisit); sertakan panel detail, form/window aksi, `viewConfig: { forceFit: false, scrollOffset: 0 }`, listener `exception` pada Store, dan guard DOM (`mainHeaderText`, `divMainGrid`, tombol toolbar, modal/window).",
    "- Pada `views/*.php`, pastikan `ext-base.js`, `ext-all.js`, helper/tema global, dan `js-func/mainFunction.js` dimuat sebelum `js/<modul>.js`."
]

targets = [
    os.path.join(claude_dir, "agents", "feature-architect-builder.md"),
    os.path.join(claude_dir, "agents", "fullstack-patcher.md"),
    os.path.join(claude_dir, "commands", "bangun-fitur.md"),
]

for fp in targets:
    if not os.path.isfile(fp):
        print(f"[MISS] {fp}")
        continue
    rel = os.path.relpath(fp, os.path.dirname(claude_dir))
    bak_target = os.path.join(bak_dir, rel)
    os.makedirs(os.path.dirname(bak_target), exist_ok=True)
    shutil.copy2(fp, bak_target)

    with open(fp, "r", encoding="utf-8") as f:
        src = f.read()

    if "Baca `php-crud/<modul>CRD.php` dan modul acuan" in src:
        print(f"[SKIP] {rel} sudah memuat aturan")
        continue

    lines = src.splitlines()
    insert_idx = None
    # Cari heading/bagian yang relevan (aturan, langkah, alur, atau sebelum penutup/catatan)
    for idx, line in enumerate(lines):
        low = line.lower()
        if line.startswith("#") and any(k in low for k in ["aturan", "rule", "alur", "workflow", "langkah", "standar", "guideline"]):
            # Cari akhir blok heading tersebut
            j = idx + 1
            while j < len(lines) and not lines[j].startswith("# "):
                j += 1
            insert_idx = j
            break

    block = ["", "### Aturan Tambahan Add/Repair Modul"] + rule_bullets
    if insert_idx is not None:
        new_lines = lines[:insert_idx] + block + lines[insert_idx:]
    else:
        new_lines = lines + block

    with open(fp, "w", encoding="utf-8") as f:
        f.write("\n".join(new_lines).rstrip() + "\n")
    print(f"[OK] {rel} disisipkan aturan di bagian yang sesuai")
PYEOF

echo "[DONE] Semua target disamakan. Backup tersimpan di: $BAK_DIR"