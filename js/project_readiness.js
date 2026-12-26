
window.paintTaskRow = function(tr, state) {
    if (!tr) return;
    var tds = tr.querySelectorAll('td');
    var bg = '#1e293b', fg = '#e2e8f0', fw = 'normal', bdr = 'none';
    if (state === 'active') {
        bg = '#fed7aa'; fg = '#431407'; fw = '700'; bdr = 'inset 4px 0 0 #ea580c';
    } else if (state === 'hover') {
        bg = '#15803d'; fg = '#ffffff'; fw = '600'; bdr = 'inset 4px 0 0 #4ade80';
    }
    tr.style.setProperty('background-color', bg, 'important');
    tr.style.setProperty('box-shadow', bdr, 'important');
    for (var i = 0; i < tds.length; i++) {
        tds[i].style.setProperty('background-color', bg, 'important');
        tds[i].style.setProperty('background-image', 'none', 'important');
        tds[i].style.setProperty('color', fg, 'important');
        tds[i].style.setProperty('font-weight', fw, 'important');
    }
};

window.hoverProjectTaskRow = function(trEl, isEnter) {
    if (!trEl || trEl.classList.contains('task-row-active')) return;
    window.paintTaskRow(trEl, isEnter ? 'hover' : 'normal');
};

window.selectProjectTaskDetail = function(trEl, projectId, projectName, taskId, taskCode, taskName) {
    document.querySelectorAll('.task-sublist-table tbody tr.task-row-active').forEach(function(r) {
        r.classList.remove('task-row-active');
        window.paintTaskRow(r, 'normal');
    });
    if (trEl) {
        trEl.classList.add('task-row-active');
        window.paintTaskRow(trEl, 'active');
    }

    var detailGrid = Ext.getCmp('gridDetailReadiness');
    if (detailGrid) {
        detailGrid.setTitle('Rincian Material Task: ' + taskCode + '. ' + taskName + ' (' + projectName + ')');
        var st = detailGrid.getStore();
        st.baseParams.project_id = projectId;
        st.baseParams.task_id = taskId;
        st.load();
    }
};

window.toggleProjectTasksRow = function(btnEl, projectId, projectName) {
    var tr = btnEl.closest('tr');
    if (!tr) return;
    var nextTr = tr.nextElementSibling;
    if (nextTr && nextTr.classList.contains('task-sublist-row')) {
        nextTr.remove();
        btnEl.innerHTML = '&#9776;';
        btnEl.style.setProperty('background-color', '#2563eb', 'important');
        return;
    }

    var colSpan = tr.children.length || 9;
    var subTr = document.createElement('tr');
    subTr.className = 'task-sublist-row';
    subTr.innerHTML = '<td colspan="' + colSpan + '" style="background:#0b1120 !important;padding:0 !important;"><div class="task-sublist-wrap"><div class="task-sublist-msg">Memuat daftar task...</div></div></td>';
    tr.parentNode.insertBefore(subTr, tr.nextSibling);
    btnEl.innerHTML = '&#9650;';
    btnEl.style.setProperty('background-color', '#0284c7', 'important');

    fetch('../php-crud/project_readinessCRD.php?action=get_project_tasks&project_id=' + encodeURIComponent(projectId))
        .then(function(r) { return r.json(); })
        .then(function(res) {
            var wrap = subTr.querySelector('.task-sublist-wrap');
            var rows = (res && res.data) ? res.data : [];
            if (!rows.length) {
                wrap.innerHTML = '<div class="task-sublist-msg">Belum ada task terdaftar pada proyek ini.</div>';
                return;
            }
            var fmt = function(n) { return Ext.util.Format.number(parseFloat(n) || 0, '0,000.00'); };
            var html = '<table class="task-sublist-table"><thead><tr>' +
                '<th class="task-sublist-ctr" style="width:44px;">NO</th><th>NAMA TASK</th><th class="task-sublist-ctr">STATUS</th>' +
                '<th class="task-sublist-num">PROGRES</th><th class="task-sublist-ctr">ITEM SIAP</th>' +
                '<th class="task-sublist-num">ALOKASI</th><th class="task-sublist-num">ISSUED</th>' +
                '<th class="task-sublist-num">RETUR</th><th class="task-sublist-ctr">MATERIAL</th>' +
                '</tr></thead><tbody>';

            rows.forEach(function(t) {
                var stCls = (t.task_status === 'Selesai') ? 'ai-badge-ok' : (t.task_status === 'Berjalan' ? 'ai-badge-warn' : 'ai-badge-danger');
                var mtCls = (t.material_readiness === 'SIAP') ? 'ai-badge-ok' : (t.material_readiness === 'PARSIAL' ? 'ai-badge-warn' : 'ai-badge-danger');
                var jProj = Ext.util.Format.htmlEncode(projectName || '').replace(/'/g, "\\'");
                var jCode = Ext.util.Format.htmlEncode(t.task_code || '').replace(/'/g, "\\'");
                var jTask = Ext.util.Format.htmlEncode(t.task_name || '').replace(/'/g, "\\'");
                html += '<tr style="background:#1e293b !important;color:#e2e8f0 !important;cursor:pointer;" ' +
                    'onmouseenter="hoverProjectTaskRow(this, true);" ' +
                    'onmouseleave="hoverProjectTaskRow(this, false);" ' +
                    'onmousedown="event.stopPropagation();" onclick="event.stopPropagation(); selectProjectTaskDetail(this, ' + projectId + ', \'' + jProj + '\', ' + t.task_id + ', \'' + jCode + '\', \'' + jTask + '\');">' +
                    '<td class="task-sublist-ctr"><strong>' + Ext.util.Format.htmlEncode(t.task_code || '-') + '</strong></td>' +
                    '<td>' + Ext.util.Format.htmlEncode(t.task_name || '-') + '</td>' +
                    '<td class="task-sublist-ctr"><span class="' + stCls + '">' + Ext.util.Format.htmlEncode(t.task_status || '-') + '</span></td>' +
                    '<td class="task-sublist-num">' + (parseFloat(t.progress_pct || 0)).toFixed(0) + '%</td>' +
                    '<td class="task-sublist-ctr">' + (t.item_siap || 0) + ' / ' + (t.total_item_rab || 0) + '</td>' +
                    '<td class="task-sublist-num">' + fmt(t.qty_alokasi) + '</td>' +
                    '<td class="task-sublist-num">' + fmt(t.qty_issued) + '</td>' +
                    '<td class="task-sublist-num">' + fmt(t.qty_retur) + '</td>' +
                    '<td class="task-sublist-ctr"><span class="' + mtCls + '">' + Ext.util.Format.htmlEncode(t.material_readiness || '-') + '</span></td>' +
                    '</tr>';
            });
            html += '</tbody></table>';
            wrap.innerHTML = html;
            wrap.querySelectorAll('tbody tr').forEach(function(r) {
                window.paintTaskRow(r, 'normal');
            });
        })
        .catch(function() {
            var wrap = subTr.querySelector('.task-sublist-wrap');
            if (wrap) wrap.innerHTML = '<div class="task-sublist-msg">Gagal memuat daftar task.</div>';
        });
};

Ext.onReady(function () {
    if (typeof editWdwClose === "function") editWdwClose();
    var ew = document.getElementById("editorWdw");
    if (ew) ew.style.display = "none";
    Ext.QuickTips.init();
    if (document.getElementById('mainHeaderText')) {
        document.getElementById('mainHeaderText').innerHTML = 'Kesiapan <em>Proyek</em>';
    }

    ['addData', 'editData', 'deleteData', 'printData'].forEach(function (id) {
        var el = document.getElementById(id);
        if (el) el.style.display = 'none';
    });

    var CRD = '../php-crud/project_readinessCRD.php';
    var selectedProject = null;

    function fmtNum(v) {
        return Ext.util.Format.number(parseFloat(v) || 0, '0,000.00');
    }

    function fmtPct(v) {
        return Ext.util.Format.number(parseFloat(v) || 0, '0,000.0') + '%';
    }

    function renderBadge(val) {
        var cls = 'pr-badge-norab';
        if (val === 'SIAP') cls = 'pr-badge-siap';
        else if (val === 'PARSIAL') cls = 'pr-badge-parsial';
        else if (val === 'BELUM SAMA SEKALI' || val === 'BELUM') cls = 'pr-badge-belum';
        return '<span class="pr-badge ' + cls + '">' + Ext.util.Format.htmlEncode(val || '-') + '</span>';
    }

    mainDs = new Ext.data.Store({
        url: CRD,
        idProperty: 'id',
        baseParams: { task: 'read', status_filter: '' },
        reader: new Ext.data.JsonReader({ root: 'data', totalProperty: 'totalCount' }, [
            { name: 'id', type: 'int' },
            { name: 'project_name' },
            { name: 'location' },
            { name: 'project_status' },
            { name: 'start_date' },
            { name: 'end_date' },
            { name: 'total_items', type: 'int' },
            { name: 'items_ready', type: 'int' },
            { name: 'total_qty_rab', type: 'float' },
            { name: 'total_qty_allocated', type: 'float' },
            { name: 'total_qty_issued', type: 'float' },
            { name: 'total_qty_shortage', type: 'float' },
            { name: 'readiness_pct', type: 'float' },
            { name: 'readiness_status' }
        ])
    });

    var detailDs = new Ext.data.Store({
        url: CRD,
        idProperty: 'budget_item_id',
        baseParams: { task: 'read_detail', project_id: 0 },
        reader: new Ext.data.JsonReader({ root: 'data', totalProperty: 'totalCount' }, [
            { name: 'budget_item_id', type: 'int' },
            { name: 'material_id', type: 'int' },
            { name: 'material_code' },
            { name: 'material_name' },
            { name: 'unit' },
            { name: 'qty_rab', type: 'float' },
            { name: 'qty_allocated', type: 'float' },
            { name: 'qty_issued', type: 'float' },
            { name: 'qty_shortage', type: 'float' },
            { name: 'stock_available', type: 'float' },
            { name: 'item_status' }
        ])
    });

    var statusFilterCombo = new Ext.form.ComboBox({
        store: new Ext.data.ArrayStore({
            fields: ['val', 'label'],
            data: [
                ['', '-- Semua Status Kesiapan --'],
                ['SIAP', 'SIAP'],
                ['PARSIAL', 'PARSIAL'],
                ['BELUM SAMA SEKALI', 'BELUM SAMA SEKALI'],
                ['BELUM ADA RAB', 'BELUM ADA RAB']
            ]
        }),
        valueField: 'val',
        displayField: 'label',
        mode: 'local',
        triggerAction: 'all',
        editable: false,
        width: 210,
        value: '',
        listeners: {
            select: function (cb) {
                mainDs.baseParams.status_filter = cb.getValue();
                mainDs.load();
            }
        }
    });

    var btnRefresh = new Ext.Button({
        text: 'Refresh',
        handler: function () {
            mainDs.reload();
            if (selectedProject) {
                detailDs.load({ params: { project_id: selectedProject.id } });
            }
        }
    });

    var btnGoAlloc = new Ext.Button({
        text: 'Alokasi Material',
        disabled: true,
        handler: function () {
            if (!selectedProject) return;
            window.location.href = 'router?id=176&project_id=' + selectedProject.id;
        }
    });

    var btnCreatePr = new Ext.Button({
        text: 'Buat PR Kekurangan',
        disabled: true,
        handler: function () {
            if (!selectedProject) return;
            var prItems = [];
            detailDs.each(function (rec) {
                var sh = parseFloat(rec.get('qty_shortage')) || 0;
                if (sh > 0) {
                    prItems.push({
                        budget_item_id: rec.get('budget_item_id') || 0,
                        material_id: rec.get('material_id') || 0,
                        material_code: rec.get('material_code') || '',
                        material_name: rec.get('material_name') || '',
                        unit: rec.get('unit') || '',
                        qty_shortage: sh
                    });
                }
            });
            if (prItems.length === 0) {
                Ext.Msg.alert('Info', 'Semua material pada proyek ini sudah terpenuhi alokasinya.');
                return;
            }
            sessionStorage.setItem('pr_draft_from_allocation', Ext.util.JSON.encode({
                project_id: selectedProject.id,
                project_name: selectedProject.project_name,
                items: prItems
            }));
            window.location.href = 'router?id=138&project_id=' + selectedProject.id;
        }
    });

    var totalHeight = Math.max(480, window.innerHeight - 135);
    var topHeight = Math.floor(totalHeight * 0.48);
    var bottomHeight = totalHeight - topHeight - 12;

    var gridMain = new Ext.grid.GridPanel({
        title: 'Daftar Proyek Aktif & Status Kesiapan Material',
        store: mainDs,
        renderTo: 'divMainGrid',
        width: '100%',
        autoWidth: true,
        monitorResize: true,
        height: topHeight,
        loadMask: true,
        tbar: [
            'Filter Status: ', statusFilterCombo, '-', btnRefresh,
            '->', btnGoAlloc, '-', btnCreatePr
        ],
        columns: [
            {
                header: 'Nama Proyek',
                dataIndex: 'project_name',
                width: 260,
                renderer: function (val, meta, record) {
                    var pid = record.get('id');
                    var raw = String(val || '');
                    var safe = Ext.util.Format.htmlEncode(raw);
                    var jsn = raw.replace(/\\/g, '\\\\').replace(/'/g, "\\'");
                    return '<button type="button" class="btn-task-list-icon" title="Lihat Daftar Task Proyek" ' +
                           'style="display:inline-flex;align-items:center;justify-content:center;width:22px;height:22px;margin-right:8px;border-radius:4px;background:#2563eb;color:#fff;border:1px solid #60a5fa;font-size:12px;line-height:1;cursor:pointer;vertical-align:middle;" ' +
                           'onmousedown="event.stopPropagation();" onclick="event.stopPropagation(); toggleProjectTasksRow(this, ' + pid + ', \'' + jsn + '\');">&#9776;</button>' +
                           '<span style="vertical-align:middle;">' + safe + '</span>';
                }
            },
            { header: 'Lokasi', dataIndex: 'location', width: 150 },
            { header: 'Status Proyek', dataIndex: 'project_status', width: 110 },
            {
                header: 'Item Siap',
                dataIndex: 'items_ready',
                width: 95,
                align: 'center',
                renderer: function (v, meta, rec) {
                    return (v || 0) + ' / ' + (rec.get('total_items') || 0);
                }
            },
            { header: 'Total Qty RAB', dataIndex: 'total_qty_rab', width: 115, align: 'right', renderer: fmtNum },
            { header: 'Teralokasi', dataIndex: 'total_qty_allocated', width: 115, align: 'right', renderer: fmtNum },
            { header: 'Kekurangan', dataIndex: 'total_qty_shortage', width: 115, align: 'right', renderer: fmtNum },
            { header: 'Kesiapan', dataIndex: 'readiness_pct', width: 95, align: 'right', renderer: fmtPct },
            { header: 'Badge Kesiapan', dataIndex: 'readiness_status', width: 155, align: 'center', renderer: renderBadge }
        ],
        viewConfig: { forceFit: true },
        listeners: {
            rowclick: function (g, rowIndex) {
                var rec = g.getStore().getAt(rowIndex);
                if (!rec) return;
                selectedProject = rec.data;
                btnGoAlloc.setDisabled(false);
                btnCreatePr.setDisabled(parseFloat(selectedProject.total_qty_shortage) <= 0);
                gridDetail.setTitle('Rincian Material Proyek: ' + selectedProject.project_name);
                document.querySelectorAll('.task-sublist-table tbody tr.task-row-active').forEach(function(r) { r.classList.remove('task-row-active'); });
                detailDs.baseParams.project_id = selectedProject.id;
                detailDs.baseParams.task_id = 0;
                detailDs.load();
            }
        }
    });

    var divDetail = document.getElementById('divDetailGrid');
    if (divDetail) divDetail.className = 'pr-detail-spacer';

    var gridDetail = new Ext.grid.GridPanel({
        id: 'gridDetailReadiness',
        title: 'Rincian Material Proyek (Klik salah satu proyek di atas)',
        store: detailDs,
        renderTo: 'divDetailGrid',
        width: '100%',
        autoWidth: true,
        monitorResize: true,
        height: bottomHeight,
        loadMask: true,
        columns: [
            { header: 'Kode', dataIndex: 'material_code', width: 110 },
            { header: 'Nama Material', dataIndex: 'material_name', width: 250 },
            { header: 'Satuan', dataIndex: 'unit', width: 75, align: 'center' },
            { header: 'Qty RAB', dataIndex: 'qty_rab', width: 110, align: 'right', renderer: fmtNum },
            { header: 'Teralokasi', dataIndex: 'qty_allocated', width: 110, align: 'right', renderer: fmtNum },
            { header: 'Terpakai (Issued)', dataIndex: 'qty_issued', width: 115, align: 'right', renderer: fmtNum },
            { header: 'Kekurangan', dataIndex: 'qty_shortage', width: 110, align: 'right', renderer: fmtNum },
            { header: 'Stok Gudang', dataIndex: 'stock_available', width: 110, align: 'right', renderer: fmtNum },
            { header: 'Status Item', dataIndex: 'item_status', width: 120, align: 'center', renderer: renderBadge }
        ],
        viewConfig: { forceFit: true }
    });

    mainDs.on('load', function (st) {
        if (st.getCount() > 0 && !selectedProject) {
            gridMain.getSelectionModel().selectFirstRow();
            gridMain.fireEvent('rowclick', gridMain, 0);
        }
    });

    mainDs.load();
});
