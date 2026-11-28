#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="/home/myadmin/proyekgmn-dev"
BAK_DIR="$PROJECT_DIR/tmp_bak/fix_subcon_menu_$(date +%Y%m%d_%H%M%S)"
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

backup_file "views/subcon.progress.php"
backup_file "js/subcon.progress.js"

# 1. Samakan struktur view & menu pada views/subcon.progress.php
cat <<'EOF' > "$PROJECT_DIR/views/subcon.progress.php"
<?php
/**
 * views/subcon.progress.php
 * Halaman utama modul Prestasi Subkon
 */
require_once __DIR__ . '/../php-func/user.valid.php';
require_once __DIR__ . '/../php-func/app.url.php';
if (file_exists(__DIR__ . '/../includes/many-template-icn.php')) {
    include __DIR__ . '/../includes/many-template-icn.php';
}

$appBase = defined('BASE_URL') ? rtrim(BASE_URL, '/') . '/' : '../';
$formAccess = intval($_SESSION['FormAccess'] ?? 0);
$linkMenu = $_SESSION['linkMenu'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Prestasi Subkontraktor</title>
    <link rel="stylesheet" type="text/css" href="<?= htmlspecialchars($appBase, ENT_QUOTES, 'UTF-8') ?>ext-3.4.1/resources/css/ext-all.css" />
    <link rel="stylesheet" type="text/css" href="<?= htmlspecialchars($appBase, ENT_QUOTES, 'UTF-8') ?>css/app-theme.css" />
    <script type="text/javascript">
        window.APP_BASE_URL = <?= json_encode($appBase) ?>;
        window.formAccess = <?= json_encode($formAccess) ?>;
        window.linkMenuHtml = <?= json_encode($linkMenu) ?>;
    </script>
    <script type="text/javascript" src="<?= htmlspecialchars($appBase, ENT_QUOTES, 'UTF-8') ?>ext-3.4.1/adapter/ext/ext-base.js"></script>
    <script type="text/javascript" src="<?= htmlspecialchars($appBase, ENT_QUOTES, 'UTF-8') ?>ext-3.4.1/ext-all.js"></script>
    <script type="text/javascript" src="<?= htmlspecialchars($appBase, ENT_QUOTES, 'UTF-8') ?>js/app.core.js"></script>
    <script type="text/javascript" src="<?= htmlspecialchars($appBase, ENT_QUOTES, 'UTF-8') ?>js-func/mainFunction.js"></script>
    <script type="text/javascript" src="<?= htmlspecialchars($appBase, ENT_QUOTES, 'UTF-8') ?>js/subcon.progress.js"></script>
</head>
<body>
    <div id="menu"></div>
    <div id="mainHeader">
        <h2 id="mainHeaderText">Progress <em>Subkontraktor</em></h2>
    </div>
    <div id="divMainGrid" style="margin: 10px"></div>
    <div id="editorWdw" style="display:none"></div>
</body>
</html>
EOF
echo "[OK] views/subcon.progress.php"

# 2. Render #menu bila tersedia di DOM pada js/subcon.progress.js
python3 - "$PROJECT_DIR/js/subcon.progress.js" <<'PYEOF'
import sys

path = sys.argv[1]
with open(path, "r", encoding="utf-8") as f:
    src = f.read()

menu_block = """    var menuEl = document.getElementById("menu");
    if (menuEl && typeof window.linkMenuHtml !== "undefined" && window.linkMenuHtml) {
        menuEl.innerHTML = window.linkMenuHtml;
    }
"""

target = '    var headerEl = document.getElementById("mainHeaderText");'
if target in src and 'var menuEl = document.getElementById("menu");' not in src:
    src = src.replace(target, menu_block + "\n" + target, 1)

with open(path, "w", encoding="utf-8") as f:
    f.write(src)
PYEOF
echo "[OK] js/subcon.progress.js (#menu guard & render)"

if command -v php >/dev/null 2>&1; then
    php -l "$PROJECT_DIR/views/subcon.progress.php"
fi
if command -v node >/dev/null 2>&1; then
    node --check "$PROJECT_DIR/js/subcon.progress.js"
fi

echo "[DONE] Selesai. Backup di: $BAK_DIR"
