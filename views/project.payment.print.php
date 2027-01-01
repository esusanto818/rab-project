<?php
/*
 * Cetak Tanda Terima Pembayaran Termin
 * Simpan paymentId sebelum user.valid.php karena user.valid.php membaca $_GET['id'] sebagai form_id modul (145).
 */
$paymentId = intval($_GET['payment_id'] ?? ($_GET['id'] ?? 0));
$_GET['id'] = 145;
$_REQUEST['id'] = 145;
$origScript = $_SERVER["SCRIPT_NAME"] ?? "";
$_SERVER["SCRIPT_NAME"] = dirname($origScript) . "/project.payment.php";
include "../php-func/user.valid.php";
$_SERVER["SCRIPT_NAME"] = $origScript;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Tanda Terima Pembayaran Proyek</title>
    <link rel="stylesheet" type="text/css" href="../css/app-theme.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-theme.css') ?: time(); ?>" />
</head>
<body>
    <div class="toolbar">
        <button type="button" class="print" id="btnPrintReceipt">Cetak</button>
        <button type="button" class="close" id="btnCloseReceipt">Tutup</button>
    </div>
    <main id="receipt" class="sheet">
        <div class="err">Memuat tanda terima...</div>
    </main>
    <script>
        window.PAYMENT_ID = <?php echo json_encode($paymentId); ?>;
        window.PAYMENT_CRD_URL = '../php-crud/project.paymentCRD.php';
    </script>
    <script src="../js/project.payment.print.js?v=<?php echo @filemtime(__DIR__ . '/../js/project.payment.print.js') ?: time(); ?>"></script>
</body>
</html>
