<?php
    /*
    Document        : Material Left Over (Retur Sisa Material rab-project/dev/)
    Description     : Kembalikan material sisa rab-project/dev/ ke gudang (stok masuk, WIP berkurang) & pantau posisi issue per proyek.
    File related    : - material.leftover.js
                      - material.leftoverCRD.php
    */
    include "../php-func/user.valid.php";
    // Shared template provides ExtJS core CSS and the official css/app-standard.css.
    // Do not load app-theme.css here: it duplicates legacy global rules and overrides the shared theme.
    include "../includes/many-template-icn.php";
?>
<html>
    <head>
        <title id="page-title">Material Left Over</title>
        <link rel="stylesheet" type="text/css" href="../css/app-theme.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-theme.css') ?: time(); ?>" />
    </head>
    <body>
    </body>
    <script type="text/javascript">
        window.formAccess = <?php echo json_encode(intval($_SESSION["FormAccess"] ?? 0)); ?>;
    </script>
    <script type="text/javascript" src="/rab-project/dev/js/material.leftover.js?v=20261231"></script>
    <script type="text/javascript">
        if (document.getElementById('menu')) {
            document.getElementById('menu').innerHTML = <?php echo json_encode($_SESSION["linkMenu"] ?? ''); ?>;
        }
        if (document.getElementById('mainHeaderText')) {
            document.getElementById("mainHeaderText").innerHTML = "Material <em>Left Over</em>";
        }
    </script>
</html>
