Ext.onReady(function () {
var _uiSc=document.createElement('script');_uiSc.src='../js/material_allocation_ui.js?v=1';_uiSc.onload=function(){if(typeof window.initAllocSummaryAndDetail==='function'){renderAllocDetail=window.initAllocSummaryAndDetail(mainDs,enc,fmtQty);if(mainDs.getCount()>0)renderAllocDetail(mainDs.getAt(0).data);}};document.head.appendChild(_uiSc);

    Ext.QuickTips.init();
    if (document.getElementById('mainHeaderText')) {
        document.getElementById('mainHeaderText').innerHTML = 'Alokasi <em>Material Proyek</em>';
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

    var renderAllocDetail = (typeof window.initAllocSummaryAndDetail === 'function')
        ? window.initAllocSummaryAndDetail(mainDs, enc, fmtQty)
        : function () {};
    var baseGridH = (typeof maxGridHeight === 'function')
        ? maxGridHeight(document.getElementById('divMainGrid'))
        : Math.max(420, window.innerHeight - 160);
    var gridHeight = Math.max(280, Math.round(baseGridH * 0.48));

    var gridMain = new Ext.grid.GridPanel({
        store: mainDs,
        renderTo: 'divMainGrid',
        width: '100%',
        autoWidth: true,
        monitorResize: true,
        height: gridHeight,
        loadMask: true,
        columns: [
            { header: 'No. Alokasi', dataIndex: 'allocation_no', width: 135 },
            { header: 'Tanggal', dataIndex: 'allocation_date', width: 95, align: 'center' },
            { header: 'Proyek', dataIndex: 'project_name', width: 200, renderer: CellWrap },
            { header: 'Kode', dataIndex: 'material_code', width: 105 },
            { header: 'Material', dataIndex: 'material_name', width: 220, renderer: CellWrap },
            { header: 'Gudang', dataIndex: 'warehouse_name', width: 150, renderer: CellWrap },
            { header: 'Qty RAB', dataIndex: 'qty_rab', width: 95, align: 'right', renderer: fmtQty },
            { header: 'Qty Alokasi', dataIndex: 'qty_allocated', width: 100, align: 'right', renderer: function (v) { return '<b>' + fmtQty(v) + '</b>'; } },
            { header: 'Sudah Issue', dataIndex: 'qty_issued', width: 95, align: 'right', renderer: fmtQty },
            { header: 'Sisa Alokasi', dataIndex: 'qty_remaining', width: 100, align: 'right', renderer: function (v) { return '<b>' + fmtQty(v) + '</b>'; } },
            { header: 'Qty Inv Free Stok', dataIndex: 'qty_inv_free', width: 115, align: 'right', renderer: function (v) { var n = parseFloat(v || 0); return '<span style="color:' + (n > 0 ? '#34d399' : '#94a3b8') + ';font-weight:700;">' + fmtQty(n) + '</span>'; } },
            { header: 'Qty Inv Alokasi', dataIndex: 'qty_inv_alloc', width: 115, align: 'right', renderer: function (v) { return '<span style="color:#38bdf8;font-weight:600;">' + fmtQty(v) + '</span>'; } },
            { header: 'Satuan', dataIndex: 'unit', width: 78, align: 'center' },
            {
                header: 'Status', dataIndex: 'status', width: 175, align: 'center',
                renderer: function (v, meta, rec) {
                    var ok = (v === 'ACTIVE' || v === 'PARTIAL_ISSUED');
                    var badgeStyle = (v === 'ACTIVE')
                        ? 'background:rgba(16,185,129,0.18);color:#34d399;border:1px solid rgba(52,211,153,0.45);'
                        : (v === 'PARTIAL_ISSUED'
                            ? 'background:rgba(139,92,246,0.22);color:#c4b5fd;border:1px solid rgba(167,139,250,0.5);'
                            : (v === 'ISSUED'
                                ? 'background:rgba(20,184,166,0.18);color:#5eead4;border:1px solid rgba(45,212,191,0.45);'
                                : (v === 'PO'
                                    ? 'background:rgba(56,189,248,0.18);color:#38bdf8;border:1px solid rgba(56,189,248,0.45);'
                                    : (v === 'PENDING_PO'
                                        ? 'background:rgba(245,158,11,0.18);color:#fbbf24;border:1px solid rgba(245,158,11,0.45);'
                                        : 'background:rgba(148,163,184,0.18);color:#cbd5e1;border:1px solid rgba(148,163,184,0.35);'))));
                    var html = '<div style="display:inline-flex;align-items:center;justify-content:center;gap:6px;white-space:nowrap;">' +
                               '<span style="padding:2px 8px;border-radius:4px;font-weight:700;font-size:10.5px;line-height:1.3;' + badgeStyle + '">' + enc(v === 'PARTIAL_ISSUED' ? 'PARTIAL' : (v || '-')) + '</span>';

                    
                    html += '</div>';
                    return html;
                }
            }
        ],
        viewConfig: { forceFit: true, autoFill: true, scrollOffset: 0 },
        listeners: {
            afterrender: function (g) { g.syncSize(); },
            rowclick: function (g, rowIndex) {
                var rec = g.getStore().getAt(rowIndex);
                if (!rec) return;
                dataRecord = rec.data;
                renderAllocDetail(dataRecord);
                if (getFormAccess() >= 3) mainBtnEnable('#editData');
                if (getFormAccess() >= 4) mainBtnEnable('#deleteData');
            }
        }
    });

    Ext.EventManager.onWindowResize(function () {
        if (gridMain && gridMain.rendered) gridMain.syncSize();
    });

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
                height: 82,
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
                height: 128,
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
                    var prLabel = blockedItems > 0 ? (blockedItems + ' item ditolak RAB') : (prItems > 0 ? (prItems + ' item kurang (lanjut PO)') : (totalItems > 0 ? 'Stok terpenuhi' : '-'));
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
                region: 'north', height: 175, border: false, layout: 'anchor',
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
                                            fallbackProjectCombo.hide(); inputSectionPanel.setHeight(175); smartAllocWin.doLayout();
                                            smartAllocPreviewDs.loadData(res.data.items || []); updateSummaryBanner(smartAllocPreviewDs);
                                        } else {
                                            if (res.data && res.data.need_project_select) { fallbackProjectCombo.show(); inputSectionPanel.setHeight(212); smartAllocWin.doLayout(); }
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
                                inputSectionPanel.setHeight(175); smartAllocWin.doLayout();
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

                        var btnAllocStock = new Ext.Button({
                text: '<b>Alokasikan Stok</b>',
                iconCls: 'silk-accept',
                disabled: true,
                handler: function () {
                    if (!detectedProjectId) { Ext.Msg.alert('Peringatan', 'Proyek belum terdeteksi.'); return; }
                    var items = [], hasOverRab = false;
                    smartAllocPreviewDs.each(function (rec) {
                        if (rec.get('is_over_rab') || rec.get('status') === 'REJECTED_RAB' || rec.get('status') === 'NOT_IN_RAB') { hasOverRab = true; }
                        if (rec.get('material_id') > 0 && parseFloat(rec.get('allocatable_qty') || 0) > 0 && !rec.get('is_over_rab')) {
                            items.push({ material_id: rec.get('material_id'), budget_item_id: rec.get('budget_item_id') || 0, material_name: rec.get('material_name') || '', unit: rec.get('unit') || '', qty_requested: rec.get('qty_requested'), shortage_pr_qty: rec.get('shortage_pr_qty') || 0, warehouse_splits: rec.get('warehouse_splits') || [] });
                        }
                    });
                    if (hasOverRab) { Ext.Msg.alert('Ditolak RAB', 'Ada item yang melebihi Sisa RAB atau di luar RAB. Sesuaikan qty terlebih dahulu.'); return; }
                    if (items.length === 0) { Ext.Msg.alert('Info', 'Tidak ada stok bebas yang tersedia untuk dialokasikan.'); return; }
                    Ext.Ajax.request({
                        url: CRD, method: 'POST',
                        params: { task: 'save_smart_allocation', project_id: detectedProjectId, items: Ext.util.JSON.encode(items) },
                        success: function (response) {
                            var res = Ext.util.JSON.decode(response.responseText);
                            Ext.Msg.alert(res.success ? 'Sukses' : 'Gagal', res.message || '');
                            if (res.success) { mainDs.reload(); }
                        },
                        failure: function () { Ext.Msg.alert('Gagal', 'Gagal menghubungi server.'); }
                    });
                }
            });

            var btnCreatePrFromSmart = new Ext.Button({
                text: '<b>Simpan & Buat PO</b>',
                iconCls: 'silk-add',
                disabled: true,
                handler: function () {
                    if (!detectedProjectId) { Ext.Msg.alert('Peringatan', 'Proyek belum terdeteksi.'); return; }
                    var prItems = [], hasOverRab = false;
                    smartAllocPreviewDs.each(function (rec) {
                        if (rec.get('is_over_rab') || rec.get('status') === 'REJECTED_RAB' || rec.get('status') === 'NOT_IN_RAB') { hasOverRab = true; }
                        var sh = parseFloat(rec.get('shortage_pr_qty') || 0);
                        if (rec.get('material_id') > 0 && sh > 0 && !rec.get('is_over_rab')) {
                            prItems.push({ budget_item_id: rec.get('budget_item_id') || 0, material_id: rec.get('material_id'), material_code: rec.get('material_code') || '', material_name: rec.get('material_name') || '', unit: rec.get('unit') || '', qty_shortage: sh });
                        }
                    });
                    if (hasOverRab) { Ext.Msg.alert('Ditolak RAB', 'Ada item yang melebihi Sisa RAB. Sesuaikan qty terlebih dahulu sebelum membuat PR.'); return; }
                    if (prItems.length === 0) { Ext.Msg.alert('Info', 'Tidak ada item yang kekurangan stok untuk dibuatkan PR.'); return; }
                    var poItems = prItems.map(function (it) { return { budget_item_id: it.budget_item_id, material_id: it.material_id, description: it.material_name, unit: it.unit, qty: it.qty_shortage }; });
                    var allocItems = [];
                    smartAllocPreviewDs.each(function (rec) {
                        var hasQty = (parseFloat(rec.get('allocatable_qty') || 0) > 0) || (parseFloat(rec.get('shortage_pr_qty') || 0) > 0);
                        if (rec.get('material_id') > 0 && hasQty && !rec.get('is_over_rab')) {
                            allocItems.push({ material_id: rec.get('material_id'), budget_item_id: rec.get('budget_item_id') || 0, material_name: rec.get('material_name') || '', unit: rec.get('unit') || '', qty_requested: rec.get('qty_requested'), shortage_pr_qty: rec.get('shortage_pr_qty') || 0, warehouse_splits: rec.get('warehouse_splits') || [] });
                        }
                    });
                    var goPo = function () {
                        sessionStorage.setItem('po_draft_from_planning', Ext.util.JSON.encode({ project_id: detectedProjectId, notes: '[AUTO-ALLOCATE] Kekurangan dari Smart Alokasi (' + (detectedProjectName || '') + ')', items: poItems }));
                        window.location.href = 'router?id=24';
                    };
                    if (allocItems.length > 0) {
                        Ext.Ajax.request({ url: CRD, method: 'POST', params: { task: 'save_smart_allocation', project_id: detectedProjectId, items: Ext.util.JSON.encode(allocItems) }, success: function (r) { var res = Ext.util.JSON.decode(r.responseText); if (res.success) goPo(); else Ext.Msg.alert('Gagal', res.message || ''); } });
                    } else { goPo(); }
                }
            });

            function syncSmartActionButtons() {
                var canAlloc = false, canPr = false, hasBlocked = false;
                smartAllocPreviewDs.each(function (rec) {
                    if (rec.get('is_over_rab') || rec.get('status') === 'REJECTED_RAB' || rec.get('status') === 'NOT_IN_RAB' || rec.get('status') === 'NOT_FOUND') { hasBlocked = true; }
                    if (parseFloat(rec.get('allocatable_qty') || 0) > 0) { canAlloc = true; }
                    if (parseFloat(rec.get('shortage_pr_qty') || 0) > 0) { canPr = true; }
                });
                btnAllocStock.setDisabled(hasBlocked || !canAlloc);
                btnCreatePrFromSmart.setDisabled(hasBlocked || !canPr);
            }
            smartAllocPreviewDs.on('load', syncSmartActionButtons);
            smartAllocPreviewDs.on('clear', syncSmartActionButtons);

            smartAllocWin = new Ext.Window({
                title: 'Smart Alokasi Material & Cek Stok Bebas',
                width: Math.min(1120, window.innerWidth - 40),
                height: Math.min(650, window.innerHeight - 30),
                layout: 'border', closeAction: 'hide', modal: true, maximizable: true,
                items: [inputSectionPanel, resultSectionPanel, analysisPanel],
                listeners: { afterrender: function () { updateSummaryBanner(smartAllocPreviewDs); syncSmartActionButtons(); } },
                buttons: [
                    btnAllocStock,
                    btnCreatePrFromSmart,
                    { text: 'Tutup', handler: function () { smartAllocWin.hide(); } }
                ]
            });
            smartAllocWin.show();
        };
    }
});
