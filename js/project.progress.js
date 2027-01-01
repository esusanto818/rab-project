/*
  Document      : project.progress.js?v=20261222c
  Description   : Progress Proyek (level proyek). Grid utama = daftar proyek dengan indikator progress terverifikasi vs biaya
                  (Earned Value sederhana); klik baris -> panel detail di bawah grid (angka EVM + riwayat klaim + tombol aksi).
                  Alur: lapangan mengajukan klaim (persen + bukti) -> orang LAIN memverifikasi / menolak -> baru projects.progress berubah.
                  Nilai hasil  = Budget (x kurs anggaran) x progress terverifikasi
                  Biaya aktual = pemakaian material (issue PROJECT) + biaya non-material
                  Indeks biaya = Nilai hasil / Biaya aktual (kuning < 0,90; merah < 0,80 -- ambang dari server)
  Backend       : /rab-project/dev/php-crud/project.progressCRD.php
  [NEW 2026-10-13 #2] Dialog Lapor Progress memakai gaya gelap (tombol Ajukan / Batal kini terbaca) + unggah bukti foto / PDF
                  (maks 5 file x 5 MB) + isian teks (no. BAP). Tombol Verifikasi mengikuti flag server allow_self_verify;
                  untuk klaim milik sendiri tampil keterangan 'verifikasi oleh pengguna lain'.
  [NEW 2026-10-13] Tombol '+ Lapor Progress' di panel detail (selain ikon Add di toolbar); tombol Verifikasi / Tolak / Batalkan
                  muncul di baris klaim berstatus Diajukan. Edit / Hapus sengaja dinonaktifkan (klaim tidak boleh diubah: jejak audit).
*/

Ext.onReady(function () {
    Ext.QuickTips.init();
    // [NEW] gaya dialog gelap (sama dengan dialog Konfirmasi Dikirim di Warehouse Issuing) agar tombol & field terbaca
    /* [CSS-UNIFIED] Style dipindahkan ke css/app-theme.css */

    // CSS Tombol Ikon Aksi Satu Baris
    /* [CSS-UNIFIED] Style dipindahkan ke css/app-theme.css */

    document.getElementById("mainHeaderText").innerHTML = "Progress <em>Proyek &amp; Subkon</em>";

    var APP_BASE_URL = window.APP_BASE_URL || '/';
  var CRD = APP_BASE_URL + 'php-crud/project.progressCRD.php';
    var ACCESS_REPORT = 2;      // lapor / batalkan klaim
    var ACCESS_VERIFY = 3;
    var ACCESS_RESET  = 4;
    var dataRecord = null;      // baris proyek terpilih
    var currentUserId = 0;      // dari list_log (untuk aturan pelapor != pemverifikasi)
    var allowSelfVerify = false; // dari list_log: bila true, pelapor boleh memverifikasi klaimnya sendiri (uji coba)
    var thresholds = { yellow: 0.9, red: 0.8 };

    function getFormAccess() {
        return (typeof formAccess !== 'undefined') ? formAccess : (window.formAccess || 0);
    }
    function enc(v) { return Ext.util.Format.htmlEncode(v == null ? '' : v); }
    function ymd(d) {
        var m = d.getMonth() + 1, dd = d.getDate();
        return d.getFullYear() + '-' + (m < 10 ? '0' + m : m) + '-' + (dd < 10 ? '0' + dd : dd);
    }
    function fmtAmt(v) { return Ext.util.Format.number(v || 0, '0,000.00'); }
    function fmtCpi(v) { return (v === null || v === undefined) ? '-' : Ext.util.Format.number(v, '0.00'); }

    function ajax(params, onOk, onFail) {
        Ext.Ajax.request({
            url: CRD, method: 'POST', params: params,
            success: function (response) {
                var res;
                try { res = Ext.util.JSON.decode(response.responseText); }
                catch (e) { Ext.Msg.alert('Gagal', 'Respons server tidak valid (cek error_log PHP).'); return; }
                onOk(res);
            },
            failure: function () { if (onFail) onFail(); else Ext.Msg.alert('Gagal', 'Gagal menghubungi server.'); }
        });
    }

    function normalizeProofUrl(url) {
        var value = String(url || '').replace(/^\s+|\s+$/g, '');
        if (!value) { return ''; }

        // URL lama dari lokasi aplikasi sebelumnya.
        // Hanya path bukti progress yang dinormalisasi.
        var match = value.match(/^\/(?:proyek|rab-project)\/uploads\/progress\/(.+)$/i)
                 || value.match(/^\/uploads\/progress\/(.+)$/i);

        if (match) {
            var base = String(APP_BASE_URL || '/');
            if (base.charAt(base.length - 1) !== '/') {
                base += '/';
            }
            return base + 'uploads/progress/' + match[1];
        }

        return value;
    }

    function proofLinks(ref) {
        if (!ref) return '-';
        var parts = String(ref).split('|'), out = [], n = 0;
        for (var i = 0; i < parts.length; i++) {
            var item = String(parts[i] || '').trim();
            if (!item) continue;
            if (item.indexOf('uploads/progress/') >= 0 || /\.(jpg|jpeg|png|gif|webp|pdf)$/i.test(item)) {
                n++;
                var fname = item.split('/').pop().split('?')[0];
                var url = '../php-crud/project.progressCRD.php?task=photo&file=' + encodeURIComponent(fname);
                out.push('<a href="' + url + '" target="_blank" rel="noopener" style="color:#38bdf8;font-weight:700;text-decoration:underline;">Foto ' + n + '</a>');
            } else {
                out.push('<span>' + enc(item) + '</span>');
            }
        }
        return out.length ? out.join(', ') : '-';
    }

    function cpiColor(st) {
        switch (st) {
            case 'OK': return '#00ff4c !important';
            case 'KUNING': return '#e6a817 !important';
            case 'MERAH': return '#ff4d3d !important';
        }
        return '#999999 !important';
    }
    function claimColor(st) {
        switch (st) {
            case 'Diajukan': return '#e6a817 !important';
            case 'Diverifikasi': return '#00ff4c !important';
            case 'Ditolak': return '#ff4d3d !important';
        }
        return '#999999 !important';
    }

    // ------------------------------------------------------------
    // 0. Split-View Layout (36% Daftar Proyek Kiri + 64% Detail Progress Kanan)
    // ------------------------------------------------------------
    var gridContainer = document.getElementById('divMainGrid');
    var parentEl = gridContainer.parentNode;
    var screenH = window.innerHeight || document.documentElement.clientHeight || 700;
    var splitH = Math.max(520, screenH - 185);
    var mainHeight = splitH;
    var DtlHeight = splitH;

    var kpiStripEl = document.createElement('div');
    kpiStripEl.className = 'pr-kpi-strip';
    kpiStripEl.innerHTML =
        '<div class="pr-kpi-card" id="pgKpiAll" style="cursor:pointer;" title="Klik tampilkan semua proyek"><div><div class="pr-kpi-label">Total Proyek</div><div class="pr-kpi-val" id="pgKpiTotal">0</div><div class="pr-kpi-sub" id="pgKpiTotalSub">-</div></div><div class="pr-kpi-icon" style="background:rgba(56,189,248,0.15);color:#38bdf8;">&#128193;</div></div>' +
        '<div class="pr-kpi-card" id="pgKpiPend" style="cursor:pointer;" title="Klik filter proyek dengan klaim menunggu verifikasi"><div><div class="pr-kpi-label">Menunggu Verifikasi</div><div class="pr-kpi-val" id="pgKpiPending" style="color:#fbbf24;">0 Klaim</div><div class="pr-kpi-sub" id="pgKpiPendingSub">-</div></div><div class="pr-kpi-icon" style="background:rgba(245,158,11,0.15);color:#fbbf24;">&#9203;</div></div>' +
        '<div class="pr-kpi-card"><div><div class="pr-kpi-label">Rata-rata Progress Fisik</div><div class="pr-kpi-val" id="pgKpiAvgProg" style="color:#38bdf8;">0%</div><div class="pr-kpi-sub">Terverifikasi lapangan</div></div><div class="pr-kpi-icon" style="background:rgba(56,189,248,0.15);color:#38bdf8;">&#128200;</div></div>' +
        '<div class="pr-kpi-card"><div><div class="pr-kpi-label">Total Nilai Hasil (EV)</div><div class="pr-kpi-val" id="pgKpiEv" style="color:#34d399;font-size:18px;">Rp 0</div><div class="pr-kpi-sub" id="pgKpiCostSub">Biaya aktual: Rp 0</div></div><div class="pr-kpi-icon" style="background:rgba(16,185,129,0.15);color:#34d399;">&#10004;</div></div>';

    var splitWrapEl = document.createElement('div');
    splitWrapEl.className = 'pr-split-wrap';
    var leftColEl = document.createElement('div');
    var rightColEl = document.createElement('div');

    parentEl.insertBefore(kpiStripEl, gridContainer);
    parentEl.insertBefore(splitWrapEl, gridContainer);
    leftColEl.appendChild(gridContainer);
    splitWrapEl.appendChild(leftColEl);
    splitWrapEl.appendChild(rightColEl);

    var dtlDiv = document.createElement('div');
    dtlDiv.id = 'progDtlContainer';
    dtlDiv.className = 'pr-task-card';
    dtlDiv.style.height = DtlHeight + 'px';
    dtlDiv.style.maxHeight = DtlHeight + 'px';
    dtlDiv.style.overflowY = 'auto';
    dtlDiv.style.marginBottom = '0';
    dtlDiv.innerHTML = '<div class="pr-task-hdr"><span>Monitoring Progress &amp; Riwayat Klaim</span></div><div style="padding:24px;text-align:center;color:#94a3b8;">Pilih proyek di panel kiri untuk melihat Earned Value dan riwayat klaim progress.</div>';
    rightColEl.appendChild(dtlDiv);

    function loadDetail(projectId) {
        ajax({ task: 'list_log', project_id: projectId }, function (res) {
            if (!res.success) {
                dtlDiv.innerHTML = '<div style="padding:10px">' + enc(res.message || 'Gagal memuat riwayat klaim.') + '</div>';
                dtlDiv.style.display = 'block';
                return;
            }
            currentUserId = res.user_id || 0;
            allowSelfVerify = !!res.allow_self_verify;
            renderDetail(res.data || []);
        }, function () {
            dtlDiv.innerHTML = '<div style="padding:10px">Gagal terhubung ke server.</div>';
            dtlDiv.style.display = 'block';
        });
    }

    function renderDetail(rows) {
        var d = dataRecord;
        if (!d) { dtlDiv.style.display = 'none'; return; }
        var noBudget = !(d.budget_base > 0);
        var canReport = getFormAccess() >= ACCESS_REPORT && (d.status === 'Belum Mulai' || d.status === 'Berjalan' || d.status === 'Tertunda');
        var canReset = getFormAccess() >= ACCESS_RESET && (d.progress > 0 || rows.length > 0);
        var resetBtnHtml = canReset ? '<button type="button" id="pgResetBtn" style="padding:6px 12px;background:#8e2b22;color:#fff;border:1px solid #b91c1c;border-radius:6px;cursor:pointer;font-weight:700;font-size:12px;">&#8634; Reset (0%)</button>' : '';
        var reportBtnHtml = canReport
            ? '<button type="button" id="pgReportBtn" class="pr-btn-all-mat" style="background:#0284c7;border-color:#38bdf8;">+ Lapor Progress</button>'
            : '<span style="font-size:11px;color:#94a3b8;">' + (getFormAccess() < ACCESS_REPORT ? 'Read-only' : 'Status: ' + enc(d.status)) + '</span>';
        var cpiTitle = (d.cpi_status === 'OK' ? 'Efisien (Sesuai Anggaran)' : (d.cpi_status === 'KUNING' ? 'Waspada (Mendekati Batas)' : (d.cpi_status === 'MERAH' ? (d.progress <= 0 ? 'Biaya Awal (Fisik 0%)' : 'Over Budget') : (d.cpi_status === 'NO BUDGET' ? 'Tanpa RAB' : 'Belum Ada Biaya'))));

        var html = '<div class="pr-task-hdr">' +
                   '<span>Progress: ' + enc(d.name) + ' (' + d.progress + '%) &mdash; <span style="color:#7dd3fc;">' + cpiTitle + '</span></span>' +
                   '<div style="display:flex;gap:8px;align-items:center;">' + resetBtnHtml + reportBtnHtml + '</div></div>' +
                   '<div style="padding:12px 14px;">' +
                   '<div class="pj-meta-grid">' +
                   '<div class="pj-meta-box"><div class="pj-meta-lbl">Budget Setara &amp; Progress</div><div class="pj-meta-val">' + (noBudget ? 'Belum diisi' : 'Rp ' + fmtAmt(d.budget_base)) + ' <span style="color:#38bdf8;">(' + d.progress + '%)</span></div></div>' +
                   '<div class="pj-meta-box"><div class="pj-meta-lbl">Nilai Hasil (Earned Value)</div><div class="pj-meta-val" style="color:#34d399;">Rp ' + fmtAmt(d.earned_value) + '</div></div>' +
                   '<div class="pj-meta-box"><div class="pj-meta-lbl">Biaya Aktual &amp; Indeks (CPI)</div><div class="pj-meta-val">Rp ' + fmtAmt(d.cost_actual) + ' <span style="color:#fbbf24;">(CPI: ' + fmtCpi(d.cpi) + ')</span></div></div>' +
                   '</div>' +
                   '<div style="font-size:11.5px;color:#94a3b8;margin-bottom:10px;">Rincian biaya: Material <b>Rp ' + fmtAmt(d.cost_material) + '</b> + Lainnya <b>Rp ' + fmtAmt(d.cost_other) + '</b>' +
                   (d.cost_pct !== null ? ' &bull; Rasio Biaya/Budget: <b>' + fmtAmt(d.cost_pct) + '%</b>' : '') +
                   ' &bull; Ambang CPI: Kuning &lt; ' + fmtCpi(thresholds.yellow) + ', Merah &lt; ' + fmtCpi(thresholds.red) + '</div>' +
                   '<table class="pr-task-tbl" width="100%" cellSpacing="0" cellPadding="0"><thead><tr>' +
                   '<th align="left">Tanggal</th><th align="left">Task Proyek</th><th align="right">Klaim</th><th align="left">SPK By</th><th align="left">Progress Update By</th><th align="left">Bukti</th>' +
                   '<th align="left">Catatan</th><th align="center">Status</th><th align="left">Verifikasi</th><th align="center">Aksi</th></tr></thead><tbody>';

        if (!rows.length) {
            html += '<tr><td colspan="10" style="padding:15px; text-align:center">Belum ada klaim progress. Klik "+ Lapor Progress" untuk mengajukan; verifikasi dilakukan pengguna lain (akses level 3).</td></tr>';
        }

        // SVG Icons untuk tombol aksi
        var iconCheck = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>';
        var iconCross = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>';
        var iconEdit  = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>';
        var iconReturn = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 14 4 9 9 4"></polyline><path d="M20 20v-7a4 4 0 0 0-4-4H4"></path></svg>';
        var iconBan   = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line></svg>';

        Ext.each(rows, function (r) {
            var acts = '';
            if (r.status === 'Diajukan' || r.status === 'Dikembalikan') {
                var btnList = [];
                if (r.status === 'Dikembalikan') { acts += '<span style="font-size:11px;color:#fb923c;font-weight:bold;display:block;margin-bottom:3px;">Perlu Revisi</span>'; }
                if (r.status === 'Diajukan' && getFormAccess() >= ACCESS_VERIFY && (allowSelfVerify || r.reported_by !== currentUserId)) {
                    btnList.push('<button type="button" class="pgAct btn-act-icon btn-verify" data-act="verify" data-id="' + r.id + '" title="Verifikasi Progress">' + iconCheck + '</button>');
                    btnList.push('<button type="button" class="pgAct btn-act-icon" style="background:#d97706;color:#fff;" data-act="return" data-id="' + r.id + '" title="Kembalikan untuk Revisi">' + iconReturn + '</button>');
                    btnList.push('<button type="button" class="pgAct btn-act-icon btn-reject" data-act="reject" data-id="' + r.id + '" title="Tolak Permanen">' + iconCross + '</button>');
                } else if (r.reported_by === currentUserId) {
                    acts += '<span style="font-size:11px">Anda pelapor: verifikasi oleh pengguna lain</span> ';
                } else if (getFormAccess() < ACCESS_VERIFY) {
                    acts += '<span style="font-size:11px">menunggu verifikator</span> ';
                }
                
                if (getFormAccess() >= ACCESS_REPORT && (r.reported_by === currentUserId || getFormAccess() >= ACCESS_VERIFY)) {
                    btnList.push('<button type="button" class="pgAct btn-act-icon" style="background:#0369a1;color:#fff;" data-act="edit" data-id="' + r.id + '" title="Edit / Revisi Klaim">' + iconEdit + '</button>');
                    btnList.push('<button type="button" class="pgAct btn-act-icon btn-cancel" data-act="cancel" data-id="' + r.id + '" title="Batalkan Klaim">' + iconBan + '</button>');
                }

                if (btnList.length > 0) {
                    acts = '<div style="display:inline-flex; align-items:center; justify-content:center; gap:4px; white-space:nowrap">' + btnList.join('') + '</div>';
                }
            }

            var ver = r.verified_at ? enc(r.verifier_name || '-') + '<br><span style="font-size:11px">' + enc(String(r.verified_at).substr(0, 16)) + '</span>' : '-';
            if (r.verify_note) ver += '<br><span style="font-size:11px">' + enc(r.verify_note) + '</span>';
            if (r.snap_cpi !== null && r.snap_cpi !== undefined) ver += '<br><span style="font-size:11px">indeks saat verifikasi ' + fmtCpi(r.snap_cpi) + '</span>';
            
            var subTag = r.subcon_contract_no ? '<br><span style="font-size:11px;color:#38bdf8;">Subkon: ' + enc(r.subcontractor_name || '-') + ' (' + enc(r.subcon_contract_no) + ')' + (r.subcon_progress_ref ? ' &rarr; <b>' + enc(r.subcon_progress_ref) + '</b>' : '') + '</span>' : '';
            var taskLabel = r.task_name ? (enc(r.task_name) + (r.task_percent_claimed !== null && r.task_percent_claimed !== undefined ? ' <b>(' + r.task_percent_claimed + '%)</b>' : '') + subTag) : '-';
            var stColor = r.status === 'Diverifikasi' ? '#34d399' : (r.status === 'Dikembalikan' ? '#fb923c' : (String(r.status).indexOf('Ditolak') === 0 ? '#f87171' : '#fbbf24'));
            html += '<tr class="data-row">' +
                    '<td align="left">' + enc(r.report_date) + '</td>' +
                    '<td align="left">' + taskLabel + '</td>' +
                    '<td align="right" style="white-space:nowrap;">' + (r.task_percent_claimed !== null && r.task_percent_claimed !== undefined && Number(r.task_percent_claimed) > 0 ? '<b>Task: ' + Number(r.task_percent_claimed) + '%</b><br><span style="font-size:11px;color:#94a3b8;">Proyek: ' + r.prev_percent + '% &rarr; ' + r.percent_claimed + '%</span>' : '<b>' + r.percent_claimed + '%</b> <span style="font-size:11px;color:#94a3b8;">(dari ' + r.prev_percent + '%)</span>') + '</td>' +
                    '<td align="left">' + enc(r.req_by_name || '-') + '</td>' +
                    '<td align="left">' + enc(r.reporter_name || '-') + '</td>' +
                    '<td align="left">' + proofLinks(r.evidence_ref) + '</td>' +
                    '<td align="left">' + enc(r.note || '') + '</td>' +
                    '<td align="center" style="font-weight:bold;color:' + stColor + '">' + enc(r.status) + '</td>' +
                    '<td align="left">' + ver + '</td>' +
                    '<td align="center" style="white-space:nowrap">' + acts + '</td></tr>';
        });
        html += '</tbody></table></div>';
        dtlDiv.innerHTML = html;
        dtlDiv.style.display = 'block';

        var rb = document.getElementById('pgReportBtn');
        if (rb) { rb.onclick = function () { openClaimWindow(dataRecord); }; }
        var resetBtn = document.getElementById('pgResetBtn');
        if (resetBtn) { resetBtn.onclick = function () { Ext.Msg.show({ title: 'Reset Progress (0%)', msg: 'Reset progress proyek <b>' + enc(d.name) + '</b> ke <b>0%</b> dan hapus seluruh transaksi + jurnal terkait?<br>Alasan reset (min. 5 karakter):', width: 520, minWidth: 520, prompt: true, multiline: 75, buttons: Ext.Msg.OKCANCEL, fn: function (btn, text) { if (btn !== 'ok') return; text = Ext.util.Format.trim(text || ''); if (text.length < 5) { Ext.Msg.alert('Peringatan', 'Alasan minimal 5 karakter.'); return; } ajax({ task: 'reset_progress', project_id: d.id, reason: text }, function (res) { Ext.Msg.alert(res.success ? 'Sukses' : 'Gagal', res.message || ''); if (res.success) refreshAll(d.id); }); } }); }; }

        var btns = dtlDiv.querySelectorAll('.pgAct');
        for (var i = 0; i < btns.length; i++) {
            btns[i].onclick = function () {
                var id = parseInt(this.getAttribute('data-id'), 10), act = this.getAttribute('data-act');
                var claim = null;
                Ext.each(rows, function (r) { if (r.id === id) { claim = r; } });
                if (claim) doAction(act, claim);
            };
        }
    }

    // ------------------------------------------------------------
    // 1. Store & grid utama
    // ------------------------------------------------------------
    var projField = [
        { name: 'id', type: 'int' }, { name: 'name' }, { name: 'status' }, { name: 'progress', type: 'int' },
        { name: 'budget_base', type: 'float' }, { name: 'contract_value', type: 'float' },
        { name: 'cost_material', type: 'float' }, { name: 'cost_other', type: 'float' }, { name: 'cost_actual', type: 'float' },
        { name: 'earned_value', type: 'float' }, { name: 'cost_pct', type: 'float' }, { name: 'cpi', type: 'float' },
        { name: 'cpi_status' }, { name: 'pending_count', type: 'int' }
    ];

    function updateProgressKpis() {
        var total = mainDs.getCount(), running = 0, pendClaims = 0, pendProjs = 0, sumProg = 0, sumEv = 0, sumCost = 0;
        mainDs.each(function (r) {
            if ((r.get('status') || '') === 'Berjalan') running++;
            var p = parseInt(r.get('pending_count'), 10) || 0;
            if (p > 0) { pendClaims += p; pendProjs++; }
            sumProg += parseFloat(r.get('progress')) || 0;
            sumEv += parseFloat(r.get('earned_value')) || 0;
            sumCost += parseFloat(r.get('cost_actual')) || 0;
        });
        var avgProg = total > 0 ? Math.round(sumProg / total) : 0;
        var setT = function (id, txt) { var el = document.getElementById(id); if (el) el.innerHTML = txt; };
        setT('pgKpiTotal', total + ' Proyek');
        setT('pgKpiTotalSub', running + ' sedang berjalan');
        setT('pgKpiPending', pendClaims + ' Klaim');
        setT('pgKpiPendingSub', pendProjs > 0 ? ('Di ' + pendProjs + ' proyek') : 'Semua sudah diverifikasi');
        setT('pgKpiAvgProg', avgProg + '%');
        setT('pgKpiEv', 'Rp ' + Ext.util.Format.number(sumEv, '0,000'));
        setT('pgKpiCostSub', 'Biaya aktual: Rp ' + Ext.util.Format.number(sumCost, '0,000'));
    }

    mainDs = new Ext.data.Store({
        url: CRD, idProperty: 'id', baseParams: { task: 'list_projects' },
        reader: new Ext.data.JsonReader({ root: 'data', totalProperty: 'totalCount' }, projField),
        listeners: {
            load: function (store) {
                var t = (store.reader.jsonData || {}).thresholds;
                if (t) { thresholds = t; }
                updateProgressKpis();
                if (store.getCount() > 0 && !dataRecord) {
                    gridMain.getSelectionModel().selectFirstRow();
                    var first = store.getAt(0);
                    if (first) { dataRecord = first.data; loadDetail(dataRecord.id); }
                }
            },
            exception: function (proxy, type, action, options, response) {
                var msg = 'Gagal memuat data dari server.';
                try { var r = Ext.util.JSON.decode(response.responseText); if (r && r.message) msg = r.message; } catch (e) {}
                Ext.Msg.alert('Gagal', msg);
            }
        }
    });
    mainDs.load();

    setTimeout(function () {
        var bAll = document.getElementById('pgKpiAll'), bPend = document.getElementById('pgKpiPend');
        if (bAll) bAll.onclick = function () { mainDs.clearFilter(); };
        if (bPend) bPend.onclick = function () { mainDs.filterBy(function (r) { return (parseInt(r.get('pending_count'), 10) || 0) > 0; }); };
    }, 100);
    window.addEventListener('resize', function () {
        var nh = Math.max(520, (window.innerHeight || 700) - 185);
        if (gridMain && gridMain.setHeight) gridMain.setHeight(nh);
        if (dtlDiv) { dtlDiv.style.height = nh + 'px'; dtlDiv.style.maxHeight = nh + 'px'; }
    });

    var gridMain = new Ext.grid.GridPanel({
        store: mainDs, renderTo: 'divMainGrid', title: 'Daftar Proyek & Progress', height: mainHeight,
        columns: [
            { header: 'Proyek & Status', dataIndex: 'name', width: 175, renderer: function (v, meta, rec) {
                var st = rec.get('status') || '-';
                var bg = st === 'Selesai' ? '#16a34a' : (st === 'Berjalan' ? '#0284c7' : '#475569');
                var bgt = parseFloat(rec.get('budget_base')) || 0;
                return '<div style="font-weight:700;font-size:13.5px;line-height:1.3;">' + enc(v || '') + '</div>' +
                       '<div style="margin-top:3px;display:flex;align-items:center;gap:6px;"><span style="display:inline-block;padding:1px 7px;border-radius:10px;font-size:10px;font-weight:700;background:' + bg + ';color:#fff;">' + enc(st) + '</span>' +
                       '<span style="font-size:11px;color:#94a3b8;">Bgt: ' + Ext.util.Format.number(bgt, '0,000') + '</span></div>';
            }},
            { header: 'Progress & Hasil', dataIndex: 'progress', width: 120, align: 'center', renderer: function (v, meta, rec) {
                var pct = parseInt(v, 10) || 0, ev = parseFloat(rec.get('earned_value')) || 0;
                var barCol = pct >= 100 ? '#16a34a' : (pct > 0 ? '#0284c7' : '#64748b');
                return '<div style="font-weight:700;font-size:12px;">' + pct + '%</div>' +
                       '<div class="pr-pbar-bg"><div class="pr-pbar-fill" style="width:' + Math.min(100, pct) + '%;background:' + barCol + ';"></div></div>' +
                       '<div style="font-size:10.5px;color:#34d399;margin-top:3px;">EV: ' + Ext.util.Format.number(ev, '0,000') + '</div>';
            }},
            { header: 'Indikator & Antrean', dataIndex: 'cpi_status', width: 125, align: 'center', renderer: function (v, meta, rec) {
                var prog = rec ? Number(rec.get('progress') || 0) : 0;
                var pend = rec ? (parseInt(rec.get('pending_count'), 10) || 0) : 0;
                var badge = '<span style="display:inline-block;padding:2px 7px;border-radius:6px;font-size:10.5px;background:#0f172a;color:#94a3b8;border:1px solid #334155;">Belum Ada Biaya</span>';
                if (v === 'OK') badge = '<span style="display:inline-block;padding:2px 7px;border-radius:6px;font-size:10.5px;background:#065f46;color:#6ee7b7;border:1px solid #10b981;">&#10003; Efisien</span>';
                else if (v === 'KUNING') badge = '<span style="display:inline-block;padding:2px 7px;border-radius:6px;font-size:10.5px;background:#78350f;color:#fcd34d;border:1px solid #f59e0b;">&#9888; Waspada</span>';
                else if (v === 'MERAH' && prog <= 0) badge = '<span style="display:inline-block;padding:2px 7px;border-radius:6px;font-size:10.5px;background:#7c2d12;color:#fdba74;border:1px solid #f97316;">&#9203; Biaya Awal</span>';
                else if (v === 'MERAH') badge = '<span style="display:inline-block;padding:2px 7px;border-radius:6px;font-size:10.5px;background:#7f1d1d;color:#fca5a5;border:1px solid #ef4444;">&#10005; Over Budget</span>';
                else if (v === 'NO BUDGET') badge = '<span style="display:inline-block;padding:2px 7px;border-radius:6px;font-size:10.5px;background:#1e293b;color:#94a3b8;border:1px solid #475569;">Tanpa RAB</span>';
                var pendHtml = pend > 0 ? '<div style="margin-top:3px;"><span style="display:inline-block;padding:1px 6px;border-radius:10px;font-size:10px;font-weight:700;background:#d97706;color:#fff;">' + pend + ' menunggu</span></div>' : '';
                return badge + pendHtml;
            }}
        ],
        stripeRows: true, viewConfig: { forceFit: true, scrollOffset: 0 }, loadMask: true,
        listeners: { rowclick: function (grid, rowIndex) {
            var rec = grid.getStore().getAt(rowIndex);
            if (!rec) return;
            dataRecord = rec.data;
            loadDetail(dataRecord.id);
        }}
    });

    editDataDisable();
    mainBtnDisable('#deleteData');
    mainBtnEnable('#addData');
    document.getElementById('addData').title = 'Lapor Progress (pilih proyek dulu)';

    function refreshAll(projectId) {
        mainDs.load({
            callback: function () {
                var idx = mainDs.findBy(function (r) { return r.get('id') === projectId; });
                if (idx >= 0) {
                    dataRecord = mainDs.getAt(idx).data;
                    loadDetail(projectId);
                } else {
                    dataRecord = null;
                    dtlDiv.style.display = 'none';
                }
            }
        });
    }

    // ------------------------------------------------------------
    // 2. Aksi: lapor, verifikasi, tolak, batalkan
    // ------------------------------------------------------------
    document.getElementById('addData').onclick = function () {
        if (getFormAccess() < ACCESS_REPORT) {
            Ext.Msg.alert('Akses Ditolak', 'Anda tidak memiliki hak akses untuk melaporkan progress.');
            return;
        }
        if (!dataRecord) { Ext.Msg.alert('Peringatan', 'Pilih proyek terlebih dahulu dari tabel.'); return; }
        if (dataRecord.status !== 'Belum Mulai' && dataRecord.status !== 'Berjalan' && dataRecord.status !== 'Tertunda') {
            Ext.Msg.alert('Peringatan', 'Progress hanya bisa dilaporkan untuk proyek berstatus Berjalan / Tertunda (status sekarang: ' + dataRecord.status + ').');
            return;
        }
        openClaimWindow(dataRecord);
    };

    function openClaimWindow(proj, editClaim) {
        var isEdit = !!editClaim;
        var taskStore = new Ext.data.ArrayStore({
            idIndex: 0,
            fields: ['id', 'task_name', 'task_label', 'subcon_contract_id', 'subcontractor_name', 'contract_no', { name: 'progress', type: 'float' }]
        });
        ajax({ task: 'list_tasks', project_id: proj.id }, function (res) {
            if (!res.success) {
                Ext.Msg.alert('Gagal Muat Task', res.message || 'Gagal mengambil daftar task.');
                return;
            }
            var arr = [];
            Ext.each(res.data || [], function (r) {
                arr.push([parseInt(r.id, 10), r.task_name, r.task_label || r.task_name, r.subcon_contract_id, r.subcontractor_name, r.contract_no, parseFloat(r.progress || 0)]);
            });
            taskStore.loadData(arr);
            if (isEdit && editClaim.task_id) {
                fTask.setValue(parseInt(editClaim.task_id, 10));
            }
        });
        var fTask = new Ext.form.ComboBox({
            fieldLabel: 'Task Proyek',
            store: taskStore,
            valueField: 'id',
            displayField: 'task_name',
            mode: 'local',
            triggerAction: 'all',
            editable: false,
            forceSelection: true,
            allowBlank: false,
            anchor: '95%',
            emptyText: 'Pilih task yang dikerjakan...',
            tpl: '<tpl for="."><div class="x-combo-list-item">{task_label}</div></tpl>',
            listeners: {
                select: function (cb, rec) {
                    var curT = parseFloat(rec.get('progress') || 0);
                    fPct.setMinValue(Math.min(100, Math.floor(curT) + 1));
                    if (!fPct.getValue() || fPct.getValue() <= curT) {
                        fPct.setValue(Math.min(100, Math.floor(curT) + 10));
                    }
                }
            }
        });
        var initDt = (isEdit && editClaim.report_date) ? Date.parseDate(String(editClaim.report_date).substr(0, 10), 'Y-m-d') : new Date();
        var fDate = new Ext.form.DateField({ fieldLabel: 'Tanggal Laporan', format: 'd/m/Y', value: initDt || new Date(), maxValue: new Date(), allowBlank: false, width: 130 });
        var fPct = new Ext.form.NumberField({
            fieldLabel: 'Progress Task (%)', allowDecimals: false, allowNegative: false, minValue: 1, maxValue: 100,
            value: (isEdit && editClaim.task_percent_claimed) ? Number(editClaim.task_percent_claimed) : undefined,
            allowBlank: false, width: 90
        });
        var fEvid = new Ext.form.TextField({ fieldLabel: 'No. BAP / keterangan bukti', anchor: '95%' });
        var fNote = new Ext.form.TextArea({ fieldLabel: 'Catatan', anchor: '95%', height: 55 });

        var proofs = [], uploading = 0, initBap = [];
        if (isEdit && editClaim.evidence_ref) { String(editClaim.evidence_ref).split(/[\r\n|]+/).forEach(function (it) { it = String(it || '').trim(); if (!it) return; if (it.indexOf('uploads/progress/') >= 0 || /\.(jpg|jpeg|png|gif|webp|pdf)$/i.test(it)) proofs.push(it); else initBap.push(it); }); if (initBap.length) fEvid.setValue(initBap.join(', ')); }
        if (isEdit && editClaim.note) { fNote.setValue(String(editClaim.note).replace(/\s*\[AI Verified:.*?\]$/, '')); }
        var fProofList = new Ext.form.DisplayField({ fieldLabel: 'Bukti foto / PDF', anchor: '95%', value: '' });
        function renderProofs() {
            var h = '';
            for (var i = 0; i < proofs.length; i++) {
                h += '<div>' + (i + 1) + '. ' + proofLinks(proofs[i]) + ' &nbsp;<span style="cursor:pointer;font-weight:bold" title="Hapus" onclick="window.pgProofRemove(' + i + ');">&#10005;</span></div>';
            }
            if (uploading > 0) { h += '<div >Mengunggah ' + uploading + ' file...</div>'; }
            fProofList.setValue(h || '<span >Belum ada file</span>');
        }
        window.pgProofRemove = function (i) { proofs.splice(i, 1); renderProofs(); };
        var fileInput = document.createElement('input');
        fileInput.type = 'file';
        fileInput.accept = 'image/*,.pdf';
        fileInput.style.display = 'none';
        document.body.appendChild(fileInput);
        fileInput.onchange = function () {
            var f = fileInput.files && fileInput.files[0];
            if (!f) { return; }
            if (proofs.length + uploading >= 5) { Ext.Msg.alert('Peringatan', 'Bukti maksimal 5 file.'); fileInput.value = ''; return; }
            if (f.size > 5 * 1024 * 1024) { Ext.Msg.alert('Peringatan', 'Ukuran file maksimal 5 MB.'); fileInput.value = ''; return; }
            var fd = new FormData();
            fd.append('task', 'upload_evidence');
            fd.append('file', f);
            fileInput.value = '';
            uploading++; renderProofs();
            var xhr = new XMLHttpRequest();
            xhr.open('POST', CRD);
            xhr.onload = function () {
                uploading--;
                var o;
                try { o = Ext.decode(xhr.responseText); } catch (e) { renderProofs(); Ext.Msg.alert('Gagal', 'Respons server tidak valid (cek error_log PHP).'); return; }
                if (!o.success) { renderProofs(); Ext.Msg.alert('Gagal', o.message || 'Unggah gagal.'); return; }
                proofs.push(o.data.url); renderProofs();
            };
            xhr.onerror = function () { uploading--; renderProofs(); Ext.Msg.alert('Gagal', 'Koneksi ke server gagal saat mengunggah.'); };
            xhr.send(fd);
        };
        var fProofRow = {
            xtype: 'box',
            autoEl: {
                tag: 'div',
                style: 'padding-left:160px;margin-bottom:10px;',
                html: '<button type="button" id="pgUploadBtn" class="app-btn-dark" style="padding:6px 14px !important;font-size:12.5px !important;">+ Unggah Foto / PDF Bukti...</button>'
            },
            listeners: {
                afterrender: function () {
                    var b = document.getElementById('pgUploadBtn');
                    if (b) b.onclick = function () { fileInput.click(); };
                }
            }
        };
        renderProofs();

        var fAiResult = new Ext.form.DisplayField({
            fieldLabel: 'Hasil Analisa AI',
            anchor: '98%',
            value: '<div style="padding:8px 10px;border-radius:6px;background:#0f172a;border:1px solid #334155;color:#94a3b8;font-size:12px;line-height:1.45;">Menunggu pengajuan klaim. AI Vision akan otomatis memeriksa kesesuaian foto dengan Task Proyek yang dipilih.</div>'
        });
        fNote.setHeight(65);

        var btnSubmit = new Ext.Button({
            text: isEdit ? 'Simpan Perubahan' : 'Ajukan Klaim',
            handler: function () {
                if (!fTask.isValid() || !fDate.isValid() || !fPct.isValid()) { Ext.Msg.alert('Peringatan', 'Pilih Task Proyek, tanggal, dan persen progress task (1-100%).'); return; }
                if (uploading > 0) { Ext.Msg.alert('Peringatan', 'Masih ada file yang sedang diunggah, tunggu sampai selesai.'); return; }
                var lines = proofs.slice(0);
                if (Ext.util.Format.trim(fEvid.getValue() || '') !== '') { lines.push(Ext.util.Format.trim(fEvid.getValue())); }
                if (!lines.length) { Ext.Msg.alert('Peringatan', 'Bukti wajib: unggah foto / PDF atau isi no. BAP.'); return; }
                fAiResult.setValue('<div style="padding:8px 10px;border-radius:6px;background:rgba(14,165,233,0.12);border:1px solid #0284c7;color:#7dd3fc;font-size:12px;">&#9203; Sedang menganalisa foto bukti terhadap Task Proyek menggunakan AI Vision...</div>');
                btnSubmit.disable();
                var params = {
                    task: isEdit ? 'edit_claim' : 'submit_claim', id: isEdit ? editClaim.id : 0, project_id: proj.id, task_id: fTask.getValue(), report_date: ymd(fDate.getValue()),
                    task_percent_claimed: fPct.getValue(), percent_claimed: fPct.getValue(), evidence_ref: lines.join('\n'), note: fNote.getValue()
                };
                ajax(params, function (res) {
                    btnSubmit.enable();
                    if (!res.success) {
                        fAiResult.setValue('<div style="padding:8px 10px;border-radius:6px;background:rgba(239,68,68,0.14);border:1px solid #ef4444;color:#fca5a5;font-size:12px;">' + enc(res.message || 'Gagal mengajukan klaim.') + '</div>');
                        return;
                    }
                    var d = res.data || {};
                    if (d.ai_rejected) {
                        fAiResult.setValue('<div style="padding:10px 12px;border-radius:6px;background:rgba(239,68,68,0.16);border:1px solid #ef4444;color:#fecaca;font-size:12px;line-height:1.5;">' +
                            '<b style="color:#f87171;font-size:12.5px;">&#9888; AUDIT AI: TIDAK SESUAI TASK (PROGRESS DICATAT 0%)</b><br>' +
                            '<b>Task Dilaporkan:</b> ' + enc(d.ai_task || '-') + '<br>' +
                            '<b>Analisa Foto AI:</b> ' + enc(d.ai_reason || '-') + '<br>' +
                            '<span style="color:#cbd5e1;">Foto bukti tetap tersimpan di arsip audit dengan status <b>Ditolak (0%)</b>.</span></div>');
                        btnSubmit.hide();
                        btnClose.setText('Tutup');
                        refreshAll(proj.id);
                    } else {
                        fAiResult.setValue('<div style="padding:10px 12px;border-radius:6px;background:rgba(16,185,129,0.16);border:1px solid #10b981;color:#a7f3d0;font-size:12px;line-height:1.5;">' +
                            '<b style="color:#34d399;font-size:12.5px;">&#10004; AUDIT AI: FOTO SESUAI TASK</b><br>' +
                            '<b>Task Dilaporkan:</b> ' + enc(d.ai_task || '-') + '<br>' +
                            '<b>Analisa Foto AI:</b> ' + enc(d.ai_reason || 'Sesuai pekerjaan lapangan.') + '</div>');
                        btnSubmit.hide();
                        btnClose.setText('Selesai & Tutup');
                        refreshAll(proj.id);
                    }
                }, function () {
                    btnSubmit.enable();
                    Ext.Msg.alert('Gagal', 'Gagal menghubungi server.');
                });
            }
        });
        var btnClose = new Ext.Button({ text: 'Batal', handler: function () { win.close(); } });

        var win = new Ext.Window({
            title: (isEdit ? 'Edit Klaim Progress - ' : 'Lapor Progress - ') + proj.name, width: 680, height: 590, modal: true, layout: 'fit', cls: 'whDarkWin', minButtonWidth: 140,
            items: new Ext.form.FormPanel({
                border: false, labelWidth: 155, bodyStyle: 'padding:14px', autoScroll: true,
                items: (isEdit && editClaim.status === 'Dikembalikan' && editClaim.verify_note ? [{ xtype: 'displayfield', hideLabel: true, style: 'margin-bottom:8px;padding:8px 10px;border-radius:6px;background:rgba(249,115,22,0.16);border:1px solid #f97316;color:#fed7aa;', value: '<b>&#8617; Catatan Revisi Verifikator:</b> ' + enc(editClaim.verify_note) }] : []).concat([{ xtype: 'displayfield', hideLabel: true, style: 'margin-bottom:8px;color:#cbd5e1;', value: 'Pilih <b>Task Proyek</b> & unggah foto bukti. AI Vision akan memverifikasi kesesuaian foto dengan task (jika tidak sesuai, foto tetap disimpan dengan progress <b>0%</b>).' },
                        fTask, fDate, fPct, fProofList, fProofRow, fEvid, fNote, fAiResult])
            }),
            buttons: [btnSubmit, btnClose],
            listeners: { close: function () {
                if (fileInput.parentNode) { fileInput.parentNode.removeChild(fileInput); }
                window.pgProofRemove = null;
            } }
        });
        win.show();
    }

    function doAction(act, claim) {
        var pid = dataRecord.id;
        if (act === 'edit') { openClaimWindow(dataRecord, claim); return; }
        if (act === 'cancel') {
            Ext.Msg.confirm('Batalkan Klaim', 'Batalkan klaim progress <b>' + claim.percent_claimed + '%</b>?', function (b) {
                if (b !== 'yes') return;
                ajax({ task: 'cancel_claim', id: claim.id }, function (res) {
                    Ext.Msg.alert(res.success ? 'Sukses' : 'Gagal', res.message || '');
                    if (res.success) refreshAll(pid);
                });
            });
            return;
        }
        if (getFormAccess() < ACCESS_VERIFY) {
            Ext.Msg.alert('Akses Ditolak', 'Anda tidak memiliki hak akses untuk memverifikasi progress.');
            return;
        }
        var approve = (act === 'verify'), isReturn = (act === 'return'), decVal = approve ? 'Diverifikasi' : (isReturn ? 'Dikembalikan' : 'Ditolak');
        var msg;
        if (approve) {
            var ev = dataRecord.budget_base * claim.percent_claimed / 100;
            var cpi = dataRecord.cost_actual > 0 ? ev / dataRecord.cost_actual : null;
            msg = 'Setujui progress <b>' + claim.percent_claimed + '%</b> (bukti: ' + proofLinks(claim.evidence_ref) + ')?<br>' +
                  'Pada progress ini: nilai hasil <b>' + fmtAmt(ev) + '</b>, biaya aktual <b>' + fmtAmt(dataRecord.cost_actual) + '</b>, indeks biaya <b>' + fmtCpi(cpi) + '</b>.' +
                  (cpi !== null && cpi < thresholds.red ? '<br><span >Indeks MERAH - catatan verifikasi wajib bila tetap disetujui.</span>' : '') +
                  '<br>Catatan verifikasi:';
        } else {
            msg = isReturn ? 'Kembalikan klaim <b>' + claim.percent_claimed + '%</b> ke pelapor untuk direvisi?<br>Catatan revisi (wajib):' : 'Tolak permanen klaim <b>' + claim.percent_claimed + '%</b>?<br>Alasan penolakan (wajib):';
        }
        // [CHANGED] Ext.Msg.prompt -> Ext.Msg.show agar ukuran dialog bisa diatur: lebar 460px, kolom catatan tinggi 90px.
        //           Warna kolom catatan diatur di css/frm.css (.ext-mb-textarea).
        Ext.Msg.show({
            title: approve ? 'Verifikasi Progress' : (isReturn ? 'Kembalikan untuk Revisi' : 'Tolak Klaim'), msg: msg,
            width: 520, minWidth: 520,                 // [CHANGED] 460 -> 520: box catatan tidak terpotong
            prompt: true, multiline: 90,               // [CHANGED] textarea 90px (bawaan 75px)
            buttons: Ext.Msg.OKCANCEL, scope: this,
            fn: function (btn, text) {
            if (btn !== 'ok') return;
            text = Ext.util.Format.trim(text || '');
            if (!approve && text === '') { Ext.Msg.alert('Peringatan', 'Alasan penolakan wajib diisi.'); return; }
            ajax({ task: 'verify', id: claim.id, decision: decVal, verify_note: text }, function (res) {
                Ext.Msg.alert(res.success ? 'Sukses' : 'Gagal', res.message || '');
                if (res.success) refreshAll(pid);
            });
            }
        });
        // [NEW] jaga-jaga: bila ExtJS tidak memakai lebar yang diminta, paksa lebar dialog minimal 520px lalu tengahkan
        var msgDlg = Ext.Msg.getDialog();
        if (msgDlg && msgDlg.getWidth() < 520) { msgDlg.setWidth(520); msgDlg.doLayout(); msgDlg.center(); }
    }

    document.getElementById('popOK').onclick = function () {
        document.getElementById('popWdw').style.display = 'none';
        if (document.getElementById('popCancel')) {
            document.getElementById('popCancel').style.display = 'none';
        }
    };
    document.getElementById('editorWdw').style.display = 'none';
});
(function initMergedSubconProgress() {
    var gc = document.getElementById('divMainGrid'); if (!gc || !gc.parentNode) return;
    var parent = gc.parentNode;
    var bar = document.createElement('div'); bar.className = 'pg-tabs';
    bar.innerHTML = '<button type="button" id="pgTabInt" class="pg-tab active">🏗️ Progress Proyek Utama (Internal &amp; Verifikasi Klaim)</button>' +
                    '<button type="button" id="pgTabSub" class="pg-tab">👷 Progress Subkontraktor (Opname BAPP)</button>' +
                    '<a href="router?id=147" target="_blank" class="pg-tab" style="background:#0d9488;border-color:#2dd4bf;color:#fff;text-decoration:none;margin-left:auto;">📱 Buka Mobile Daily Site Report (AI + Cuaca)</a>';
    var subBox = document.createElement('div'); subBox.id = 'pgSubconBox';
    subBox.style.cssText = 'display:none;margin:8px 12px 16px;background:rgba(15,23,42,0.88);border:1px solid #1e3a5f;border-radius:10px;padding:14px;color:#e2e8f0;';
    parent.insertBefore(bar, gc); parent.insertBefore(subBox, gc.nextSibling);

    function loadSubconInspections() {
        subBox.innerHTML = '<div style="padding:16px;color:#38bdf8;">Memuat daftar opname / inspeksi progress subkontraktor...</div>';
        Ext.Ajax.request({ url: '../php-crud/subcon.progressCRD.php', params: { task: 'list_inspections' }, success: function (r) {
            var res = Ext.decode(r.responseText || '{}'), rows = res.data || [];
            var enc = Ext.util.Format.htmlEncode, fmt = function (v) { return Ext.util.Format.number(v || 0, '0,000.00'); };
            var tr = !rows.length ? '<tr><td colspan="7" style="padding:16px;text-align:center;color:#94a3b8;">Belum ada pengajuan progress subkontraktor.</td></tr>' : rows.map(function (x) {
                var st = String(x.status || 'Draft');
                var col = st.toLowerCase() === 'approved' ? '#34d399' : '#fbbf24';
                return '<tr style="border-bottom:1px solid rgba(148,163,184,0.12);"><td style="padding:8px;"><b>' + enc(x.inspection_no || x.doc_no || ('BAPP-' + x.id)) + '</b></td>' +
                    '<td style="padding:8px;">' + enc(x.project_name || '-') + '</td>' +
                    '<td style="padding:8px;">' + enc(x.subcon_name || x.vendor_name || '-') + '</td>' +
                    '<td style="padding:8px;">' + enc(x.inspection_date || x.progress_date || '-') + '</td>' +
                    '<td style="padding:8px;text-align:right;font-weight:700;color:#38bdf8;">' + Number(x.progress_pct || x.total_pct || 0).toFixed(2) + '%</td>' +
                    '<td style="padding:8px;text-align:right;">Rp ' + fmt(x.amount || x.total_amount || 0) + '</td>' +
                    '<td style="padding:8px;text-align:center;"><b style="color:' + col + ';">' + enc(st) + '</b></td></tr>';
            }).join('');
            subBox.innerHTML = '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">' +
                '<b style="font-size:14px;color:#38bdf8;">👷 Rekap Opname &amp; Progress Subkontraktor (Anti Double-Counting)</b>' +
                '<span style="font-size:11.5px;color:#94a3b8;">Bobot fisik proyek utama terkunci tunggal agar tidak terhitung dua kali</span></div>' +
                '<div style="overflow-x:auto;max-height:420px;"><table style="width:100%;border-collapse:collapse;font-size:12.5px;"><thead><tr style="background:#091524;color:#38bdf8;"><th style="padding:8px;text-align:left;">No. BAPP</th><th style="padding:8px;text-align:left;">Proyek</th><th style="padding:8px;text-align:left;">Subkontraktor</th><th style="padding:8px;text-align:left;">Tanggal</th><th style="padding:8px;text-align:right;">Progress</th><th style="padding:8px;text-align:right;">Nilai Opname</th><th style="padding:8px;text-align:center;">Status</th></tr></thead><tbody>' + tr + '</tbody></table></div>';
        }});
    }

    function togglePgMain(show){ document.querySelectorAll('.pg-kpi-strip,.pg-split-wrap,.pr-kpi-strip,.pr-split-wrap,#divMainGrid').forEach(function(el){ if(el.id!=='pgSubconBox') el.style.display = show ? '' : 'none'; }); }
    document.getElementById('pgTabInt').onclick = function () { this.className = 'pg-tab active'; document.getElementById('pgTabSub').className = 'pg-tab'; togglePgMain(true); subBox.style.display = 'none'; };
    document.getElementById('pgTabSub').onclick = function () { this.className = 'pg-tab active'; function togglePgMain(show){ document.querySelectorAll('.pg-kpi-strip,.pg-split-wrap,.pr-kpi-strip,.pr-split-wrap,#divMainGrid').forEach(function(el){ if(el.id!=='pgSubconBox') el.style.display = show ? '' : 'none'; }); }
    document.getElementById('pgTabInt').className = 'pg-tab'; togglePgMain(false); subBox.style.display = 'block'; loadSubconInspections(); };
})();
