<?php
    /*
    Document        : Master Material
    Description     : Entry data master material (kode, nama, satuan,
                      estimasi harga) yang jadi sumber combo Material
                      di modul Master Proyek (RAB) & transaksi WMS.
    File related    : - m.materials.js
                      - m.materialsCRD.php (task: list, read_edit,
                        create, update, delete)
    */
    include "../php-func/user.valid.php";
    include "../includes/many-template-icn.php";
     $B = rtrim(dirname($_SERVER["SCRIPT_NAME"]), "/");
?>
<html>
    <head>
        
        <title id="page-title">PROGRESS</title>
        <link rel="stylesheet" type="text/css" href="<?php echo $B; ?>/ext-3.4.1/resources/css/ext-all.css" />
        <link rel="stylesheet" type="text/css" href="../css/app-theme.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-theme.css') ?: time(); ?>" />
<style>.pg-tabs{display:flex;gap:8px;padding:8px 12px 4px;align-items:center;flex-wrap:wrap;}.pg-tab{padding:7px 14px;border-radius:6px;font-weight:700;font-size:12.5px;cursor:pointer;border:1px solid #334155;background:#0f172a;color:#94a3b8;}.pg-tab.active{background:#0284c7;border-color:#38bdf8;color:#fff;}</style>
</head>
    <body>
    </body>
    <script type="text/javascript">
                window.APP_BASE_URL = <?php echo json_encode(rtrim(BASE_URL, '/') . '/'); ?>;
        window.formAccess = <?php echo json_encode(intval($_SESSION["FormAccess"] ?? 0)); ?>;
    </script>
    <script type="text/javascript" src="../js/project.progress.js?v=20261223q"></script>
    <script type="text/javascript">
        document.getElementById('menu').innerHTML = <?php echo json_encode($_SESSION["linkMenu"] ?? ''); ?>;
        document.getElementById("mainHeaderText").innerHTML = "Progress <em>Proyek</em>";
    </script>
</html>