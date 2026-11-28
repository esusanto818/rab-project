#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="/home/myadmin/proyekgmn-dev"
BAK_DIR="$PROJECT_DIR/tmp_bak/sync_view_proj_prog_$(date +%Y%m%d_%H%M%S)"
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
    File related    : - subcon.progress.js
                      - subcon.progressCRD.php
    */
    include "../php-func/user.valid.php";
    include "../includes/many-template-icn.php";
    $B = rtrim(dirname($_SERVER["SCRIPT_NAME"]), "/");
?>
<html>
    <head>
        <title id="page-title">PROGRESS SUBKONTRAKTOR</title>
        <link rel="stylesheet" type="text/css" href="<?php echo $B; ?>/ext-3.4.1/resources/css/ext-all.css" />
        <link rel="stylesheet" type="text/css" href="../css/app-theme.css" />
    </head>
    <body>
    </body>
    <script type="text/javascript">
        window.APP_BASE_URL = <?php echo json_encode(rtrim(BASE_URL, '/') . '/'); ?>;
        window.formAccess = <?php echo json_encode(intval($_SESSION["FormAccess"] ?? 0)); ?>;
    </script>
    <script type="text/javascript" src="../js/subcon.progress.js"></script>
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

if command -v php >/dev/null 2>&1; then
    php -l "$PROJECT_DIR/views/subcon.progress.php"
fi

echo "[DONE] Selesai. Backup di: $BAK_DIR"
