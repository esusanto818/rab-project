<?php
header('ngrok-skip-browser-warning: 1');
/*
Document        : project.progress.m.php
Description     : Lapor Progress (Mobile / PWA)
                  Lapangan mengajukan KLAIM progress dari HP (foto bukti, GPS, antrean offline).
                  Klaim diverifikasi office di modul desktop Progress Proyek (akses level 3).
File related    : - project.progress.m.js
                  - project.progressCRD.php (backend modul desktop, dipakai ulang)
                  - manifest.progress.json, sw.progress.js (optional PWA)
*/
include "../php-func/user.valid.php";   // wajib login; set $_SESSION["FormAccess"]
$appBase = rtrim(BASE_URL, '/') . '/';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#03615e">
<title>Lapor Progress</title>
<link rel="manifest" href="<?= htmlspecialchars($appBase, ENT_QUOTES, "UTF-8") ?>manifest.progress.json">
<link rel="apple-touch-icon" href="<?= htmlspecialchars($appBase, ENT_QUOTES, "UTF-8") ?>assets/icon-192.png">
<link rel="stylesheet" href="../css/app-theme.css?v=<?php echo @filemtime(__DIR__ . '/../css/app-theme.css') ?: time(); ?>">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">

<link rel="stylesheet" href="../css/project.progress.m.css?v=<?= @filemtime(__DIR__ . '/../css/project.progress.m.css') ?: time() ?>">
<script>document.documentElement.setAttribute('data-theme', localStorage.getItem('app_theme') || 'dark');</script>
</head>
<body class="pm">

<header>
    <button id="btnBack" class="btn-back hidden">&larr;</button>
    <h1 id="ttl">📊 Lapor Progress</h1>
    <span id="pillQ" class="pill q hidden"></span>
    <span id="pillNet" class="pill">online</span>
</header>

<main>
    <div id="msg" class="msg hidden"></div>

    <!-- 1) Daftar Proyek -->
    <section id="vList">
        <div id="prjList">
            <div class="card" style="text-align:center">
                <span class="spinner"></span> Memuat daftar proyek...
            </div>
        </div>
    </section>

    <!-- 2) Form Klaim + Riwayat -->
    <section id="vForm" class="hidden">
        <div id="projInfo" class="info" style="margin-bottom:10px"></div>

        <div class="card" id="frmCard">
            <label for="fDate">📅 Tanggal Laporan</label>
            <input type="date" id="fDate">

            <label for="fTask">🧱 Task Proyek</label>
            <select id="fTask"></select>

            <label>📈 Progress Task (%)</label>
            <div class="row" style="align-items:center">
                <input type="range" id="fRange" min="0" max="100" value="0" style="flex:2">
                <div style="flex:1;text-align:right">
                    <span id="lblPct" style="font-size:24px;font-weight:700">0</span>%
                </div>
            </div>
            <input type="number" id="fPct" min="0" max="100" value="0" style="margin-top:6px">

                        <label for="fNotes">📝 Catatan Pekerjaan</label>
            <textarea id="fNotes" rows="2" placeholder="Deskripsi pekerjaan yang sudah selesai..."></textarea>

            <div style="margin:10px 0;padding:10px;border-radius:10px;border:1px solid rgba(148,163,184,0.25);background:rgba(15,23,42,0.35);">
                <div style="font-weight:700;font-size:13px;margin-bottom:6px;color:#38bdf8;">🌦️ Cuaca &amp; Jam Terhenti (Daily Site Report)</div>
                <div class="row" style="gap:6px;margin-bottom:6px;">
                    <select id="fWeather" style="flex:2;"><option value="Cerah">☀️ Cerah</option><option value="Berawan">⛅ Berawan</option><option value="Hujan Ringan">🌦️ Hujan Ringan</option><option value="Hujan Lebat">⛈️ Hujan Lebat / Badai</option></select>
                    <input type="number" id="fDelayHrs" min="0" max="24" step="0.5" value="0" placeholder="Delay (Jam)" style="flex:1;" title="Jam kerja terhenti akibat cuaca">
                </div>
                <div id="weatherAutoInfo" style="font-size:11px;color:#94a3b8;margin-bottom:8px;">Cuaca otomatis akan diisi saat GPS aktif.</div>

                <div style="font-weight:700;font-size:13px;margin-bottom:6px;color:#34d399;">👷 Tenaga Kerja &amp; K3 Lapangan</div>
                <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:6px;text-align:center;margin-bottom:8px;">
                    <div style="padding:6px;border-radius:8px;background:rgba(30,41,59,0.7);"><div style="font-size:11px;">Tukang</div><div class="row" style="justify-content:center;align-items:center;gap:6px;margin-top:4px;"><button type="button" class="sec" style="padding:2px 8px;" onclick="stepMp('mpTukang',-1)">-</button><b id="mpTukang">0</b><button type="button" class="sec" style="padding:2px 8px;" onclick="stepMp('mpTukang',1)">+</button></div></div>
                    <div style="padding:6px;border-radius:8px;background:rgba(30,41,59,0.7);"><div style="font-size:11px;">Kenek</div><div class="row" style="justify-content:center;align-items:center;gap:6px;margin-top:4px;"><button type="button" class="sec" style="padding:2px 8px;" onclick="stepMp('mpKenek',-1)">-</button><b id="mpKenek">0</b><button type="button" class="sec" style="padding:2px 8px;" onclick="stepMp('mpKenek',1)">+</button></div></div>
                    <div style="padding:6px;border-radius:8px;background:rgba(30,41,59,0.7);"><div style="font-size:11px;">Mandor</div><div class="row" style="justify-content:center;align-items:center;gap:6px;margin-top:4px;"><button type="button" class="sec" style="padding:2px 8px;" onclick="stepMp('mpMandor',-1)">-</button><b id="mpMandor">0</b><button type="button" class="sec" style="padding:2px 8px;" onclick="stepMp('mpMandor',1)">+</button></div></div>
                </div>
                <label style="display:flex;align-items:center;gap:6px;font-size:12px;margin:4px 0;"><input type="checkbox" id="fK3Ok" checked style="width:auto;"> 🦺 APD &amp; Safety Briefing K3 Lengkap (Zero Accident)</label>
                <input type="text" id="fEquip" placeholder="🚜 Alat berat/kerja (mis: Molen 1, Scaffolding, Genset)" style="margin-top:6px;">
                <input type="text" id="fIssue" placeholder="⚠️ Kendala lapangan / instruksi pengawas (opsional)" style="margin-top:6px;">
            </div>

            <label>📸 Foto Bukti (wajib, maks 5; foto pertama diperiksa AI)</label>
            <div class="row">
                <button id="btnPhoto" class="sec" type="button">+ Tambah Foto</button>
                <button id="btnGps" class="sec" type="button">📍 Lokasi: -</button>
            </div>
            <input type="file" id="fPhoto" accept="image/*" capture="environment" multiple class="hidden">
            <div id="thumbs" class="thumbs"></div>

            <label for="fEvid">🔗 Bukti Lain (No. BA / Link)</label>
            <input type="text" id="fEvid" maxlength="300" placeholder="Contoh: BA-2026-001 atau https://...">

                        <button id="btnCheckAi" type="button" class="sec" style="width:100%;margin-top:8px;border:1px solid #38bdf8;color:#38bdf8;font-weight:700;">🔍 Analisa Foto vs Task (AI)</button>
            <div id="aiPreviewBox" class="hidden" style="margin-top:8px;padding:10px;border-radius:8px;font-size:12.5px;line-height:1.45;"></div>

            <button id="btnSave" type="button" class="app-btn app-btn-primary" style="margin-top:10px;">💾 Simpan Klaim</button>
        </div>

        <!-- Antrean Offline -->
        <div id="qBox"></div>

        <!-- Riwayat -->
        <h2 style="font-size:16px;margin:16px 0 8px">📋 Riwayat Klaim</h2>
        <div id="hist">
            <div class="card" style="text-align:center">
                <span class="spinner"></span> Memuat riwayat...
            </div>
        </div>
    </section>
</main>

<!-- Bottom Navigation -->
<div class="bottom-nav">
    <a href="dashboard.php">🏠 Dashboard</a>
    <a href="stock.card.m.php">📦 Stok</a>
    <a href="project.progress.m.php" class="active">📊 Progress</a>
</div>

<script>
window.formAccess = <?php echo json_encode(intval($_SESSION["FormAccess"] ?? 0)); ?>;
window.APP_BASE_URL = <?php echo json_encode($appBase); ?>;
</script>
<script type="text/javascript" src="<?= htmlspecialchars($appBase, ENT_QUOTES, "UTF-8") ?>js/project.progress.m.js?v=<?= @filemtime(__DIR__ . '/../js/project.progress.m.js') ?: time() ?>"></script>
</body>
</html>