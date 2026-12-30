<?php
if (empty($_GET['id'])) { $_GET['id'] = 118; }
/*
 * Print Master Proyek dan Rincian Task.
 * Data dibaca melalui endpoint resmi m.proyekCRD.php agar konsisten dengan aplikasi.
 */
require_once __DIR__ . '/../php-func/user.valid.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Cetak Proyek</title>
<style>
* { box-sizing: border-box; }
html, body {
    margin: 0;
    padding: 0;
    background: #0d1821;
    color: #f0f4f8;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
    font-size: 14px;
    line-height: 1.5;
}
.toolbar {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 10px;
    padding: 12px 24px;
    background: #132330;
    border-bottom: 1px solid #2c4a5e;
    position: sticky;
    top: 0;
    z-index: 999;
}
.toolbar button {
    padding: 8px 18px;
    font-size: 14px;
    font-weight: bold;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    color: #fff;
}
.toolbar button.print { background: #066b78; }
.toolbar button.print:hover { background: #088292; }
.toolbar button.close { background: #800020; }
.toolbar button.close:hover { background: #a00028; }

.page-wrap {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px 24px 40px 24px;
}
header.heading {
    border-bottom: 2px solid #2c4a5e;
    padding-bottom: 12px;
    margin-bottom: 18px;
}
header.heading h1 {
    margin: 0 0 6px 0;
    font-size: 22px;
    color: #40d7ed;
}
header.heading .muted {
    font-size: 15px;
    color: #b0c4d4;
}
.meta {
    display: grid;
    grid-template-columns: repeat(2, minmax(260px, 1fr));
    gap: 8px 24px;
    margin: 14px 0 22px 0;
    padding: 14px 18px;
    background: #132330;
    border: 1px solid #2c4a5e;
    border-radius: 6px;
}
h2 {
    margin: 18px 0 10px 0;
    font-size: 18px;
    color: #40d7ed;
}
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 8px;
}
th, td {
    padding: 10px 12px;
    line-height: 1.5;
    border: 1px solid #2c4a5e;
    vertical-align: top;
    text-align: left;
}
th {
    background: #132330;
    color: #40d7ed;
    font-weight: bold;
}
tr:nth-child(even) td {
    background: rgba(255, 255, 255, 0.02);
}

@media print {
    .toolbar { display: none !important; }
    html, body { background: #fff !important; color: #000 !important; }
    .page-wrap { max-width: 100%; padding: 0; }
    header.heading { border-bottom: 2px solid #000; }
    header.heading h1, h2 { color: #000 !important; }
    header.heading .muted { color: #333 !important; }
    .meta { background: #f8f9fa !important; border: 1px solid #999 !important; color: #000 !important; }
    th, td { border: 1px solid #999 !important; color: #000 !important; }
    th { background: #eaecef !important; }
}
</style>
</head>
<body>
<div class="toolbar">
    <button class="print" id="btnPrint" type="button">Cetak / Simpan PDF</button>
    <button class="close" id="btnClose" type="button">Tutup</button>
</div>
<div class="page-wrap">
    <header class="heading">
        <h1 id="title">Laporan Proyek</h1>
        <div class="muted" id="subtitle">RAB-Monitor</div>
    </header>
    <main id="content"><div class="status">Memuat data...</div></main>
</div>
<script>
window.PROJECT_PRINT_MODE = <?php echo json_encode($_GET['mode'] ?? 'projects'); ?>;
window.PROJECT_PRINT_ID = <?php echo json_encode((int)($_GET['project_id'] ?? 0)); ?>;
</script>
<script src="../js/m.proyek.print.js?v=<?php echo @filemtime(__DIR__ . '/../js/m.proyek.print.js') ?: time(); ?>"></script>
</body>
</html>
