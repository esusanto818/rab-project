<?php
/**
 * views/ai_provider_settings.php
 * ============================================================
 * UI Desktop untuk Konfigurasi AI Provider
 * Menu: AI Provider Settings (id=173)
 * ============================================================
 */
include "../php-func/user.valid.php";
include('../includes/many-template-icn.php');
?>
<html>
    <head>
        <title id="page-title">KONFIGURASI AI PROVIDER</title>
        <script type="text/javascript">
            window.formAccess = <?php echo json_encode(intval($_SESSION["FormAccess"] ?? 0)); ?>;
        </script>
        <link rel="stylesheet" type="text/css" href="../ext-3.4.1/resources/css/ext-all.css" />
        <link rel="stylesheet" type="text/css" href="../css/app-theme.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-theme.css') ?: time(); ?>" />
    </head>
    <body>
    </body>
    <script type="text/javascript" src="/rab-project/dev/js/ai_provider_settings.js"></script>
    <script type="text/javascript">
        document.getElementById('menu').innerHTML = <?php echo json_encode($_SESSION["linkMenu"] ?? ''); ?>;
        document.getElementById("mainHeaderText").innerHTML = "AI <em>Provider Settings</em>";
    </script>
</html>