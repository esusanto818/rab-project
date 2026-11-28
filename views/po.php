<?php
    /*
    Document        : Purchase Order
    Description     : Kelola Purchase Order per proyek.
    File related    : - po.js
                      - poCRD.php
    */
    include "../php-func/user.valid.php";
    // Shared template memuat ExtJS core dan tema resmi css/app-standard.css.
    include "../includes/many-template-icn.php";
?>
<html>
    <head>
        <title id="page-title">PO</title>
    </head>
    <body>
    </body>
    <script type="text/javascript">
        window.formAccess = <?php echo json_encode(intval($_SESSION["FormAccess"] ?? 0)); ?>;
    </script>
    <script type="text/javascript" src="/rab-project/dev/js/po.js"></script>
    <script type="text/javascript">
        if (document.getElementById('menu')) {
            document.getElementById('menu').innerHTML = <?php echo json_encode($_SESSION["linkMenu"] ?? ''); ?>;
        }
        if (document.getElementById('mainHeaderText')) {
            document.getElementById("mainHeaderText").innerHTML = "Purchase <em>Order</em>";
        }
    </script>
</html>