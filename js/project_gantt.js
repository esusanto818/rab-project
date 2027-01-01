Ext.onReady(function () {
    Ext.QuickTips.init();
    var CRD = '../php-crud/project_ganttCRD.php', selProj = null, zoomMode = 'week';
    document.getElementById("mainHeaderText").innerHTML = "Gantt Chart <em>Proyek</em>";
    ['addData', 'editData', 'deleteData'].forEach(function (id) { var el = document.getElementById(id); if (el) el.style.display = 'none'; });

    function enc(v) { return Ext.util.Format.htmlEncode(v == null ? '' : String(v)); }
    var gc = document.getElementById('divMainGrid'), parentEl = gc.parentNode;
    var splitH = Math.max(540, (window.innerHeight || 700) - 185);
    var kpiEl = document.createElement('div'); kpiEl.className = 'pr-kpi-strip';
    kpiEl.innerHTML =
        '<div class="pr-kpi-card"><div><div class="pr-kpi-label">Total Task Pekerjaan</div><div class="pr-kpi-val" id="gtKpiTot" style="color:#38bdf8;">0</div><div class="pr-kpi-sub" id="gtKpiSub">-</div></div><div class="pr-kpi-icon" style="background:rgba(56,189,248,0.15);color:#38bdf8;">&#128203;</div></div>' +
        '<div class="pr-kpi-card"><div><div class="pr-kpi-label">Selesai (100%)</div><div class="pr-kpi-val" id="gtKpiDone" style="color:#34d399;">0</div><div class="pr-kpi-sub">Task tuntas</div></div><div class="pr-kpi-icon" style="background:rgba(16,185,129,0.15);color:#34d399;">&#10004;</div></div>' +
        '<div class="pr-kpi-card"><div><div class="pr-kpi-label">Sedang Berjalan</div><div class="pr-kpi-val" id="gtKpiRun" style="color:#fbbf24;">0</div><div class="pr-kpi-sub">Dalam pengerjaan</div></div><div class="pr-kpi-icon" style="background:rgba(245,158,11,0.15);color:#fbbf24;">&#9881;</div></div>' +
        '<div class="pr-kpi-card"><div><div class="pr-kpi-label">Terlambat / Overdue</div><div class="pr-kpi-val" id="gtKpiLate" style="color:#fb7185;">0</div><div class="pr-kpi-sub">Melewati jadwal</div></div><div class="pr-kpi-icon" style="background:rgba(244,63,94,0.15);color:#fb7185;">&#9888;</div></div>';

    var wrap = document.createElement('div'); wrap.className = 'pr-split-wrap';
    var leftCol = document.createElement('div'), rightCol = document.createElement('div');
    parentEl.insertBefore(kpiEl, gc); parentEl.insertBefore(wrap, gc);
    leftCol.appendChild(gc); wrap.appendChild(leftCol); wrap.appendChild(rightCol);

    var dtl = document.createElement('div'); dtl.className = 'pr-task-card';
    dtl.style.cssText = 'height:' + splitH + 'px;max-height:' + splitH + 'px;overflow-y:auto;margin-bottom:0;';
    dtl.innerHTML = '<div class="pr-task-hdr"><span>Timeline Pekerjaan (Gantt Chart)</span></div><div style="padding:24px;text-align:center;color:#94a3b8;">Pilih proyek di panel kiri untuk melihat Gantt Chart.</div>';
    rightCol.appendChild(dtl);

    mainDs = new Ext.data.Store({
        url: CRD, baseParams: { task: 'list_projects' },
        reader: new Ext.data.JsonReader({ root: 'data', totalProperty: 'totalCount' }, [
            { name: 'id', type: 'int' }, 'name', 'status', 'start_date', 'end_date', { name: 'progress', type: 'float' },
            { name: 'total_tasks', type: 'int' }, { name: 'done_tasks', type: 'int' }, { name: 'late_tasks', type: 'int' }
        ]),
        listeners: { load: function (st) {
            if (st.getCount() > 0 && !selProj) { grid.getSelectionModel().selectFirstRow(); selProj = st.getAt(0).data; loadGantt(selProj.id); }
        }}
    });
    mainDs.load();

    var grid = new Ext.grid.GridPanel({
        store: mainDs, renderTo: 'divMainGrid', title: 'Daftar Proyek (Gantt)', height: splitH,
        columns: [
            { header: 'Proyek & Jadwal', dataIndex: 'name', width: 195, renderer: function (v, m, r) {
                return '<div style="font-weight:700;font-size:13px;">' + enc(v) + '</div><div style="font-size:11px;color:#94a3b8;margin-top:2px;">' + enc(r.get('start_date') || '-') + ' s/d ' + enc(r.get('end_date') || '-') + '</div>';
            }},
            { header: 'Task', dataIndex: 'total_tasks', width: 95, align: 'center', renderer: function (v, m, r) {
                var lt = r.get('late_tasks') || 0;
                return '<div style="font-size:11.5px;color:#38bdf8;font-weight:700;">' + (r.get('done_tasks') || 0) + '/' + (v || 0) + ' Tuntas</div>' +
                       (lt > 0 ? '<div style="font-size:10.5px;color:#fb7185;font-weight:700;">' + lt + ' Terlambat</div>' : '<div style="font-size:10.5px;color:#34d399;">On Schedule</div>');
            }}
        ],
        stripeRows: true, viewConfig: { forceFit: true, scrollOffset: 0 }, loadMask: true,
        listeners: { rowclick: function (g, i) { var r = g.getStore().getAt(i); if (r) { selProj = r.data; loadGantt(selProj.id); } } }
    });
    window.gtEditTask = function (t) {
        var fStart = new Ext.form.DateField({ fieldLabel: 'Tanggal Mulai', format: 'Y-m-d', value: t.start_date || '', allowBlank: false, anchor: '95%' });
        var fEnd = new Ext.form.DateField({ fieldLabel: 'Tanggal Selesai', format: 'Y-m-d', value: t.end_date || '', allowBlank: false, anchor: '95%' });
        var fProg = new Ext.form.NumberField({ fieldLabel: 'Progres (%)', value: t.progress || 0, minValue: 0, maxValue: 100, allowBlank: false, anchor: '95%' });
        var win = new Ext.Window({
            title: 'Ubah Jadwal Task: ' + t.task_name, width: 410, height: 220, modal: true, layout: 'form', bodyStyle: 'padding:14px;', labelWidth: 115,
            items: [fStart, fEnd, fProg],
            fbar: [
                { text: 'Simpan Jadwal', cls: 'btn-dark', handler: function () {
                    if (!fStart.getValue() || !fEnd.getValue()) return;
                    Ext.Ajax.request({ url: CRD, method: 'POST', params: {
                        task: 'save_task_schedule', task_id: t.id, start_date: fStart.getValue().format('Y-m-d'),
                        end_date: fEnd.getValue().format('Y-m-d'), progress: fProg.getValue()
                    }, success: function (r) {
                        var res = Ext.util.JSON.decode(r.responseText);
                        if (!res.success) { Ext.Msg.alert('Gagal', res.message || 'Gagal menyimpan.'); return; }
                        win.close(); mainDs.reload(); loadGantt(selProj.id);
                    }});
                }},
                { text: 'Batal', handler: function () { win.close(); } }
            ]
        });
        win.show();
    };

    function loadGantt(pid) {
        Ext.Ajax.request({ url: CRD, method: 'POST', params: { task: 'get_gantt', project_id: pid },
            success: function (r) {
                var res = Ext.util.JSON.decode(r.responseText);
                if (!res.success || !res.data) return;
                var d = res.data, pj = d.project, k = d.kpi || {}, taskMap = {};
                document.getElementById('gtKpiTot').innerHTML = k.total || 0;
                document.getElementById('gtKpiSub').innerHTML = 'Durasi total: ' + (d.total_days || 0) + ' hari';
                document.getElementById('gtKpiDone').innerHTML = k.done || 0;
                document.getElementById('gtKpiRun').innerHTML = k.running || 0;
                document.getElementById('gtKpiLate').innerHTML = k.late || 0;

                var pxDay = zoomMode === 'day' ? 18 : (zoomMode === 'week' ? 7 : 0);
                var tblW = pxDay > 0 ? Math.max(920, 380 + (d.total_days || 30) * pxDay) : 860;
                var ticks = 5, scaleHtml = '', t0 = new Date(d.min_date).getTime(), t1 = new Date(d.max_date).getTime();
                for (var kIdx = 0; kIdx <= ticks; kIdx++) {
                    var dtK = new Date(t0 + (t1 - t0) * (kIdx / ticks)).toISOString().slice(0, 10);
                    scaleHtml += '<span>' + enc(dtK) + '</span>';
                }
                var todayMark = d.today_pct != null ? '<div class="gt-today" style="left:' + d.today_pct + '%;" title="Hari Ini"></div>' : '';

                var rows = (d.tasks || []).map(function (t, idx) {
                    taskMap[t.id] = t;
                    var fillCls = 'gt-bar-fill' + (t.is_late ? ' late' : '');
                    var spkTag = t.spk_no ? '<span style="color:#38bdf8;font-size:10.5px;">[' + enc(t.spk_no) + ']</span> ' : '';
                    return '<tr class="gt-row"><td>' + (idx + 1) + '</td><td><b>' + enc(t.task_name) + '</b><div style="font-size:10.5px;color:#94a3b8;">' + spkTag + enc(t.start_date || '-') + ' &rarr; ' + enc(t.end_date || '-') + ' (' + t.duration_days + ' hr)</div></td>' +
                        '<td style="text-align:right;font-weight:700;color:' + (t.is_late ? '#fb7185' : '#34d399') + ';">' + Number(t.progress || 0).toFixed(0) + '%</td>' +
                        '<td><div class="gt-track">' + todayMark + '<div class="gt-bar-plan" data-tid="' + t.id + '" title="Klik untuk ubah jadwal task" style="left:' + t.left_pct + '%;width:' + t.width_pct + '%;">' +
                        '<div class="' + fillCls + '" style="width:' + Math.min(100, t.progress || 0) + '%;"></div><div class="gt-bar-lbl">' + Number(t.progress || 0).toFixed(0) + '%</div></div></div></td></tr>';
                }).join('');

                var zBtn = function (m, lbl) { return '<button type="button" data-zm="' + m + '" class="pr-btn-all-mat gt-zm" style="' + (zoomMode === m ? 'background:#0284c7;border-color:#38bdf8;' : '') + '">' + lbl + '</button>'; };
                dtl.innerHTML = '<div class="pr-task-hdr"><span>Gantt Chart: ' + enc(pj.name) + ' (' + enc(d.min_date) + ' s/d ' + enc(d.max_date) + ')</span>' +
                    '<div style="display:flex;gap:5px;align-items:center;">' + zBtn('fit', 'Fit Layar') + zBtn('week', 'Mingguan') + zBtn('day', 'Harian') + '</div></div>' +
                    '<div style="padding:12px 14px;"><div class="gt-wrap"><table class="gt-tbl" style="min-width:' + tblW + 'px;"><thead><tr><th style="width:34px;">No</th><th style="width:260px;">Item Pekerjaan &amp; SPK</th><th style="width:58px;text-align:right;">Prog</th>' +
                    '<th><div class="gt-scale">' + scaleHtml + '</div></th></tr></thead>' +
                    '<tbody>' + (rows || '<tr><td colspan="4" style="padding:18px;text-align:center;color:#94a3b8;">Belum ada breakdown task pada proyek ini.</td></tr>') + '</tbody></table></div></div>';

                var zms = dtl.querySelectorAll('.gt-zm');
                for (var z = 0; z < zms.length; z++) { zms[z].onclick = function () { zoomMode = this.getAttribute('data-zm'); loadGantt(pid); }; }
                var bars = dtl.querySelectorAll('.gt-bar-plan');
                for (var i = 0; i < bars.length; i++) {
                    bars[i].onclick = function () { var t = taskMap[parseInt(this.getAttribute('data-tid'), 10)]; if (t) window.gtEditTask(t); };
                }
            }
        });
    }
    var ew = document.getElementById('editorWdw'); if (ew) ew.style.display = 'none';
    var ok = document.getElementById('popOK'); if (ok) ok.onclick = function () { var pw = document.getElementById('popWdw'); if (pw) pw.style.display = 'none'; };
});
