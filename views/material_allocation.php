<?php
    include "../php-func/user.valid.php";
    include('../includes/many-template-icn.php');
?>
<html>
    <head>
        <title id="page-title">Perencanaan &amp; Alokasi Material</title>
        <link rel="stylesheet" type="text/css" href="../css/app-theme.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-theme.css') ?: time(); ?>" />
        <style>
            .mp-tabs { display:flex; gap:8px; padding:8px 12px 4px; align-items:center; flex-wrap:wrap; }
            .mp-tab { padding:8px 16px; border-radius:6px; font-weight:700; font-size:13px; cursor:pointer; border:1px solid #334155; background:#0f172a; color:#94a3b8; }
            .mp-tab.active { background:#0284c7; border-color:#38bdf8; color:#fff; }
            .mp-plan-box { margin:8px 12px 16px; background:rgba(15,23,42,0.88); border:1px solid #1e3a5f; border-radius:10px; padding:14px; color:#e2e8f0; display:none; }
            .mp-tbl { width:100%; border-collapse:collapse; font-size:12.5px; }
            .mp-tbl th { background:#091524; color:#38bdf8; padding:9px 10px; text-align:left; border-bottom:1px solid #1e3a5f; font-size:11px; text-transform:uppercase; }
            .mp-tbl td { padding:9px 10px; border-bottom:1px solid rgba(148,163,184,0.12); }
        </style>
        <script type="text/javascript">window.formAccess = <?php echo json_encode(intval($_SESSION["FormAccess"] ?? 0)); ?>;</script>
    </head>
    <body></body>
    <script type="text/javascript" src="../js/material_allocation.js?v=<?php echo @filemtime(__DIR__ . '/../js/material_allocation.js') ?: time(); ?>"></script>
    <script type="text/javascript">
        if (document.getElementById('menu')) document.getElementById('menu').innerHTML = <?php echo json_encode($_SESSION["linkMenu"] ?? ''); ?>;
        if (document.getElementById('mainHeaderText')) document.getElementById("mainHeaderText").innerHTML = "Perencanaan &amp; <em>Alokasi Material</em>";
    </script>
</html>
