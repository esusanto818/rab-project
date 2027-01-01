Ext.onReady(function () {
    if (typeof editWdwClose === "function") editWdwClose();
    var ew = document.getElementById("editorWdw");
    if (ew) ew.style.display = "none";
    Ext.QuickTips.init();
    if (document.getElementById('mainHeaderText')) {
        document.getElementById('mainHeaderText').innerHTML = 'Monitoring <em>Proyek</em>';
    }
    ['addData', 'editData', 'deleteData', 'printData'].forEach(function (id) {
        var el = document.getElementById(id);
        if (el) el.style.display = 'none';
    });

    var CRD = '../php-crud/project_readinessCRD.php';
    var selectedProject = null;
    var fmtNum = function (v) { return Ext.util.Format.number(parseFloat(v) || 0, '0,000.00'); };
    var fmtPct = function (v) { return Ext.util.Format.number(parseFloat(v) || 0, '0,000.0') + '%'; };

    function renderBadge(val) {
        var cls = 'pr-badge-norab';
        if (val === 'SIAP') cls = 'pr-badge-siap';
        else if (val === 'PARSIAL') cls = 'pr-badge-parsial';
        else if (val === 'BELUM SAMA SEKALI' || val === 'BELUM') cls = 'pr-badge-belum';
        return '<span class="pr-badge ' + cls + '">' + Ext.util.Format.htmlEncode(val || '-') + '</span>';
    }

    var divMain = document.getElementById('divMainGrid');
    var divDetail = document.getElementById('divDetailGrid');
    var parent = divMain.parentNode;

    var kpiDiv = document.createElement('div');
    kpiDiv.id = 'prKpiStrip';
    kpiDiv.className = 'pr-kpi-strip';
    kpiDiv.innerHTML =
        '<div class="pr-kpi-card" id="cardKpiAll" style="cursor:pointer;" title="Klik tampilkan semua proyek"><div><div class="pr-kpi-label">Total Proyek Aktif</div><div class="pr-kpi-val" id="kpiTotalProj">0</div><div class="pr-kpi-sub" id="kpiSubAll">-</div></div><div class="pr-kpi-icon" style="background:rgba(56,189,248,0.15);color:#38bdf8;">&#128193;</div></div>' +
        '<div class="pr-kpi-card" id="cardKpiReady" style="cursor:pointer;" title="Klik filter status SIAP"><div><div class="pr-kpi-label">Siap (100%)</div><div class="pr-kpi-val" id="kpiReadyProj" style="color:#34d399;">0</div><div class="pr-kpi-sub" id="kpiSubReady" style="color:#6ee7b7;">-</div></div><div class="pr-kpi-icon" style="background:rgba(16,185,129,0.15);color:#34d399;">&#10004;</div></div>' +
        '<div class="pr-kpi-card" id="cardKpiPartial" style="cursor:pointer;" title="Klik filter status PARSIAL"><div><div class="pr-kpi-label">Parsial (Sebagian)</div><div class="pr-kpi-val" id="kpiPartialProj" style="color:#fbbf24;">0</div><div class="pr-kpi-sub" id="kpiSubPartial" style="color:#fcd34d;">-</div></div><div class="pr-kpi-icon" style="background:rgba(245,158,11,0.15);color:#fbbf24;">&#9888;</div></div>' +
        '<div class="pr-kpi-card" id="cardKpiBelum" style="cursor:pointer;" title="Klik filter status BELUM SAMA SEKALI"><div><div class="pr-kpi-label">Belum Sama Sekali (0%)</div><div class="pr-kpi-val" id="kpiBelumProj" style="color:#f87171;">0</div><div class="pr-kpi-sub" id="kpiSubBelum" style="color:#fca5a5;">-</div></div><div class="pr-kpi-icon" style="background:rgba(239,68,68,0.15);color:#f87171;">&#10006;</div></div>';

    var splitWrap = document.createElement('div');
    splitWrap.className = 'pr-split-wrap';
    var leftCol = document.createElement('div');
    var rightCol = document.createElement('div');
    var taskPanelDiv = document.createElement('div');
    taskPanelDiv.className = 'pr-task-card';
    taskPanelDiv.innerHTML =
        '<div class="pr-task-hdr"><span id="prTaskHdrTitle">Daftar Pekerjaan (Task) Proyek</span><button type="button" id="btnShowAllProjMat" class="pr-btn-all-mat">Tampilkan Semua Material Proyek</button></div>' +
        '<div id="prTaskBody" style="max-height:245px;overflow-y:auto;"><div style="padding:18px;text-align:center;color:#94a3b8;">Pilih proyek di panel kiri...</div></div>';

    parent.insertBefore(kpiDiv, divMain);
    parent.insertBefore(splitWrap, divMain);
    leftCol.appendChild(divMain);
    rightCol.appendChild(taskPanelDiv);
    rightCol.appendChild(divDetail);
    splitWrap.appendChild(leftCol);
    splitWrap.appendChild(rightCol);

    mainDs = new Ext.data.Store({
        url: CRD, idProperty: 'id', baseParams: { task: 'read', status_filter: '' },
        reader: new Ext.data.JsonReader({ root: 'data', totalProperty: 'totalCount' }, [
            { name: 'id', type: 'int' }, { name: 'project_name' }, { name: 'location' },
            { name: 'project_status' }, { name: 'total_items', type: 'int' }, { name: 'items_ready', type: 'int' },
            { name: 'total_qty_rab', type: 'float' }, { name: 'total_qty_allocated', type: 'float' },
            { name: 'total_qty_shortage', type: 'float' }, { name: 'readiness_pct', type: 'float' },
            { name: 'readiness_status' }
        ])
    });

    var detailDs = new Ext.data.Store({
        url: CRD, idProperty: 'budget_item_id', baseParams: { task: 'read_detail', project_id: 0 },
        reader: new Ext.data.JsonReader({ root: 'data', totalProperty: 'totalCount' }, [
            { name: 'budget_item_id', type: 'int' }, { name: 'material_id', type: 'int' },
            { name: 'material_code' }, { name: 'material_name' }, { name: 'unit' },
            { name: 'qty_rab', type: 'float' }, { name: 'qty_allocated', type: 'float' },
            { name: 'qty_issued', type: 'float' }, { name: 'qty_shortage', type: 'float' },
            { name: 'stock_available', type: 'float' }, { name: 'item_status' }
        ])
    });

    var statusFilterCombo = new Ext.form.ComboBox({
        store: new Ext.data.ArrayStore({ fields: ['val', 'label'], data: [['', 'Semua Status'], ['SIAP', 'SIAP'], ['PARSIAL', 'PARSIAL'], ['BELUM SAMA SEKALI', 'BELUM SAMA SEKALI'], ['BELUM ADA RAB', 'BELUM ADA RAB']] }),
        valueField: 'val', displayField: 'label', mode: 'local', triggerAction: 'all', editable: false, width: 155, value: '',
        listeners: { select: function (cb) { mainDs.baseParams.status_filter = cb.getValue(); mainDs.load(); } }
    });

    var btnGoAlloc = new Ext.Button({ text: 'Alokasi', disabled: true, handler: function () { if (selectedProject) window.location.href = 'router?id=176&project_id=' + selectedProject.id; } });
    var btnCreatePr = new Ext.Button({
        text: 'Buat PR', disabled: true,
        handler: function () {
            if (!selectedProject) return;
            var prItems = [];
            detailDs.each(function (rec) {
                var sh = parseFloat(rec.get('qty_shortage')) || 0;
                if (sh > 0) prItems.push({ budget_item_id: rec.get('budget_item_id') || 0, material_id: rec.get('material_id') || 0, material_code: rec.get('material_code') || '', material_name: rec.get('material_name') || '', unit: rec.get('unit') || '', qty_shortage: sh });
            });
            if (!prItems.length) { Ext.Msg.alert('Info', 'Semua material proyek ini sudah terpenuhi.'); return; }
            sessionStorage.setItem('pr_draft_from_allocation', Ext.util.JSON.encode({ project_id: selectedProject.id, project_name: selectedProject.project_name, items: prItems }));
            window.location.href = 'router?id=138&project_id=' + selectedProject.id;
        }
    });

    var gridMain = new Ext.grid.GridPanel({
        title: 'Daftar Proyek Aktif',
        store: mainDs, renderTo: 'divMainGrid', width: '100%', autoWidth: true, monitorResize: true, height: 610, loadMask: true,
        tbar: [statusFilterCombo, { text: 'Refresh', handler: function () { mainDs.reload(); } }, '->', btnGoAlloc, btnCreatePr],
        columns: [
            {
                header: 'Proyek & Lokasi', dataIndex: 'project_name', width: 185,
                renderer: function (v, m, r) {
                    var loc = r.get('location') ? ('<div style="font-size:11.5px;color:#94a3b8;margin-top:2px;">&#128205; ' + Ext.util.Format.htmlEncode(r.get('location')) + '</div>') : '';
                    return '<div style="font-weight:700;color:#f8fafc;">' + Ext.util.Format.htmlEncode(v || '-') + '</div>' + loc;
                }
            },
            {
                header: 'Kesiapan RAB', dataIndex: 'readiness_pct', width: 115,
                renderer: function (v, m, r) {
                    var pct = Math.min(100, Math.max(0, parseFloat(v) || 0));
                    var barCol = pct >= 99.9 ? '#10b981' : (pct > 0 ? '#f59e0b' : '#475569');
                    return '<div style="display:flex;justify-content:space-between;font-size:12px;"><b>' + fmtPct(pct) + '</b><span style="color:#94a3b8;">' + (r.get('items_ready') || 0) + '/' + (r.get('total_items') || 0) + '</span></div>' +
                           '<div class="pr-pbar-bg"><div class="pr-pbar-fill" style="width:' + pct + '%;background:' + barCol + ';"></div></div>';
                }
            },
            { header: 'Status', dataIndex: 'readiness_status', width: 115, align: 'center', renderer: renderBadge }
        ],
        viewConfig: { forceFit: true },
        listeners: {
            rowclick: function (g, idx) {
                var rec = g.getStore().getAt(idx);
                if (!rec) return;
                selectedProject = rec.data;
                btnGoAlloc.setDisabled(false);
                btnCreatePr.setDisabled(parseFloat(selectedProject.total_qty_shortage) <= 0);
                document.getElementById('prTaskHdrTitle').textContent = 'Daftar Task: ' + selectedProject.project_name;
                gridDetail.setTitle('Rincian Semua Material: ' + selectedProject.project_name);
                detailDs.baseParams.project_id = selectedProject.id;
                detailDs.baseParams.task_id = 0;
                detailDs.load();
                loadTasksPanel(selectedProject.id);
            }
        }
    });

    function loadTasksPanel(projectId) {
        var box = document.getElementById('prTaskBody');
        box.innerHTML = '<div style="padding:16px;text-align:center;color:#94a3b8;">Memuat daftar task...</div>';
        fetch(CRD + '?action=get_project_tasks&project_id=' + encodeURIComponent(projectId))
            .then(function (r) { return r.json(); })
            .then(function (res) {
                var rows = (res && res.data) ? res.data : [];
                if (!rows.length) { box.innerHTML = '<div style="padding:16px;text-align:center;color:#94a3b8;">Belum ada task terdaftar.</div>'; return; }
                var html = '<table class="pr-task-tbl"><thead><tr><th style="width:45px;text-align:center;">No</th><th>Nama Task</th><th style="text-align:center;">Progres</th><th style="text-align:center;">Item Siap</th><th style="text-align:right;">Alokasi</th><th style="text-align:right;">Issued</th><th style="text-align:center;">Status Material</th></tr></thead><tbody>';
                rows.forEach(function (t) {
                    var mtCls = (t.material_readiness === 'SIAP') ? 'pr-badge-siap' : (t.material_readiness === 'PARSIAL' ? 'pr-badge-parsial' : 'pr-badge-norab');
                    html += '<tr data-tid="' + t.task_id + '" data-tcode="' + Ext.util.Format.htmlEncode(t.task_code || '') + '" data-tname="' + Ext.util.Format.htmlEncode(t.task_name || '') + '">' +
                        '<td style="text-align:center;font-weight:700;">' + Ext.util.Format.htmlEncode(t.task_code || '-') + '</td>' +
                        '<td>' + Ext.util.Format.htmlEncode(t.task_name || '-') + '</td>' +
                        '<td style="text-align:center;">' + (parseFloat(t.progress_pct || 0)).toFixed(0) + '%</td>' +
                        '<td style="text-align:center;">' + (t.item_siap || 0) + ' / ' + (t.total_item_rab || 0) + '</td>' +
                        '<td style="text-align:right;">' + fmtNum(t.qty_alokasi) + '</td>' +
                        '<td style="text-align:right;">' + fmtNum(t.qty_issued) + '</td>' +
                        '<td style="text-align:center;"><span class="pr-badge ' + mtCls + '">' + Ext.util.Format.htmlEncode(t.material_readiness || '-') + '</span></td></tr>';
                });
                html += '</tbody></table>';
                box.innerHTML = html;
                box.querySelectorAll('tbody tr').forEach(function (tr) {
                    tr.onclick = function () {
                        box.querySelectorAll('tbody tr.is-active').forEach(function (x) { x.classList.remove('is-active'); });
                        tr.classList.add('is-active');
                        gridDetail.setTitle('Material Task ' + tr.getAttribute('data-tcode') + '. ' + tr.getAttribute('data-tname'));
                        detailDs.baseParams.project_id = projectId;
                        detailDs.baseParams.task_id = tr.getAttribute('data-tid');
                        detailDs.load();
                    };
                });
            });
    }

    document.getElementById('btnShowAllProjMat').onclick = function () {
        if (!selectedProject) return;
        document.querySelectorAll('#prTaskBody tbody tr.is-active').forEach(function (x) { x.classList.remove('is-active'); });
        gridDetail.setTitle('Rincian Semua Material: ' + selectedProject.project_name);
        detailDs.baseParams.project_id = selectedProject.id;
        detailDs.baseParams.task_id = 0;
        detailDs.load();
    };

    var gridDetail = new Ext.grid.GridPanel({
        id: 'gridDetailReadiness', title: 'Rincian Material Proyek',
        store: detailDs, renderTo: 'divDetailGrid', width: '100%', autoWidth: true, monitorResize: true, height: 315, loadMask: true,
        columns: [
            { header: 'Kode', dataIndex: 'material_code', width: 95 },
            { header: 'Nama Material', dataIndex: 'material_name', width: 210 },
            { header: 'UM', dataIndex: 'unit', width: 60, align: 'center' },
            { header: 'Qty RAB', dataIndex: 'qty_rab', width: 95, align: 'right', renderer: fmtNum },
            { header: 'Teralokasi', dataIndex: 'qty_allocated', width: 95, align: 'right', renderer: fmtNum },
            { header: 'Issued', dataIndex: 'qty_issued', width: 90, align: 'right', renderer: fmtNum },
            { header: 'Kurang', dataIndex: 'qty_shortage', width: 90, align: 'right', renderer: fmtNum },
            { header: 'Status', dataIndex: 'item_status', width: 105, align: 'center', renderer: renderBadge }
        ],
        viewConfig: { forceFit: true }
    });

    mainDs.on('load', function (st) {
        var tot = st.getCount(), readyNames = [], partNames = [], belumNames = [], noRab = 0;
        st.each(function (r) {
            var s = r.get('readiness_status'), nm = r.get('project_name') || '-';
            if (s === 'SIAP') readyNames.push(nm);
            else if (s === 'PARSIAL') partNames.push(nm);
            else if (s === 'BELUM SAMA SEKALI') belumNames.push(nm);
            else noRab++;
        });
        var fmtList = function (arr, emptyTxt) {
            if (!arr.length) return emptyTxt;
            return arr.length <= 2 ? arr.join(', ') : (arr.slice(0, 2).join(', ') + ' +' + (arr.length - 2) + ' lainnya');
        };
        document.getElementById('kpiTotalProj').textContent = tot;
        document.getElementById('kpiSubAll').textContent = noRab > 0 ? (noRab + ' belum ada RAB') : 'Semua memiliki RAB';
        document.getElementById('kpiReadyProj').textContent = readyNames.length;
        document.getElementById('kpiSubReady').textContent = fmtList(readyNames, '0 proyek siap');
        document.getElementById('kpiPartialProj').textContent = partNames.length;
        document.getElementById('kpiSubPartial').textContent = fmtList(partNames, '0 proyek parsial');
        document.getElementById('kpiBelumProj').textContent = belumNames.length;
        document.getElementById('kpiSubBelum').textContent = fmtList(belumNames, '0 proyek belum siap');

        document.getElementById('cardKpiAll').onclick = function () { statusFilterCombo.setValue(''); mainDs.baseParams.status_filter = ''; mainDs.load(); };
        document.getElementById('cardKpiReady').onclick = function () { statusFilterCombo.setValue('SIAP'); mainDs.baseParams.status_filter = 'SIAP'; mainDs.load(); };
        document.getElementById('cardKpiPartial').onclick = function () { statusFilterCombo.setValue('PARSIAL'); mainDs.baseParams.status_filter = 'PARSIAL'; mainDs.load(); };
        document.getElementById('cardKpiBelum').onclick = function () { statusFilterCombo.setValue('BELUM SAMA SEKALI'); mainDs.baseParams.status_filter = 'BELUM SAMA SEKALI'; mainDs.load(); };

        if (tot > 0 && !selectedProject) {
            gridMain.getSelectionModel().selectFirstRow();
            gridMain.fireEvent('rowclick', gridMain, 0);
        }
    });

    mainDs.load();
(function initMergedUsageMonitor() {
    var readyEl = document.querySelector('.pr-split-wrap > div:last-child');
    if (!readyEl || !readyEl.parentNode) return;
    var parent = readyEl.parentNode;
    var bar = document.createElement('div');
    bar.className = 'mon-tabs';
    bar.innerHTML = '<button type="button" id="monTabReady" class="mon-tab active">✅ Kesiapan Eksekusi &amp; Alokasi</button>' +
                    '<button type="button" id="monTabUsage" class="mon-tab">📊 Pemakaian Material vs Progres</button>';
    var usageBox = document.createElement('div');
    usageBox.id = 'usageMonitorContainer';
    usageBox.style.cssText = 'display:none;background:rgba(15,23,42,0.85);border:1px solid #1e3a5f;border-radius:10px;padding:14px;color:#e2e8f0;';
    readyEl.insertBefore(bar, readyEl.firstChild);
    readyEl.appendChild(usageBox);

    function loadUsageForProject(pid) {
        if (!pid) { usageBox.innerHTML = '<div style="padding:24px;text-align:center;color:#94a3b8;">Pilih proyek di panel kiri.</div>'; return; }
        usageBox.innerHTML = '<div style="padding:20px;color:#38bdf8;">Memuat perbandingan pemakaian material vs progres...</div>';
        Ext.Ajax.request({ url: '../php-crud/project.usageCRD.php', params: { task: 'summary' }, success: function (r1) {
            var sRes = Ext.decode(r1.responseText || '{}'), rows = (sRes.data && sRes.data.rows) || [];
            var pInfo = rows.filter(function (x) { return parseInt(x.project_id, 10) === parseInt(pid, 10); })[0] || {};
            Ext.Ajax.request({ url: '../php-crud/project.usageCRD.php', params: { task: 'detail', project_id: pid }, success: function (r2) {
                var dRes = Ext.decode(r2.responseText || '{}'), dets = dRes.data || [];
                var enc = Ext.util.Format.htmlEncode, fmt = function (v) { return Ext.util.Format.number(v || 0, '0,000.00'); };
                var fCol = pInfo.flag === 'KRITIS' ? '#f87171' : (pInfo.flag === 'WASPADA' ? '#fbbf24' : '#34d399');
                var tr = !dets.length ? '<tr><td colspan="7" style="padding:16px;text-align:center;color:#94a3b8;">Belum ada rincian pemakaian material RAB.</td></tr>' : dets.map(function (d) {
                    var c = d.flag === 'KRITIS' ? '#f87171' : (d.flag === 'WASPADA' ? '#fbbf24' : '#34d399');
                    return '<tr style="border-bottom:1px solid rgba(148,163,184,0.12);"><td style="padding:8px;"><b>' + enc(d.material_name) + '</b><div style="font-size:11px;color:#94a3b8;">' + enc(d.material_code) + '</div></td>' +
                        '<td style="padding:8px;text-align:right;">' + fmt(d.rab_qty) + ' ' + enc(d.unit) + '</td>' +
                        '<td style="padding:8px;text-align:right;">' + fmt(d.used_qty) + ' ' + enc(d.unit) + '</td>' +
                        '<td style="padding:8px;text-align:right;">' + (d.usage_pct != null ? Number(d.usage_pct).toFixed(1) + '%' : '-') + '</td>' +
                        '<td style="padding:8px;text-align:right;">' + Number(d.progress_pct || 0).toFixed(1) + '%</td>' +
                        '<td style="padding:8px;text-align:right;font-weight:700;color:' + c + ';">' + (d.gap_pts != null ? (d.gap_pts > 0 ? '+' : '') + Number(d.gap_pts).toFixed(1) : '-') + '</td>' +
                        '<td style="padding:8px;text-align:center;"><b style="color:' + c + ';">' + enc(d.flag) + '</b></td></tr>';
                }).join('');
                usageBox.innerHTML = '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;padding-bottom:8px;border-bottom:1px solid #1e3a5f;">' +
                    '<div><b style="font-size:15px;">📊 Pemakaian Material vs Progres: ' + enc(pInfo.project_name || '') + '</b><div style="font-size:12px;color:#94a3b8;margin-top:2px;">RAB: Rp ' + fmt(pInfo.rab_value) + ' | Terpakai: Rp ' + fmt(pInfo.used_value) + ' | Progres: ' + Number(pInfo.progress_pct || 0).toFixed(1) + '%</div></div>' +
                    '<span style="padding:4px 10px;border-radius:999px;font-weight:800;font-size:12px;background:rgba(15,23,42,0.9);border:1px solid ' + fCol + ';color:' + fCol + ';">STATUS: ' + enc(pInfo.flag || 'NORMAL') + '</span></div>' +
                    '<div style="overflow-x:auto;max-height:420px;"><table style="width:100%;border-collapse:collapse;font-size:12.5px;"><thead><tr style="background:#091524;color:#38bdf8;"><th style="padding:8px;text-align:left;">Material</th><th style="padding:8px;text-align:right;">Qty RAB</th><th style="padding:8px;text-align:right;">Terpakai</th><th style="padding:8px;text-align:right;">% Pakai</th><th style="padding:8px;text-align:right;">% Progres</th><th style="padding:8px;text-align:right;">Selisih</th><th style="padding:8px;text-align:center;">Flag</th></tr></thead><tbody>' + tr + '</tbody></table></div>';
            }});
        }});
    }

    document.getElementById('monTabReady').onclick = function () { this.className = 'mon-tab active'; document.getElementById('monTabUsage').className = 'mon-tab'; Array.from(readyEl.children).forEach(function(ch){ if(ch!==bar && ch!==usageBox) ch.style.display=''; }); usageBox.style.display = 'none'; };
    document.getElementById('monTabUsage').onclick = function () {
        this.className = 'mon-tab active'; document.getElementById('monTabReady').className = 'mon-tab'; Array.from(readyEl.children).forEach(function(ch){ if(ch!==bar && ch!==usageBox) ch.style.display='none'; }); usageBox.style.display = 'block';
        loadUsageForProject(selectedProject ? (selectedProject.project_id || selectedProject.id) : 0);
    };
})();

});

