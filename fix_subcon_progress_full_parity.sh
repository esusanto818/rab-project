#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="/home/myadmin/proyekgmn-dev"
BAK_DIR="$PROJECT_DIR/tmp_bak/full_parity_$(date +%Y%m%d_%H%M%S)"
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
backup_file "php-crud/subcon.progressCRD.php"

# 1. Samakan views/subcon.progress.php dengan pola project.progress.php & cegah include ganda many-template-icn.php
cat <<'EOF' > "$PROJECT_DIR/views/subcon.progress.php"
<?php
    /*
    Document        : Progress Subkontraktor
    Description     : Kelola prestasi & inspeksi pekerjaan subkontraktor per proyek / kontrak.
    File related    : - js/subcon.progress.js
                      - php-crud/subcon.progressCRD.php
    */
    require_once __DIR__ . '/../php-func/user.valid.php';
    $isRouter = (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'router.php');
    if (!$isRouter && !defined('MANY_TEMPLATE_ICN_INCLUDED')) {
        define('MANY_TEMPLATE_ICN_INCLUDED', true);
        if (file_exists(__DIR__ . '/../includes/many-template-icn.php')) {
            include_once __DIR__ . '/../includes/many-template-icn.php';
        }
    }
    $B = rtrim(dirname($_SERVER["SCRIPT_NAME"]), "/");
    $baseUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') . '/' : '../';
?>
<html>
    <head>
        <title id="page-title">PROGRESS SUBKONTRAKTOR</title>
        <link rel="stylesheet" type="text/css" href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>ext-3.4.1/resources/css/ext-all.css" />
        <link rel="stylesheet" type="text/css" href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>css/app-theme.css" />
    </head>
    <body>
        <div id="divMainGrid"></div>
    </body>
    <script type="text/javascript">
        window.APP_BASE_URL = <?php echo json_encode($baseUrl); ?>;
        window.formAccess = <?php echo json_encode(intval($_SESSION["FormAccess"] ?? 0)); ?>;
    </script>
    <script type="text/javascript" src="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>js/subcon.progress.js"></script>
    <script type="text/javascript">
        if (document.getElementById('menu')) {
            document.getElementById('menu').innerHTML = <?php echo json_encode($_SESSION["linkMenu"] ?? ''); ?>;
        }
        if (document.getElementById("mainHeaderText")) {
            document.getElementById("mainHeaderText").innerHTML = "Progress <em>Subkontraktor</em>";
        }
    </script>
</html>
EOF
echo "[OK] views/subcon.progress.php"

# 2. Pastikan js/subcon.progress.js memakai lebar grid penuh & form editor rapi tanpa bentrok
python3 - "$PROJECT_DIR/js/subcon.progress.js" <<'PYEOF'
import sys

path = sys.argv[1]
with open(path, "r", encoding="utf-8") as f:
    src = f.read()

# Hapus autoExpandColumn jika sempat ada agar tidak memicu error getColumnWidth
src = src.replace("autoExpandColumn: 'subcontractor',", "")

# Pastikan getGridTargetWidth mengisi lebar penuh kontainer / layar
old_fn = """    function getGridTargetWidth() {
        var wrapEl = document.getElementById('divMainGrid');
        var parentEl = (wrapEl && wrapEl.parentElement) ? wrapEl.parentElement : null;
        var parentW = parentEl ? parentEl.clientWidth : 0;
        var bodyW = (Ext && Ext.getBody && Ext.getBody().getViewSize)
            ? Ext.getBody().getViewSize().width
            : 0;
        var winW = window.innerWidth || document.documentElement.clientWidth || 1280;
        var baseW = Math.max(parentW || 0, bodyW || 0, winW || 0);
        return Math.max(baseW - 24, 800);
    }"""

new_fn = """    function getGridTargetWidth() {
        var bodyW = (Ext && Ext.getBody && Ext.getBody().getViewSize)
            ? Ext.getBody().getViewSize().width
            : 0;
        var winW = window.innerWidth || document.documentElement.clientWidth || 1280;
        var targetW = Math.max(bodyW || 0, winW || 0);
        return Math.max(targetW - 16, 800);
    }"""

if "function getGridTargetWidth()" in src:
    s = src.find("    function getGridTargetWidth()")
    e = src.find("    function fitGridToScreen(", s)
    if s != -1 and e != -1:
        src = src[:s] + new_fn + "\n\n" + src[e:]

with open(path, "w", encoding="utf-8") as f:
    f.write(src)
PYEOF
echo "[OK] js/subcon.progress.js"

# 3. Pastikan php-crud/subcon.progressCRD.php mengirim header JSON konsisten
python3 - "$PROJECT_DIR/php-crud/subcon.progressCRD.php" <<'PYEOF'
import sys

path = sys.argv[1]
with open(path, "r", encoding="utf-8") as f:
    src = f.read()

if "header('Content-Type: application/json" not in src:
    marker = "require_once '../php-class/crudClass.php';"
    patch = marker + "\nheader('Content-Type: application/json; charset=utf-8');"
    if marker in src:
        src = src.replace(marker, patch, 1)

with open(path, "w", encoding="utf-8") as f:
    f.write(src)
PYEOF
echo "[OK] php-crud/subcon.progressCRD.php"

if command -v php >/dev/null 2>&1; then
    php -l "$PROJECT_DIR/views/subcon.progress.php"
    php -l "$PROJECT_DIR/php-crud/subcon.progressCRD.php"
fi
if command -v node >/dev/null 2>&1; then
    node --check "$PROJECT_DIR/js/subcon.progress.js"
fi

echo "[DONE] Selesai. Backup di: $BAK_DIR"
