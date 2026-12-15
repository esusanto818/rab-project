<?php
/**
 * views/ai_provider_settings.php
 * ============================================================
 * UI Desktop untuk Konfigurasi AI Provider
 * Menu: Konfigurasi AI
 * ============================================================
 */
include "../php-func/user.valid.php";
include('../includes/many-template-icn.php');

// Check access
if (empty($_SESSION['user_id']) || !check_module_access('ai_provider_settings.php', $_SESSION['user_id'])) {
    http_response_code(403);
    die('Akses ditolak');
}
?>
<html>
    <head>
        <title id="page-title">Konfigurasi AI Provider</title>
        <script type="text/javascript">
            window.formAccess = <?php echo json_encode(intval($_SESSION["FormAccess"] ?? 0)); ?>;
        </script>
        <link rel="stylesheet" type="text/css" href="../css/app-theme.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-theme.css') ?: time(); ?>" />
    </head>
    <body>
        <div id="divMainGrid"></div>
        <div id="editorWdw" style="display:none">
        <div id="editorFormHeaderText"></div>
        <div id="editorFormMain"></div>
        </div>
    </body>
    <script type="text/javascript" src="/rab-project/dev/js/ai_provider_settings.js"></script>
    <script type="text/javascript">
        document.getElementById('menu').innerHTML = <?php echo json_encode($_SESSION["linkMenu"] ?? ''); ?>;
        document.getElementById("mainHeaderText").innerHTML = "Konfigurasi <em>AI Provider & Approval Matrix</em>";
    </script>
</html>