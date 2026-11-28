#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="/home/myadmin/proyekgmn-dev"
BAK_DIR="$PROJECT_DIR/tmp_bak/unify_subcon_project_$(date +%Y%m%d_%H%M%S)"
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

# 1. Samakan views/subcon.progress.php dengan struktur standar project.progress
cat <<'EOF' > "$PROJECT_DIR/views/subcon.progress.php"
<?php
    /*
    Document        : Progress Subkontraktor
    Description     : Kelola prestasi & inspeksi pekerjaan subkontraktor per proyek / kontrak.
                      Struktur view diselaraskan dengan standar modul Progress Proyek.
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

# 2. Rapikan js/subcon.progress.js mengikuti pola standar project.progress.js
python3 - "$PROJECT_DIR/js/subcon.progress.js" <<'PYEOF'
import sys

path = sys.argv[1]
with open(path, "r", encoding="utf-8") as f:
    src = f.read()

# Lepas pembungkus setInterval/ensureExtAndRun bila ada agar langsung memakai Ext.onReady standar seperti project.progress.js
if "ensureExtAndRun(startSubconProgress);" in src:
    s_idx = src.find("function startSubconProgress() {\n        Ext.onReady(function () {")
    e_idx = src.find("    function ensureExtAndRun(runFn) {")
    if s_idx != -1 and e_idx != -1:
        inner = src[s_idx + len("function startSubconProgress() {\n        "):e_idx]
        # Kurangi indentasi 8 spasi pada bagian dalam
        lines = inner.splitlines(keepends=True)
        norm_lines = [ln[8:] if ln.startswith("        ") else ln for ln in lines]
        src = "".join(norm_lines).rstrip() + "\n"

# Pastikan header & helper selaras dengan project.progress.js
if 'document.getElementById("mainHeaderText")' not in src and "Ext.onReady(function () {" in src:
    src = src.replace(
        "Ext.onReady(function () {",
        'Ext.onReady(function () {\n    Ext.QuickTips.init();\n    if (document.getElementById("mainHeaderText")) { document.getElementById("mainHeaderText").innerHTML = "Progress <em>Subkontraktor</em>"; }',
        1
    )

# Pastikan GridPanel menggunakan lebar penuh (autoWidth / tanpa membatasi lebar sempit) dan autoHeight/tinggi standar
src = src.replace("width: getGridTargetWidth(),", "autoWidth: true,")

# Pastikan window form memakai cls: 'whDarkWin' & layout: 'fit' seperti standar project.progress.js
if "new Ext.Window({" in src and "cls: 'whDarkWin'" not in src:
    src = src.replace("new Ext.Window({", "new Ext.Window({\n        cls: 'whDarkWin',\n        layout: 'fit',", 1)

with open(path, "w", encoding="utf-8") as f:
    f.write(src)
PYEOF
echo "[OK] js/subcon.progress.js"

# 3. Samakan header JSON di php-crud/subcon.progressCRD.php
python3 - "$PROJECT_DIR/php-crud/subcon.progressCRD.php" <<'PYEOF'
import sys

path = sys.argv[1]
with open(path, "r", encoding="utf-8") as f:
    src = f.read()

if "header('Content-Type: application/json" not in src:
    marker = "require_once '../php-class/crudClass.php';"
    if marker in src:
        src = src.replace(marker, marker + "\nheader('Content-Type: application/json; charset=utf-8');", 1)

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
