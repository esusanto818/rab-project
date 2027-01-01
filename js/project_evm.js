Ext.onReady(function () {
    Ext.QuickTips.init();
    var CRD = '../php-crud/project_evmCRD.php', selProj = null;
    document.getElementById("mainHeaderText").innerHTML = "Earned Value &amp; <em>Cashflow</em>";
    ['addData', 'editData', 'deleteData'].forEach(function (id) { var el = document.getElementById(id); if (el) el.style.display = 'none'; });

    function enc(v) { return Ext.util.Format.htmlEncode(v == null ? '' : String(v)); }
    function fmt(v) { return Ext.util.Format.number(v || 0, '0,000.00'); }
    function fmtIdx(v) { return v == null ? '-' : Ext.util.Format.number(v, '0.00'); }

    var gc = document.getElementById('divMainGrid'), parentEl = gc.parentNode;
    var splitH = Math.max(540, (window.innerHeight || 700) - 185);
    var kpiEl = document.createElement('div'); kpiEl.className = 'pr-kpi-strip';
    kpiEl.innerHTML =
        '<div class="pr-kpi-card"><div><div class="pr-kpi-label">Earned Value (EV) vs PV</div><div class="pr-kpi-val" id="evmKpiEv" style="color:#34d399;">Rp 0</div><div class="pr-kpi-sub" id="evmKpiPvSub">PV: Rp 0</div></div><div class="pr-kpi-icon" style="background:rgba(16,185,129,0.15);color:#34d399;">📈</div></div>' +
        '<div class="pr-kpi-card"><div><div class="pr-kpi-label">Actual Cost (AC) &amp; EAC</div><div class="pr-kpi-val" id="evmKpiAc" style="color:#fbbf24;">Rp 0</div><div class="pr-kpi-sub" id="evmKpiEacSub">EAC: Rp 0</div></div><div class="pr-kpi-icon" style="background:rgba(245,158,11,0.15);color:#fbbf24;">💳</div></div>' +
        '<div class="pr-kpi-card"><div><div class="pr-kpi-label">Indeks Kinerja (SPI / CPI)</div><div class="pr-kpi-val" id="evmKpiIdx" style="color:#38bdf8;">0.00 / 0.00</div><div class="pr-kpi-sub" id="evmKpiVarSub">SV: Rp 0 &bull; CV: Rp 0</div></div><div class="pr-kpi-icon" style="background:rgba(56,189,248,0.15);color:#38bdf8;">⚖️</div></div>' +
        '<div class="pr-kpi-card"><div><div class="pr-kpi-label">Net Cashflow Proyek</div><div class="pr-kpi-val" id="evmKpiCf" style="color:#34d399;">Rp 0</div><div class="pr-kpi-sub" id="evmKpiCfSub">In: Rp 0 &bull; Out: Rp 0</div></div><div class="pr-kpi-icon" style="background:rgba(56,189,248,0.15);color:#38bdf8;">🏦</div></div>';

    var wrap = document.createElement('div'); wrap.className = 'pr-split-wrap';
    var leftCol = document.createElement('div'), rightCol = document.createElement('div');
    parentEl.insertBefore(kpiEl, gc); parentEl.insertBefore(wrap, gc);
    leftCol.appendChild(gc); wrap.appendChild(leftCol); wrap.appendChild(rightCol);

    var dtl = document.createElement('div'); dtl.className = 'pr-task-card';
    dtl.style.cssText = 'height:' + splitH + 'px;max-height:' + splitH + 'px;overflow-y:auto;margin-bottom:0;';
    dtl.innerHTML = '<div class="pr-task-hdr"><span>Analisis Earned Value &amp; Cashflow</span></div><div style="padding:24px;text-align:center;color:#94a3b8;">Pilih proyek di panel kiri.</div>';
    rightCol.appendChild(dtl);
    var mainDs = new Ext.data.Store({
        url: CRD, baseParams: { task: 'list_projects' },
        reader: new Ext.data.JsonReader({ root: 'data', totalProperty: 'totalCount' }, [
            { name: 'id', type: 'int' }, 'name', 'status', { name: 'progress', type: 'float' }, { name: 'spi', type: 'float' }, { name: 'cpi', type: 'float' }
        ]),
        listeners: { load: function (st) { if (st.getCount() > 0 && !selProj) { grid.getSelectionModel().selectFirstRow(); selProj = st.getAt(0).data; loadEvm(selProj.id); } } }
    });
    mainDs.load();

    var grid = new Ext.grid.GridPanel({
        store: mainDs, renderTo: 'divMainGrid', height: splitH, stripeRows: true, autoExpandColumn: 'colName',
        sm: new Ext.grid.RowSelectionModel({ singleSelect: true, listeners: { rowselect: function (sm, idx, rec) { selProj = rec.data; loadEvm(selProj.id); } } }),
        columns: [
            { id: 'colName', header: 'Proyek', dataIndex: 'name', renderer: function (v, m, r) { return '<b>' + enc(v) + '</b><br><span style="font-size:11px;color:#94a3b8;">' + enc(r.data.status) + ' &bull; ' + fmtIdx(r.data.progress) + '%</span>'; } },
            { header: 'SPI', dataIndex: 'spi', width: 55, align: 'center', renderer: function (v) { return '<b style="color:' + (v >= 1 ? '#34d399' : '#f87185') + ';">' + fmtIdx(v) + '</b>'; } },
            { header: 'CPI', dataIndex: 'cpi', width: 55, align: 'center', renderer: function (v) { return '<b style="color:' + (v >= 1 ? '#34d399' : '#f87185') + ';">' + fmtIdx(v) + '</b>'; } }
        ]
    });

    function buildBars(m) {
        var maxV = Math.max(1, m.bac || 0, m.pv || 0, m.ev || 0, m.ac || 0, m.eac || 0);
        return [{ l: 'BAC (Budget)', v: m.bac, c: '#94a3b8' }, { l: 'PV (Planned)', v: m.pv, c: '#38bdf8' }, { l: 'EV (Earned)', v: m.ev, c: '#34d399' }, { l: 'AC (Actual)', v: m.ac, c: '#fbbf24' }, { l: 'EAC (Est. Akhir)', v: m.eac, c: '#a78bfa' }].map(function (it) {
            var p = Math.min(100, Math.round((it.v / maxV) * 100));
            return '<div style="margin-bottom:8px;"><div style="display:flex;justify-content:space-between;font-size:11px;margin-bottom:2px;"><span>' + it.l + '</span><b>Rp ' + fmt(it.v) + '</b></div><div style="background:rgba(148,163,184,0.15);height:10px;border-radius:5px;overflow:hidden;"><div style="width:' + p + '%;background:' + it.c + ';height:100%;"></div></div></div>';
        }).join('');
    }
    function loadEvm(pid) {
        Ext.Ajax.request({
            url: CRD, params: { task: 'get_evm', project_id: pid },
            success: function (resp) {
                var res = Ext.decode(resp.responseText || '{}');
                if (!res.success || !res.data) return;
                var d = res.data, pj = d.project || {}, m = d.metrics || {}, cf = d.cashflow_summary || {};
                document.getElementById('evmKpiEv').innerHTML = 'Rp ' + fmt(m.ev);
                document.getElementById('evmKpiPvSub').innerHTML = 'PV: Rp ' + fmt(m.pv) + ' (' + fmtIdx(m.plan_pct) + '%)';
                document.getElementById('evmKpiAc').innerHTML = 'Rp ' + fmt(m.ac);
                document.getElementById('evmKpiEacSub').innerHTML = 'EAC: Rp ' + fmt(m.eac);
                document.getElementById('evmKpiIdx').innerHTML = '<span style="color:' + (m.spi >= 1 ? '#34d399' : '#f87185') + ';">' + fmtIdx(m.spi) + '</span> / <span style="color:' + (m.cpi >= 1 ? '#34d399' : '#f87185') + ';">' + fmtIdx(m.cpi) + '</span>';
                document.getElementById('evmKpiVarSub').innerHTML = 'SV: Rp ' + fmt(m.sv) + ' &bull; CV: Rp ' + fmt(m.cv);
                document.getElementById('evmKpiCf').innerHTML = '<span style="color:' + (cf.net_cashflow >= 0 ? '#34d399' : '#f87185') + ';">Rp ' + fmt(cf.net_cashflow) + '</span>';
                document.getElementById('evmKpiCfSub').innerHTML = 'In: Rp ' + fmt(cf.cash_in) + ' &bull; Out: Rp ' + fmt(cf.cash_out);

                var cfHtml = (d.cashflow || []).length === 0 ? '<tr><td colspan="6" style="text-align:center;color:#94a3b8;padding:12px;">Belum ada mutasi kas proyek berstatus POSTED.</td></tr>'
                    : d.cashflow.map(function (r) {
                        return '<tr><td>' + enc(r.tgl) + '</td><td><b>' + enc(r.doc_no) + '</b></td><td>' + enc(r.ket) + '</td><td style="text-align:right;color:#34d399;">' + (r.cash_in > 0 ? 'Rp ' + fmt(r.cash_in) : '-') + '</td><td style="text-align:right;color:#f87185;">' + (r.cash_out > 0 ? 'Rp ' + fmt(r.cash_out) : '-') + '</td><td style="text-align:right;font-weight:700;color:' + (r.balance >= 0 ? '#34d399' : '#f87185') + ';">Rp ' + fmt(r.balance) + '</td></tr>';
                    }).join('');

                dtl.innerHTML = '<div class="pr-task-hdr"><span>Earned Value &amp; Cashflow: ' + enc(pj.name) + ' (' + enc(pj.status) + ')</span><button type="button" id="evmBtnRef" class="pr-btn-all-mat">Refresh</button></div>' +
                    '<div style="padding:12px 14px;"><div style="display:grid;grid-template-columns:1.2fr 1fr;gap:12px;margin-bottom:14px;">' +
                    '<div class="sc-chart-box" style="margin-bottom:0;"><div style="font-weight:700;margin-bottom:8px;color:#e2e8f0;">Perbandingan EVM (BAC, PV, EV, AC, EAC)</div>' + buildBars(m) + '</div>' +
                    '<div class="sc-chart-box" style="margin-bottom:0;"><div style="font-weight:700;margin-bottom:8px;color:#e2e8f0;">Varians &amp; Proyeksi Biaya</div><table class="pr-task-tbl" width="100%" cellspacing="0" cellpadding="0"><tbody>' +
                    '<tr><td>Budget (BAC)</td><td style="text-align:right;font-weight:700;">Rp ' + fmt(m.bac) + '</td></tr>' +
                    '<tr><td>Schedule Variance (SV)</td><td style="text-align:right;color:' + (m.sv >= 0 ? '#34d399' : '#f87185') + ';">Rp ' + fmt(m.sv) + '</td></tr>' +
                    '<tr><td>Cost Variance (CV)</td><td style="text-align:right;color:' + (m.cv >= 0 ? '#34d399' : '#f87185') + ';">Rp ' + fmt(m.cv) + '</td></tr>' +
                    '<tr><td>Estimate to Complete (ETC)</td><td style="text-align:right;">Rp ' + fmt(m.etc) + '</td></tr>' +
                    '<tr><td>Variance at Completion (VAC)</td><td style="text-align:right;color:' + (m.vac >= 0 ? '#34d399' : '#f87185') + ';">Rp ' + fmt(m.vac) + '</td></tr></tbody></table></div></div>' +
                    '<div style="font-weight:700;margin-bottom:6px;color:#e2e8f0;">Buku Besar Arus Kas Proyek (Cash In vs Cash Out)</div>' +
                    '<table class="pr-task-tbl" width="100%" cellspacing="0" cellpadding="0"><thead><tr><th>Tanggal</th><th>No. Dokumen</th><th>Keterangan</th><th style="text-align:right;">Cash In</th><th style="text-align:right;">Cash Out</th><th style="text-align:right;">Saldo Kas</th></tr></thead><tbody>' + cfHtml + '</tbody></table></div>';
                document.getElementById('evmBtnRef').onclick = function () { loadEvm(pid); };
            }
        });
    }
    var ew = document.getElementById('editorWdw'); if (ew) ew.style.display = 'none';
    var ok = document.getElementById('popOK'); if (ok) ok.onclick = function () { var pw = document.getElementById('popWdw'); if (pw) pw.style.display = 'none'; };
});
