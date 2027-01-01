<?php
$B = rtrim(dirname($_SERVER["SCRIPT_NAME"]), "/");
// views/dashboard.php
// [REVISI 2026-11-24b] FIX: button theme (label tidak terbalik) + LIGHT theme aktif (warm, tanpa putih silau). Dark theme TIDAK diubah.
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
require_once __DIR__ . '/../php-class/crudClass.php';
$db = new crud();
$user_id = $_SESSION['user_id'] ?? 0;
if (!function_exists('toRoman')) {
function toRoman($num) {
$romans = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII', 'XIII', 'XIV', 'XV'];
return isset($romans[intval($num)]) ? $romans[intval($num)] : intval($num);
}
}
$mainMenus = [];
try {
$hsql = "SELECT id, upper(name) as name, seq FROM m_form_group WHERE active = true AND substring(seq,3,2)='00' AND substring(seq,1,2) IN (SELECT DISTINCT substring(g.seq,1,2) seqn FROM m_form_group g LEFT JOIN m_form_name f ON g.id = f.group_id LEFT JOIN m_user_access_menu u ON u.form_id = f.id WHERE g.active = true AND u.user_id = :user_id GROUP BY substring(g.seq,1,2)) ORDER BY seq::int";
$stmt = $db->prepare($hsql);
$stmt->execute(['user_id' => $user_id]);
$mainMenus = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) { $mainMenus = []; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
<title>Dashboard - RAB Project Monitor</title>
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = { corePlugins: { preflight: false } };
</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Orbitron:wght@500;700&family=Rajdhani:wght@500;600;700&display=swap" rel="stylesheet">
<!-- [FIX] Terapkan theme tersimpan SEBELUM render (cegah flash putih) -->
<script src="../js-func/theme.global.js"></script>
<link rel="stylesheet" type="text/css" href="../css/app-theme.css" />
<style>
#tab_evm .dash-table th { font-size: 13px !important; padding: 10px 14px !important; letter-spacing: 0.03em; }
#tab_evm .dash-table td { font-size: 14px !important; padding: 11px 14px !important; line-height: 1.45; }
#tab_evm .grid.lg\:grid-cols-2 { gap: 24px !important; }
#evm_inline_box .grid.sm\:grid-cols-5 > div { padding: 12px 14px !important; font-size: 14px !important; }
#evm_inline_box .grid.sm\:grid-cols-5 span { font-size: 12px !important; margin-bottom: 4px; }
</style>
</head>
<?php $favVer = date('YmdHis'); ?>
<link rel="shortcut icon" href="../favicon.ico?v=<?=$favVer?>" type="image/x-icon">
<link rel="icon" href="../favicon.ico?v=<?=$favVer?>" type="image/x-icon">
<link rel="apple-touch-icon" href="../favicon.ico?v=<?=$favVer?>">
<body class="dashboard-scope dashboard-page min-h-screen flex flex-col">
<!-- HEADER -->
<header class="dash-header sticky top-0 z-50 shadow-lg">
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
<div class="flex items-center justify-between h-14">
<div class="flex items-center space-x-6">
<a href="dashboard.php" class="flex items-center space-x-3 group">
<?php if (file_exists(__DIR__ . '/../assets/favicon.ico')): ?>
<img src="../assets/favicon.ico" alt="Logo" class="h-10 w-auto object-contain">
<?php else: ?>
<span class="text-xl font-normal tracking-wider" style="color: var(--text-main);">[XYZ]SYS</span>
<span class="text-base px-2 py-0.5 rounded border" style="background: var(--bg-deep); color: var(--accent); border-color: var(--border-strong);">v1.0</span>
<?php endif; ?>
</a>
<!-- Desktop Menu -->
<ul class="desktop-menu flex items-center space-x-1 sm:space-x-3 font-rajdhani text-base tracking-wider font-semibold border-l pl-4" style="border-color: var(--border-soft);">
<?php
$i = 0;
foreach ($mainMenus as $main): $i++;
$romanNum = toRoman($i);
$mainSeq = substr($main["seq"], 0, 2);
$csql = "SELECT id, upper(name) as name, seq FROM m_form_group WHERE active = true AND substring(seq,3,2)!='00' AND substring(seq,1,2) = :sub_seq AND id IN (SELECT DISTINCT g.id FROM m_form_group g LEFT JOIN m_form_name f ON g.id = f.group_id LEFT JOIN m_user_access_menu u ON u.form_id = f.id WHERE g.active = true AND f.active = true AND u.user_id = :user_id) ORDER BY seq::int";
$cStmt = $db->prepare($csql); $cStmt->execute(['sub_seq' => $mainSeq, 'user_id' => $user_id]);
$childGroups = $cStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
$hasChildren = count($childGroups) > 0;
?>
<li class="nav-item h-14 flex items-center">
<a href="#" class="nav-link py-2 px-4 font-normal text-xl flex items-center gap-1 rounded whitespace-nowrap">
<?= $romanNum . '. ' . strtoupper(htmlspecialchars($main['name'])); ?>
</a>
<?php if ($hasChildren): ?>
<div class="dropdown-menu rounded-b-xl shadow-2xl p-4 text-xl font-normal">
<div class="menu-wrap">
<?php foreach ($childGroups as $child):
$fsql = "SELECT f.id, upper(f.title) as title, f.php_url FROM m_form_name f LEFT JOIN m_user_access_menu u ON u.form_id = f.id WHERE f.active = true AND group_id = :group_id AND u.id IS NOT NULL AND u.user_id = :user_id ORDER BY seq::int";
$fStmt = $db->prepare($fsql); $fStmt->execute(['group_id' => $child["id"], 'user_id' => $user_id]);
$formItems = $fStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
?>
<div class="menu-column">
<h3><?= htmlspecialchars($child['name']); ?></h3>
<ul>
<?php foreach ($formItems as $item): ?>
<li><a href="router?id=<?= $item['id']; ?>" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars($item['title']); ?></a></li>
<?php endforeach; ?>
</ul>
</div>
<?php endforeach; ?>
</div>
</div>
<?php endif; ?>
</li>
<?php endforeach; ?>
</ul>
</div>
<!-- KANAN -->
<div class="flex items-center space-x-3 text-base">
<!-- [FIX] Button theme: label = theme AKTIF (tidak terbalik), ikon dinamis -->
<button id="theme_toggle_btn" type="button" onclick="toggleTheme()" class="theme-toggle-btn" title="Ganti tema">
<span id="theme_icon">☀️</span>
<span id="theme_lbl"></span>
</button>
<span class="hidden sm:inline" style="color: var(--text-sub);">User: <strong style="color: var(--accent);"><?= htmlspecialchars($_SESSION['username'] ?? 'Administrator'); ?></strong></span>
<a id="header_logout" href="logout.php" class="btn-logout px-2.5 py-1 rounded transition">Logout</a>
<div class="relative">
<button id="hamburger_btn" class="items-center justify-center w-10 h-10 rounded-lg border transition" data-role="hamburger-trigger" aria-label="Menu" aria-haspopup="true" aria-expanded="false" onclick="toggleMobileMenu(event)">
<svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
</button>
<div id="mobile_dropdown" class="hidden absolute right-0 top-full mt-2 w-60 rounded-xl shadow-2xl py-2 z-50 font-rajdhani text-lg">
<a href="project.progress.m.php" class="block px-4 py-2.5">📊 [M] Project Progress</a>
<a href="stock.card.m.php" class="block px-4 py-2.5">📦 Stock Card Mobile</a>
<a href="logout.php" class="block px-4 py-2.5" style="color: var(--text-sub);">🚪 Logout</a>
</div>
</div>
</div>
</div>
</div>
</header>
<!-- MAIN -->
<main class="flex-1 max-w-7xl w-full mx-auto p-4 sm:p-6 space-y-6">
<!-- TITLE BAR -->
<div class="dash-card p-4 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
<div>
<h1 class="text-3xl font-medium tracking-wide font-rajdhani uppercase" style="color: var(--text-main);">RAB-PROJECT MONITORING DASHBOARD</h1>
<p class="text-base" style="color: var(--text-sub);">Monitoring Proyek, Arus Kas, Inventory & Profitabilitas Real-time</p>
</div>
<div class="flex items-center space-x-3 w-full sm:w-auto">
<label for="project_select" class="text-base whitespace-nowrap" style="color: var(--text-sub);">Filter Proyek:</label>
<select id="project_select" onchange="onProjectChange(this.value)" class="dash-select text-base rounded-lg p-2 w-full sm:w-64">
<option value="0">Loading proyek...</option>
</select>
</div>
</div>
<!-- TAB BAR -->
<div class="dash-card flex flex-wrap gap-2 p-3" role="tablist">
<button type="button" class="tab-btn active" id="tabbtn_ringkasan" data-tab="ringkasan">Ringkasan Proyek</button>
<button type="button" class="tab-btn" id="tabbtn_keuangan" data-tab="keuangan">Keuangan</button>
<button type="button" class="tab-btn" id="tabbtn_material" data-tab="material">Material &amp; RAB</button>
</div>
<!-- TAB 1: RINGKASAN -->
<section id="tab_ringkasan" class="tab-panel active space-y-6">
<div class="dash-card p-4">
<div class="flex flex-wrap justify-between items-center pb-3 border-b mb-3 gap-2" style="border-color: var(--border-soft);">
<h2 class="text-base font-bold uppercase tracking-wider font-rajdhani" style="color: var(--accent);">📊 Matriks Kinerja EVM, Adendum/VO &amp; Retensi Lintas Proyek</h2>
<div class="flex flex-wrap gap-2 text-xs">
<button type="button" onclick="openEvmSub('scurve')" id="subbtn_scurve" class="btn-accent px-2.5 py-1 rounded">📈 Kurva-S</button>
<button type="button" onclick="openEvmSub('gantt')" id="subbtn_gantt" class="btn-accent px-2.5 py-1 rounded">📅 Gantt Chart</button>
<button type="button" onclick="openEvmSub('evm')" id="subbtn_evm" class="btn-accent px-2.5 py-1 rounded">⚖️ EVM &amp; Cashflow</button>
<button type="button" onclick="openEvmSub('vo')" id="subbtn_vo" class="btn-accent px-2.5 py-1 rounded">📑 Adendum/VO &amp; Retensi</button>
</div></div>
<div class="overflow-x-auto max-h-72 overflow-y-auto"><table class="w-full text-left text-sm dash-table">
<thead class="border-b sticky top-0" style="background: var(--bg-card); border-color: var(--border-soft);"><tr><th class="pb-2">Proyek</th><th class="pb-2 text-right">Kontrak/BAC</th><th class="pb-2 text-center">Progres</th><th class="pb-2 text-right">Earned Value</th><th class="pb-2 text-right">Actual Cost</th><th class="pb-2 text-center">SPI</th><th class="pb-2 text-center">CPI</th><th class="pb-2 text-right">VO Approved</th><th class="pb-2 text-right">Retensi Held</th></tr></thead>
<tbody id="evm_tbody" class="divide-y font-mono" style="color: var(--text-main);"><tr><td colspan="9" class="py-4 text-center">Memuat data EVM...</td></tr></tbody>
</table></div></div>
<div id="evm_inline_box" class="dash-card p-4"><div class="text-xs" style="color:var(--text-sub);">Pilih tombol <b>Kurva-S</b>, <b>Gantt Chart</b>, <b>EVM &amp; Cashflow</b>, atau <b>Adendum/VO &amp; Retensi</b> di atas untuk menampilkan detail langsung di sini.</div></div>
<div class="dash-card p-4 mt-4" id="gl_recon_panel">
  <div class="flex flex-wrap justify-between items-center pb-3 border-b mb-3 gap-2" style="border-color: var(--border-soft);">
    <div>
      <h2 class="text-base font-bold uppercase tracking-wider font-rajdhani" style="color: var(--accent);">⚖️ Rekonsiliasi Biaya Proyek (Dashboard vs General Ledger)</h2>
      <p class="text-xs" style="color: var(--text-sub);">Memastikan seluruh biaya Material, Subkon, dan Kas Kecil Proyek cocok 100% dengan mutasi Beban/WIP di Buku Besar (GL).</p>
    </div>
    <button type="button" onclick="loadGlReconciliation()" class="btn-accent px-3 py-1 rounded text-xs font-bold">🔄 Refresh Rekonsiliasi</button>
  </div>
  <div class="p-3 rounded-xl mb-3 border" style="background:var(--bg-inner);border-color:var(--border-soft);height:240px;"><canvas id="gl_recon_line_chart"></canvas></div>
  <div class="overflow-x-auto max-h-64 overflow-y-auto">
    <table class="w-full text-sm dash-table">
      <thead class="border-b sticky top-0" style="background: var(--bg-card); border-color: var(--border-soft);">
        <tr>
          <th class="py-2 text-left">Proyek</th>
          <th class="py-2 text-right">Material</th>
          <th class="py-2 text-right">Subkon</th>
          <th class="py-2 text-right">Kas Kecil / Lain</th>
          <th class="py-2 text-right">Total Dashboard</th>
          <th class="py-2 text-right">Total Biaya di GL</th>
          <th class="py-2 text-right">Selisih</th>
          <th class="py-2 text-center">Status Audit</th>
        </tr>
      </thead>
      <tbody id="gl_recon_tbody" class="divide-y font-mono">
        <tr><td colspan="8" class="py-4 text-center font-sans">Memuat rekonsiliasi GL...</td></tr>
      </tbody>
    </table>
  </div>
</div>
<div class="dash-card p-4" id="health_panel">
<div class="pb-3 border-b mb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1" style="border-color: var(--border-soft);">
<h2 class="text-base font-bold uppercase tracking-wider font-rajdhani" style="color: var(--accent);">🩺 Kesehatan Proyek (Progres vs Pemakaian Biaya)</h2>
<span class="text-[11px]" id="health_legend" style="color: var(--text-sub);">Klik kartu untuk analisis AI</span>
</div>
<div id="health_cards" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3 max-h-96 overflow-y-auto no-scrollbar">
<div class="text-center text-xs py-4 col-span-full" style="color: var(--text-sub);">Memuat kesehatan proyek...</div>
</div>
<div id="health_reco" class="mt-3"></div>
</div>
<div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
<div class="dash-card p-4">
<div class="pb-3 border-b mb-3" style="border-color: var(--border-soft);">
<h2 class="text-base font-bold uppercase tracking-wider font-rajdhani" style="color: var(--text-sub);">⚡ Action Center (Butuh Tindakan)</h2>
</div>
<ul class="space-y-2 text-sm max-h-72 overflow-y-auto no-scrollbar" id="action_list">
<li class="text-center text-xs py-4" style="color: var(--text-sub);">Memuat indikator...</li>
</ul>
</div>
<div class="dash-card p-4">
<div class="pb-3 border-b mb-3" style="border-color: var(--border-soft);">
<h2 class="text-base font-bold uppercase tracking-wider font-rajdhani" style="color: var(--accent);">🎯 Milestone Task Proyek (14 Hari &amp; Terlambat)</h2>
</div>
<div class="space-y-2 max-h-48 overflow-y-auto no-scrollbar" id="milestone_list">
<div class="text-center text-xs py-4" style="color: var(--text-sub);">Memuat milestone...</div>
</div>
</div>
</div>
<div class="dash-card p-4">
<div class="pb-3 border-b mb-3" style="border-color: var(--border-soft);">
<h2 class="text-base font-bold uppercase tracking-wider font-rajdhani" style="color: var(--accent);">📊 Profitabilitas Proyek (Biaya Riil vs Tertagih)</h2>
</div>
<div class="overflow-x-auto max-h-64 no-scrollbar">
<table class="w-full text-left text-sm dash-table">
<thead class="border-b sticky top-0" style="border-color: var(--border-soft);">
<tr><th class="pb-2">Proyek</th><th class="pb-2 text-right">Progres</th><th class="pb-2 text-right">Kontrak (DPP)</th><th class="pb-2 text-right">Tertagih (DPP)</th><th class="pb-2 text-right">Biaya Riil</th><th class="pb-2 text-right">Biaya/Kontrak</th><th class="pb-2 text-right">Margin</th></tr>
</thead>
<tbody id="profit_tbody" class="divide-y font-mono" style="color: var(--text-main);">
<tr><td colspan="7" class="py-4 text-center text-xs" style="color: var(--text-sub);">Memuat...</td></tr>
</tbody>
</table>
</div>
</div>

<!-- KONTROL PROYEK TERPADU DI RINGKASAN -->
<div id="tab_evm" class="space-y-6">
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
<div class="kpi-card" style="border-left: 4px solid var(--accent);"><div class="text-base uppercase font-bold tracking-wider" style="color: var(--text-sub);">📈 Total Earned Value (EV)</div><div class="text-xl font-bold font-mono mt-2" id="evm_kpi_ev" style="color: var(--accent);">Rp 0</div><div class="text-[10px] mt-1" id="evm_kpi_bac" style="color: var(--text-sub);">BAC: Rp 0</div></div>
<div class="kpi-card" style="border-left: 4px solid var(--accent-2);"><div class="text-base uppercase font-bold tracking-wider" style="color: var(--text-sub);">💳 Total Actual Cost (AC)</div><div class="text-xl font-bold font-mono mt-2" id="evm_kpi_ac" style="color: var(--accent-2);">Rp 0</div><div class="text-[10px] mt-1" style="color: var(--text-sub);">Biaya material, subkon &amp; proyek</div></div>
<div class="kpi-card" style="border-left: 4px solid var(--text-main);"><div class="text-base uppercase font-bold tracking-wider" style="color: var(--text-sub);">⚡ Rata-rata SPI / CPI</div><div class="text-xl font-bold font-mono mt-2" id="evm_kpi_idx" style="color: var(--text-main);">0.00 / 0.00</div><div class="text-[10px] mt-1" style="color: var(--text-sub);">Proyek berstatus Berjalan (&ge; 1.00 sehat)</div></div>
<div class="kpi-card" style="border-left: 4px solid #a78bfa;"><div class="text-base uppercase font-bold tracking-wider" style="color: var(--text-sub);">🔒 Retensi Tertahan &amp; VO</div><div class="text-xl font-bold font-mono mt-2" id="evm_kpi_ret" style="color: #a78bfa;">Rp 0</div><div class="text-[10px] mt-1" id="evm_kpi_vo" style="color: var(--text-sub);">VO Disetujui: Rp 0</div></div>
</div>

</div>
</section>
<!-- TAB 2: KEUANGAN -->
<section id="tab_keuangan" class="tab-panel space-y-6">
<div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
<div class="dash-card p-4">
<div class="pb-3 border-b mb-3" style="border-color: var(--border-soft);">
<h2 class="text-base font-bold uppercase tracking-wider font-rajdhani" style="color: var(--text-main);">Financial Aging Analysis (Umur Piutang & Hutang)</h2>
</div>
<div class="overflow-x-auto no-scrollbar">
<table class="w-full text-left text-[11px] dash-table">
<thead><tr class="border-b font-semibold text-[10px] uppercase tracking-wider" style="border-color: var(--border-soft); color: var(--text-sub);">
<th class="pb-2">Kategori</th><th class="pb-2 text-right">&lt;30 HARI</th><th class="pb-2 text-right">31-60 HARI</th><th class="pb-2 text-right">61-90 HARI</th><th class="pb-2 text-right">&gt;90 HARI</th><th class="pb-2 text-right">TOTAL</th>
</tr></thead>
<tbody id="aging_tbody" class="divide-y font-mono text-[11px]" style="color: var(--text-main);">
<tr><td colspan="6" class="py-4 text-center font-sans" style="color: var(--text-sub);">Memuat data aging...</td></tr>
</tbody>
</table>
</div>
</div>
<div class="dash-card p-4">
<div class="pb-3 border-b mb-3" style="border-color: var(--border-soft);">
<h2 class="text-base font-bold uppercase tracking-wider font-rajdhani" style="color: var(--text-main);">💰 Invoice Pipeline & Proyeksi Kas Masuk</h2>
</div>
<div class="grid grid-cols-2 gap-3">
<div class="kpi-card" style="border-left: 4px solid var(--text-sub);"><div class="text-[10px] uppercase" style="color: var(--text-sub);">Jatuh Tempo (Overdue)</div><div class="text-lg font-bold font-mono mt-1" id="pip_overdue_val" style="color: var(--text-sub);">Rp 0</div><div class="text-[10px]" id="pip_overdue_cnt" style="color: var(--text-sub);">0 invoice</div></div>
<div class="kpi-card" style="border-left: 4px solid var(--accent);"><div class="text-[10px] uppercase" style="color: var(--text-sub);">Belum Bayar (Aktif)</div><div class="text-lg font-bold font-mono mt-1" id="pip_unpaid_val" style="color: var(--accent);">Rp 0</div><div class="text-[10px]" id="pip_unpaid_cnt" style="color: var(--text-sub);">0 invoice</div></div>
<div class="kpi-card" style="border-left: 4px solid var(--text-main);"><div class="text-[10px] uppercase" style="color: var(--text-sub);">Terbayar Sebagian</div><div class="text-lg font-bold font-mono mt-1" id="pip_partial_val" style="color: var(--text-main);">Rp 0</div><div class="text-[10px]" id="pip_partial_cnt" style="color: var(--text-sub);">0 invoice</div></div>
<div class="kpi-card" style="border-left: 4px solid var(--accent-2);"><div class="text-[10px] uppercase" style="color: var(--text-sub);">Lunas (Closed)</div><div class="text-lg font-bold font-mono mt-1" id="pip_paid_cnt" style="color: var(--accent-2);">0 invoice</div><div class="text-[10px]" style="color: var(--text-sub);">Selesai</div></div>
</div>
</div>
</div>
<div class="grid grid-cols-1 lg:grid-cols-3 gap-4" id="extra_row">
<div class="kpi-card" style="border-left: 4px solid var(--accent);">
<div class="text-base uppercase font-bold tracking-wider" style="color: var(--text-sub);">🏦 Saldo Kas &amp; Bank</div>
<div class="text-xl font-bold font-mono mt-2" id="extra_cash" style="color: var(--accent);">Rp 0</div>
<div class="text-[10px] mt-1" style="color: var(--accent-2);">Dari jurnal terposting (semua proyek)</div>
</div>
<div class="kpi-card" style="border-left: 4px solid var(--text-main);">
<div class="text-base uppercase font-bold tracking-wider" style="color: var(--text-sub);">🧾 PPN Bulan Ini <span id="extra_ppn_period" class="text-xs"></span></div>
<div class="text-xl font-bold font-mono mt-2" id="extra_ppn" style="color: var(--text-main);">Rp 0</div>
<div class="text-[10px] mt-1" id="extra_ppn_sub" style="color: var(--text-main);">Keluaran - Masukan</div>
</div>
<div class="kpi-card" style="border-left: 4px solid var(--accent-2);" id="extra_subcon_card">
<div class="text-base uppercase font-bold tracking-wider" style="color: var(--text-sub);">👷 Subkontraktor</div>
<div class="text-xl font-bold font-mono mt-2" id="extra_subcon" style="color: var(--accent-2);">Rp 0</div>
<div class="text-[10px] mt-1" id="extra_subcon_sub" style="color: var(--accent-2);">Sisa hutang prestasi</div>
</div>
</div>
<div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
<div class="dash-card p-4">
<div class="flex justify-between items-center pb-3 border-b mb-3" style="border-color: var(--border-soft);">
<h2 class="text-base font-bold uppercase tracking-wider font-rajdhani" style="color: var(--accent);">Performa Keuangan (Bulanan)</h2>
<select id="fin_year_select" onchange="loadFinancialPerformance()" class="dash-select text-[10px] rounded px-2 py-0.5">
<option value="2026" selected>2026</option><option value="2025">2025</option>
</select>
</div>
<div class="relative w-full h-52">
<canvas id="finChartCanvas"></canvas>
<div id="fin_empty" class="hidden absolute inset-0 flex items-center justify-center text-center px-6 text-[11px] font-sans pointer-events-none" style="color: var(--text-sub);"></div>
</div>
</div>
  <div class="dash-card p-4">
  <!--
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center pb-3 border-b mb-3 gap-2" style="border-color: var(--border-soft);">
      <div>
        <h2 class="text-base font-bold uppercase tracking-wider font-rajdhani" style="color: var(--accent);">Rate Kurs Pajak (KMK)</h2>
        <div class="flex items-center gap-2 mt-1">
          <span id="kmk_badge" class="text-[9px] border px-1.5 py-0.5 rounded inline-block" style="background: var(--bg-deep); color: var(--accent); border-color: var(--border-strong);">Memuat...</span>
          <span id="kmk_valid_date" class="text-[11px]" style="color: var(--text-main);"></span>
        </div>
      </div>
      <div class="flex items-center space-x-2 w-full sm:w-auto">
        <div class="relative w-36 sm:w-40 shrink-0">
          <input type="text" id="search_tax_currency" onkeyup="filterTaxRates()" placeholder="Cari mata uang..." class="dash-input box-border w-full text-[11px] rounded px-2.5 py-1 pl-7 placeholder-slate-500">
          <svg class="w-3.5 h-3.5 absolute left-2 top-1.5" style="color: var(--text-sub);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
        </div>
        <button id="btn_sync_tax" onclick="syncTaxRates()" class="btn-accent text-[10px] px-2 py-1 rounded transition whitespace-nowrap">Update Kurs</button>
      </div>
    </div> -->

    <div class="pb-3 border-b mb-3" style="border-color: var(--border-soft);">
    <h2 class="text-base font-bold uppercase tracking-wider font-rajdhani mb-2" style="color: var(--accent);">Rate Kurs Pajak (KMK)</h2>
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2">
        <div class="flex items-center gap-2">
            <span id="kmk_badge" class="text-[9px] border px-1.5 py-0.5 rounded inline-block" style="background: var(--bg-deep); color: var(--accent); border-color: var(--border-strong);">Memuat...</span>
            <span id="kmk_valid_date" class="text-[11px]" style="color: var(--text-main);"></span>
        </div>
        <div class="flex items-center space-x-2 w-full sm:w-auto">
            <div class="relative w-36 sm:w-40 shrink-0">
                <input type="text" id="search_tax_currency" onkeyup="filterTaxRates()" placeholder="Cari mata uang..." class="dash-input box-border w-full text-[11px] rounded px-2.5 py-1 pl-7 placeholder-slate-500">
                <svg class="w-3.5 h-3.5 absolute left-2 top-1.5" style="color: var(--text-sub);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            </div>
            <button id="btn_sync_tax" onclick="syncTaxRates()" class="btn-accent text-[10px] px-2 py-1 rounded transition whitespace-nowrap">Update Kurs</button>
        </div>
    </div>
    </div>
    <div class="p-2.5 rounded-lg mb-3 border" style="background:var(--bg-inner);border-color:var(--border-soft);">
  <div class="flex justify-between items-center mb-1.5 text-[11px]">
    <span class="font-bold" style="color:var(--accent);">📈 Tren Kurs Pajak (<span id="tax_chart_cur_lbl">USD</span>) per Tgl SKEP</span>
    <select id="tax_chart_cur_sel" onchange="loadTaxRateHistory(this.value)" class="dash-select text-[10px] rounded px-2 py-0.5">
      <option value="USD" selected>USD</option><option value="EUR">EUR</option><option value="SGD">SGD</option>
      <option value="JPY">JPY</option><option value="CNY">CNY</option><option value="AUD">AUD</option><option value="GBP">GBP</option>
    </select>
  </div>
  <div class="relative w-full h-36"><canvas id="taxRateLineCanvas"></canvas></div>
</div>
<div class="max-h-40 overflow-y-auto no-scrollbar">
    <table class="w-full text-left text-[13px] dash-table">
    <thead class="sticky top-0">
    <tr><th class="p-1.5">Mata Uang</th><th class="p-1.5 text-right">Kurs (IDR)</th><th class="p-1.5 text-center">Ubah</th></tr>
    </thead>
<tbody id="tax_rate_tbody" class="divide-y text-[12px]" style="color: var(--text-main);">
<tr><td colspan="3" class="p-3 text-center" style="color: var(--text-sub);">Memuat data kurs pajak...</td></tr>
</tbody>
</table>
</div>
</div>
</div>
</section>
<!-- TAB 3: MATERIAL -->
<section id="tab_material" class="tab-panel space-y-6">
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
<div class="kpi-card" style="border-left: 4px solid var(--accent);">
<div class="text-base uppercase font-bold tracking-wider flex items-center gap-1.5" style="color: var(--text-sub);">
<svg class="w-4 h-4 flex-shrink-0" style="color: var(--accent);" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
<span>Total Budget RAB</span>
</div>
<div class="text-xl font-bold font-mono mt-2" id="kpi_total_budget" style="color: var(--text-main);">Rp 0</div>
<div class="text-[10px] mt-1" style="color: var(--accent-2);">Alokasi Anggaran Disetujui</div>
</div>
<div class="kpi-card" style="border-left: 4px solid var(--accent-2);">
<div class="text-base uppercase font-bold tracking-wider flex items-center gap-1.5" style="color: var(--text-sub);">
<svg class="w-4 h-4 flex-shrink-0" style="color: var(--accent-2);" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
<span>Material Out (Realisasi)</span>
</div>
<div class="text-xl font-bold font-mono mt-2" id="kpi_material_out" style="color: var(--accent-2);">Rp 0</div>
<div class="text-[10px] mt-1" style="color: var(--accent-2);">Total Pemakaian Material</div>
</div>
<div class="kpi-card" style="border-left: 4px solid var(--text-main);">
<div class="text-base uppercase font-bold tracking-wider flex items-center gap-1.5" style="color: var(--text-sub);">
<svg class="w-4 h-4 flex-shrink-0" style="color: var(--text-main);" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
<span>Sisa Budget</span>
</div>
<div class="text-xl font-bold font-mono mt-2" id="kpi_sisa_budget" style="color: var(--text-main);">Rp 0</div>
<div class="text-[10px] mt-1" style="color: var(--text-main);">Sisa Anggaran Material</div>
</div>
<div class="kpi-card" style="border-left: 4px solid var(--text-sub);">
<div class="text-base uppercase font-bold tracking-wider flex items-center gap-1.5" style="color: var(--text-sub);">
<svg class="w-4 h-4 flex-shrink-0" style="color: var(--text-sub);" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 3.055A9.003 9.003 0 1020.945 13H11V3.055z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"></path></svg>
<span>Persentase Penyerapan</span>
</div>
<div class="text-xl font-bold font-mono mt-2" id="kpi_usage_pct" style="color: var(--text-sub);">0.00%</div>
<div class="text-[10px] mt-1" id="kpi_status_label" style="color: var(--text-sub);">Status Penyerapan</div>
</div>
</div>
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
<div class="dash-card p-4 lg:col-span-4">
<h3 class="text-base font-bold uppercase tracking-wider mb-2 font-rajdhani text-center" style="color: var(--accent);">Distribusi Status Penyerapan</h3>
<div class="relative w-full h-56 flex items-center justify-center"><canvas id="doughnutChartCanvas"></canvas></div>
</div>
<div class="dash-card p-4 lg:col-span-8">
<h3 class="text-base font-bold uppercase tracking-wider mb-2 font-rajdhani" style="color: var(--accent);">Top Material Out vs Budget Qty</h3>
<div class="relative w-full h-56"><canvas id="barMaterialCanvas"></canvas></div>
</div>
</div>
<div class="dash-card p-4">
<div class="flex justify-between items-center mb-4">
<h3 class="text-base font-bold uppercase tracking-wider font-rajdhani" style="color: var(--accent);">Rincian Penggunaan Material Out Proyek</h3>
<span class="text-base" id="table_count_label" style="color: var(--text-sub);">Total Material: 0 Item</span>
</div>
<div class="overflow-x-auto">
<table class="w-full text-left text-sm dash-table">
<thead>
<tr>
<th class="p-3 text-base">Nama / Kode Material</th>
<th class="p-3 text-base text-center">Satuan</th>
<th class="p-3 text-base text-right">Budget Qty</th>
<th class="p-3 text-base text-right">Total Budget</th>
<th class="p-3 text-base text-right">Material Out</th>
<th class="p-3 text-base text-right">Total Realisasi</th>
<th class="p-3 text-base text-right">Sisa Qty</th>
<th class="p-3 text-base text-center">% Terpakai</th>
<th class="p-3 text-base text-center">Status</th>
</tr>
</thead>
<tbody id="material_tbody" class="divide-y font-mono" style="color: var(--text-main);">
<tr><td colspan="9" class="p-4 text-center" style="color: var(--text-sub);">Memuat data material proyek...</td></tr>
</tbody>
</table>
</div>
</div>
<div id="evm_inline_panel" class="dash-card p-4"></div>
</section>

</main>
<!-- JAVASCRIPT -->
<script>
const API_ENDPOINT = '../php-crud/dashboardCRD.php';
let currentProjectId = 0;
let finChart = null, doughnutChart = null, barMaterialChart = null;
let globalTaxRates = [];

/* ===== [FIX] THEME ENGINE (label tidak terbalik) ===== */
function cssVar(name) {
  return getComputedStyle(document.documentElement).getPropertyValue(name).trim();
}
/*
function updateThemeUI(theme) {
  const icon = document.getElementById('theme_icon');
  const lbl = document.getElementById('theme_lbl');
  if (!icon || !lbl) return;
  // Ikon menunjukkan tema AKTIF, label tetap "Ganti Tema (Light / Dark)"
  if (theme === 'light') { icon.textContent = '🌙'; }
  else { icon.textContent = '☀️'; }
  // Label tidak berubah, tetap "Ganti Tema (Light / Dark)"
}
*/
function toggleTheme() {
  if (!window.AppTheme) {
    console.error('[Theme] AppTheme tidak tersedia.');
    return;
  }
  window.AppTheme.toggle();
}

function updateThemeUI(theme) {
  const icon = document.getElementById('theme_icon');
  const lbl = document.getElementById('theme_lbl');
  if (!icon || !lbl) return;
  // Ikon menunjukkan tema AKTIF, label tetap "Ganti Tema (Light / Dark)"
  if (theme === 'light') { icon.textContent = '🌙'; }
  else { icon.textContent = '☀️'; }
  // Label tidak berubah, tetap "Ganti Tema (Light / Dark)"
}
if (window.AppTheme) {
  window.AppTheme.onChange(function(theme) {
    updateThemeUI(theme);
    rethemeCharts();
  });
}

function rethemeCharts() {
  const tick = cssVar('--text-sub'), grid = cssVar('--border-soft');
  const acc = cssVar('--accent'), acc2 = cssVar('--accent-2'), sub = cssVar('--text-sub'), main = cssVar('--text-main');
  if (finChart) {
    finChart.data.datasets[0].backgroundColor = acc;
    finChart.data.datasets[1].backgroundColor = sub;
    finChart.options.plugins.legend.labels.color = tick;
    finChart.options.scales.x.ticks.color = tick; finChart.options.scales.x.grid.color = grid;
    finChart.options.scales.y.ticks.color = tick; finChart.options.scales.y.grid.color = grid;
    finChart.update();
  }
  if (doughnutChart) {
    doughnutChart.data.datasets[0].backgroundColor = [acc, main, sub];
    doughnutChart.options.plugins.legend.labels.color = tick;
    doughnutChart.update();
  }
  if (barMaterialChart) {
    barMaterialChart.data.datasets[0].backgroundColor = acc;
    barMaterialChart.data.datasets[1].backgroundColor = acc2;
    barMaterialChart.options.plugins.legend.labels.color = tick;
    barMaterialChart.options.scales.x.ticks.color = tick; barMaterialChart.options.scales.x.grid.color = grid;
    barMaterialChart.options.scales.y.ticks.color = tick; barMaterialChart.options.scales.y.grid.color = grid;
    barMaterialChart.update();
  }
}
// Sinkronkan label button dengan theme yang sudah di-set di <head>
updateThemeUI(document.documentElement.getAttribute('data-theme') || 'dark');

const formatIDR = (num) => 'Rp ' + Number(num || 0).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const formatNum = (num) => Number(num || 0).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const fmtRp = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
const esc = (v) => String(v == null ? '' : v).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
async function apiFetch(url, opts = {}) {
const res = await fetch(url, opts);
if (res.status === 401) { alert('Sesi berakhir. Silakan login kembali.'); location.href = 'login.php'; throw new Error('401'); }
if (!res.ok) throw new Error("HTTP " + res.status + " " + res.statusText);
let json;
try { json = await res.json(); } catch (e) { throw new Error("Respons bukan JSON dari server."); }
if (json === null || typeof json !== 'object') throw new Error("Format respons server tidak valid.");
return json;
}
/* MOBILE */
function toggleMobileMenu(ev) {
if (ev) ev.stopPropagation();
const m = document.getElementById('mobile_dropdown');
const b = document.getElementById('hamburger_btn');
m.classList.toggle('hidden');
b.setAttribute('aria-expanded', String(!m.classList.contains('hidden')));
}
document.addEventListener('click', function (event) {
const menu = document.getElementById('mobile_dropdown');
const btn = document.getElementById('hamburger_btn');
if (!menu || !btn) return;
if (!menu.classList.contains('hidden') && !menu.contains(event.target) && !btn.contains(event.target)) {
menu.classList.add('hidden');
btn.setAttribute('aria-expanded', 'false');
}
});
document.querySelectorAll('#mobile_dropdown a').forEach(a => a.addEventListener('click', () => document.getElementById('mobile_dropdown').classList.add('hidden')));
if (navigator.maxTouchPoints > 0 || /Android|iPhone|iPad|iPod/i.test(navigator.userAgent)) {
document.body.classList.add('is-mobile-hw');
}
/* MEGA MENU */
function closeAllDropdowns(except) {
document.querySelectorAll('.dropdown-menu.open').forEach(d => { if (d !== except) d.classList.remove('open'); });
}
function positionDropdown(li, dd) {
dd.style.left = '0px';
const rect = dd.getBoundingClientRect();
const vw = document.documentElement.clientWidth;
let shift = 0;
if (rect.right > vw - 8) shift = (vw - 8) - rect.right;
if (rect.left + shift < 8) shift = 8 - rect.left;
dd.style.left = shift + 'px';
}
function initMegaMenu() {
document.querySelectorAll('.nav-item').forEach(li => {
const dd = li.querySelector('.dropdown-menu');
if (!dd) return;
li.addEventListener('mouseenter', () => { closeAllDropdowns(dd); dd.classList.add('open'); positionDropdown(li, dd); });
li.addEventListener('mouseleave', () => dd.classList.remove('open'));
li.addEventListener('focusin',  () => { closeAllDropdowns(dd); dd.classList.add('open'); positionDropdown(li, dd); });
li.addEventListener('focusout', (e) => { if (!li.contains(e.relatedTarget)) dd.classList.remove('open'); });
});
document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeAllDropdowns(null); });
}
document.addEventListener('DOMContentLoaded', () => { initDashboard(); });
/* TAB ENGINE */
const TAB_LOADERS = {
ringkasan: () => { loadProjectHealth(); loadActionCenter(); loadMilestones(); loadProfitability(); loadEvmOverview(); },
keuangan:  () => { if (!globalTaxRates.length) loadTaxRates(); loadTaxRateHistory(); loadFinancialAging(); loadInvoicePipeline(); loadExtra(); loadFinancialPerformance(); },
material:  () => { loadMaterialMonitoring(); },
};
const TAB_CHARTS = { keuangan: () => [finChart], material: () => [doughnutChart, barMaterialChart] };
const tabDirty = { ringkasan: true, keuangan: true, material: true };
let activeTab = 'ringkasan';
function tabFromHash() {
const h = (location.hash || '').replace('#', '');
return TAB_LOADERS[h] ? h : 'ringkasan';
}
function switchTab(name, skipHash) {
if (!TAB_LOADERS[name]) name = 'ringkasan';
activeTab = name;
document.querySelectorAll('.tab-btn').forEach(b => {
const on = b.getAttribute('data-tab') === name;
b.classList.toggle('active', on);
b.setAttribute('aria-selected', on ? 'true' : 'false');
b.tabIndex = on ? 0 : -1;
});
document.querySelectorAll('.tab-panel').forEach(p => p.classList.toggle('active', p.id === 'tab_' + name));
if (!skipHash && location.hash !== '#' + name) history.replaceState(null, '', '#' + name);
if (tabDirty[name]) {
tabDirty[name] = false;
TAB_LOADERS[name]();
} else if (TAB_CHARTS[name]) {
TAB_CHARTS[name]().forEach(c => { if (c) c.resize(); });
}
}
function refreshDashboard() {
Object.keys(tabDirty).forEach(k => { tabDirty[k] = true; });
switchTab(activeTab, true);
}
document.querySelectorAll('.tab-btn').forEach(btn => {
btn.addEventListener('click', () => switchTab(btn.getAttribute('data-tab')));
});
window.addEventListener('hashchange', () => { const t = tabFromHash(); if (t !== activeTab) switchTab(t, true); });
async function initDashboard() {
await loadProjects();
initMegaMenu();
switchTab(tabFromHash(), true);
}
async function loadProjects() {
try {
const json = await apiFetch(`${API_ENDPOINT}?action=get_projects`);
const select = document.getElementById('project_select');
if (json.success && json.data.length > 0) {
select.innerHTML = '<option value="0">-- Semua Proyek --</option>' + json.data.map(p => `<option value="${p.id}">${p.project_name}</option>`).join('');
} else { select.innerHTML = '<option value="0">Tidak ada proyek</option>'; }
} catch (err) { console.error('Error load projects:', err); }
}
function onProjectChange(val) {
currentProjectId = parseInt(val) || 0;
refreshDashboard();
}
/* LOADERS */
async function loadFinancialAging() {
const tbody = document.getElementById('aging_tbody');
const showMsg = (msg) => { tbody.innerHTML = `<tr><td colspan="6" class="p-3 text-center font-sans" style="color: var(--text-sub);">${msg}</td></tr>`; };
try {
const json = await apiFetch(`${API_ENDPOINT}?action=read_financial_aging&project_id=${currentProjectId}`);
if (!json.success) { showMsg(json.message || 'Gagal memuat data aging.'); return; }
const ar = json.ar, ap = json.ap;
const row = (label, labelColor, d, totalColor) => `
<tr class="hover:bg-[#4a4960]/50 transition">
<td class="py-2.5 font-sans font-semibold" style="color:${labelColor};">${label}<span class="block text-[9px] font-normal" style="color: var(--text-sub);">${d.count} invoice outstanding</span></td>
<td class="py-2.5 text-right" style="color: var(--text-main);">${formatNum(d.age_30)}</td>
<td class="py-2.5 text-right font-medium" style="color: var(--text-main);">${formatNum(d.age_60)}</td>
<td class="py-2.5 text-right font-medium" style="color: var(--text-main);">${formatNum(d.age_90)}</td>
<td class="py-2.5 text-right font-semibold" style="color: var(--text-sub);">${formatNum(d.age_over_90)}</td>
<td class="py-2.5 text-right font-bold" style="color:${totalColor};">${formatNum(d.total)}</td>
</tr>`;
const net = (k) => (ar[k] || 0) - (ap[k] || 0);
tbody.innerHTML = row('Piutang (AR)', '#728E7E', ar, '#728E7E') + row('Hutang (AP)', '#949C8B', ap, '#C2B8AD') + `
<tr class="border-t" style="border-color: var(--border-soft);"><td class="py-2.5 font-sans font-semibold" style="color: var(--text-main);">Netto (AR - AP)</td>
<td class="py-2.5 text-right" style="color: var(--text-main);">${formatNum(net('age_30'))}</td>
<td class="py-2.5 text-right" style="color: var(--text-main);">${formatNum(net('age_60'))}</td>
<td class="py-2.5 text-right" style="color: var(--text-main);">${formatNum(net('age_90'))}</td>
<td class="py-2.5 text-right" style="color: var(--text-main);">${formatNum(net('age_over_90'))}</td>
<td class="py-2.5 text-right font-bold" style="color: var(--text-main);">${formatNum(net('total'))}</td></tr>
<tr><td colspan="6" class="pt-2 text-right text-[9px] font-sans" style="color: var(--text-sub);">Umur dihitung dari tanggal invoice, per ${json.as_of}</td></tr>`;
} catch (err) { console.error('Error load financial aging:', err); showMsg('Gagal memuat data aging.'); }
}
async function loadInvoicePipeline() {
try {
const json = await apiFetch(`${API_ENDPOINT}?action=read_invoice_pipeline&project_id=${currentProjectId}`);
if (json.success) {
const d = json.data;
document.getElementById('pip_overdue_val').innerText = fmtRp(d.values['Jatuh Tempo (Overdue)']);
document.getElementById('pip_overdue_cnt').innerText = d.counts['Jatuh Tempo (Overdue)'] + ' invoice';
document.getElementById('pip_unpaid_val').innerText = fmtRp(d.values['Belum Bayar']);
document.getElementById('pip_unpaid_cnt').innerText = d.counts['Belum Bayar'] + ' invoice';
document.getElementById('pip_partial_val').innerText = fmtRp(d.values['Sebagian']);
document.getElementById('pip_partial_cnt').innerText = d.counts['Sebagian'] + ' invoice';
document.getElementById('pip_paid_cnt').innerText = d.counts['Lunas'] + ' invoice';
}
} catch (err) { console.error('Error load invoice pipeline:', err); }
}
async function loadActionCenter() {
const ul = document.getElementById('action_list');
try {
const json = await apiFetch(`${API_ENDPOINT}?action=read_action_center&project_id=${currentProjectId}`);
if (!json.success) { ul.innerHTML = `<li class="text-center text-xs py-3" style="color: var(--text-sub);">${esc(json.message || 'Gagal memuat Action Center')}</li>`; return; }
const order = { danger: 0, warn: 1, info: 2 };
const active = json.items.filter(i => i.count > 0).sort((a, b) => (order[a.level] - order[b.level]) || (b.count - a.count));
const calm = json.items.length - active.length;
const levelBorder = { danger: '#38bdf8', warn: '#fb923c', info: '#facc15' };
  const levelText = { danger: '#38bdf8', warn: '#fb923c', info: '#facc15' };
let html = active.map(i => `
<li class="flex justify-between items-center p-2 rounded" style="background-color: var(--bg-inner); border-left: 4px solid ${levelBorder[i.level] || '#728E7E'}; color: ${levelText[i.level] || '#728E7E'};" title="${esc(i.hint)}">
<span>${esc(i.label)}<span class="block text-[10px] opacity-60">${esc(i.hint)}</span></span>
<span class="font-bold font-mono text-lg">${i.count}</span>
</li>`).join('');
if (!active.length) html = '<li class="text-center text-sm py-4" style="color: var(--accent);">✔ Tidak ada yang perlu ditindaklanjuti.</li>';
else if (calm > 0) html += `<li class="text-center text-[11px] pt-1" style="color: var(--text-sub);">✔ ${calm} indikator lain aman</li>`;
ul.innerHTML = html;
} catch (err) { console.error('Error load action center:', err); ul.innerHTML = '<li class="text-center text-xs py-3" style="color: var(--text-sub);">Error memuat Action Center</li>'; }
}
async function loadMilestones() {
const list = document.getElementById('milestone_list');
try {
const json = await apiFetch(`${API_ENDPOINT}?action=read_upcoming_milestones&project_id=${currentProjectId}`);
if (!json.success) { list.innerHTML = `<div class="text-center text-xs py-4" style="color: var(--text-sub);">${esc(json.message || 'Error memuat milestone')}</div>`; return; }
if (json.data.length > 0) {
list.innerHTML = json.data.map(t => {
const late = t.late === true;
const info = late ? `Terlambat ${Math.abs(t.days_left)} hari` : (t.days_left === 0 ? 'Hari ini' : `${t.days_left} hari lagi`);
const border = late ? '#f87171' : '#38bdf8';
  const textColor = late ? '#f87171' : '#38bdf8';
  const subColor = late ? '#f87171' : '#38bdf8';
return `
<div class="flex justify-between items-center p-2 rounded" style="background-color: var(--bg-inner); border-left: 2px solid ${border};">
<div><div class="font-bold text-xs" style="color: var(--text-main);">${esc(t.task_name)}</div><div class="text-[10px]" style="color: var(--text-sub);">${esc(t.project_name)}</div></div>
<div class="text-right"><div class="font-mono text-xs font-bold" style="color:${textColor};">${esc(t.deadline)}</div><div class="text-[9px]" style="color:${subColor};">${esc(t.status)} - ${info}</div></div>
</div>`;
}).join('');
} else { list.innerHTML = '<div class="text-center text-xs py-4" style="color: var(--text-sub);">Tidak ada milestone terdekat.</div>'; }
} catch (err) { list.innerHTML = '<div class="text-center text-xs py-4" style="color: var(--text-sub);">Error memuat milestone</div>'; }
}
async function loadProfitability() {
const tbody = document.getElementById('profit_tbody');
try {
const json = await apiFetch(`${API_ENDPOINT}?action=read_project_profitability&project_id=${currentProjectId}`);
if (!json.success) { tbody.innerHTML = `<tr><td colspan="7" class="py-4 text-center text-xs" style="color: var(--text-sub);">${esc(json.message || 'Error memuat data')}</td></tr>`; return; }
if (json.data.length > 0) {
tbody.innerHTML = json.data.map(p => {
const hasMargin = p.margin_pct !== null && p.margin_pct !== undefined;
const margin = hasMargin ? parseFloat(p.margin_pct) : 0;
let mColor = '#f87171';
if (hasMargin) {
if (margin < 10) mColor = '#f87171';
else if (margin < 20) mColor = '#fbbf24';
else mColor = '#34d399';
}
const cPct = parseFloat(p.cost_pct) || 0;
let cColor = '#fbbf24';
if (cPct > 100) cColor = '#f87171';
else if (cPct > 85) cColor = '#fbbf24';
const detail = `Material ${fmtRp(p.cost_material)} | Pengeluaran ${fmtRp(p.cost_expense)} | Subkon ${fmtRp(p.cost_subcon)}`;
return `<tr class="hover:bg-[#4a4960]/50"><td class="py-2 font-sans text-xs" style="color: var(--text-main);">${esc(p.name)}</td>
<td class="py-1.5 text-right" style="color: var(--accent);">${p.progress}%</td>
<td class="py-1.5 text-right" style="color: var(--text-main);">${fmtRp(p.contract_dpp)}</td>
<td class="py-1.5 text-right" style="color: var(--text-main);">${fmtRp(p.billed_dpp)}</td>
<td class="py-1.5 text-right" style="color: var(--text-main);" title="${esc(detail)}">${fmtRp(p.cost_total)}</td>
<td class="py-1.5 text-right" style="color:${cColor};">${cPct.toFixed(1)}%</td>
<td class="py-2 text-right font-bold" style="color:${mColor};">${hasMargin ? margin.toFixed(1) + '%' : '-'}</td></tr>`;
}).join('');
} else { tbody.innerHTML = '<tr><td colspan="7" class="py-4 text-center text-xs" style="color: var(--text-sub);">Tidak ada data profitabilitas.</td></tr>'; }
} catch (err) { tbody.innerHTML = '<tr><td colspan="7" class="py-4 text-center text-xs" style="color: var(--text-sub);">Error memuat data</td></tr>'; }
}
const HEALTH_STYLE = {
KRITIS:  { badge: 'badge-kritis', icon: '🔴', label: 'KRITIS', num: '#f87171', bar: '#f87171' },
WASPADA: { badge: 'badge-waspada', icon: '🟡', label: 'WASPADA', num: '#fbbf24', bar: '#fbbf24' },
NORMAL:  { badge: 'badge-normal', icon: '🟢', label: 'NORMAL', num: '#34d399', bar: '#34d399' },
NA:      { badge: 'badge-normal', icon: '⚪', label: 'BUDGET KOSONG', num: '#94a3b8', bar: '#94a3b8' }
};
const HEALTH_ICONS = ['🏗️', '🏢', '🏘️', '🏭', '🏠'];
const RISK_STYLE = {
HIGH:   { badge: 'badge-kritis', text: '#f87171' },
MEDIUM: { badge: 'badge-waspada', text: '#fbbf24' },
LOW:    { badge: 'badge-normal', text: '#34d399' }
};
let healthSelectedId = 0, aiRequestToken = 0;
const LEVEL_RANK = { NA: 0, NORMAL: 0, WASPADA: 1, KRITIS: 2 };
function applyAiRiskToCard(id, aiRisk) {
const card = document.querySelector(`#health_cards [data-pid="${id}"]`);
if (!card) return;
const target = (aiRisk === 'HIGH' || aiRisk === 'CRITICAL') ? 'KRITIS' : (aiRisk === 'MEDIUM' ? 'WASPADA' : null);
const cur = card.getAttribute('data-level') || 'NORMAL';
if (!target || LEVEL_RANK[target] <= (LEVEL_RANK[cur] || 0)) return;
const st = HEALTH_STYLE[target], badge = card.querySelector('.health-badge');
badge.className = `health-badge px-2 py-0.5 text-[11px] font-bold border rounded-md whitespace-nowrap ${st.badge}`;
badge.innerHTML = `${st.icon} ${st.label} • AI`;
card.querySelectorAll('.health-num').forEach(el => { el.style.color = st.num; });
card.setAttribute('data-level', target);
}
function selectHealthProject(id, refresh) {
healthSelectedId = id;
document.querySelectorAll('#health_cards [data-pid]').forEach(el => {
const on = parseInt(el.getAttribute('data-pid'), 10) === id;
el.style.borderColor = on ? 'var(--accent)' : 'var(--border-soft)';
el.style.borderWidth = on ? '2px' : '1px';
});
loadProjectAI(id, !!refresh);
}
async function loadProjectAI(id, refresh) {
const box = document.getElementById('health_reco');
const token = ++aiRequestToken;
const card = document.querySelector(`#health_cards [data-pid="${id}"]`);
const pname = card ? card.getAttribute('data-name') : '';
box.innerHTML = `<div class="border rounded-lg p-4 text-sm animate-pulse" style="background-color: var(--bg-inner); border-color: var(--border-strong); color: var(--text-main);">🧠 AI sedang menganalisis <b>${esc(pname)}</b> (biaya, material, subkon, jadwal, penagihan)...</div>`;
try {
const json = await apiFetch(`${API_ENDPOINT}?action=read_project_ai&project_id=${id}&refresh=${refresh ? 1 : 0}`);
if (token !== aiRequestToken) return;
if (!json.success) { box.innerHTML = `<div class="border rounded-lg p-3 text-sm" style="background-color: var(--bg-inner); border-color: var(--border-strong); color: var(--text-sub);">${esc(json.message || 'Gagal memuat rekomendasi AI')}</div>`; return; }
const d = json.data, rs = RISK_STYLE[d.risk] || RISK_STYLE.LOW;
const li = (arr) => arr.map(t => `<li>${esc(t)}</li>`).join('');
const findings = (d.findings || []).map(f => `
<div class="border-l-4 rounded px-2 py-1 mb-1" style="background-color: var(--bg-inner); border-left-color: #f87171;">
<div class="text-xs font-bold" style="color: var(--text-main);">${esc(f.title)}</div><div class="text-[11px] opacity-80" style="color: var(--text-sub);">${esc(f.evidence)}</div></div>`).join('');
box.innerHTML = `
<div class="border rounded-lg p-4 max-h-96 overflow-y-auto no-scrollbar" style="background-color: var(--bg-inner); border-color: var(--border-strong);">
<div class="flex flex-wrap items-center gap-2 mb-2">
<span class="font-bold text-base" style="color: var(--accent);">🧠 AI Recommendation</span>
<span class="px-2 py-0.5 text-[11px] font-bold border rounded-md ${rs.badge}">RISK: ${esc(d.risk)}</span>
<span class="px-2 py-0.5 text-[10px] border rounded-md" style="border-color: var(--accent-2); color: var(--accent-2);">${d.ai_used ? 'Gemini' : 'Analisis sistem'}${d.cached ? ' • cache' : ''}</span>
<span class="text-[11px] ml-auto" style="color: var(--text-sub);">${esc(d.generated_at || '')}${d.log_id ? ' • log #' + d.log_id : ''}</span>
<button type="button" class="aiRefresh px-3 py-1 text-[11px] font-bold rounded text-white cursor-pointer border-0 btn-accent">Analisis Ulang</button>
</div>
<div class="italic text-base mb-2" style="color: var(--text-main);"><b>${esc(d.project_name)}:</b> ${esc(d.headline)}</div>
<div class="text-sm mb-2 leading-relaxed" style="color: var(--text-main);">${esc(d.summary)}</div>
${d.actions.length ? `<div class="text-xs font-bold mt-2 mb-1" style="color: var(--accent);">Tindakan yang disarankan</div><ul class="list-disc pl-5 text-sm space-y-1" style="color: var(--text-main);">${li(d.actions)}</ul>` : ''}
${d.questions && d.questions.length ? `<div class="text-xs font-bold mt-3 mb-1" style="color: var(--text-main);">Perlu dikonfirmasi</div><ul class="list-disc pl-5 text-sm space-y-1" style="color: var(--text-main);">${li(d.questions)}</ul>` : ''}
${findings ? `<div class="text-xs font-bold mt-3 mb-1" style="color: var(--text-sub);">Temuan sistem (${d.findings.length})</div>${findings}` : ''}
${d.ai_note ? `<div class="text-[11px] mt-2" style="color: var(--text-main);">${esc(d.ai_note)}</div>` : ''}
</div>`;
box.querySelector('.aiRefresh').onclick = () => loadProjectAI(id, true);
applyAiRiskToCard(id, d.risk);
} catch (err) { if (token === aiRequestToken) box.innerHTML = '<div class="border rounded-lg p-3 text-sm" style="background-color: var(--bg-inner); border-color: var(--border-strong); color: var(--text-sub);">Error memuat rekomendasi AI</div>'; }
}
async function loadProjectHealth() {
const box = document.getElementById('health_cards'), reco = document.getElementById('health_reco');
try {
const json = await apiFetch(`${API_ENDPOINT}?action=read_project_health&project_id=${currentProjectId}`);
if (!json.success) { box.innerHTML = `<div class="text-center text-xs py-4 col-span-full" style="color: var(--text-sub);">${esc(json.message || 'Gagal memuat kesehatan proyek')}</div>`; reco.innerHTML = ''; return; }
if (!json.data.length) { box.innerHTML = '<div class="text-center text-xs py-4 col-span-full" style="color: var(--text-sub);">Tidak ada proyek berstatus Berjalan.</div>'; reco.innerHTML = ''; return; }
const t = json.thresholds || { warn: 10, crit: 25 };
document.getElementById('health_legend').innerText = `Klik kartu untuk analisis AI | Status = gap biaya (WASPADA >= ${t.warn}, KRITIS >= ${t.crit}), indeks biaya CPI (<${t.cpi_yellow} / <${t.cpi_red}), jadwal, dan hasil AI terakhir`;
box.innerHTML = json.data.map((p, i) => {
const st = HEALTH_STYLE[p.level] || HEALTH_STYLE.NA;
const hasUsage = p.usage_pct !== null && p.usage_pct !== undefined;
const gap = (p.gap === null || p.gap === undefined) ? null : Math.round(p.gap);
const gapTxt = gap === null ? '-' : (gap > 0 ? '+' + gap : String(gap));
const detail = `Budget ${fmtRp(p.budget)} | Biaya ${fmtRp(p.cost_total)} (Material ${fmtRp(p.cost_material)}, Pengeluaran ${fmtRp(p.cost_expense)}, Subkon ${fmtRp(p.cost_subcon)})` +
(p.cpi !== null && p.cpi !== undefined ? ` | CPI ${p.cpi}` : '') + (p.elapsed_pct !== null ? ` | Waktu terpakai ${p.elapsed_pct}%` : '') +
(p.late_days ? ` | Lewat jadwal ${p.late_days} hari` : '') + (p.ai_risk ? ` | AI terakhir: ${p.ai_risk} (${p.ai_at})` : '') +
(p.reasons && p.reasons.length ? ` | Alasan status: ${p.reasons.join('; ')}` : '');
const w1 = Math.max(0, Math.min(100, p.progress)), w2 = hasUsage ? Math.max(0, Math.min(100, p.usage_pct)) : 0;
return `
<div class="border rounded-xl p-3 cursor-pointer transition" data-pid="${p.id}" data-name="${esc(p.name)}" data-level="${p.level}" title="${esc(detail)}" style="background-color: var(--bg-inner); border-color: var(--border-soft);" onmouseover="this.style.borderColor='var(--accent)';" onmouseout="this.style.borderColor='var(--border-soft)';">
<div class="flex justify-between items-start gap-2">
<div class="font-bold text-base leading-tight" style="color: var(--text-main);">${HEALTH_ICONS[i % HEALTH_ICONS.length]} ${esc(p.name)}</div>
<span class="health-badge px-2 py-0.5 text-[11px] font-bold border rounded-md whitespace-nowrap ${st.badge}">${st.icon} ${st.label}${p.ai_risk && p.level !== 'NORMAL' ? ' • AI' : ''}</span>
</div>
<div class="flex flex-wrap gap-x-4 text-sm mt-2" style="color: var(--text-sub);">
<span>Progres: <b style="color: var(--text-main);">${p.progress}%</b></span>
<span>Pemakaian: <b class="health-num" style="color:${st.num};">${hasUsage ? Number(p.usage_pct).toFixed(0) + '%' : '-'}</b></span>
<span>Gap: <b class="health-num" style="color:${st.num};">${gapTxt}</b></span>
</div>
<div class="mt-2 space-y-1">
<div class="h-1.5 rounded" style="background-color: var(--bg-deep);"><div class="h-1.5 rounded" style="width:${w1}%; background-color: var(--accent);"></div></div>
<div class="h-1.5 rounded" style="background-color: var(--bg-deep);"><div class="h-1.5 rounded" style="width:${w2}%; background-color:${st.bar};"></div></div>
</div>
</div>`;
}).join('');
box.querySelectorAll('[data-pid]').forEach(el => { el.onclick = () => selectHealthProject(parseInt(el.getAttribute('data-pid'), 10), false); });
const ids = json.data.map(p => p.id);
const pick = ids.includes(healthSelectedId) ? healthSelectedId : (ids.includes(parseInt(currentProjectId, 10)) ? parseInt(currentProjectId, 10) : ids[0]);
selectHealthProject(pick, false);
} catch (err) { console.error('Error load project health:', err); box.innerHTML = '<div class="text-center text-xs py-4 col-span-full" style="color: var(--text-sub);">Error memuat kesehatan proyek</div>'; }
}
async function loadExtra() {
try {
const json = await apiFetch(`${API_ENDPOINT}?action=read_extra&project_id=${currentProjectId}`);
if (!json.success) return;
const d = json.data;
document.getElementById('extra_cash').innerText = d.cash === null ? '-' : fmtRp(d.cash);
const ppnEl = document.getElementById('extra_ppn');
if (d.ppn) {
document.getElementById('extra_ppn_period').innerText = `(${d.ppn.periode})`;
ppnEl.innerText = fmtRp(Math.abs(d.ppn.net));
ppnEl.className = 'text-xl font-bold font-mono mt-2';
ppnEl.style.color = d.ppn.net > 0 ? 'var(--text-main)' : 'var(--accent)';
document.getElementById('extra_ppn_sub').innerText = `${d.ppn.net > 0 ? 'KURANG BAYAR' : (d.ppn.net < 0 ? 'LEBIH BAYAR' : 'NIHIL')} | Keluaran ${fmtRp(d.ppn.keluaran)} - Masukan ${fmtRp(d.ppn.masukan)}`;
}
const card = document.getElementById('extra_subcon_card');
if (d.subcon) {
card.style.display = '';
document.getElementById('extra_subcon').innerText = fmtRp(d.subcon.sisa_hutang);
document.getElementById('extra_subcon_sub').innerText = `${d.subcon.spk_aktif} SPK aktif | Nilai ${fmtRp(d.subcon.nilai_spk)} | Tertagih ${fmtRp(d.subcon.tertagih)} | sisa hutang prestasi`;
} else { card.style.display = 'none'; }
} catch (err) { console.error('Error load extra:', err); }
}
async function loadTaxRates() { setTimeout(() => { if (typeof loadTaxRateHistory === 'function') loadTaxRateHistory(document.getElementById('tax_chart_cur_sel')?.value || 'USD'); }, 150);
const badge = document.getElementById('kmk_badge');
const validDateEl = document.getElementById('kmk_valid_date');
try {
const json = await apiFetch(`${API_ENDPOINT}?action=read_tax_rates`);
if (json.success) {
badge.innerText = json.kmk_number !== '-' ? `KMK: ${json.kmk_number}` : 'Kosong';
if (json.start_date && json.end_date) validDateEl.innerText = `(${json.start_date} s/d ${json.end_date})`;
else if (json.valid_date) validDateEl.innerText = `(${json.valid_date})`;
else validDateEl.innerText = '';
globalTaxRates = json.rates || [];
filterTaxRates();
}
} catch (err) { document.getElementById('tax_rate_tbody').innerHTML = '<tr><td colspan="3" class="p-3 text-center" style="color: var(--text-sub);">Gagal memuat kurs pajak</td></tr>'; }
}
function filterTaxRates() {
const query = (document.getElementById('search_tax_currency').value || '').trim().toLowerCase();
const filtered = globalTaxRates.filter(r => (r.currency_code && r.currency_code.toLowerCase().includes(query)) || (r.currency_name && r.currency_name.toLowerCase().includes(query)));
renderTaxRates(filtered);
}
function renderTaxRates(rates) {
const tbody = document.getElementById('tax_rate_tbody');
if (!rates || rates.length === 0) { tbody.innerHTML = '<tr><td colspan="3" class="p-3 text-center" style="color: var(--text-sub);">Mata uang tidak ditemukan.</td></tr>'; return; }
tbody.innerHTML = rates.map(r => {
const dirColor = r.change_direction === 'UP' ? 'var(--accent)' : (r.change_direction === 'DOWN' ? 'var(--text-sub)' : 'var(--accent-2)');
const prefix = r.change_direction === 'UP' ? '+' : (r.change_direction === 'DOWN' ? '-' : '');
return `<tr onclick="loadTaxRateHistory('${r.currency_code}')" class="hover:bg-[#4a4960]/50 cursor-pointer" title="Klik untuk melihat grafik tren kurs ${r.currency_code}"><td class="p-1.5 font-bold" style="color: var(--text-main);">${r.currency_code}</td>
<td class="p-1.5 text-right" style="color: var(--text-main);">${formatIDR(r.rate)}</td>
<td class="p-1.5 text-center" style="color:${dirColor};">${prefix}${formatNum(r.change_amount)}</td></tr>`;
}).join('');
}
async function syncTaxRates() {
const btn = document.getElementById('btn_sync_tax');
btn.disabled = true; btn.innerText = 'Syncing...';
try {
const json = await apiFetch(`${API_ENDPOINT}?action=sync_tax_rates`, { method: 'POST' });
alert(json.message || (json.success ? 'Berhasil update kurs pajak.' : 'Gagal update kurs pajak.'));
await loadTaxRates();
} catch (err) { alert('Gagal menghubungi server sync kurs'); }
finally { btn.disabled = false; btn.innerText = 'Update Kurs'; }
}
let taxRateLineInst = null;
async function loadTaxRateHistory(cur) {
    const code = (cur || (document.getElementById('tax_chart_cur_sel')?.value) || 'USD').toUpperCase();
    const sel = document.getElementById('tax_chart_cur_sel'); if (sel) sel.value = code;
    const lbl = document.getElementById('tax_chart_cur_lbl'); if (lbl) lbl.innerText = code;
    const cvs = document.getElementById('taxRateLineCanvas');
    if (!cvs || typeof Chart === 'undefined') return;
    try {
        const res = await apiFetch(`${API_ENDPOINT}?action=read_tax_rate_history&currency=${encodeURIComponent(code)}`);
        const items = res.items || [];
        if (taxRateLineInst) { taxRateLineInst.destroy(); taxRateLineInst = null; }
        taxRateLineInst = new Chart(cvs.getContext('2d'), {
            type: 'line',
            data: {
                labels: items.map(x => x.start_date),
                datasets: [{
                    label: `Kurs ${code} (IDR)`,
                    data: items.map(x => parseFloat(x.idr_rate) || 0),
                    borderColor: '#38bdf8', backgroundColor: 'rgba(56,189,248,0.16)',
                    borderWidth: 2.5, tension: 0.25, pointRadius: 4, fill: true
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: {
                        title: ctx => { const it = items[ctx[0].dataIndex]; return it ? `SKEP: ${it.start_date} (${it.kmk_no})` : ''; },
                        label: ctx => `Kurs ${code}: Rp ${Number(ctx.parsed.y||0).toLocaleString('id-ID', {minimumFractionDigits:2, maximumFractionDigits:2})}`
                    } }
                },
                scales: {
                    x: { title: { display: true, text: 'Tgl SKEP', color: '#94a3b8', font: { size: 10 } }, ticks: { color: '#94a3b8', font: { size: 10 } }, grid: { color: 'rgba(148,163,184,0.12)' } },
                    y: { title: { display: true, text: 'IDR', color: '#94a3b8', font: { size: 10 } }, ticks: { color: '#94a3b8', font: { size: 10 }, callback: v => 'Rp ' + Number(v).toLocaleString('id-ID') }, grid: { color: 'rgba(148,163,184,0.15)' } }
                }
            }
        });
    } catch (e) { console.error('Tax rate history chart error:', e); }
}
async function loadFinancialPerformance() {
const year = document.getElementById('fin_year_select').value;
try {
const json = await apiFetch(`${API_ENDPOINT}?action=read_financial_performance&year=${year}&project_id=${currentProjectId}`);
if (!json.success) { renderFinChart(['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'], [], []); setFinMessage(json.message || 'Gagal memuat performa keuangan.', true); return; }
if (json.available_years) fillYearSelect(json.available_years, json.year);
renderFinChart(json.labels, json.datasets.pendapatan, json.datasets.pengeluaran);
const total = [...json.datasets.pendapatan, ...json.datasets.pengeluaran].reduce((a, b) => a + (Number(b) || 0), 0);
setFinMessage(total === 0 ? `Belum ada transaksi pendapatan/pengeluaran pada ${json.year}` : '', false);
} catch (err) { console.error('Error load financial performance:', err); setFinMessage('Gagal terhubung ke server.', true); }
}
function fillYearSelect(years, selected) {
const sel = document.getElementById('fin_year_select');
if (!years || !years.length) return;
sel.innerHTML = years.map(y => `<option value="${y}" ${String(y) === String(selected) ? 'selected' : ''}>${y}</option>`).join('');
}
function setFinMessage(msg, isError) {
const el = document.getElementById('fin_empty');
if (!msg) { el.classList.add('hidden'); el.innerHTML = ''; return; }
el.className = 'absolute inset-0 flex items-center justify-center text-center px-6 text-[11px] font-sans pointer-events-none';
el.style.color = 'var(--text-sub)';
el.textContent = msg;
}
function renderFinChart(labels, incData, expData) {
const ctx = document.getElementById('finChartCanvas').getContext('2d');
if (finChart) finChart.destroy();
const compact = (v) => Number(v).toLocaleString('id-ID', { notation: 'compact', maximumFractionDigits: 1 });
const tick = cssVar('--text-sub'), grid = cssVar('--border-soft');
finChart = new Chart(ctx, {
type: 'line',
data: { labels: labels, datasets: [{ label: 'Pendapatan', data: incData, borderColor: '#38bdf8', backgroundColor: 'rgba(56,189,248,0.16)', borderWidth: 2.6, tension: 0.3, pointRadius: 4.5, fill: true }, { label: 'Pengeluaran', data: expData, borderColor: '#fbbf24', backgroundColor: 'rgba(251,191,36,0.16)', borderWidth: 2.6, tension: 0.3, pointRadius: 4.5, fill: true }] },
options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { labels: { color: tick, font: { size: 9 } } }, tooltip: { callbacks: { label: (c) => ` ${c.dataset.label}: ${formatIDR(c.parsed.y)}` } } }, scales: { x: { ticks: { color: tick, font: { size: 8 } }, grid: { color: grid } }, y: { beginAtZero: true, ticks: { color: tick, font: { size: 8 }, callback: compact }, grid: { color: grid } } } }
});
}
async function loadMaterialMonitoring() {
const tbody = document.getElementById('material_tbody');
try {
const json = await apiFetch(`${API_ENDPOINT}?action=read_material_monitoring&project_id=${currentProjectId}`);
if (json.success) {
document.getElementById('kpi_total_budget').innerText = formatIDR(json.kpi.budget_rab);
document.getElementById('kpi_material_out').innerText = formatIDR(json.kpi.material_out);
document.getElementById('kpi_sisa_budget').innerText = formatIDR(json.kpi.sisa_budget);
document.getElementById('kpi_usage_pct').innerText = `${json.kpi.persentase.toFixed(2)}%`;
const itemMap = new Map();
(json.items || []).forEach(item => {
const key = (item.item_name || '').trim().toLowerCase();
if (!itemMap.has(key)) itemMap.set(key, { item_name: item.item_name, item_code: item.item_code, unit: item.unit, budget_qty: 0, budget_value: 0, out_qty: 0, out_value: 0 });
const target = itemMap.get(key);
target.budget_qty += Number(item.budget_qty || 0); target.budget_value += Number(item.budget_value || 0);
target.out_qty += Number(item.out_qty || 0); target.out_value += Number(item.out_value || 0);
});
const aggregatedItems = Array.from(itemMap.values()).map(item => {
item.remaining_qty = item.budget_qty - item.out_qty;
item.usage_pct = item.budget_value > 0 ? ((item.out_value / item.budget_value) * 100).toFixed(2) : (item.budget_qty > 0 ? ((item.out_qty / item.budget_qty) * 100).toFixed(2) : '0.00');
const pct = Number(item.usage_pct);
item.status = pct > 100 ? 'OVERBUDGET' : (pct >= 80 ? 'WARNING' : 'ON_TRACK');
return item;
});
const statusCounts = { ON_TRACK: 0, WARNING: 0, OVERBUDGET: 0 };
aggregatedItems.forEach(i => { if (statusCounts[i.status] !== undefined) statusCounts[i.status]++; });
renderDoughnutChart(statusCounts);
renderBarMaterialChart(aggregatedItems.slice(0, 5));
document.getElementById('table_count_label').innerText = `Total Material: ${aggregatedItems.length} Item`;
if (aggregatedItems.length === 0) { tbody.innerHTML = '<tr><td colspan="9" class="p-4 text-center" style="color: var(--text-sub);">Tidak ada data penggunaan material untuk proyek ini.</td></tr>'; return; }
tbody.innerHTML = aggregatedItems.map(item => {
let statusBg = 'rgba(52,211,153,0.15)';
  let statusText = '#34d399';
  let statusBorder = 'rgba(52,211,153,0.5)';
  if (item.status === 'WARNING') { statusBg = 'rgba(251,191,36,0.15)'; statusText = '#fbbf24'; statusBorder = 'rgba(251,191,36,0.5)'; }
  if (item.status === 'OVERBUDGET') { statusBg = 'rgba(248,113,113,0.15)'; statusText = '#f87171'; statusBorder = 'rgba(248,113,113,0.5)'; }
return `<tr class="hover:bg-[#4a4960]/50 transition">
<td class="p-3 font-sans"><div class="font-bold" style="color: var(--text-main);">${item.item_name}</div><div class="text-sm" style="color: var(--accent-2);">${item.item_code || '-'}</div></td>
<td class="p-3 text-center" style="color: var(--text-main);">${item.unit || '-'}</td>
<td class="p-3 text-right" style="color: var(--text-main);">${formatNum(item.budget_qty)}</td>
<td class="p-3 text-right font-bold" style="color: var(--text-main);">${formatIDR(item.budget_value)}</td>
<td class="p-3 text-right" style="color: var(--accent);">${formatNum(item.out_qty)}</td>
<td class="p-3 text-right" style="color: var(--accent-2);">${formatIDR(item.out_value)}</td>
<td class="p-3 text-right" style="color:${item.remaining_qty < 0 ? 'var(--text-sub)' : 'var(--text-main)'};">${formatNum(item.remaining_qty)}</td>
<td class="p-3 text-center font-bold" style="color: var(--text-main);">${item.usage_pct}%</td>
<td class="p-3 text-center"><span class="px-2 py-0.5 text-[10px] border rounded-full" style="background:${statusBg}; color:${statusText}; border-color:${statusBorder};">${item.status}</span></td>
</tr>`;
}).join('');
} else {
console.error('Monitoring material gagal:', json.message);
['kpi_total_budget', 'kpi_material_out', 'kpi_sisa_budget'].forEach(id => document.getElementById(id).innerText = '-');
document.getElementById('kpi_usage_pct').innerText = '-';
tbody.innerHTML = `<tr><td colspan="9" class="p-4 text-center" style="color: var(--text-sub);">${esc(json.message || 'Gagal memuat data monitoring material')}</td></tr>`;
}
} catch (err) { console.error('Error load material monitoring:', err); tbody.innerHTML = '<tr><td colspan="9" class="p-4 text-center" style="color: var(--text-sub);">Gagal memuat data monitoring material</td></tr>'; }
}
function renderDoughnutChart(counts) {
const ctx = document.getElementById('doughnutChartCanvas').getContext('2d');
if (doughnutChart) doughnutChart.destroy();
doughnutChart = new Chart(ctx, {
type: 'doughnut',
data: { labels: ['On Track', 'Warning', 'Overbudget'], datasets: [{ data: [counts.ON_TRACK || 0, counts.WARNING || 0, counts.OVERBUDGET || 0], backgroundColor: [cssVar('--accent'), cssVar('--text-main'), cssVar('--text-sub')], borderWidth: 0 }] },
options: { responsive: true, maintainAspectRatio: false, cutout: '70%', plugins: { legend: { position: 'bottom', labels: { color: cssVar('--text-sub'), font: { size: 10 } } } } }
});
}
function renderBarMaterialChart(topItems) {
const ctx = document.getElementById('barMaterialCanvas').getContext('2d');
if (barMaterialChart) barMaterialChart.destroy();
const tick = cssVar('--text-sub'), grid = cssVar('--border-soft');
barMaterialChart = new Chart(ctx, {
type: 'bar',
data: { labels: topItems.map(i => i.item_name.substring(0, 15) + '...'), datasets: [{ label: 'Budget Qty', data: topItems.map(i => i.budget_qty), backgroundColor: cssVar('--accent') }, { label: 'Out Qty', data: topItems.map(i => i.out_qty), backgroundColor: cssVar('--accent-2') }] },
options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { labels: { color: tick, font: { size: 10 } } } }, scales: { x: { ticks: { color: tick, font: { size: 9 } }, grid: { color: grid } }, y: { ticks: { color: tick, font: { size: 9 } }, grid: { color: grid } } } }
});
}
let glReconChartInst = null;
function renderGlReconLineChart(rows) {
    const cvs = document.getElementById('gl_recon_line_chart');
    if (!cvs || typeof Chart === 'undefined') return;
    if (glReconChartInst) { glReconChartInst.destroy(); glReconChartInst = null; }
    const isSingle = rows.length === 1;
    const labels = isSingle
        ? ['Material', 'Subkon', 'Kas Kecil / Lain', 'Total Dashboard', 'Total Biaya GL']
        : rows.map(r => r.project_name);
    const datasets = isSingle ? [
        {
            label: `${rows[0].project_name} — Komponen Operasional`,
            data: [+rows[0].cost_material||0, +rows[0].cost_subcon||0, +rows[0].cost_expense||0, +rows[0].dash_cost_total||0, null],
            borderColor: '#fbbf24', backgroundColor: 'rgba(251,191,36,0.14)', borderWidth: 2.8, tension: 0.25, pointRadius: 5, fill: true
        },
        {
            label: `${rows[0].project_name} — Total Tercatat di GL`,
            data: [null, null, null, +rows[0].dash_cost_total||0, +rows[0].gl_cost_total||0],
            borderColor: '#34d399', borderDash: [6,4], borderWidth: 2.8, tension: 0.25, pointRadius: 5.5
        }
    ] : [
        { label: 'Total Biaya Dashboard', data: rows.map(r => +r.dash_cost_total || 0), borderColor: '#fbbf24', backgroundColor: 'rgba(251,191,36,0.12)', borderWidth: 2.6, tension: 0.3, pointRadius: 4.5 },
        { label: 'Total Biaya di GL', data: rows.map(r => +r.gl_cost_total || 0), borderColor: '#34d399', borderDash: [6,4], borderWidth: 2.6, tension: 0.3, pointRadius: 4.5 },
        { label: 'Material', data: rows.map(r => +r.cost_material || 0), borderColor: '#a78bfa', borderWidth: 1.8, tension: 0.3, pointRadius: 3.5 },
        { label: 'Subkon', data: rows.map(r => +r.cost_subcon || 0), borderColor: '#f472b6', borderWidth: 1.8, tension: 0.3, pointRadius: 3.5 },
        { label: 'Kas Kecil / Lain', data: rows.map(r => +r.cost_expense || 0), borderColor: '#38bdf8', borderWidth: 2, tension: 0.3, pointRadius: 4 }
    ];
    glReconChartInst = new Chart(cvs.getContext('2d'), {
        type: 'line',
        data: { labels, datasets },
        options: {
            responsive: true, maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { labels: { color: '#cbd5e1', font: { size: 11 } } },
                tooltip: { callbacks: { label: ctx => ctx.parsed.y !== null ? `${ctx.dataset.label}: ${fmtRp(ctx.parsed.y)}` : null } }
            },
            scales: {
                x: { ticks: { color: '#cbd5e1', font: { size: 11.5, weight: 'bold' } }, grid: { color: 'rgba(148,163,184,0.15)' } },
                y: { ticks: { color: '#94a3b8', font: { size: 11 }, callback: v => 'Rp ' + (v / 1e6).toFixed(0) + ' Jt' }, grid: { color: 'rgba(148,163,184,0.15)' } }
            }
        }
    });
}
let glReconRowsCache = [];
function selectReconRow(pid) {
    const id = parseInt(pid, 10) || 0;
    document.querySelectorAll('#gl_recon_tbody tr[data-reconpid]').forEach(tr => {
        const on = parseInt(tr.getAttribute('data-reconpid'), 10) === id;
        tr.style.backgroundColor = on ? 'rgba(56,189,248,0.14)' : '';
        tr.style.outline = on ? '1px solid rgba(56,189,248,0.45)' : '';
    });
    const sub = glReconRowsCache.filter(x => parseInt(x.project_id, 10) === id);
    if (sub.length) renderGlReconLineChart(sub);
    if (typeof selectEvmRow === 'function') selectEvmRow(id);
}
async function loadGlReconciliation() {
    const tb = document.getElementById('gl_recon_tbody');
    if (!tb) return;
    try {
        const res = await apiFetch(`${API_ENDPOINT}?action=read_gl_reconciliation&project_id=${currentProjectId}`);
        const rows = res.items || []; glReconRowsCache = rows; renderGlReconLineChart(rows);
        tb.innerHTML = rows.map(r => {
            const v = parseFloat(r.variance) || 0;
            const ok = Math.abs(v) < 1;
            return `<tr data-reconpid="${r.project_id}" onclick="selectReconRow(${r.project_id})" class="hover:bg-[#4a4960]/50 cursor-pointer transition" title="Klik untuk sorot proyek ini di grafik & Kurva-S">
                <td class="py-2 font-sans"><b>${esc(r.project_name)}</b> <span class="text-[10px]" style="color:var(--text-sub);">(#${r.project_id})</span></td>
                <td class="py-2 text-right">${fmtRp(r.cost_material)}</td>
                <td class="py-2 text-right">${fmtRp(r.cost_subcon)}</td>
                <td class="py-2 text-right" style="color:#38bdf8;">${fmtRp(r.cost_expense)}</td>
                <td class="py-2 text-right font-bold" style="color:#fbbf24;">${fmtRp(r.dash_cost_total)}</td>
                <td class="py-2 text-right font-bold" style="color:#34d399;">${fmtRp(r.gl_cost_total)}</td>
                <td class="py-2 text-right font-bold" style="color:${ok ? '#34d399' : '#f87171'};">${fmtRp(v)}</td>
                <td class="py-2 text-center font-sans"><span class="px-2 py-0.5 rounded-full text-[11px] font-bold" style="background:${ok ? 'rgba(52,211,153,.15);color:#34d399' : 'rgba(248,113,113,.15);color:#f87171'};">${ok ? '✓ COCOK' : '⚠ SELISIH'}</span></td>
            </tr>`;
        }).join('') || '<tr><td colspan="8" class="py-4 text-center font-sans">Belum ada transaksi biaya proyek.</td></tr>';
    } catch (e) {
        tb.innerHTML = '<tr><td colspan="8" class="py-4 text-center font-sans">Gagal memuat data rekonsiliasi.</td></tr>';
    }
}

async function loadEvmOverview() {
const tbody = document.getElementById('evm_tbody');
try {
const json = await apiFetch(`${API_ENDPOINT}?action=read_evm_overview&project_id=${currentProjectId}`);
if (!json.success) return;
const k = json.kpi || {};
document.getElementById('evm_kpi_ev').innerText = fmtRp(k.ev);
document.getElementById('evm_kpi_bac').innerText = 'BAC: ' + fmtRp(k.bac);
document.getElementById('evm_kpi_ac').innerText = fmtRp(k.ac);
document.getElementById('evm_kpi_idx').innerText = `${Number(k.avg_spi||0).toFixed(2)} / ${Number(k.avg_cpi||0).toFixed(2)}`;
document.getElementById('evm_kpi_ret').innerText = fmtRp(k.ret_held);
document.getElementById('evm_kpi_vo').innerText = 'VO Disetujui: ' + fmtRp(k.vo_amount);
const items = (json.items || []).filter(r => (+r.bac > 0 || +r.progress > 0 || +r.ev > 0 || +r.ac > 0 || +r.vo_amount > 0 || +r.ret_held > 0)).slice(0, 10); if (currentProjectId > 0) evmActivePid = currentProjectId; else if (!items.some(x => +x.id === evmActivePid)) { const r0 = items.find(x => x.status === "Berjalan" && (+x.progress > 0 || +x.ac > 0)) || items.find(x => x.status === "Berjalan") || items[0]; evmActivePid = r0 ? +r0.id : 0; } tbody.innerHTML = items.map(r => `<tr data-evmpid="${r.id}" onclick="selectEvmRow(${r.id})" style="${+r.id===evmActivePid?'background:rgba(56,189,248,0.14);outline:1px solid rgba(56,189,248,0.45);':''}" class="hover:bg-[#4a4960]/50 cursor-pointer">
<td class="py-1.5 font-sans"><b>${esc(r.name)}</b><span class="block text-[10px]" style="color:var(--text-sub);">${esc(r.status)} (${esc(r.start_date||'-')} s/d ${esc(r.end_date||'-')})</span></td>
<td class="py-1.5 text-right">${fmtRp(r.bac)}</td><td class="py-1.5 text-center" style="color:var(--accent);">${Number(r.progress||0).toFixed(1)}%</td>
<td class="py-1.5 text-right" style="color:#34d399;">${fmtRp(r.ev)}</td><td class="py-1.5 text-right" style="color:#fbbf24;">${fmtRp(r.ac)}</td>
<td class="py-2 text-center font-bold" style="color:${r.spi>=1?'#34d399':'#f87171'};">${Number(r.spi||0).toFixed(2)}</td>
<td class="py-2 text-center font-bold" style="color:${r.cpi>=1?'#34d399':'#f87171'};">${Number(r.cpi||0).toFixed(2)}</td>
<td class="py-1.5 text-right" style="color:#38bdf8;">${fmtRp(r.vo_amount)} (${r.vo_count})</td>
<td class="py-1.5 text-right" style="color:#a78bfa;">${fmtRp(r.ret_held)}</td></tr>`).join('') || '<tr><td colspan="9" class="py-4 text-center">Tidak ada data proyek.</td></tr>';
} catch (e) { tbody.innerHTML = '<tr><td colspan="9" class="py-4 text-center">Gagal memuat data EVM.</td></tr>'; }
openEvmSub(curEvmSub); if (typeof loadGlReconciliation === "function") loadGlReconciliation();
}
let curEvmSub = 'scurve';
function getActiveEvmPid() {
    if (currentProjectId > 0) return currentProjectId; if (evmActivePid > 0) return evmActivePid;
    const sel = document.getElementById('project_select');
    return (sel && sel.options.length > 1) ? (parseInt(sel.options[1].value, 10) || 0) : 0;
}
async function openEvmSub(mode) {
    curEvmSub = mode;
    ['scurve','gantt','evm','vo'].forEach(m => {
        const b = document.getElementById('subbtn_' + m);
        if (!b) return;
        b.className = (m === mode) ? 'btn-accent px-2.5 py-1 rounded font-bold ring-2 ring-sky-300' : 'px-2.5 py-1 rounded border opacity-75 hover:opacity-100';
        if (m !== mode) b.style.cssText = 'background:var(--bg-inner);color:var(--text-main);border-color:var(--border-soft);';
        else b.style.cssText = '';
    });
    const box = document.getElementById('evm_inline_box');
    const pid = getActiveEvmPid();
    if (!pid) { box.innerHTML = '<div class="text-xs">Pilih proyek terlebih dahulu.</div>'; return; }
    box.innerHTML = '<div class="text-xs animate-pulse">Memuat visual kontrol proyek...</div>';
    try {
        if (mode === 'scurve') {
            const r = await apiFetch(`../php-crud/project_scurveCRD.php?task=get_scurve&project_id=${pid}&mode=${curScurveFreq}`);
            box.innerHTML = renderDashScurveCard(r);
        } else if (mode === 'gantt') {
            const r = await apiFetch(`../php-crud/project_ganttCRD.php?task=get_gantt&project_id=${pid}`);
            const ts = (r.data && r.data.tasks) || [];
            const minT = Math.min(...ts.map(t => Date.parse(t.start_date||'2099-01-01')));
            const maxT = Math.max(...ts.map(t => Date.parse(t.end_date||'1970-01-01')));
            const span = Math.max(86400000, maxT - minT);
            const rows = ts.map(t => {
                const s = Date.parse(t.start_date), e = Date.parse(t.end_date), p = Number(t.progress||0);
                const left = (isFinite(s) && isFinite(minT)) ? Math.max(0, Math.min(95, ((s - minT)/span)*100)).toFixed(1) : 0;
                const wid = (isFinite(s) && isFinite(e)) ? Math.max(4, Math.min(100 - left, ((e - s + 86400000)/span)*100)).toFixed(1) : 10;
                return `<tr><td class="w-1/3"><b>${esc(t.task_name)}</b><span class="block text-[10px]" style="color:var(--text-sub);">${esc(t.start_date||'-')} s/d ${esc(t.end_date||'-')}</span></td><td class="w-1/2"><div class="w-full h-4 rounded relative overflow-hidden" style="background:var(--bg-deep);"><div style="position:absolute;left:${left}%;width:${wid}%;height:100%;background:rgba(56,189,248,0.35);border:1px solid #38bdf8;border-radius:3px;"><div style="width:${p}%;height:100%;background:#34d399;"></div></div></div></td><td class="text-right font-bold" style="color:#34d399;">${p.toFixed(0)}%</td></tr>`;
            }).join('') || '<tr><td colspan="3" class="text-center py-3">Belum ada jadwal task.</td></tr>';
            box.innerHTML = `<h3 class="text-base font-bold font-rajdhani uppercase mb-2" style="color:var(--accent);">📅 Gantt Chart Timeline: ${esc(r.data?.project?.name||'')}</h3><table class="w-full text-sm dash-table"><thead><tr><th>Pekerjaan (WBS)</th><th>Timeline Jadwal &amp; Progres (Hijau = Selesai)</th><th class="text-right">Progres</th></tr></thead><tbody class="divide-y font-mono">${rows}</tbody></table>`;
        } else if (mode === 'evm') {
            const r = await apiFetch(`../php-crud/project_evmCRD.php?task=get_evm&project_id=${pid}`);
            const m = r.data?.metrics || {}, cf = r.data?.cashflow || [], cfs = r.data?.cashflow_summary || {};
            const cfRows = cf.map(x => `<tr><td>${esc(x.tgl)}</td><td><b>${esc(x.doc_no)}</b></td><td>${esc(x.ket)}</td><td class="text-right" style="color:#34d399;">${x.cash_in>0?fmtRp(x.cash_in):'-'}</td><td class="text-right" style="color:#f87171;">${x.cash_out>0?fmtRp(x.cash_out):'-'}</td><td class="text-right font-bold">${fmtRp(x.balance)}</td></tr>`).join('') || '<tr><td colspan="6" class="text-center py-3">Belum ada mutasi kas.</td></tr>';
            box.innerHTML = `<h3 class="text-base font-bold font-rajdhani uppercase mb-2" style="color:var(--accent);">⚖️ Detail EVM &amp; Buku Besar Kas: ${esc(r.data?.project?.name||'')}</h3>
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 mb-3 text-sm font-mono">
                <div class="p-2 rounded border" style="background:var(--bg-inner);border-color:var(--border-soft);"><span class="block text-[10px]" style="color:var(--text-sub);">Planned Value (PV)</span><b>${fmtRp(m.pv)}</b></div>
                <div class="p-2 rounded border" style="background:var(--bg-inner);border-color:var(--border-soft);"><span class="block text-[10px]" style="color:var(--text-sub);">Schedule Var (SV)</span><b style="color:${m.sv>=0?'#34d399':'#f87171'};">${fmtRp(m.sv)}</b></div>
                <div class="p-2 rounded border" style="background:var(--bg-inner);border-color:var(--border-soft);"><span class="block text-[10px]" style="color:var(--text-sub);">Cost Var (CV)</span><b style="color:${m.cv>=0?'#34d399':'#f87171'};">${fmtRp(m.cv)}</b></div>
                <div class="p-2 rounded border" style="background:var(--bg-inner);border-color:var(--border-soft);"><span class="block text-[10px]" style="color:var(--text-sub);">Est. Akhir (EAC)</span><b>${fmtRp(m.eac)}</b></div>
                <div class="p-2 rounded border" style="background:var(--bg-inner);border-color:var(--border-soft);"><span class="block text-[10px]" style="color:var(--text-sub);">Net Cashflow</span><b style="color:#38bdf8;">${fmtRp(cfs.net_cashflow)}</b></div></div>
                <div class="overflow-x-auto max-h-80"><table class="w-full text-sm dash-table"><thead><tr><th>Tanggal</th><th>No. Dokumen</th><th>Keterangan</th><th class="text-right">Cash In</th><th class="text-right">Cash Out</th><th class="text-right">Saldo Kas</th></tr></thead><tbody class="divide-y font-mono">${cfRows}</tbody></table></div>`;
        } else if (mode === 'vo') {
            const r = await apiFetch(`../php-crud/project_addendumCRD.php?task=get_detail&project_id=${pid}`);
            const vos = r.data?.addendums || [], rets = r.data?.retentions || [];
            const vRows = vos.map(v => `<tr><td><b>${esc(v.addendum_no)}</b></td><td>${esc(v.vo_type)}</td><td>${esc(v.description)}</td><td class="text-right">${fmtRp(v.amount_delta)}</td><td class="text-center">${esc(v.status)}</td></tr>`).join('') || '<tr><td colspan="5" class="text-center py-2">Belum ada Adendum / VO.</td></tr>';
            const rRows = rets.map(x => `<tr><td><b>${esc(x.inv_no)}</b></td><td>${esc(x.termin_name)}</td><td class="text-right">${fmtRp(x.retention_amount)}</td><td class="text-center">${esc(x.ret_status)}</td></tr>`).join('') || '<tr><td colspan="4" class="text-center py-2">Belum ada termin.</td></tr>';
            box.innerHTML = `<div class="flex justify-between items-center mb-2"><h3 class="text-base font-bold font-rajdhani uppercase" style="color:var(--accent);">📑 Adendum / VO &amp; Retensi: ${esc(r.data?.project?.name||'')}</h3><a href="router?id=183" target="_blank" class="btn-accent text-xs px-2.5 py-1 rounded">+ Input VO / Release Retensi</a></div>
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4"><table class="w-full text-sm dash-table"><thead><tr><th>No. VO</th><th>Jenis</th><th>Uraian</th><th class="text-right">Nilai</th><th>Status</th></tr></thead><tbody class="divide-y font-mono">${vRows}</tbody></table><table class="w-full text-sm dash-table"><thead><tr><th>Invoice</th><th>Termin</th><th class="text-right">Retensi</th><th>Status</th></tr></thead><tbody class="divide-y font-mono">${rRows}</tbody></table></div>`;
        }
    } catch (err) { box.innerHTML = `<div class="text-xs text-red-400">Gagal memuat panel: ${esc(err.message)}</div>`; }
}
</script>
<script src="../js-func/dashboard.scurve.js?v=1798777518"></script>
</body>
</html>