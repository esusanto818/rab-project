<?php
    /*
    Document        : Matriks Approval
    Description     : Approval Matrix untuk workflow berjenjang (WA & Desktop)
    File related    : - js/approval_matrix.js
                      - php-crud/approval_matrixCRD.php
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
        <link rel="stylesheet" type="text/css" href="../css/app-theme.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-theme.css') ?: time(); ?>" />
    </head>
    <body>
        <div id="divMainGrid"></div>
        <div id="editorWdw" style="display:none">
        <div id="editorFormHeaderText"></div>
        <div id="editorFormMain"></div>
        </div>
    </body>
    <script type="text/javascript" src="/rab-project/dev/js/approval_matrix.js"></script>
    <script type="text/javascript">
        document.getElementById('menu').innerHTML = <?php echo json_encode($_SESSION["linkMenu"] ?? ''); ?>;
        document.getElementById("mainHeaderText").innerHTML = "Matriks Approval <em>Berjenjang</em>";
    </script>
</html>