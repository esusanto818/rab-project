<?php
require_once __DIR__ . '/../php-func/user.valid.php';
require_once __DIR__ . '/../php-func/function.all.php';
require_once __DIR__ . '/../php-class/crudClass.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    die('Sesi berakhir. Silakan login kembali.');
}

$db = new crud();
$sql = "
    SELECT c.id, c.account_code, c.account_name, c.account_type,
           c.parent_id, p.account_code AS parent_code, p.account_name AS parent_name, c.is_active
    FROM public.chart_of_accounts c
    LEFT JOIN public.chart_of_accounts p ON p.id = c.parent_id
    ORDER BY c.account_code ASC
";
$rows = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);

$typeLabels = [
    'asset'     => 'ASET (ASSET)',
    'liability' => 'LIABILITAS (LIABILITY)',
    'equity'    => 'EKUITAS (EQUITY)',
    'revenue'   => 'PENDAPATAN (REVENUE)',
    'expense'   => 'BEBAN (EXPENSE)',
];
$printedBy = htmlspecialchars($_SESSION['username'] ?? $_SESSION['login_name'] ?? 'Admin', ENT_QUOTES, 'UTF-8');
$printedAt = date('d/m/Y H:i');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Chart of Accounts (COA)</title>
<style>
    @page { size: A4 portrait; margin: 14mm; }
    * { box-sizing: border-box; }
    body { font-family: Arial, Helvetica, sans-serif; font-size: 11px; color: #1e293b; margin: 0; padding: 16px; background: #f1f5f9; }
    .sheet { max-width: 820px; margin: 0 auto; background: #ffffff; padding: 24px 28px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
    .toolbar { max-width: 820px; margin: 0 auto 12px auto; display: flex; justify-content: space-between; align-items: center; }
    .btn { background: #2563eb; color: #fff; border: none; padding: 8px 16px; border-radius: 4px; font-weight: bold; cursor: pointer; font-size: 12px; }
    .btn:hover { background: #1d4ed8; }
    .btn-close { background: #475569; margin-left: 6px; }
    .header { border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 14px; display: flex; justify-content: space-between; align-items: flex-end; }
    .header h1 { margin: 0; font-size: 18px; color: #0f172a; letter-spacing: 0.5px; }
    .header .sub { font-size: 11px; color: #475569; margin-top: 3px; }
    .meta { text-align: right; font-size: 10px; color: #475569; line-height: 1.5; }
    table { width: 100%; border-collapse: collapse; margin-top: 6px; }
    th { background: #0f172a; color: #ffffff; text-align: left; padding: 7px 8px; font-size: 10.5px; border: 1px solid #0f172a; }
    td { padding: 6px 8px; border: 1px solid #cbd5e1; vertical-align: middle; }
    tr.parent-row { background: #f8fafc; font-weight: bold; }
    .indent { padding-left: 24px; }
    .badge-active { color: #15803d; font-weight: bold; }
    .badge-inactive { color: #dc2626; font-weight: bold; }
    .footer { margin-top: 14px; font-size: 10px; color: #64748b; display: flex; justify-content: space-between; }
    @media print {
        body { background: #ffffff; padding: 0; }
        .sheet { box-shadow: none; padding: 0; max-width: 100%; }
        .toolbar { display: none; }
    }
</style>
</head>
<body>
<div class="toolbar">
    <span style="font-size:12px;color:#334155;">Pratinjau Cetak Chart of Accounts (<?= count($rows) ?> Akun)</span>
    <div>
        <button class="btn" onclick="window.print()">Cetak / Simpan PDF</button>
        <button class="btn btn-close" onclick="window.close()">Tutup</button>
    </div>
</div>

<div class="sheet">
    <div class="header">
        <div>
            <h1>DAFTAR AKUN (CHART OF ACCOUNTS)</h1>
            <div class="sub">Sistem Manajemen Proyek &amp; Akuntansi</div>
        </div>
        <div class="meta">
            <div>Dicetak oleh: <strong><?= $printedBy ?></strong></div>
            <div>Tanggal cetak: <?= $printedAt ?></div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:90px;">Kode Akun</th>
                <th>Nama Akun</th>
                <th style="width:145px;">Tipe Akun</th>
                <th style="width:180px;">Akun Induk</th>
                <th style="width:75px;text-align:center;">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="5" style="text-align:center;padding:16px;">Belum ada data akun.</td></tr>
            <?php else: ?>
                <?php foreach ($rows as $r):
                    $isParent = empty($r['parent_id']);
                    $active = ($r['is_active'] === true || $r['is_active'] === 't' || $r['is_active'] === '1' || $r['is_active'] === 1);
                    $typeKey = strtolower(trim((string)($r['account_type'] ?? '')));
                    $typeTxt = $typeLabels[$typeKey] ?? strtoupper($typeKey);
                    $parentTxt = !empty($r['parent_code'])
                        ? htmlspecialchars($r['parent_code'] . ' - ' . $r['parent_name'], ENT_QUOTES, 'UTF-8')
                        : '-';
                ?>
                <tr class="<?= $isParent ? 'parent-row' : '' ?>">
                    <td><?= htmlspecialchars($r['account_code'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="<?= $isParent ? '' : 'indent' ?>">
                        <?= $isParent ? '' : '&#8627; ' ?><?= htmlspecialchars($r['account_name'], ENT_QUOTES, 'UTF-8') ?>
                    </td>
                    <td><?= htmlspecialchars($typeTxt, ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= $parentTxt ?></td>
                    <td style="text-align:center;">
                        <span class="<?= $active ? 'badge-active' : 'badge-inactive' ?>">
                            <?= $active ? 'Aktif' : 'Nonaktif' ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="footer">
        <span>Total Akun Terdaftar: <strong><?= count($rows) ?></strong></span>
        <span>Dicetak dari Sistem ProyekGMN</span>
    </div>
</div>
</body>
</html>
