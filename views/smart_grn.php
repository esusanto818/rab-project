<?php
    /*
    Document        : Smart GRN Multimodal
    Description     : AI-powered GRN extraction and matching with auto-approval
    File related    : - js/smart_grn.js
                      - php-crud/smart_grnCRD.php (CRUD)
    Pattern         : Based on views/fiscalconfig.php
    */
    include "../php-func/user.valid.php";
    include('../includes/many-template-icn.php');
?>
<html>
    <head>

        <title id="page-title">Smart GRN Multimodal</title>
        <link rel="stylesheet" type="text/css" href="../css/app-theme.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-theme.css') ?: time(); ?>" />
    <script type="text/javascript">
            window.formAccess = <?php echo json_encode(intval($_SESSION["FormAccess"] ?? 0)); ?>;
        </script>
    </head>
    <body>
    </body>
    <script type="text/javascript" src="/rab-project/dev/js/smart_grn.js?v=<?php echo @filemtime(__DIR__ . '/../js/smart_grn.js') ?: time(); ?>"></script>
    <script type="text/javascript">
        document.getElementById('menu').innerHTML = <?php echo json_encode($_SESSION["linkMenu"] ?? ''); ?>;
        document.getElementById("mainHeaderText").innerHTML = "Smart <em>GRN Multimodal</em>";
    </script>
</html>