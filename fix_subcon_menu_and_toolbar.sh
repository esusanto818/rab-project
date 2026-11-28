#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="/home/myadmin/proyekgmn-dev"
BAK_DIR="$PROJECT_DIR/tmp_bak/fix_menu_toolbar_$(date +%Y%m%d_%H%M%S)"
mkdir -p "$BAK_DIR"

cp "$PROJECT_DIR/views/subcon.progress.php" "$BAK_DIR/subcon.progress.php"
cp "$PROJECT_DIR/js/subcon.progress.js" "$BAK_DIR/subcon.progress.js"
echo "[BAK] views/subcon.progress.php & js/subcon.progress.js"

# 1. Rapikan views/subcon.progress.php agar menu & header tetap terjaga di router.php
cat <<'EOF' > "$PROJECT_DIR/views/subcon.progress.php"
<?php
/*
 * Document     : views/subcon.progress.php
 * Description  : View modul Progress Subkontraktor (menjaga kompatibilitas menu & router.php).
 * Related      : js/subcon.progress.js, php-crud/subcon.progressCRD.php
 */
require_once __DIR__ . '/../php-func/user.valid.php';

$isRouter = (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'router.php');
if (!$isRouter && !defined('MANY_TEMPLATE_ICN_INCLUDED')) {
    define('MANY_TEMPLATE_ICN_INCLUDED', true);
    if (file_exists(__DIR__ . '/../includes/many-template-icn.php')) {
        include_once __DIR__ . '/../includes/many-template-icn.php';
    }
}

$baseUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') . '/' : '../';
$formAccess = intval($_SESSION['FormAccess'] ?? 0);
$linkMenu = $_SESSION['linkMenu'] ?? '';
?>
<link rel="stylesheet" type="text/css" href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>ext-3.4.1/resources/css/ext-all.css" />
<link rel="stylesheet" type="text/css" href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>css/app-theme.css" />

<?php if (!$isRouter): ?>
<div id="menu"></div>
<div id="mainHeaderText"></div>
<?php endif; ?>

<div id="divMainGrid"></div>

<script type="text/javascript">
    window.APP_BASE_URL = <?php echo json_encode($baseUrl); ?>;
    window.formAccess = <?php echo json_encode($formAccess); ?>;
</script>
<script type="text/javascript" src="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>js/subcon.progress.js"></script>
<script type="text/javascript">
    (function () {
        var menuHtml = <?php echo json_encode($linkMenu); ?>;
        var menuEl = document.getElementById('menu');
        if (menuEl && menuHtml && (!menuEl.innerHTML || menuEl.innerHTML.trim() === '')) {
            menuEl.innerHTML = menuHtml;
        }
        var hdrEl = document.getElementById('mainHeaderText');
        if (hdrEl && (!hdrEl.innerHTML || hdrEl.innerHTML.trim() === '')) {
            hdrEl.innerHTML = "Progress <em>Subkontraktor</em>";
        }
    })();
</script>
EOF
echo "[OK] views/subcon.progress.php"

# 2. Tambahkan toolbar fallback pada GridPanel jika tombol #addData tidak ada di DOM
python3 - "$PROJECT_DIR/js/subcon.progress.js" <<'PYEOF'
import sys

path = sys.argv[1]
with open(path, "r", encoding="utf-8") as f:
    src = f.read()

tbar_snippet = """        tbar: !document.getElementById('addData') ? [
            {
                text: '+ Buat Draft Inspeksi',
                handler: function () {
                    if (getFormAccess() < ACCESS_DRAFT) {
                        Ext.Msg.alert('Akses Ditolak', 'Anda tidak memiliki hak akses untuk membuat draft inspeksi.');
                        return;
                    }
                    openDraftWindow();
                }
            },
            '-',
            {
                text: 'Refresh',
                handler: function () {
                    refreshAll(selectedRecord ? selectedRecord.id : null);
                }
            }
        ] : undefined,"""

if "tbar: !document.getElementById('addData')" not in src and "new Ext.grid.GridPanel({" in src:
    src = src.replace("new Ext.grid.GridPanel({", "new Ext.grid.GridPanel({\n" + tbar_snippet, 1)

with open(path, "w", encoding="utf-8") as f:
    f.write(src)
PYEOF
echo "[OK] js/subcon.progress.js"

if command -v php >/dev/null 2>&1; then
    php -l "$PROJECT_DIR/views/subcon.progress.php"
fi
if command -v node >/dev/null 2>&1; then
    node --check "$PROJECT_DIR/js/subcon.progress.js"
    echo "[OK] node --check lulus"
fi

echo "[DONE] Selesai. Backup di: $BAK_DIR"
