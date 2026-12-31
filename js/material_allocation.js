Ext.onReady(function () {

    Ext.QuickTips.init();
    if (document.getElementById('mainHeaderText')) {
        document.getElementById('mainHeaderText').innerHTML = 'Perencanaan &amp; <em>Alokasi Material</em>';
    }

    var CRD = '../php-crud/material_allocationCRD.php';
    var dataRecord = null;
    var editingId = 0;
    var allocForm = null;
    var fProject, fMaterial, fWarehouse, fDate, fQtyRab, fAlreadyAlloc, fStockAvail, fQtyAlloc, fUnit, fNotes;

    function getFormAccess() {
        return (typeof formAccess !== 'undefined') ? formAccess : (window.formAccess || 0);
    }
    function enc(v) { return Ext.util.Format.htmlEncode(v == null ? '' : v); }
    function fmtQty(v) {
        var n = parseFloat(v || 0);
        return (n % 1 === 0) ? Ext.util.Format.number(n, '0,000') : Ext.util.Format.number(n, '0,000.00');
    }

    mainDs = new Ext.data.Store({
        url: CRD,
        idProperty: 'id',
        baseParams: { task: 'read' },
        reader: new Ext.data.JsonReader({ root: 'data', totalProperty: 'totalCount' }, [
            { name: 'id' }, { name: 'allocation_no' }, { name: 'project_id' }, { name: 'project_name' },
            { name: 'budget_item_id' }, { name: 'material_id' }, { name: 'material_code' }, { name: 'material_name' },
            { name: 'warehouse_id' }, { name: 'warehouse_name' },
            { name: 'qty_rab', type: 'float' }, { name: 'qty_allocated', type: 'float' },
            { name: 'qty_issued', type: 'float' }, { name: 'qty_remaining', type: 'float' },
            { name: 'qty_inv_free', type: 'float' }, { name: 'qty_inv_alloc', type: 'float' },
            { name: 'unit' }, { name: 'allocation_date' }, { name: 'notes' }, { name: 'status' }
        ])
    });
    var urlParams = new URLSearchParams(window.location.search);
    var projectIdParam = urlParams.get('project_id');
    if (projectIdParam) {
        mainDs.baseParams.project_id = projectIdParam;
    }
    mainDs.load();


    var projectDs = new Ext.data.Store({
        url: CRD, baseParams: { task: 'get_projects' },
        reader: new Ext.data.JsonReader({ root: 'data', idProperty: 'id' }, [{ name: 'id' }, { name: 'name' }])
    });
    projectDs.load();

    var warehouseDs = new Ext.data.Store({
        url: CRD, baseParams: { task: 'get_warehouses' },
        reader: new Ext.data.JsonReader({ root: 'data', idProperty: 'id' }, [{ name: 'id' }, { name: 'name' }])
    });

    var matDs = new Ext.data.Store({
        url: CRD, baseParams: { task: 'get_project_materials' },
        reader: new Ext.data.JsonReader({ root: 'data', idProperty: 'budget_item_id' }, [
            { name: 'budget_item_id' }, { name: 'material_id' }, { name: 'material_code' },
            { name: 'material_name' }, { name: 'unit' }, { name: 'label' },
            { name: 'qty_plan', type: 'float' }, { name: 'already_allocated', type: 'float' },
            { name: 'remaining_quota', type: 'float' }, { name: 'stock_available', type: 'float' }
        ])
    });

    var activeFilter = 'ALL', activeProjectId = projectIdParam ? Number(projectIdParam) : 0;
    var divMain = document.getElementById('divMainGrid'), parentEl = divMain.parentNode;
    var splitH = Math.max(480, (window.innerHeight || 700) - 225);
    var projBar = document.createElement('div'); projBar.id = 'allocProjectBar'; projBar.style.cssText = 'display:flex;flex-wrap:wrap;gap:8px;margin-bottom:8px;align-items:center;';
    var summaryBar = document.createElement('div'); summaryBar.id = 'allocSummaryBar'; summaryBar.className = 'pr-kpi-strip'; summaryBar.style.marginBottom = '10px';
    var splitWrapEl = document.createElement('div'); splitWrapEl.className = 'pr-split-wrap';
    var leftColEl = document.createElement('div'), rightColEl = document.createElement('div');
    parentEl.insertBefore(projBar, divMain); parentEl.insertBefore(summaryBar, divMain); parentEl.insertBefore(splitWrapEl, divMain);
    leftColEl.appendChild(divMain); splitWrapEl.appendChild(leftColEl); splitWrapEl.appendChild(rightColEl);
    var dtlDiv = document.createElement('div'); dtlDiv.id = 'allocDtlContainer'; dtlDiv.className = 'pr-task-card';
    dtlDiv.style.cssText = 'height:' + splitH + 'px;max-height:' + splitH + 'px;overflow-y:auto;margin-bottom:0;';
    dtlDiv.innerHTML = '<div class="pr-task-hdr"><span>History Transaksi &amp; Jejak Audit Material</span></div><div style="padding:24px;text-align:center;color:#94a3b8;">Pilih material di kiri...</div>';
    rightColEl.appendChild(dtlDiv);
    function applyFilter() {
        mainDs.filterBy(function (rec) {
            if (activeProjectId > 0 && Number(rec.get('project_id')) !== activeProjectId) return false;
            var st = String(rec.get('status') || '').toUpperCase(), rem = parseFloat(rec.get('qty_remaining') || 0);
            if (activeFilter === 'READY_ISSUE') return ((st === 'ACTIVE' || st === 'PARTIAL_ISSUED') && rem > 0.0001);
            if (activeFilter === 'PENDING_PO') return (st === 'PENDING_PO');
            if (activeFilter === 'WAITING_PO') return (st === 'PO');
            return true;
        });
    }
    function renderProjectCards() {
        var projMap = {};
        (mainDs.snapshot || mainDs.data).each(function (r) {
            var pid = Number(r.get('project_id') || 0); if (!pid) return;
            if (!projMap[pid]) projMap[pid] = { id: pid, name: r.get('project_name') || ('Proyek #' + pid), total: 0, ready: 0 };
            projMap[pid].total++;
            var st = String(r.get('status') || '').toUpperCase(), rem = parseFloat(r.get('qty_remaining') || 0);
            if ((st === 'ACTIVE' || st === 'PARTIAL_ISSUED') && rem > 0.0001) projMap[pid].ready++;
        });
        var html = '<span style="font-size:11px;font-weight:700;color:#94a3b8;text-transform:uppercase;">Proyek:</span>' +
                   '<div class="alloc-prj-card" data-pid="0" style="cursor:pointer;padding:5px 11px;border-radius:6px;font-size:12px;font-weight:700;background:' + (activeProjectId === 0 ? '#0284c7' : '#1e293b') + ';color:#fff;border:1px solid #334155;">Semua Proyek</div>';
        Object.keys(projMap).forEach(function (k) {
            var pr = projMap[k], isSel = (activeProjectId === pr.id);
            html += '<div class="alloc-prj-card" data-pid="' + pr.id + '" style="cursor:pointer;padding:5px 11px;border-radius:6px;font-size:12px;background:' + (isSel ? 'rgba(14,165,233,0.22)' : '#0f172a') + ';color:#f8fafc;border:' + (isSel ? '2px solid #38bdf8' : '1px solid #334155') + ';display:flex;gap:6px;"><b>' + enc(pr.name) + '</b><span style="font-size:10.5px;padding:1px 6px;border-radius:4px;background:#1e293b;color:#38bdf8;">' + pr.total + '</span>' + (pr.ready > 0 ? '<span style="font-size:10.5px;padding:1px 6px;border-radius:4px;background:rgba(16,185,129,0.2);color:#34d399;">' + pr.ready + ' siap</span>' : '') + '</div>';
        });
        projBar.innerHTML = html;
        projBar.querySelectorAll('.alloc-prj-card').forEach(function (el) {
            el.onclick = function () { activeProjectId = Number(this.getAttribute('data-pid') || 0); renderProjectCards(); renderCards(); applyFilter(); if (mainDs.getCount() > 0) { gridMain.getSelectionModel().selectFirstRow(); renderAllocDetail(mainDs.getAt(0).data); } };
        });
    }
    function renderCards() {
        var cAll = 0, cIssue = 0, cPend = 0, cPo = 0;
        (mainDs.snapshot || mainDs.data).each(function (r) {
            if (activeProjectId > 0 && Number(r.get('project_id')) !== activeProjectId) return;
            cAll++; var st = String(r.get('status') || '').toUpperCase(), rem = parseFloat(r.get('qty_remaining') || 0);
            if ((st === 'ACTIVE' || st === 'PARTIAL_ISSUED') && rem > 0.0001) cIssue++; else if (st === 'PENDING_PO') cPend++; else if (st === 'PO') cPo++;
        });
        function box(m, t, c, sub, col) { var bd = (activeFilter === m) ? ('border:2px solid ' + col + ';') : ''; return '<div class="pr-kpi-card alloc-kpi" data-m="' + m + '" style="cursor:pointer;' + bd + '"><div><div class="pr-kpi-label">' + t + '</div><div class="pr-kpi-val" style="color:' + col + ';">' + c + '</div><div class="pr-kpi-sub">' + sub + '</div></div></div>'; }
        summaryBar.innerHTML = box('ALL', 'Semua Item', cAll, 'Tampilkan semua', '#38bdf8') + box('READY_ISSUE', 'Siap Issue', cIssue, 'Stok terkunci', '#34d399') + box('PENDING_PO', 'Perlu Buat PO', cPend, 'Stok kosong', '#fbbf24') + box('WAITING_PO', 'Menunggu PO', cPo, 'Sudah PO', '#60a5fa');
        summaryBar.querySelectorAll('.alloc-kpi').forEach(function (el) { el.onclick = function () { var m = this.getAttribute('data-m'); activeFilter = (activeFilter === m && m !== 'ALL') ? 'ALL' : m; renderCards(); applyFilter(); }; });
    }
    function renderAllocDetail(d) {
        if (!d) return;
        dtlDiv.innerHTML = '<div class="pr-task-hdr"><span>History: ' + enc(d.material_name) + '</span></div><div style="padding:18px;color:#94a3b8;">Memuat riwayat...</div>';
        Ext.Ajax.request({ url: CRD, method: 'POST', params: { task: 'get_material_history', project_id: d.project_id, material_id: d.material_id }, success: function (resp) {
            var res = Ext.util.JSON.decode(resp.responseText), items = (res.success && res.data && res.data.items) ? res.data.items : [], uTxt = enc(d.unit || '');
            var mutRows = '', docRows = '', runBal = 0, docIdx = 0;
            Ext.each(items, function (it) {
                var tp = String(it.trx_type || ''), stUp = String(it.doc_status || '-').toUpperCase(), q = parseFloat(it.qty || 0);
                var isIss = tp.indexOf('ISSUING') >= 0, isAlloc = tp.indexOf('ALOKASI') >= 0;
                if (isAlloc || isIss) {
                    var openVal = runBal, inTxt = '-', outTxt = '-', col = isIss ? '#f87171' : '#38bdf8', txLbl = isIss ? 'ISSUING' : 'ALOKASI';
                    if (isAlloc) {
                        inTxt = '+' + fmtQty(q) + ' ' + uTxt;
                        if (stUp !== 'CANCELLED' && stUp !== 'DIBATALKAN') runBal += q;
                    } else {
                        outTxt = '-' + fmtQty(q) + ' ' + uTxt;
                        if (stUp === 'POSTED') runBal -= q;
                    }
                    mutRows += '<tr><td>' + enc(it.trx_date || '-') + '</td><td><span style="font-weight:700;color:' + col + ';">' + txLbl + '</span></td><td><b style="color:' + col + ';">' + enc(it.doc_no || '-') + '</b></td><td>' + enc(it.ref_info || '-') + '</td><td style="text-align:right;color:#94a3b8;">' + fmtQty(openVal) + '</td><td style="text-align:right;color:#38bdf8;font-weight:700;">' + inTxt + '</td><td style="text-align:right;color:#f87171;font-weight:700;">' + outTxt + '</td><td style="text-align:right;color:#34d399;font-weight:700;">' + fmtQty(runBal) + ' ' + uTxt + '</td><td style="text-align:center;">' + enc(stUp) + '</td></tr>';
                } else {
                    docIdx++;
                    var dCol = tp.indexOf('RECEIVING') >= 0 ? '#34d399' : '#38bdf8';
                    docRows += '<tr><td>' + docIdx + '</td><td>' + enc(it.trx_date || '-') + '</td><td><b style="color:' + dCol + ';">' + enc(tp) + '</b></td><td><b>' + enc(it.doc_no || '-') + '</b></td><td>' + enc(it.ref_info || '-') + '</td><td style="text-align:right;color:' + dCol + ';font-weight:700;">' + fmtQty(q) + ' ' + uTxt + '</td><td style="text-align:center;">' + enc(stUp) + '</td></tr>';
                }
            });
            var canIssue = (parseFloat(d.qty_remaining || 0) > 0.0001 && (d.status === 'ACTIVE' || d.status === 'PARTIAL_ISSUED'));
            var btnIssue = canIssue ? '<button type="button" data-alloc="'+d.id+'" data-proj="'+d.project_id+'" onclick="window.location.href=\'router?id=144&allocation_id=\'+this.getAttribute(\'data-alloc\')+\'&project_id=\'+this.getAttribute(\'data-proj\')" class="pr-btn-all-mat" style="background:#0284c7;border-color:#38bdf8;">&#10148; Issue Material Ini</button>' : '';
            var secHdr = function (t) { return '<div style="font-size:11px;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:0.4px;margin:10px 0 6px;">' + t + '</div>'; };
            dtlDiv.innerHTML = '<div class="pr-task-hdr"><span>History: ' + enc(d.material_name) + ' (' + enc(d.material_code) + ')</span>' + btnIssue + '</div><div style="padding:12px 14px;"><div class="pj-meta-grid"><div class="pj-meta-box"><div class="pj-meta-lbl">Proyek &amp; Gudang</div><div class="pj-meta-val">' + enc(d.project_name) + ' &bull; ' + enc(d.warehouse_name || '-') + '</div></div><div class="pj-meta-box"><div class="pj-meta-lbl">RAB &amp; Alokasi</div><div class="pj-meta-val" style="color:#38bdf8;">RAB: ' + fmtQty(d.qty_rab) + ' &bull; Alok: ' + fmtQty(d.qty_allocated) + '</div></div><div class="pj-meta-box"><div class="pj-meta-lbl">Issue &amp; Sisa</div><div class="pj-meta-val" style="color:#34d399;">Issue: ' + fmtQty(d.qty_issued) + ' &bull; Sisa: ' + fmtQty(d.qty_remaining) + ' ' + uTxt + '</div></div></div>' + secHdr('1. Kartu Mutasi Kuota Alokasi (Saldo Berjalan)') + '<table class="pr-task-tbl" width="100%" cellspacing="0" cellpadding="0"><thead><tr><th>Tgl</th><th>Tx Type</th><th>No. Dokumen</th><th>Keterangan</th><th style="text-align:right;">Opening</th><th style="text-align:right;">Masuk</th><th style="text-align:right;">Keluar</th><th style="text-align:right;">Balance</th><th style="text-align:center;">Status</th></tr></thead><tbody>' + (mutRows || '<tr><td colspan="9" style="padding:12px;text-align:center;">Belum ada mutasi alokasi.</td></tr>') + '</tbody></table>' + secHdr('2. Jejak Dokumen Pengadaan &amp; SPK') + '<table class="pr-task-tbl" width="100%" cellspacing="0" cellpadding="0"><thead><tr><th>No</th><th>Tgl</th><th>Tahap</th><th>No. Dokumen</th><th>Keterangan</th><th style="text-align:right;">Qty</th><th style="text-align:center;">Status</th></tr></thead><tbody>' + (docRows || '<tr><td colspan="7" style="padding:12px;text-align:center;">Belum ada dokumen PO / GRN / SPK.</td></tr>') + '</tbody></table></div>';
        }});
    }
    mainDs.on('load', function () { renderProjectCards(); renderCards(); applyFilter(); if (mainDs.getCount() > 0) { gridMain.getSelectionModel().selectFirstRow(); renderAllocDetail(mainDs.getAt(0).data); } });
    var gridMain = new Ext.grid.GridPanel({
        store: mainDs, renderTo: 'divMainGrid', title: 'Daftar Alokasi Material', height: splitH, loadMask: true, stripeRows: true,
        columns: [
            { header: 'Material & Proyek', dataIndex: 'material_name', width: 175, renderer: function (v, m, r) { return '<div style="font-weight:700;font-size:13px;">' + enc(v || '') + ' <span style="color:#38bdf8;font-size:11px;">(' + enc(r.get('material_code') || '') + ')</span></div><div style="font-size:11px;color:#94a3b8;margin-top:2px;">' + enc(r.get('project_name') || '-') + ' &bull; ' + enc(r.get('allocation_no') || '') + '</div>'; }},
            { header: 'Gudang & Kuota', dataIndex: 'qty_allocated', width: 135, align: 'right', renderer: function (v, m, r) { var u = enc(r.get('unit') || ''); return '<div style="font-size:11px;color:#cbd5e1;">' + enc(r.get('warehouse_name') || '-') + '</div><div style="font-size:12px;font-weight:700;color:#34d399;margin-top:2px;">Alok: ' + fmtQty(v) + ' ' + u + ' (Sisa: ' + fmtQty(r.get('qty_remaining')) + ')</div>'; }},
            { header: 'Status', dataIndex: 'status', width: 95, align: 'center', renderer: function (v) { var cls = (v === 'ACTIVE') ? 'pr-badge-siap' : ((v === 'PARTIAL_ISSUED' || v === 'PO') ? 'pr-badge-parsial' : 'pr-badge-belum'); return '<span class="pr-badge ' + cls + '" style="font-size:10.5px;">' + enc(v === 'PARTIAL_ISSUED' ? 'PARTIAL' : (v || '-')) + '</span>'; }}
        ],
        viewConfig: { forceFit: true, scrollOffset: 0 },
        listeners: { rowclick: function (g, rowIndex) { var rec = g.getStore().getAt(rowIndex); if (!rec) return; dataRecord = rec.data; renderAllocDetail(dataRecord); if (getFormAccess() >= 3) mainBtnEnable('#editData'); if (getFormAccess() >= 4) mainBtnEnable('#deleteData'); } }
    });
    window.addEventListener('resize', function () { var nh = Math.max(480, (window.innerHeight || 700) - 225); if (gridMain && gridMain.setHeight) gridMain.setHeight(nh); if (dtlDiv) { dtlDiv.style.height = nh + 'px'; dtlDiv.style.maxHeight = nh + 'px'; } });
    editDataDisable();
    mainBtnDisable('#deleteData');
    if (getFormAccess() >= 2) {
            mainBtnEnable('#addData');
            mainBtnEnable('#smartAlloc');
            var _saEl = document.getElementById('smartAlloc');
            if (_saEl) { _saEl.style.display = ''; }
        }
    function ensureEditorForm() {
        if (allocForm) { allocForm.doLayout(); return; }

        fProject = new myComboField({
            fieldLabel: 'Proyek *', store: projectDs, displayField: 'name', valueField: 'id',
            mode: 'local', triggerAction: 'all', forceSelection: true, allowBlank: false, anchor: '96%',
            listeners: {
                select: function (cb) {
                    var pid = cb.getValue();
                    fMaterial.clearValue();
                    matDs.load({ params: { project_id: pid, exclude_id: editingId || 0 } });
                    warehouseDs.load({ params: { project_id: pid } });
                }
            }
        });

        fMaterial = new myComboField({
            fieldLabel: 'Material RAB *', store: matDs, displayField: 'label', valueField: 'budget_item_id',
            mode: 'local', triggerAction: 'all', forceSelection: true, allowBlank: false, anchor: '96%',
            listeners: {
                select: function (cb, rec) {
                    if (!rec) return;
                    fQtyRab.setValue(fmtQty(rec.get('qty_plan')));
                    fAlreadyAlloc.setValue(fmtQty(rec.get('already_allocated')));
                    fStockAvail.setValue(fmtQty(rec.get('stock_available')));
                    fUnit.setValue(rec.get('unit') || '');
                    if (!editingId) fQtyAlloc.setValue(rec.get('remaining_quota'));
                }
            }
        });

        fWarehouse = new myComboField({
            fieldLabel: 'Gudang Sumber', store: warehouseDs, displayField: 'name', valueField: 'id',
            mode: 'local', triggerAction: 'all', forceSelection: false, anchor: '96%'
        });

        fDate = new Ext.form.DateField({ fieldLabel: 'Tgl Alokasi *', format: 'Y-m-d', value: new Date(), allowBlank: false, width: 150 });
        fQtyRab = new Ext.form.DisplayField({ fieldLabel: 'Kuota RAB', value: '0' });
        fAlreadyAlloc = new Ext.form.DisplayField({ fieldLabel: 'Sudah Dialokasi', value: '0' });
        fStockAvail = new Ext.form.DisplayField({ fieldLabel: 'Stok Gudang', value: '0' });
        fUnit = new Ext.form.DisplayField({ fieldLabel: 'Satuan', value: '-' });
        fQtyAlloc = new myNumberField({ fieldLabel: 'Qty Alokasi *', decimalPrecision: 3, allowBlank: false, width: 150 });
        fNotes = new myTextField({ fieldLabel: 'Catatan', anchor: '96%' });

        allocForm = new Ext.form.FormPanel({
            renderTo: 'editorFormGrid',
            border: false,
            layout: 'column',
            bodyStyle: 'padding: 10px 6px;',
            items: [
                { columnWidth: 0.55, layout: 'form', border: false, labelWidth: 120, items: [fProject, fMaterial, fWarehouse, fNotes] },
                { columnWidth: 0.45, layout: 'form', border: false, labelWidth: 125, items: [fDate, fQtyRab, fAlreadyAlloc, fStockAvail, fQtyAlloc, fUnit] }
            ]
        });
    }

    function openEditor(title, rec) {
        var addWdw = document.getElementById('addWdw');
        if (addWdw) addWdw.style.display = 'none';
        document.getElementById('editorWdw').style.display = 'block';
        document.getElementById('editorFormHeaderText').innerHTML = '&nbsp;&nbsp;' + enc(title);
        ensureEditorForm();

        if (!rec) {
            editingId = 0;
            fProject.clearValue(); fMaterial.clearValue(); fWarehouse.clearValue();
            fDate.setValue(new Date()); fQtyRab.setValue('0'); fAlreadyAlloc.setValue('0');
            fStockAvail.setValue('0'); fQtyAlloc.setValue(0); fUnit.setValue('-'); fNotes.setValue('');
        } else {
            editingId = rec.id;
            fProject.setValue(rec.project_id);
            fDate.setValue(rec.allocation_date || new Date());
            fQtyRab.setValue(fmtQty(rec.qty_rab));
            fQtyAlloc.setValue(rec.qty_allocated);
            fUnit.setValue(rec.unit || '-');
            fNotes.setValue(rec.notes || '');
            warehouseDs.load({
                params: { project_id: rec.project_id },
                callback: function () { if (rec.warehouse_id) fWarehouse.setValue(rec.warehouse_id); }
            });
            matDs.load({
                params: { project_id: rec.project_id, exclude_id: rec.id },
                callback: function () {
                    fMaterial.setValue(rec.budget_item_id);
                    var mRec = matDs.getById(rec.budget_item_id);
                    if (mRec) {
                        fAlreadyAlloc.setValue(fmtQty(mRec.get('already_allocated')));
                        fStockAvail.setValue(fmtQty(mRec.get('stock_available')));
                    }
                }
            });
        }
    }

    document.getElementById('addData').onclick = function () {
        if (getFormAccess() < 2) { Ext.Msg.alert('Akses Ditolak', 'Tidak memiliki hak tambah.'); return; }
        openEditor('Tambah Alokasi Material', null);
    };

    document.getElementById('editData').onclick = function () {
        if (!dataRecord) { Ext.Msg.alert('Peringatan', 'Pilih baris alokasi terlebih dahulu.'); return; }
        if (getFormAccess() < 3) { Ext.Msg.alert('Akses Ditolak', 'Tidak memiliki hak ubah.'); return; }
        openEditor('Edit Alokasi ' + dataRecord.allocation_no, dataRecord);
    };

    document.getElementById('saveEdit').onclick = function () {
        if (!fProject || !fProject.getValue() || !fMaterial || !fMaterial.getValue()) {
            Ext.Msg.alert('Peringatan', 'Proyek dan Material RAB wajib dipilih.');
            return;
        }
        var qty = parseFloat(fQtyAlloc.getValue() || 0);
        if (qty <= 0) { Ext.Msg.alert('Peringatan', 'Qty Alokasi harus > 0.'); return; }

        Ext.Ajax.request({
            url: CRD,
            method: 'POST',
            params: {
                task: editingId > 0 ? 'update' : 'create',
                id: editingId,
                project_id: fProject.getValue(),
                budget_item_id: fMaterial.getValue(),
                warehouse_id: fWarehouse.getValue() || 0,
                qty_allocated: qty,
                allocation_date: fDate.getValue() ? fDate.getValue().format('Y-m-d') : '',
                notes: fNotes.getValue()
            },
            success: function (response) {
                var res = Ext.util.JSON.decode(response.responseText);
                Ext.Msg.alert(res.success ? 'Sukses' : 'Gagal', res.message || '');
                if (res.success) {
                    document.getElementById('editorWdw').style.display = 'none';
                    mainDs.reload();
                }
            },
            failure: function () { Ext.Msg.alert('Gagal', 'Gagal menghubungi server.'); }
        });
    };

    document.getElementById('deleteData').onclick = function () {
        if (!dataRecord) { Ext.Msg.alert('Peringatan', 'Pilih baris alokasi terlebih dahulu.'); return; }
        if (getFormAccess() < 4) { Ext.Msg.alert('Akses Ditolak', 'Tidak memiliki hak hapus.'); return; }
        Ext.Msg.confirm('Hapus Alokasi', 'Hapus alokasi ' + enc(dataRecord.allocation_no) + '?', function (btn) {
            if (btn !== 'yes') return;
            Ext.Ajax.request({
                url: CRD,
                method: 'POST',
                params: { task: 'delete', id: dataRecord.id },
                success: function (response) {
                    var res = Ext.util.JSON.decode(response.responseText);
                    Ext.Msg.alert(res.success ? 'Sukses' : 'Gagal', res.message || '');
                    if (res.success) {
                        dataRecord = null;
                        editDataDisable();
                        mainBtnDisable('#deleteData');
                        mainDs.reload();
                    }
                }
            });
        });
    };

    document.getElementById('editorWdw').style.display = 'none';
    var smartAllocWin = null;
    var smartBtn = document.getElementById('smartAlloc');
    if (smartBtn) {
        smartBtn.onclick = function () {
            if (getFormAccess() < 2) { Ext.Msg.alert('Akses Ditolak', 'Tidak memiliki hak tambah.'); return; }
            if (smartAllocWin) { smartAllocWin.show(); return; }
            if (projectDs.getCount() === 0) projectDs.load();

            var detectedProjectId = 0;
            var detectedProjectName = 'Menunggu input teks...';

            function secTitle(num, label, sub) {
                return '<div style="display:flex;align-items:center;justify-content:space-between;padding:8px 14px;background:#1e293b;border-bottom:1px solid #334155;">' +
                       '<div style="display:flex;align-items:center;gap:8px;">' +
                       '<span style="display:inline-flex;align-items:center;justify-content:center;width:20px;height:20px;border-radius:50%;background:#0284c7;color:#fff;font-weight:700;font-size:11px;">' + num + '</span>' +
                       '<span style="color:#f8fafc;font-weight:600;font-size:13px;letter-spacing:0.2px;">' + label + '</span></div>' +
                       '<span style="color:#94a3b8;font-size:11px;">' + (sub || '') + '</span></div>';
            }

            var fallbackProjectCombo = new myComboField({
                store: projectDs, displayField: 'name', valueField: 'id',
                mode: 'local', triggerAction: 'all', forceSelection: true,
                emptyText: 'Pilih proyek secara manual jika tidak terdeteksi di teks...',
                anchor: '100%', hidden: true, hideLabel: true,
                style: 'margin-top:8px;',
                listeners: {
                    select: function (cb, rec) {
                        detectedProjectId = parseInt(rec.get('id'), 10) || 0;
                        detectedProjectName = rec.get('name') || '-';
                        updateSummaryBanner(smartAllocPreviewDs);
                    }
                }
            });

            var smartAllocText = new Ext.form.TextArea({
                hideLabel: true,
                anchor: '100%',
                height: 58,
                style: 'width:100%;box-sizing:border-box;font-size:13px;line-height:1.5;padding:10px 12px;background:#090d16;color:#f1f5f9;border:1px solid #334155;border-radius:6px;',
                emptyText: 'Tulis nama proyek & daftar material dalam satu kalimat.\nContoh: Proyek Merr Surabaya butuh 50 sak semen gresik dan 20 batang besi beton 10mm'
            });

            var summaryPanel = new Ext.Panel({
                border: false,
                bodyStyle: 'padding:10px 14px;background:#0f172a;border-bottom:1px solid #1e293b;',
                html: ''
            });

            var analysisPanel = new Ext.Panel({
                region: 'south',
                height: 112,
                border: false,
                autoScroll: true,
                bodyStyle: 'background:#0b1120;border-top:1px solid #334155;',
                html: secTitle('3', 'Analisis & Keputusan Sistem', 'Sebaran multi-gudang & kekurangan untuk Purchase Requisition (PR)') +
                      '<div style="padding:10px 14px;color:#64748b;font-size:12px;">Belum ada hasil analisis. Ketik permintaan di atas lalu klik <b>Cek Stok &amp; Validasi RAB</b>.</div>'
            });

            var smartAllocPreviewDs = new Ext.data.JsonStore({
                fields: [
                    'material_id', 'budget_item_id', 'material_code', 'material_name', 'unit',
                    { name: 'qty_requested', type: 'float' }, { name: 'qty_rab', type: 'float' },
                    { name: 'remaining_rab', type: 'float' }, { name: 'free_stock_total', type: 'float' },
                    { name: 'allocatable_qty', type: 'float' }, { name: 'shortage_pr_qty', type: 'float' },
                    'warehouse_splits', 'warehouse_summary', 'is_over_rab', 'status', 'note'
                ]
            });

            function updateSummaryBanner(ds) {
                var totalItems = ds.getCount(), prItems = 0, blockedItems = 0, lines = [];
                ds.each(function (rec) {
                    var sh = parseFloat(rec.get('shortage_pr_qty') || 0);
                    if (sh > 0) prItems++;
                    var st = rec.get('status'); if (st === 'REJECTED_RAB' || st === 'NOT_IN_RAB' || st === 'NOT_FOUND') blockedItems++;
                    var pillBg = st === 'READY' ? '#16a34a' : (st === 'NEED_PR' ? '#d97706' : '#dc2626');
                    var pillTxt = st === 'READY' ? 'SIAP ALOKASI' : (st === 'NEED_PR' ? 'KURANG (PR)' : 'DITOLAK RAB');
                    lines.push('<div style="margin-bottom:5px;display:flex;align-items:center;gap:8px;flex-wrap:wrap;"><span style="background:' + pillBg + ';color:#fff;padding:1px 7px;border-radius:4px;font-size:10px;font-weight:700;">' + pillTxt + '</span><strong style="color:#f1f5f9;">' + enc(rec.get('material_name')) + '</strong> <span style="color:#94a3b8;">(' + fmtQty(rec.get('qty_requested')) + ' ' + enc(rec.get('unit')) + ')</span> <span style="color:#38bdf8;">&rarr; ' + enc(rec.get('warehouse_summary')) + '</span> <span style="color:#cbd5e1;">| ' + enc(rec.get('note')) + '</span></div>');
                });
                if (summaryPanel.body) {
                    var projColor = detectedProjectId > 0 ? '#38bdf8' : '#94a3b8';
                    var prColor = blockedItems > 0 ? '#f87171' : (prItems > 0 ? '#fbbf24' : (totalItems > 0 ? '#34d399' : '#94a3b8'));
                    var prLabel = blockedItems > 0 ? (blockedItems + ' item ditolak RAB') : (prItems > 0 ? (prItems + ' item kurang (lanjut PR)') : (totalItems > 0 ? 'Stok terpenuhi' : '-'));
                    summaryPanel.body.update('<div style="display:grid;grid-template-columns:2fr 1fr 1fr 1.4fr;gap:10px;"><div style="background:#1e293b;padding:7px 11px;border-radius:6px;border:1px solid #334155;"><div style="font-size:10px;color:#94a3b8;">PROYEK TERDETEKSI</div><div style="font-size:13px;font-weight:700;color:' + projColor + ';">' + enc(detectedProjectName) + '</div></div><div style="background:#1e293b;padding:7px 11px;border-radius:6px;border:1px solid #334155;"><div style="font-size:10px;color:#94a3b8;">TANGGAL</div><div style="font-size:13px;font-weight:600;color:#f1f5f9;">' + new Date().toISOString().slice(0, 10) + '</div></div><div style="background:#1e293b;padding:7px 11px;border-radius:6px;border:1px solid #334155;"><div style="font-size:10px;color:#94a3b8;">TOTAL ITEM</div><div style="font-size:13px;font-weight:600;color:#f1f5f9;">' + totalItems + ' Material</div></div><div style="background:#1e293b;padding:7px 11px;border-radius:6px;border:1px solid #334155;"><div style="font-size:10px;color:#94a3b8;">KEBUTUHAN PR</div><div style="font-size:13px;font-weight:700;color:' + prColor + ';">' + prLabel + '</div></div></div>');
                }
                if (analysisPanel.body) {
                    analysisPanel.body.update(secTitle('3', 'Analisis & Keputusan Sistem', 'Sebaran multi-gudang & kekurangan untuk Purchase Requisition (PR)') + '<div style="padding:9px 14px;font-size:12px;">' + (lines.length ? lines.join('') : '<span style="color:#64748b;">Belum ada hasil analisis.</span>') + '</div>');
                }
            }

            var smartAllocPreviewGrid = new Ext.grid.EditorGridPanel({
                store: smartAllocPreviewDs, clicksToEdit: 1, border: false, stripeRows: true,
                viewConfig: { forceFit: true, emptyText: '<div style="padding:24px;text-align:center;color:#64748b;">Klik <b>Cek Stok &amp; Validasi RAB</b> untuk memproses permintaan.</div>' },
                columns: [
                    { header: 'Material', dataIndex: 'material_name', width: 205,
                      renderer: function (v, m, r) { return '<strong style="color:#f1f5f9;">' + enc(v) + '</strong><br/><span style="font-size:11px;color:#94a3b8;">' + enc(r.get('material_code')) + '</span>'; } },
                    { header: 'Diminta', dataIndex: 'qty_requested', width: 95, align: 'right',
                      editor: new Ext.form.NumberField({ allowBlank: false, allowNegative: false, decimalPrecision: 3 }),
                      renderer: function (v, m, r) { return '<strong>' + fmtQty(v) + '</strong> ' + enc(r.get('unit')); } },
                    { header: 'Sisa RAB', dataIndex: 'remaining_rab', width: 90, align: 'right', renderer: fmtQty },
                    { header: 'Stok Free', dataIndex: 'free_stock_total', width: 92, align: 'right', renderer: fmtQty },
                    { header: 'Alokasi', dataIndex: 'allocatable_qty', width: 88, align: 'right',
                      renderer: function (v) { return '<span style="color:#34d399;font-weight:700;">' + fmtQty(v) + '</span>'; } },
                    { header: 'Kurang PR', dataIndex: 'shortage_pr_qty', width: 95, align: 'right',
                      renderer: function (v) { return parseFloat(v || 0) > 0 ? '<span style="color:#fbbf24;font-weight:700;">' + fmtQty(v) + '</span>' : '<span style="color:#64748b;">0</span>'; } },
                    { header: 'Sebaran Gudang', dataIndex: 'warehouse_summary', width: 215,
                      renderer: function (v) { return '<span style="color:#38bdf8;">' + enc(v) + '</span>'; } },
                    { header: 'Status', dataIndex: 'status', width: 130, align: 'center', renderer: function (v) {
                        var map = { 'READY': ['#16a34a', '#fff', 'Siap Alokasi'], 'NEED_PR': ['#f59e0b', '#1e293b', 'Perlu PR'], 'REJECTED_RAB': ['#dc2626', '#fff', 'Melebihi RAB'], 'NOT_IN_RAB': ['#dc2626', '#fff', 'Luar RAB'], 'NOT_FOUND': ['#dc2626', '#fff', 'Tidak Ditemukan'] };
                        var info = map[v] || ['#475569', '#fff', enc(v)];
                        return '<span style="display:inline-block;padding:2px 9px;border-radius:4px;font-size:11px;font-weight:700;background:' + info[0] + ';color:' + info[1] + ';">' + info[2] + '</span>';
                    }}
                ]
            });

            var inputSectionPanel = new Ext.Panel({
                region: 'north', height: 146, border: false, layout: 'anchor',
                bodyStyle: 'background:#0f172a;border-bottom:1px solid #334155;',
                items: [
                    { border: false, html: secTitle('1', 'Input Permintaan Proyek & Material', 'Tulis nama proyek dan item kebutuhan sekaligus dalam satu kalimat') },
                    { border: false, layout: 'anchor', bodyStyle: 'padding:10px 14px;background:#0f172a;', items: [smartAllocText, fallbackProjectCombo] }
                ],
                bbar: new Ext.Toolbar({
                    style: 'background:#1e293b;border-top:1px solid #334155;padding:4px 10px;',
                    items: [
                        {
                            text: '<b>Cek Stok &amp; Validasi RAB</b>', iconCls: 'silk-accept',
                            handler: function () {
                                var txt = Ext.util.Format.trim(smartAllocText.getValue());
                                if (!txt) { Ext.Msg.alert('Peringatan', 'Tulis nama proyek dan daftar material terlebih dahulu.'); return; }
                                Ext.Ajax.request({
                                    url: CRD, method: 'POST',
                                    params: { task: 'parse_smart_allocation', project_id: detectedProjectId || 0, prompt_text: txt },
                                    success: function (response) {
                                        var res = Ext.util.JSON.decode(response.responseText);
                                        if (res.success && res.data) {
                                            if (res.data.project) { detectedProjectId = parseInt(res.data.project.id, 10) || 0; detectedProjectName = res.data.project.name || '-'; }
                                            fallbackProjectCombo.hide(); inputSectionPanel.setHeight(146); smartAllocWin.doLayout();
                                            smartAllocPreviewDs.loadData(res.data.items || []); updateSummaryBanner(smartAllocPreviewDs);
                                        } else {
                                            if (res.data && res.data.need_project_select) { fallbackProjectCombo.show(); inputSectionPanel.setHeight(184); smartAllocWin.doLayout(); }
                                            Ext.Msg.alert('Info Validasi', res.message || 'Gagal memproses teks.');
                                        }
                                    },
                                    failure: function () { Ext.Msg.alert('Gagal', 'Gagal menghubungi server.'); }
                                });
                            }
                        },
                        '-',
                        {
                            text: 'Bersihkan',
                            handler: function () {
                                detectedProjectId = 0; detectedProjectName = 'Menunggu input teks...';
                                smartAllocText.setValue(''); fallbackProjectCombo.reset(); fallbackProjectCombo.hide();
                                inputSectionPanel.setHeight(146); smartAllocWin.doLayout();
                                smartAllocPreviewDs.removeAll(); updateSummaryBanner(smartAllocPreviewDs);
                            }
                        }
                    ]
                })
            });

            var resultSectionPanel = new Ext.Panel({
                region: 'center', layout: 'border', border: false,
                items: [
                    { region: 'north', height: 92, border: false, items: [{ border: false, html: secTitle('2', 'Hasil Validasi RAB & Alokasi Stok Bebas Lintas Gudang', 'Stok bebas dihitung otomatis dari gudang yang belum terkunci proyek lain') }, summaryPanel] },
                    { region: 'center', layout: 'fit', border: false, items: [smartAllocPreviewGrid] }
                ]
            });

                        var btnProcessAlloc = new Ext.Button({
                text: '<b>Proses Alokasi</b>', iconCls: 'silk-accept', disabled: true,
                handler: function () {
                    if (!detectedProjectId) { Ext.Msg.alert('Peringatan', 'Proyek belum terdeteksi.'); return; }
                    var allocItems = [], prItems = [], bad = false;
                    smartAllocPreviewDs.each(function (r) {
                        var st = r.get('status');
                        if (r.get('is_over_rab') || st === 'REJECTED_RAB' || st === 'NOT_IN_RAB' || st === 'NOT_FOUND') bad = true;
                        var aq = parseFloat(r.get('allocatable_qty') || 0), sh = parseFloat(r.get('shortage_pr_qty') || 0);
                        if (r.get('material_id') > 0 && (aq > 0 || sh > 0) && !r.get('is_over_rab')) {
                            allocItems.push({ material_id: r.get('material_id'), budget_item_id: r.get('budget_item_id') || 0, material_name: r.get('material_name') || '', unit: r.get('unit') || '', qty_requested: r.get('qty_requested'), shortage_pr_qty: sh, warehouse_splits: r.get('warehouse_splits') || [] });
                            if (sh > 0) prItems.push({ budget_item_id: r.get('budget_item_id') || 0, material_id: r.get('material_id'), material_code: r.get('material_code') || '', material_name: r.get('material_name') || '', unit: r.get('unit') || '', qty_shortage: sh });
                        }
                    });
                    if (bad) { Ext.Msg.alert('Ditolak RAB', 'Ada item melebihi Sisa RAB.'); return; }
                    if (!allocItems.length) { Ext.Msg.alert('Info', 'Tidak ada item diproses.'); return; }
                    btnProcessAlloc.setDisabled(true);
                    Ext.Ajax.request({
                        url: CRD, method: 'POST',
                        params: { task: 'save_smart_allocation', project_id: detectedProjectId, items: Ext.util.JSON.encode(allocItems) },
                        success: function (resp) {
                            var res = Ext.util.JSON.decode(resp.responseText);
                            if (!res.success) { btnProcessAlloc.setDisabled(false); Ext.Msg.alert('Gagal', res.message || ''); return; }
                            mainDs.reload();
                            if (prItems.length > 0) {
                                sessionStorage.setItem('pr_draft_from_allocation', Ext.util.JSON.encode({ project_id: detectedProjectId, project_name: detectedProjectName || '', notes: '[AUTO-ALLOCATE] Kekurangan dari Smart Alokasi (' + (detectedProjectName || '') + ')', items: prItems }));
                                Ext.Msg.alert('Alokasi Tersimpan & Perlu PR', (res.message || 'Alokasi tersimpan.') + '<br><br>Terdapat <b>' + prItems.length + ' item kurang stok</b>. Klik <b>OK</b> untuk masuk ke Purchase Requisition (PR).', function () { window.location.href = 'router?id=138&project_id=' + detectedProjectId; });
                            } else {
                                Ext.Msg.alert('Sukses', res.message || 'Semua stok teralokasi.', function () { smartAllocWin.hide(); });
                            }
                        },
                        failure: function () { btnProcessAlloc.setDisabled(false); Ext.Msg.alert('Gagal', 'Gagal menghubungi server.'); }
                    });
                }
            });
            function syncSmartActionButtons() {
                var ok = false, bad = false;
                smartAllocPreviewDs.each(function (r) {
                    var st = r.get('status');
                    if (r.get('is_over_rab') || st === 'REJECTED_RAB' || st === 'NOT_IN_RAB' || st === 'NOT_FOUND') bad = true;
                    if (parseFloat(r.get('allocatable_qty') || 0) > 0 || parseFloat(r.get('shortage_pr_qty') || 0) > 0) ok = true;
                });
                btnProcessAlloc.setDisabled(bad || !ok);
            }
            smartAllocPreviewDs.on('load', syncSmartActionButtons);
            smartAllocPreviewDs.on('clear', syncSmartActionButtons);
            smartAllocWin = new Ext.Window({
                title: 'Smart Alokasi Material & Cek Stok Bebas',
                width: Math.min(1260, window.innerWidth - 24),
                height: Math.min(820, window.innerHeight - 20),
                layout: 'border', closeAction: 'hide', modal: true, maximizable: true,
                items: [inputSectionPanel, resultSectionPanel, analysisPanel],
                listeners: { afterrender: function () { updateSummaryBanner(smartAllocPreviewDs); syncSmartActionButtons(); } },
                buttons: [
                    btnProcessAlloc,
                    { text: 'Tutup', handler: function () { smartAllocWin.hide(); } }
                ]
            });
            smartAllocWin.show();
        };
    }
});

(function initMergedPurchasePlanning() {
    var gc = document.getElementById('divMainGrid'); if (!gc || !gc.parentNode) return;
    var parent = gc.parentNode;
    var bar = document.createElement('div'); bar.className = 'mp-tabs';
    bar.innerHTML = '<button type="button" id="mpTabAlloc" class="mp-tab active">📦 Alokasi Stok &amp; Smart Alokasi</button>' +
                    '<button type="button" id="mpTabPlan" class="mp-tab">🛒 Perencanaan Beli (Purchase Planning) &amp; Cek Stok</button>';
    var box = document.createElement('div'); box.id = 'mpPlanContainer'; box.className = 'mp-plan-box';
    parent.insertBefore(bar, gc); parent.insertBefore(box, gc.nextSibling);

    function loadPlanningTab() {
        box.innerHTML = '<div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-bottom:12px;">' +
            '<b style="color:#38bdf8;">Proyek:</b><select id="mpProjSel" style="background:#0f172a;color:#fff;border:1px solid #334155;padding:6px 10px;border-radius:6px;min-width:240px;"></select>' +
            '<button type="button" id="mpBtnCek" class="mp-tab active" style="padding:6px 12px;">🔍 Cek Inventory &amp; Hitung Kebutuhan</button>' +
            '<button type="button" id="mpBtnPr" class="mp-tab" style="background:#16a34a;border-color:#4ade80;color:#fff;padding:6px 12px;">📝 Terbitkan PR / PO Item Terpilih</button></div>' +
            '<div id="mpPlanGrid" style="overflow-x:auto;">Memuat daftar proyek...</div>';
        Ext.Ajax.request({ url: '../php-crud/purchase.planningCRD.php', params: { task: 'list_projects' }, success: function (r) {
            var res = Ext.decode(r.responseText || '{}'), pjs = res.data || [];
            var sel = document.getElementById('mpProjSel');
            sel.innerHTML = pjs.map(function (p) { return '<option value="' + p.id + '">' + Ext.util.Format.htmlEncode(p.name) + '</option>'; }).join('');
            if (pjs.length) fetchPlanRows(pjs[0].id);
            sel.onchange = function () { fetchPlanRows(this.value); };
            document.getElementById('mpBtnCek').onclick = function () { fetchPlanRows(sel.value); };
            document.getElementById('mpBtnPr').onclick = function () { submitSelectedPr(sel.value); };
        }});
    }

    function fetchPlanRows(pid) {
        var g = document.getElementById('mpPlanGrid'); g.innerHTML = '<div style="padding:16px;color:#38bdf8;">Menghitung kebutuhan RAB, sudah issue, stok alokasi, PO terbuka, &amp; stok bebas...</div>';
        Ext.Ajax.request({ url: '../php-crud/purchase.planningCRD.php', params: { task: 'load_planning', project_id: pid }, success: function (r) {
            var res = Ext.decode(r.responseText || '{}'), rows = res.data || [];
            var fmt = function (v) { return Ext.util.Format.number(v || 0, '0,000.00'); }, enc = Ext.util.Format.htmlEncode;
            var tr = !rows.length ? '<tr><td colspan="8" style="padding:16px;text-align:center;color:#94a3b8;">Seluruh kebutuhan RAB proyek ini sudah terpenuhi / tidak ada kekurangan beli.</td></tr>' : rows.map(function (x, i) {
                var prQty = parseFloat(x.qty_to_buy || 0);
                return '<tr><td style="text-align:center;"><input type="checkbox" class="mp-chk" data-idx="' + i + '" ' + (prQty > 0 ? 'checked' : '') + '></td>' +
                    '<td><b>' + enc(x.material_name || x.item_name) + '</b><div style="font-size:11px;color:#94a3b8;">' + enc(x.material_code || '') + '</div></td>' +
                    '<td style="text-align:right;">' + fmt(x.budget_qty || 0) + ' ' + enc(x.unit || '') + '</td>' +
                    '<td style="text-align:right;">' + fmt(x.qty_ordered || 0) + '</td>' +
                    '<td style="text-align:right;color:#38bdf8;">' + fmt(x.qty_remaining || 0) + (x.material_source==='CLIENT_SUPPLIED' ? ' <span style="color:#38bdf8;font-size:10px;">[Titipan Klien]</span>' : '') + '</td>' +
                    '<td style="text-align:right;color:#34d399;">' + fmt(x.qty_on_hand || 0) + '</td>' +
                    '<td style="text-align:right;font-weight:700;color:#fbbf24;">' + fmt(prQty) + '</td>' +
                    '<td style="text-align:right;">Rp ' + fmt(x.unit_price || x.est_price || 0) + '</td></tr>';
            }).join('');
            g.innerHTML = '<table class="mp-tbl"><thead><tr><th style="width:36px;text-align:center;"><input type="checkbox" id="mpChkAll" checked title="Select All"></th><th>Material</th><th style="text-align:right;">Qty RAB</th><th style="text-align:right;">Sudah Issue</th><th style="text-align:right;">Alokasi / PO Buka</th><th style="text-align:right;">Stok Bebas</th><th style="text-align:right;">Usulan Beli (PR)</th><th style="text-align:right;">Est. Harga</th></tr></thead><tbody>' + tr + '</tbody></table>';
            window._mpLastRows = rows;
            var ca = document.getElementById('mpChkAll');
            if (ca) ca.onchange = function () { document.querySelectorAll('.mp-chk').forEach(function (c) { c.checked = ca.checked; }); };
        }});
    }

    function submitSelectedPr(pid) {
        var rows = window._mpLastRows || [], chosen = [];
        document.querySelectorAll('.mp-chk:checked').forEach(function (c) { var it = rows[parseInt(c.getAttribute('data-idx'), 10)]; if (it) chosen.push(it); });
        if (!chosen.length) { Ext.Msg.alert('Peringatan', 'Centang minimal 1 material untuk diterbitkan PR/PO.'); return; }
        window.open('router?id=138&project_id=' + pid, '_blank');
    }

    function toggleAllocElems(show) { Array.from(parent.children).forEach(function(el){ if(el===bar || el===box) return; if(!show){ if(el.style.display!=='none'){ el.dataset.prevDisp = el.style.display || 'block'; el.style.display = 'none'; } } else if(el.dataset.prevDisp){ el.style.display = el.dataset.prevDisp === 'block' ? '' : el.dataset.prevDisp; delete el.dataset.prevDisp; } }); }
    document.getElementById('mpTabAlloc').onclick = function () { this.className = 'mp-tab active'; document.getElementById('mpTabPlan').className = 'mp-tab'; toggleAllocElems(true); box.style.display = 'none'; };
    document.getElementById('mpTabPlan').onclick = function () { this.className = 'mp-tab active'; function toggleAllocElems(show) { Array.from(parent.children).forEach(function(el){ if(el===bar || el===box) return; if(!show){ if(el.style.display!=='none'){ el.dataset.prevDisp = el.style.display || 'block'; el.style.display = 'none'; } } else if(el.dataset.prevDisp){ el.style.display = el.dataset.prevDisp === 'block' ? '' : el.dataset.prevDisp; delete el.dataset.prevDisp; } }); }
    document.getElementById('mpTabAlloc').className = 'mp-tab'; toggleAllocElems(false); box.style.display = 'block'; loadPlanningTab(); };
})();
