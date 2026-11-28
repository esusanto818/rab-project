#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="/home/myadmin/proyekgmn-dev"
BAK_DIR="$PROJECT_DIR/tmp_bak/unify_subcon_progress_$(date +%Y%m%d_%H%M%S)"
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

cat <<'EOF' > "$PROJECT_DIR/views/subcon.progress.php"
<?php
/*
Document        : Progress Subkontraktor
Description     : Kelola prestasi & inspeksi pekerjaan subkontraktor per proyek / kontrak.
File related    : - js/subcon.progress.js
                  - php-crud/subcon.progressCRD.php
*/
require_once __DIR__ . '/../php-func/user.valid.php';
require_once __DIR__ . '/../php-func/app.url.php';
if (file_exists(__DIR__ . '/../includes/many-template-icn.php')) {
    include_once __DIR__ . '/../includes/many-template-icn.php';
}
$B = defined('BASE_URL') ? rtrim(BASE_URL, '/') : rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
$favVer = time();
?>
<!DOCTYPE html>
<html>
    <head>
        <meta charset="utf-8">
        <title id="page-title">Progress Subkontraktor</title>
        <link rel="stylesheet" type="text/css" href="<?php echo htmlspecialchars($B, ENT_QUOTES, 'UTF-8'); ?>/ext-3.4.1/resources/css/ext-all.css?v=<?php echo $favVer; ?>" />
        <link rel="stylesheet" type="text/css" href="<?php echo htmlspecialchars($B, ENT_QUOTES, 'UTF-8'); ?>/css/app-theme.css?v=<?php echo $favVer; ?>" />
    </head>
    <body>
        <div id="menu"></div>
        <div id="mainHeader"><h2 id="mainHeaderText">Progress <em>Subkontraktor</em></h2></div>
        <div id="divMainGrid" style="margin: 10px 0"></div>
        <div id="editorWdw" style="display:none"></div>

        <script type="text/javascript">
            window.APP_BASE_URL = <?php echo json_encode($B . '/'); ?>;
            window.formAccess = <?php echo json_encode(intval($_SESSION['FormAccess'] ?? 0)); ?>;
        </script>
        <script type="text/javascript" src="<?php echo htmlspecialchars($B, ENT_QUOTES, 'UTF-8'); ?>/ext-3.4.1/adapter/ext/ext-base.js?v=<?php echo $favVer; ?>"></script>
        <script type="text/javascript" src="<?php echo htmlspecialchars($B, ENT_QUOTES, 'UTF-8'); ?>/ext-3.4.1/ext-all.js?v=<?php echo $favVer; ?>"></script>
        <script type="text/javascript" src="<?php echo htmlspecialchars($B, ENT_QUOTES, 'UTF-8'); ?>/js/app.core.js?v=<?php echo $favVer; ?>"></script>
        <script type="text/javascript" src="<?php echo htmlspecialchars($B, ENT_QUOTES, 'UTF-8'); ?>/js-func/mainFunction.js?v=<?php echo $favVer; ?>"></script>
        <script type="text/javascript" src="<?php echo htmlspecialchars($B, ENT_QUOTES, 'UTF-8'); ?>/js/subcon.progress.js?v=<?php echo $favVer; ?>"></script>
        <script type="text/javascript">
            if (document.getElementById('menu')) {
                document.getElementById('menu').innerHTML = <?php echo json_encode($_SESSION['linkMenu'] ?? ''); ?>;
            }
            if (document.getElementById('mainHeaderText')) {
                document.getElementById('mainHeaderText').innerHTML = 'Progress <em>Subkontraktor</em>';
            }
        </script>
    </body>
</html>
EOF
echo "[OK] views/subcon.progress.php"

if command -v php >/dev/null 2>&1; then
    php -l "$PROJECT_DIR/views/subcon.progress.php"
fi

echo "[DONE] Selesai. Backup di: $BAK_DIR"
