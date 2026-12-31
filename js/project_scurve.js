Ext.onReady(function () {
    Ext.QuickTips.init();
    var CRD = '../php-crud/project_scurveCRD.php';
    var selProj = null, curMode = 'weekly';
    document.getElementById("mainHeaderText").innerHTML = "Kurva-S <em>Proyek</em>";
    ['addData', 'editData', 'deleteData'].forEach(function (id) { var el = document.getElementById(id); if (el) el.style.display = 'none'; });

    function enc(v) { return Ext.util.Format.htmlEncode(v == null ? '' : String(v)); }
    function fmt(v) { return Ext.util.Format.number(v || 0, '0,000.00'); }
    function fmtP(v) { return v == null ? '-' : Ext.util.Format.number(v, '0.00') + '%'; }

    var gc = document.getElementById('divMainGrid'), parentEl = gc.parentNode;
    var splitH = Math.max(540, (window.innerHeight || 700) - 185);
    var kpiEl = document.createElement('div');
    kpiEl.className = 'pr-kpi-strip';
    kpiEl.innerHTML =
        '<div class="pr-kpi-card"><div><div class="pr-kpi-label">Rencana s/d Hari Ini</div><div class="pr-kpi-val" id="scKpiPlan" style="color:#38bdf8;">0.00%</div><div class="pr-kpi-sub" id="scKpiPlanSub">-</div></div><div class="pr-kpi-icon" style="background:rgba(56,189,248,0.15);color:#38bdf8;">&#128197;</div></div>' +
        '<div class="pr-kpi-card"><div><div class="pr-kpi-label">Realisasi Fisik</div><div class="pr-kpi-val" id="scKpiAct" style="color:#34d399;">0.00%</div><div class="pr-kpi-sub" id="scKpiActSub">Terverifikasi lapangan</div></div><div class="pr-kpi-icon" style="background:rgba(16,185,129,0.15);color:#34d399;">&#10004;</div></div>' +
        '<div class="pr-kpi-card"><div><div class="pr-kpi-label">Deviasi Jadwal &amp; SPI</div><div class="pr-kpi-val" id="scKpiDev">0.00%</div><div class="pr-kpi-sub" id="scKpiSpi">SPI: -</div></div><div class="pr-kpi-icon" style="background:rgba(245,158,11,0.15);color:#fbbf24;">&#9889;</div></div>' +
        '<div class="pr-kpi-card"><div><div class="pr-kpi-label">Serapan Biaya vs Budget</div><div class="pr-kpi-val" id="scKpiCost" style="color:#fbbf24;">0.00%</div><div class="pr-kpi-sub" id="scKpiCostSub">Rp 0 / Rp 0</div></div><div class="pr-kpi-icon" style="background:rgba(245,158,11,0.15);color:#fbbf24;">&#128176;</div></div>';

    var wrap = document.createElement('div'); wrap.className = 'pr-split-wrap';
    var leftCol = document.createElement('div'), rightCol = document.createElement('div');
    parentEl.insertBefore(kpiEl, gc); parentEl.insertBefore(wrap, gc);
    leftCol.appendChild(gc); wrap.appendChild(leftCol); wrap.appendChild(rightCol);

    var dtl = document.createElement('div');
    dtl.className = 'pr-task-card';
    dtl.style.cssText = 'height:' + splitH + 'px;max-height:' + splitH + 'px;overflow-y:auto;margin-bottom:0;';
    dtl.innerHTML = '<div class="pr-task-hdr"><span>Grafik Kurva-S &amp; Rincian Periode</span></div><div style="padding:24px;text-align:center;color:#94a3b8;">Pilih proyek di panel kiri untuk menampilkan Kurva-S.</div>';
    rightCol.appendChild(dtl);

    mainDs = new Ext.data.Store({
        url: CRD, baseParams: { task: 'list_projects' },
        reader: new Ext.data.JsonReader({ root: 'data', totalProperty: 'totalCount' }, [
            { name: 'id', type: 'int' }, 'name', 'status', 'start_date', 'end_date',
            { name: 'progress', type: 'float' }, { name: 'plan_today', type: 'float' }, { name: 'dev_today', type: 'float' }, { name: 'spi', type: 'float' }
        ]),
        listeners: { load: function (st) {
            if (st.getCount() > 0 && !selProj) { grid.getSelectionModel().selectFirstRow(); selProj = st.getAt(0).data; loadCurve(selProj.id); }
        }}
    });
    mainDs.load();

    var grid = new Ext.grid.GridPanel({
        store: mainDs, renderTo: 'divMainGrid', title: 'Daftar Proyek (Kurva-S)', height: splitH,
        columns: [
            { header: 'Proyek & Jadwal', dataIndex: 'name', width: 185, renderer: function (v, m, r) {
                return '<div style="font-weight:700;font-size:13px;">' + enc(v) + '</div><div style="font-size:11px;color:#94a3b8;margin-top:2px;">' + enc(r.get('start_date') || '-') + ' s/d ' + enc(r.get('end_date') || '-') + '</div>';
            }},
            { header: 'Renc / Real', dataIndex: 'progress', width: 105, align: 'center', renderer: function (v, m, r) {
                var dev = parseFloat(r.get('dev_today') || 0), col = dev >= 0 ? '#34d399' : (dev >= -10 ? '#fbbf24' : '#f87171');
                return '<div style="font-size:11px;color:#38bdf8;">Renc: <b>' + fmtP(r.get('plan_today')) + '</b></div><div style="font-size:11px;color:#34d399;">Real: <b>' + fmtP(v) + '</b></div><div style="font-size:10.5px;font-weight:700;color:' + col + ';">' + (dev >= 0 ? '+' : '') + dev.toFixed(2) + '%</div>';
            }}
        ],
        stripeRows: true, viewConfig: { forceFit: true, scrollOffset: 0 }, loadMask: true,
        listeners: { rowclick: function (g, i) { var r = g.getStore().getAt(i); if (r) { selProj = r.data; loadCurve(selProj.id); } } }
    });
    function buildSvg(series) {
        var W = 760, H = 260, pL = 44, pR = 18, pT = 16, pB = 34, cW = W - pL - pR, cH = H - pT - pB;
        var n = series.length, stepX = n > 1 ? cW / (n - 1) : cW / 2;
        var xOf = function (i) { return pL + (n > 1 ? i * stepX : cW / 2); };
        var yOf = function (pct) { return pT + cH - (Math.min(100, Math.max(0, pct)) / 100) * cH; };
        var grid = '', planPts = [], actPts = [], costPts = [], dots = '', todayLine = '';
        for (var g = 0; g <= 100; g += 20) {
            var gy = yOf(g);
            grid += '<line x1="' + pL + '" y1="' + gy + '" x2="' + (W - pR) + '" y2="' + gy + '" stroke="#1e3a5f" stroke-dasharray="3,3" stroke-width="1"/>' +
                    '<text x="' + (pL - 6) + '" y="' + (gy + 4) + '" fill="#94a3b8" font-size="10" text-anchor="end">' + g + '%</text>';
        }
        var lblStep = Math.max(1, Math.ceil(n / 10));
        series.forEach(function (s, i) {
            var x = xOf(i), yp = yOf(s.plan_cum);
            planPts.push(x + ',' + yp);
            if (i % lblStep === 0 || (i === n - 1 && (n - 1) % lblStep >= Math.ceil(lblStep / 2))) grid += '<text x="' + x + '" y="' + (H - 10) + '" fill="#94a3b8" font-size="9.5" text-anchor="middle">' + enc(s.period) + '</text>';
            if (s.is_current) todayLine = '<line x1="' + x + '" y1="' + pT + '" x2="' + x + '" y2="' + (pT + cH) + '" stroke="#f43f5e" stroke-dasharray="4,3" stroke-width="1.5"/><text x="' + x + '" y="' + (pT - 4) + '" fill="#fb7185" font-size="9.5" font-weight="bold" text-anchor="middle">Hari Ini</text>';
            dots += '<circle class="sc-pt" data-idx="' + i + '" cx="' + x + '" cy="' + yp + '" r="3.5" fill="#38bdf8" style="cursor:pointer;"/>';
            if (s.actual_cum !== null) {
                var ya = yOf(s.actual_cum); actPts.push(x + ',' + ya);
                dots += '<circle class="sc-pt" data-idx="' + i + '" cx="' + x + '" cy="' + ya + '" r="4" fill="#34d399" style="cursor:pointer;"/>';
            }
            if (s.cost_cum_pct !== null) {
                var yc = yOf(s.cost_cum_pct); costPts.push(x + ',' + yc);
                dots += '<circle class="sc-pt" data-idx="' + i + '" cx="' + x + '" cy="' + yc + '" r="3.5" fill="#fbbf24" style="cursor:pointer;"/>';
            }
        });
        return '<svg class="sc-svg" viewBox="0 0 ' + W + ' ' + H + '">' + grid + todayLine +
            (planPts.length ? '<polyline fill="none" stroke="#38bdf8" stroke-width="2.2" stroke-dasharray="6,4" points="' + planPts.join(' ') + '"/>' : '') +
            (costPts.length ? '<polyline fill="none" stroke="#fbbf24" stroke-width="2" points="' + costPts.join(' ') + '"/>' : '') +
            (actPts.length ? '<polyline fill="none" stroke="#34d399" stroke-width="3" points="' + actPts.join(' ') + '"/>' : '') + dots + '</svg>';
    }

    function loadCurve(pid) {
        Ext.Ajax.request({ url: CRD, method: 'POST', params: { task: 'get_scurve', project_id: pid, mode: curMode },
            success: function (r) {
                var res = Ext.util.JSON.decode(r.responseText);
                if (!res.success || !res.data) return;
                var d = res.data, pj = d.project, dev = parseFloat(d.dev_today || 0), dCol = dev >= 0 ? '#34d399' : (dev >= -10 ? '#fbbf24' : '#f87171');
                document.getElementById('scKpiPlan').innerHTML = fmtP(d.plan_today);
                document.getElementById('scKpiPlanSub').innerHTML = 'Jadwal: ' + enc(pj.start_date || '-') + ' s/d ' + enc(pj.end_date || '-');
                document.getElementById('scKpiAct').innerHTML = fmtP(d.actual_today);
                document.getElementById('scKpiDev').innerHTML = '<span style="color:' + dCol + ';">' + (dev >= 0 ? '+' : '') + dev.toFixed(2) + '%</span>';
                document.getElementById('scKpiSpi').innerHTML = 'SPI: <b>' + (d.spi != null ? d.spi.toFixed(2) : '-') + '</b> &bull; CPI: <b>' + (d.cpi != null ? d.cpi.toFixed(2) : '-') + '</b>';
                document.getElementById('scKpiCost').innerHTML = fmtP(d.cost_pct);
                document.getElementById('scKpiCostSub').innerHTML = 'Rp ' + fmt(d.cost_total) + ' / Rp ' + fmt(d.budget);

                var rows = (d.series || []).map(function (s) {
                    var dv = s.dev_pct, dvTxt = dv == null ? '-' : '<b style="color:' + (dv >= 0 ? '#34d399' : '#f87185') + ';">' + (dv >= 0 ? '+' : '') + dv.toFixed(2) + '%</b>';
                    return '<tr' + (s.is_current ? ' style="background:rgba(56,189,248,0.12);"' : '') + '><td>' + s.no + '</td><td><b>' + enc(s.period) + '</b>' + (s.is_current ? ' <span style="color:#fb7185;font-size:10px;">(Kini)</span>' : '') + '</td><td style="text-align:right;">' + fmtP(s.plan_period) + '</td><td style="text-align:right;color:#38bdf8;font-weight:700;">' + fmtP(s.plan_cum) + '</td><td style="text-align:right;color:#34d399;font-weight:700;">' + fmtP(s.actual_cum) + '</td><td style="text-align:right;">' + dvTxt + '</td><td style="text-align:right;color:#fbbf24;">' + fmtP(s.cost_cum_pct) + '</td></tr>';
                }).join('');

                dtl.innerHTML = '<div class="pr-task-hdr"><span>Kurva-S: ' + enc(pj.name) + ' (' + enc(pj.status) + ')</span>' +
                    '<div style="display:flex;gap:6px;"><button type="button" id="scBtnW" class="pr-btn-all-mat" style="' + (curMode === 'weekly' ? 'background:#0284c7;border-color:#38bdf8;' : '') + '">Mingguan</button>' +
                    '<button type="button" id="scBtnM" class="pr-btn-all-mat" style="' + (curMode === 'monthly' ? 'background:#0284c7;border-color:#38bdf8;' : '') + '">Bulanan</button></div></div>' +
                    '<div style="padding:12px 14px;"><div class="sc-chart-box"><div class="sc-legend"><div class="sc-leg-items">' +
                    '<span><i class="sc-dot" style="background:#38bdf8;"></i>Rencana Kumulatif (%)</span><span><i class="sc-dot" style="background:#34d399;"></i>Realisasi Fisik (%)</span><span><i class="sc-dot" style="background:#fbbf24;"></i>Serapan Biaya (%)</span>' +
                    '</div><span style="font-size:11px;color:#94a3b8;">Arahkan kursor ke titik grafik untuk detail</span></div>' + buildSvg(d.series || []) + '<div id="scTip" class="sc-tip"></div></div>' +
                    '<table class="pr-task-tbl" width="100%" cellspacing="0" cellpadding="0"><thead><tr><th>No</th><th>Periode</th><th style="text-align:right;">Renc. Periode</th><th style="text-align:right;">Renc. Kumulatif</th><th style="text-align:right;">Realisasi Fisik</th><th style="text-align:right;">Deviasi</th><th style="text-align:right;">Serapan Biaya</th></tr></thead><tbody>' + rows + '</tbody></table></div>';

                document.getElementById('scBtnW').onclick = function () { curMode = 'weekly'; loadCurve(pid); };
                document.getElementById('scBtnM').onclick = function () { curMode = 'monthly'; loadCurve(pid); };
                var tip = document.getElementById('scTip'), pts = dtl.querySelectorAll('.sc-pt');
                for (var i = 0; i < pts.length; i++) {
                    pts[i].onmouseenter = function (e) {
                        var s = d.series[parseInt(this.getAttribute('data-idx'), 10)]; if (!s) return;
                        tip.innerHTML = '<b>Periode ' + enc(s.period) + '</b><br>Rencana Kumulatif: <b style="color:#38bdf8;">' + fmtP(s.plan_cum) + '</b><br>Realisasi Fisik: <b style="color:#34d399;">' + fmtP(s.actual_cum) + '</b><br>Serapan Biaya: <b style="color:#fbbf24;">' + fmtP(s.cost_cum_pct) + '</b>';
                        tip.style.display = 'block'; tip.style.left = Math.min(520, e.offsetX + 12) + 'px'; tip.style.top = Math.max(10, e.offsetY - 20) + 'px';
                    };
                    pts[i].onmouseleave = function () { tip.style.display = 'none'; };
                }
            }
        });
    }
    var ew = document.getElementById('editorWdw'); if (ew) ew.style.display = 'none';
    var ok = document.getElementById('popOK'); if (ok) ok.onclick = function () { var pw = document.getElementById('popWdw'); if (pw) pw.style.display = 'none'; };
});
