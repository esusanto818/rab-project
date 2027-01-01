<?php
    include "../php-func/user.valid.php";
    include('../includes/many-template-icn.php');
?>
<html>
    <head>
        <title id="page-title">Monitoring Proyek</title>
        <link rel="stylesheet" type="text/css" href="../css/app-theme.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-theme.css') ?: time(); ?>" />
        <script type="text/javascript">
            window.formAccess = <?php echo json_encode(intval($_SESSION["FormAccess"] ?? 0)); ?>;
        </script>
    <style>.mon-tabs{display:flex;gap:8px;padding:6px 12px 10px;}.mon-tab{padding:7px 14px;border-radius:6px;font-weight:700;font-size:12.5px;cursor:pointer;border:1px solid #334155;background:#0f172a;color:#94a3b8;}.mon-tab.active{background:#0284c7;border-color:#38bdf8;color:#fff;}</style>
</head>
    <body>
    </body>
    <script type="text/javascript" src="../js/project_readiness.js?v=20261230fixed?v=<?php echo @filemtime(__DIR__ . '/../js/project_readiness.js?v=20261230fixed') ?: time(); ?>"></script>
    <script type="text/javascript">
        if (document.getElementById('menu')) {
            document.getElementById('menu').innerHTML = <?php echo json_encode($_SESSION["linkMenu"] ?? ''); ?>;
        }
        if (document.getElementById("mainHeaderText")) {
            document.getElementById("mainHeaderText").innerHTML = "Monitoring <em>Proyek</em>";
        }
    </script>
</html>
