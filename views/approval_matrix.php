<?php
    include "../php-func/user.valid.php";
    include('../includes/many-template-icn.php');
?>
<html>
    <head>
        <title id="page-title">APPROVAL PR &amp; PO</title>
        <script type="text/javascript">window.formAccess = <?php echo json_encode(intval($_SESSION["FormAccess"] ?? 0)); ?>;</script>
        <link rel="stylesheet" type="text/css" href="../css/app-theme.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-theme.css') ?: time(); ?>" />
        <style>
            .apv-tabs { display:flex; gap:8px; padding:10px 14px 4px; flex-wrap:wrap; }
            .apv-tab { padding:8px 16px; border-radius:6px; font-weight:700; font-size:13px; cursor:pointer; border:1px solid #334155; background:#0f172a; color:#94a3b8; }
            .apv-tab.active { background:#0284c7; border-color:#38bdf8; color:#fff; }
            .apv-box { margin:8px 14px 16px; background:rgba(15,23,42,0.88); border:1px solid #1e3a5f; border-radius:10px; padding:14px; color:#e2e8f0; }
            .apv-tbl { width:100%; border-collapse:collapse; font-size:12.5px; }
            .apv-tbl th { background:#091524; color:#38bdf8; padding:9px 10px; text-align:left; border-bottom:1px solid #1e3a5f; font-size:11px; text-transform:uppercase; }
            .apv-tbl td { padding:9px 10px; border-bottom:1px solid rgba(148,163,184,0.12); }
        </style>
    </head>
    <body></body>
    <script type="text/javascript" src="/rab-project/dev/js/approval_matrix.js?v=<?php echo @filemtime(__DIR__ . '/../js/approval_matrix.js') ?: time(); ?>"></script>
    <script type="text/javascript">
        if (document.getElementById('menu')) document.getElementById('menu').innerHTML = <?php echo json_encode($_SESSION["linkMenu"] ?? ''); ?>;
        if (document.getElementById('mainHeaderText')) document.getElementById("mainHeaderText").innerHTML = "Approval <em>PR &amp; PO</em>";
    </script>
</html>
