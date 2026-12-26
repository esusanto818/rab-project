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

    document.getElementById("mainHeaderText").innerHTML = "Progress <em>Proyek</em>";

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
    // 0. Panel detail (di bawah grid utama)
    // ------------------------------------------------------------
    var gridContainer = document.getElementById('divMainGrid');
    var GridMainHeight = maxGridHeight(document.getElementById('divMainGrid'));
    var mainHeight = Math.round(GridMainHeight * 0.5);
    var DtlHeight = Math.round(GridMainHeight - mainHeight - 30);

    var dtlDiv = document.createElement('div');
    dtlDiv.id = 'progDtlContainer';
    dtlDiv.className = 'detail-panel-container';
    dtlDiv.style.display = 'none';
    dtlDiv.style.maxHeight = DtlHeight;
    dtlDiv.style.overflowY = 'auto';
    if (gridContainer && gridContainer.parentNode) {
        gridContainer.parentNode.insertBefore(dtlDiv, gridContainer.nextSibling);
    }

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
        var resetBtnHtml = canReset ? '<button type="button" id="pgResetBtn" style="margin-right:8px;padding:6px 14px;background:#8e2b22;color:#fff;border:none;border-radius:4px;cursor:pointer;font-weight:bold;">&#8634; Reset Progress (0%)</button>' : '';
        var reportBar = '<div style="padding:2px 2px 8px 2px; text-align:right">' + resetBtnHtml +
            (canReport
                ? '<button type="button" id="pgReportBtn">+ Lapor Progress</button>'
                : '<span style="font-size:11px">' + (getFormAccess() < ACCESS_REPORT ? 'Anda tidak memiliki akses melapor progress.' : 'Proyek berstatus ' + enc(d.status) + ': progress tidak dapat dilaporkan.') + '</span>') +
            '</div>';
        
        var html = '<h3 class="detail-title">Progress: ' + enc(d.name) + ' &mdash; ' + (d.cpi_status === 'OK' ? 'Efisien (Sesuai Anggaran)' : (d.cpi_status === 'KUNING' ? 'Waspada (Biaya Mendekati Batas)' : (d.cpi_status === 'MERAH' ? (d.progress <= 0 ? 'Biaya Awal (Biaya Keluar, Fisik 0%)' : 'Over Budget (Biaya Melampaui Hasil)') : (d.cpi_status === 'NO BUDGET' ? 'Tanpa RAB' : 'Belum Ada Biaya')))) + '</h3>' +
                   '<hr class="detail-hr" />' + reportBar +
                   '<div style="padding:6px 10px; margin:0 2px 10px 2px; ; line-height:1.7">' +
                   (noBudget
                       ? '<span >Budget proyek belum diisi di Master Proyek - indeks biaya tidak dapat dihitung.</span><br>'
                       : 'Budget (setara): <b>' + fmtAmt(d.budget_base) + '</b> &nbsp;|&nbsp; Progress terverifikasi: <b>' + d.progress + '%</b>' +
                         ' &nbsp;|&nbsp; Nilai hasil: <b>' + fmtAmt(d.earned_value) + '</b><br>') +
                   'Biaya aktual: <b>' + fmtAmt(d.cost_actual) + '</b> (material ' + fmtAmt(d.cost_material) + ' + lain ' + fmtAmt(d.cost_other) + ')' +
                   (d.cost_pct !== null ? ' &nbsp;|&nbsp; Biaya / Budget: <b>' + fmtAmt(d.cost_pct) + '%</b>' : '') +
                   ' &nbsp;|&nbsp; <span >Indeks biaya: <b>' + fmtCpi(d.cpi) + '</b></span>' +
                   '<br><span style="font-size:11px">Indeks biaya = nilai hasil / biaya aktual. Di bawah ' + fmtCpi(thresholds.yellow) +
                   ' kuning, di bawah ' + fmtCpi(thresholds.red) + ' merah (biaya melaju lebih cepat dari pekerjaan).</span></div>' +
                   '<table class="detail-table" width="100%" cellSpacing="0" cellPadding="0"><thead><tr class="header-row">' +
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
        html += '</tbody></table>';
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

    mainDs = new Ext.data.Store({
        url: CRD,
        idProperty: 'id',
        baseParams: { task: 'list_projects' },
        reader: new Ext.data.JsonReader({ root: 'data', totalProperty: 'totalCount' }, projField),
        listeners: {
            load: function (store) {
                var t = (store.reader.jsonData || {}).thresholds;
                if (t) { thresholds = t; }
            },
            exception: function (proxy, type, action, options, response) {
                var msg = 'Gagal memuat data dari server.';
                try { var r = Ext.util.JSON.decode(response.responseText); if (r && r.message) msg = r.message; }
                catch (e) { msg += ' (respons bukan JSON, cek error_log PHP)'; }
                Ext.Msg.alert('Gagal', msg);
            }
        }
    });
    mainDs.load();

    var gridMain = new Ext.grid.GridPanel({
        store: mainDs,
        renderTo: 'divMainGrid',
        height: mainHeight,
        columns: [
            { header: 'Proyek', dataIndex: 'name', width: 210, renderer: CellWrap },
            { header: 'Status', dataIndex: 'status', width: 85, align: 'center' },
            { header: 'Progress (terverifikasi)', dataIndex: 'progress', width: 110, align: 'center', renderer: function (v) { return '<b>' + (v || 0) + '%</b>'; } },
            { header: 'Budget (setara)', dataIndex: 'budget_base', width: 130, align: 'right', renderer: function (v) { return fmtAmt(v); } },
            { header: 'Nilai Hasil', dataIndex: 'earned_value', width: 120, align: 'right', renderer: function (v) { return fmtAmt(v); } },
            { header: 'Biaya Aktual', dataIndex: 'cost_actual', width: 120, align: 'right', renderer: function (v) { return fmtAmt(v); } },
            { header: 'Biaya / Budget', dataIndex: 'cost_pct', width: 90, align: 'right', renderer: function (v) { return (v === null || v === undefined) ? '-' : fmtAmt(v) + '%'; } },
            { header: 'Indeks Biaya', dataIndex: 'cpi', width: 85, align: 'right', renderer: function (v) { return fmtCpi(v); } },
            {
                header: 'Indikator', dataIndex: 'cpi_status', width: 195, align: 'center',
                renderer: function (v, meta, rec) {
                    var prog = rec ? Number(rec.get('progress') || 0) : 0;
                    var cpi = rec && rec.get('cpi') !== null ? Number(rec.get('cpi')).toFixed(2) : '-';
                    var box = 'display:inline-block;padding:3px 9px;border-radius:7px;line-height:1.25;text-align:left;white-space:nowrap;';
                    var sub = '<div style="font-size:10px;font-weight:400;opacity:0.9;margin-top:1px;">';
                    if (v === 'OK') return '<span style="' + box + 'background:#065f46;color:#6ee7b7;border:1px solid #10b981;"><b>&#10003; Efisien</b>' + sub + 'Biaya sesuai progres (CPI ' + cpi + ')</div></span>';
                    if (v === 'KUNING') return '<span style="' + box + 'background:#78350f;color:#fcd34d;border:1px solid #f59e0b;"><b>&#9888; Waspada</b>' + sub + 'Biaya mendekati batas (CPI ' + cpi + ')</div></span>';
                    if (v === 'MERAH' && prog <= 0) return '<span style="' + box + 'background:#7c2d12;color:#fdba74;border:1px solid #f97316;"><b>&#9203; Biaya Awal</b>' + sub + 'Biaya keluar, fisik masih 0%</div></span>';
                    if (v === 'MERAH') return '<span style="' + box + 'background:#7f1d1d;color:#fca5a5;border:1px solid #ef4444;"><b>&#10005; Over Budget</b>' + sub + 'Biaya melampaui hasil (CPI ' + cpi + ')</div></span>';
                    if (v === 'NO BUDGET') return '<span style="' + box + 'background:#1e293b;color:#94a3b8;border:1px solid #475569;"><b>&#9675; Tanpa RAB</b>' + sub + 'Budget proyek belum diisi</div></span>';
                    return '<span style="' + box + 'background:#0f172a;color:#64748b;border:1px solid #334155;"><b>&#8226; Belum Ada Biaya</b></span>';
                }
            },
            {
                header: 'Menunggu Verifikasi', dataIndex: 'pending_count', width: 110, align: 'center',
                renderer: function (v) { return v > 0 ? '<span style="font-weight:bold">' + v + ' klaim</span>' : '-'; }
            }
        ],
        viewConfig: { forceFit: true },
        loadMask: true,
        listeners: {
            rowclick: function (grid, rowIndex) {
                var rec = grid.getStore().getAt(rowIndex);
                if (!rec) return;
                dataRecord = rec.data;
                loadDetail(dataRecord.id);
            }
        }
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
        var fProofBtn = new Ext.Button({ text: '+ Unggah Foto / PDF Bukti...', minWidth: 220, handler: function () { fileInput.click(); } });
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
                        fTask, fDate, fPct, fProofList, fProofBtn, fEvid, fNote, fAiResult])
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