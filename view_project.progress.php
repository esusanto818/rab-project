<?php
    /*
    Document        : Progress Proyek & Verifikasi HO
    Description     : Entry pelaporan progres fisik proyek harian/mingguan beserta verifikasi Auditor Head Office (HO).
    File related    : - project.progress.js?v=20261223q
                      - project.progressCRD.php
    */
    include "../php-func/user.valid.php";
    include "../includes/many-template-icn.php";
?>
<html>
    <head>
        <title id="page-title">Progress Proyek</title>
        <link rel="stylesheet" type="text/css" href="/rab-project/dev/ext-3.4.1/resources/css/ext-all.css" />
        <link rel="stylesheet" type="text/css" href="../css/app-theme.css?v=20261215e" />
        
    </head>
    <body>
    </body>
    <script type="text/javascript">
        window.formAccess = <?php echo json_encode(intval($_SESSION["FormAccess"] ?? 0)); ?>;
    </script>
    <script type="text/javascript" src="/rab-project/dev/js/project.progress.js?v=20261223q"></script>
    <script type="text/javascript">
        if (document.getElementById('menu')) {
            document.getElementById('menu').innerHTML = <?php echo json_encode($_SESSION["linkMenu"] ?? ''); ?>;
        }
        if (document.getElementById('mainHeaderText')) {
            document.getElementById("mainHeaderText").innerHTML = "Progress <em>Proyek & Verifikasi HO</em>";
        }
    </script>
</html>
