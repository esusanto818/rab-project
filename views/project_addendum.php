<?php
    include "../php-func/user.valid.php";
    include "../includes/many-template-icn.php";
?>
<html>
    <head>
        <title id="page-title">Adendum / VO &amp; Retensi Termin</title>
        <link rel="stylesheet" type="text/css" href="../css/app-theme.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-theme.css') ?: time(); ?>" />
    </head>
    <body></body>
    <script type="text/javascript">window.formAccess = <?php echo json_encode(intval($_SESSION["FormAccess"] ?? 0)); ?>;</script>
    <script type="text/javascript" src="/rab-project/dev/js/project_addendum.js?v=<?php echo @filemtime(__DIR__ . '/../js/project_addendum.js') ?: time(); ?>"></script>
    <script type="text/javascript">
        if (document.getElementById('menu')) { document.getElementById('menu').innerHTML = <?php echo json_encode($_SESSION["linkMenu"] ?? ''); ?>; }
        if (document.getElementById('mainHeaderText')) { document.getElementById("mainHeaderText").innerHTML = "Adendum / VO &amp; <em>Retensi</em>"; }
    </script>
</html>
