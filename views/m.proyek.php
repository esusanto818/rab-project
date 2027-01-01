<?php
    include "../php-func/user.valid.php";
    include "../includes/many-template-icn.php";
    $B = rtrim(dirname($_SERVER["SCRIPT_NAME"]), "/");
?>
<html>
    <head>
        <title id="page-title">Data Proyek &amp; Kontrak</title>
        <link rel="stylesheet" type="text/css" href="<?php echo $B; ?>/ext-3.4.1/resources/css/ext-all.css" />
        <link rel="stylesheet" type="text/css" href="../css/app-theme.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-theme.css') ?: time(); ?>" />
        <script src="https://cloudflare.com"></script>
        <style>
            #editorWdw .x-form-text, #editorWdw textarea.x-form-field, #editorWdw .x-form-num-field {
                background: #0f172a !important; color: #f8fafc !important;
                border: 1px solid #334155 !important; border-radius: 6px !important; padding: 5px 9px !important; font-size: 13px !important;
            }
            #editorWdw .x-form-text:focus, #editorWdw textarea.x-form-field:focus { border-color: #38bdf8 !important; }
            #editorWdw .x-form-item-label { color: #cbd5e1 !important; font-weight: 600 !important; font-size: 12.5px !important; }
            #editorWdw .x-form-display-field { color: #38bdf8 !important; font-size: 13px !important; padding-top: 4px !important; }
            .pj-act-bar { display: flex; flex-wrap: wrap; gap: 8px; padding: 6px 0 10px; }
            .pj-act-btn { padding: 8px 14px; border-radius: 6px; font-weight: 700; font-size: 12.5px; cursor: pointer; border: 1px solid transparent; color: #fff; }
            .pj-ref-box { background: #091524; border: 1px solid #1e3a5f; border-radius: 8px; padding: 12px; margin-bottom: 12px; }
            .pj-ref-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 10px; margin-top: 10px; }
            .pj-ref-item { background: #0f172a; border: 1px solid #334155; border-radius: 6px; padding: 8px 10px; font-size: 12px; color: #e2e8f0; display: flex; flex-direction: column; justify-content: space-between; }
        </style>
    </head>
    <body></body>
    <script type="text/javascript">window.formAccess = <?php echo json_encode(intval($_SESSION["FormAccess"] ?? 0)); ?>;</script>
    <script type="text/javascript" src="../js/m.proyek.js?v=<?php echo @filemtime(__DIR__ . '/../js/m.proyek.js') ?: time(); ?>"></script>
    <script type="text/javascript">
        document.getElementById('menu').innerHTML = <?php echo json_encode($_SESSION["linkMenu"] ?? ''); ?>;
        document.getElementById("mainHeaderText").innerHTML = "Data <em>Proyek &amp; Kontrak</em>";
    </script>
</html>
