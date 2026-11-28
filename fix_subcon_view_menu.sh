#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="/home/myadmin/proyekgmn-dev"
BAK_DIR="$PROJECT_DIR/tmp_bak/fix_view_menu_$(date +%Y%m%d_%H%M%S)"
mkdir -p "$BAK_DIR"

cp "$PROJECT_DIR/views/subcon.progress.php" "$BAK_DIR/subcon.progress.php"
echo "[BAK] views/subcon.progress.php"

cat <<'EOF' > "$PROJECT_DIR/views/subcon.progress.php"
<?php
    /*
    Document        : Progress Subkontraktor
    Description     : Kelola prestasi & inspeksi pekerjaan subkontraktor per proyek / kontrak.
    File related    : - js/subcon.progress.js
                      - php-crud/subcon.progressCRD.php
    */
    require_once __DIR__ . '/../php-func/user.valid.php';
    if (!defined('MANY_TEMPLATE_ICN_INCLUDED')) {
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

if command -v php >/dev/null 2>&1; then
    php -l "$PROJECT_DIR/views/subcon.progress.php"
fi

echo "[DONE] views/subcon.progress.php diselaraskan. Backup di: $BAK_DIR"
