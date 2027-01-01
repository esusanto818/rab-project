<?php
    include "../php-func/user.valid.php";
    include "../includes/many-template-icn.php";
?>
<html>
    <head>
        <title id="page-title">Kartu Piutang &amp; Hutang (AR / AP Aging)</title>
        <link rel="stylesheet" type="text/css" href="../ext-3.4.1/resources/css/ext-all.css" />
        <link rel="stylesheet" type="text/css" href="../css/app-theme.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-theme.css') ?: time(); ?>" />
        <style>
            .arap-switch { display:flex; gap:8px; padding:8px 10px 4px; align-items:center; flex-wrap:wrap; }
            .arap-btn { padding:8px 16px; border-radius:6px; font-weight:700; font-size:13px; cursor:pointer; border:1px solid #334155; background:#0f172a; color:#94a3b8; }
            .arap-btn.active { background:#0284c7; border-color:#38bdf8; color:#fff; }
            .arap-kpi { display:grid; grid-template-columns:repeat(4,1fr); gap:12px; padding:6px 10px 10px; }
            .arap-card { background:rgba(15,23,42,0.85); border:1px solid #1e3a5f; border-radius:8px; padding:10px 14px; }
            .arap-lbl { font-size:11px; color:#94a3b8; text-transform:uppercase; font-weight:700; }
            .arap-val { font-size:17px; font-weight:800; font-family:monospace; margin-top:3px; }
        </style>
    </head>
    <body></body>
    <script type="text/javascript">window.formAccess = <?php echo json_encode(intval($_SESSION["FormAccess"] ?? 0)); ?>;</script>
    <script type="text/javascript" src="../js/ar.aging.js?v=<?php echo @filemtime(__DIR__ . '/../js/ar.aging.js') ?: time(); ?>"></script>
    <script type="text/javascript">
        if (document.getElementById('menu')) document.getElementById('menu').innerHTML = <?php echo json_encode($_SESSION["linkMenu"] ?? ''); ?>;
        if (document.getElementById('mainHeaderText')) document.getElementById("mainHeaderText").innerHTML = "Kartu <em>Piutang &amp; Hutang</em> (AR/AP)";
        if (document.getElementById('editorWdw')) document.getElementById('editorWdw').style.display = 'none';
    </script>
</html>
