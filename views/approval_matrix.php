<?php
/**
 * views/approval_matrix.php
 * ============================================================
 * UI Desktop untuk Matriks Approval Berjenjang
 * Menu: Matriks Approval (id=174)
 * ============================================================
 */
include "../php-func/user.valid.php";
include('../includes/many-template-icn.php');
?>
<html>
    <head>
        <title id="page-title">MATRIKS APPROVAL</title>
        <script type="text/javascript">
            window.formAccess = <?php echo json_encode(intval($_SESSION["FormAccess"] ?? 0)); ?>;
        </script>
        <link rel="stylesheet" type="text/css" href="../ext-3.4.1/resources/css/ext-all.css" />
        <link rel="stylesheet" type="text/css" href="../css/app-theme.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-theme.css') ?: time(); ?>" />
    </head>
    <body>
    </body>
    <script type="text/javascript" src="/rab-project/dev/js/approval_matrix.js"></script>
    <script type="text/javascript">
        document.getElementById('menu').innerHTML = <?php echo json_encode($_SESSION["linkMenu"] ?? ''); ?>;
        document.getElementById("mainHeaderText").innerHTML = "Matriks Approval <em>Berjenjang</em>";
    </script>
</html>