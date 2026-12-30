<?php
    /*
    Document        : Tagihan ke Klien
    Description     : Terbitkan invoice (tagihan termin) ke client, pantau pembayaran & jatuh tempo. Menu seq 6026 (grup 75).
                      [MENU-RENAME 2026-11-15] label menu "TAGIHAN KE KLIEN" -> "TAGIHAN KLIEN"; id menu 156 & rute lama TIDAK berubah.
    File related    : - projectinvoice.js
                      - projectinvoiceCRD.php
                      - pdf/projectinvoice.php (cetak)
    */
    include "../php-func/user.valid.php";
    include "../includes/many-template-icn.php";
?>
<html>
    <head>
        <title id="page-title">Tagihan Klien</title>
        <link rel="stylesheet" type="text/css" href="../ext-3.4.1/resources/css/ext-all.css" />
        <link rel="stylesheet" type="text/css" href="../css/app-theme.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-theme.css') ?: time(); ?>" />
    </head>
    <body>
        <div id="editorWdw" class="editor-window" style="display:none;">
            <div id="editorFormHeaderText" style="color:#f8fafc; font-size:16px; font-weight:bold; margin-bottom:15px;"></div>
            <div id="tiHdrForm" style="margin-bottom:10px;"></div>
            <div id="tiHdrForm2" style="margin-bottom:15px;"></div>
            <div id="tiInfoBar" style="padding:10px; background:#111c33; color:#f8fafc; border-radius:4px; margin-bottom:15px;"></div>
            <div style="text-align:right;">
                <button type="button" id="saveEdit" class="app-btn app-btn-primary">Simpan</button>
                <button type="button" onclick="document.getElementById('editorWdw').style.display='none';" class="app-btn app-btn-dark" style="margin-left:10px;">Batal</button>
            </div>
        </div>
    </body>
    <script type="text/javascript">
        window.formAccess = <?php echo json_encode(intval($_SESSION["FormAccess"] ?? 0)); ?>;
    </script>
    <script type="text/javascript" src="/rab-project/dev/js/project.invoice.js"></script>
    <script type="text/javascript">
        if (document.getElementById('menu')) {
            document.getElementById('menu').innerHTML = <?php echo json_encode($_SESSION["linkMenu"] ?? ''); ?>;
        }
        if (document.getElementById('mainHeaderText')) {
            document.getElementById("mainHeaderText").innerHTML = "Tagihan <em>Klien</em>";
        }
    </script>
</html>