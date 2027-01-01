<?php
    /*
    Document        : Deposit Monitoring
    Description     : Laporan saldo & mutasi Customer Deposit / Supplier Deposit (read-only)
    File related    : - deposit_reportCRD.php (report handler)
    */
    include "../php-func/user.valid.php";
    include "../includes/many-template-icn.php";
?>
<html>
    <head>
        <title id="page-title">Deposit Monitoring</title>
        <link rel="stylesheet" type="text/css" href="../ext-3.4.1/resources/css/ext-all.css" />
        <link rel="stylesheet" type="text/css" href="../css/app-theme.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-theme.css') ?: time(); ?>" />
<style>
.dep-kpi-strip { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; padding: 8px 14px 14px; }
.dep-kpi-card { background: rgba(15, 23, 42, 0.85); border: 1px solid #1e3a5f; border-radius: 10px; padding: 14px 16px; display: flex; justify-content: space-between; align-items: center; }
.dep-kpi-lbl { font-size: 11.5px; color: #94a3b8; text-transform: uppercase; font-weight: 700; letter-spacing: 0.04em; }
.dep-kpi-val { font-size: 20px; font-weight: 800; margin-top: 4px; font-family: monospace; }
.dep-kpi-sub { font-size: 11px; color: #64748b; margin-top: 3px; }
.dep-split { display: grid; grid-template-columns: 1.15fr 1fr; gap: 16px; padding: 0 14px 16px; }
.dep-panel { background: rgba(15, 23, 42, 0.85); border: 1px solid #1e3a5f; border-radius: 10px; padding: 14px; }
.dep-mut-tbl { width: 100%; border-collapse: collapse; font-size: 12.5px; }
.dep-mut-tbl th { background: #091524; color: #38bdf8; padding: 9px 10px; text-align: left; border-bottom: 1px solid #1e3a5f; font-size: 11px; text-transform: uppercase; }
.dep-mut-tbl td { padding: 9px 10px; border-bottom: 1px solid rgba(148,163,184,0.1); color: #e2e8f0; }
.dep-mut-tbl tr:hover { background: rgba(56,189,248,0.06); }
@media (max-width: 1024px) { .dep-kpi-strip { grid-template-columns: repeat(2, 1fr); } .dep-split { grid-template-columns: 1fr; } }
</style>
</head>
<body>
    </body>
    <script type="text/javascript">
        window.formAccess = <?php echo json_encode(intval($_SESSION["FormAccess"] ?? 0)); ?>;
    </script>
    <script type="text/javascript" src="/rab-project/dev/js/deposit.report.js"></script>
    <script type="text/javascript">
        document.getElementById('menu').innerHTML = <?php echo json_encode($_SESSION["linkMenu"] ?? ''); ?>;
        document.getElementById("mainHeaderText").innerHTML = "Deposit <em>Monitoring</em>";
        if (document.getElementById('editorWdw')) {
            document.getElementById('editorWdw').style.display = 'none';
        }
    </script>
</html>