<?php
/**
 * views/approval_matrix.php
 * ============================================================
 * UI Desktop untuk Matriks Approval Berjenjang
 * Menu: Matriks Approval
 * ============================================================
 */
include "../php-func/user.valid.php";
include('../includes/many-template-icn.php');

// Check access
if (empty($_SESSION['user_id']) || !check_module_access('approval_matrix.php', $_SESSION['user_id'])) {
    http_response_code(403);
    die('Akses ditolak');
}
?>
<html>
    <head>
        <title id="page-title">Matriks Approval</title>
        <script type="text/javascript">
            window.formAccess = <?php echo json_encode(intval($_SESSION["FormAccess"] ?? 0)); ?>;
        </script>
        <link rel="stylesheet" type="text/css" href="../css/app-theme.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-theme.css') ?: time(); ?>" />
    </head>
    <body>
        <div id="divMainGrid"></div>
        <div id="editorWdw" style="display:none">
        <div id="editorFormHeaderText"></div>
        <div id="editorFormMain"></div>
        </div>
    </body>
    <script type="text/javascript" src="/rab-project/dev/js/approval_matrix.js"></script>
    <script type="text/javascript">
        document.getElementById('menu').innerHTML = <?php echo json_encode($_SESSION["linkMenu"] ?? ''); ?>;
        document.getElementById("mainHeaderText").innerHTML = "Konfigurasi <em>Matriks Approval Berjenjang</em>";
    </script>
</html>