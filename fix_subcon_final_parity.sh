#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="/home/myadmin/proyekgmn-dev"
BAK_DIR="$PROJECT_DIR/tmp_bak/fix_subcon_final_$(date +%Y%m%d_%H%M%S)"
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

cat <<'EOF' > "$PROJECT_DIR/views/subcon.progress.php"
<?php
/**
 * views/subcon.progress.php
 * Halaman utama modul Prestasi Subkontraktor
 */
require_once __DIR__ . '/../php-func/user.valid.php';
require_once __DIR__ . '/../php-func/app.url.php';

$isEmbeddedInRouter = (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'router.php');
$appBase = defined('BASE_URL') ? rtrim(BASE_URL, '/') . '/' : '../';
$formAccess = intval($_SESSION['FormAccess'] ?? 0);
$linkMenu = $_SESSION['linkMenu'] ?? '';
$favVer = time();

if (!$isEmbeddedInRouter && file_exists(__DIR__ . '/../includes/many-template-icn.php')) {
    include __DIR__ . '/../includes/many-template-icn.php';
}
?>
<?php if (!$isEmbeddedInRouter): ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Prestasi Subkontraktor</title>
    <link rel="stylesheet" type="text/css" href="<?= htmlspecialchars($appBase, ENT_QUOTES, 'UTF-8') ?>ext-3.4.1/resources/css/ext-all.css?v=<?= $favVer ?>" />
    <link rel="stylesheet" type="text/css" href="<?= htmlspecialchars($appBase, ENT_QUOTES, 'UTF-8') ?>css/app-theme.css?v=<?= $favVer ?>" />
</head>
<body>
<?php else: ?>
    <link rel="stylesheet" type="text/css" href="<?= htmlspecialchars($appBase, ENT_QUOTES, 'UTF-8') ?>ext-3.4.1/resources/css/ext-all.css?v=<?= $favVer ?>" />
<?php endif; ?>

<div id="subconProgressWrap">
    <?php if (!$isEmbeddedInRouter): ?>
        <div id="menu"></div>
    <?php endif; ?>
    <div id="mainHeader">
        <h2 id="mainHeaderText">Progress <em>Subkontraktor</em></h2>
    </div>
    <div id="divMainGrid" style="margin: 10px 0"></div>
    <div id="editorWdw" style="display:none"></div>
</div>

<script type="text/javascript">
    window.APP_BASE_URL = <?= json_encode($appBase) ?>;
    window.formAccess = <?= json_encode($formAccess) ?>;
    window.linkMenuHtml = <?= json_encode($linkMenu) ?>;
</script>

<?php if ($isEmbeddedInRouter): ?>
<script type="text/javascript">
(function () {
    var base = <?= json_encode($appBase) ?>;
    var ver  = <?= json_encode((string)$favVer) ?>;
    var queue = [];

    if (typeof window.Ext === 'undefined') {
        queue.push(base + 'ext-3.4.1/adapter/ext/ext-base.js?v=' + ver);
        queue.push(base + 'ext-3.4.1/ext-all.js?v=' + ver);
    }
    if (typeof window.appCoreLoaded === 'undefined') {
        queue.push(base + 'js/app.core.js?v=' + ver);
    }
    if (typeof window.mainFuncLoaded === 'undefined') {
        queue.push(base + 'js-func/mainFunction.js?v=' + ver);
    }
    queue.push(base + 'js/subcon.progress.js?v=' + ver);

    function runQueue(i) {
        if (i >= queue.length) return;
        var el = document.createElement('script');
        el.type = 'text/javascript';
        el.async = false;
        el.src = queue[i];
        el.onload = function () { runQueue(i + 1); };
        el.onerror = function () { runQueue(i + 1); };
        (document.body || document.documentElement).appendChild(el);
    }

    runQueue(0);
})();
</script>
<?php else: ?>
    <script type="text/javascript" src="<?= htmlspecialchars($appBase, ENT_QUOTES, 'UTF-8') ?>ext-3.4.1/adapter/ext/ext-base.js?v=<?= $favVer ?>"></script>
    <script type="text/javascript" src="<?= htmlspecialchars($appBase, ENT_QUOTES, 'UTF-8') ?>ext-3.4.1/ext-all.js?v=<?= $favVer ?>"></script>
    <script type="text/javascript" src="<?= htmlspecialchars($appBase, ENT_QUOTES, 'UTF-8') ?>js/app.core.js?v=<?= $favVer ?>"></script>
    <script type="text/javascript" src="<?= htmlspecialchars($appBase, ENT_QUOTES, 'UTF-8') ?>js-func/mainFunction.js?v=<?= $favVer ?>"></script>
    <script type="text/javascript" src="<?= htmlspecialchars($appBase, ENT_QUOTES, 'UTF-8') ?>js/subcon.progress.js?v=<?= $favVer ?>"></script>
    <script type="text/javascript">
        if (document.getElementById('menu')) {
            document.getElementById('menu').innerHTML = window.linkMenuHtml || '';
        }
        if (document.getElementById('mainHeaderText')) {
            document.getElementById('mainHeaderText').innerHTML = 'Progress <em>Subkontraktor</em>';
        }
    </script>
</body>
</html>
<?php endif; ?>
EOF
echo "[OK] views/subcon.progress.php"

if command -v php >/dev/null 2>&1; then
    php -l "$PROJECT_DIR/views/subcon.progress.php"
fi

echo "[DONE] Selesai. Backup di: $BAK_DIR"
