Ext.onReady(function () {
    Ext.QuickTips.init();
    Ext.util.CSS.createStyleSheet(
        '#pcItemGrid .x-grid3-cell-inner { white-space:normal !important; word-wrap:break-word !important; line-height:1.4 !important; padding-top:6px !important; padding-bottom:6px !important; }' +
        '.pc-item-bar { display:flex; justify-content:space-between; align-items:center; padding:6px 8px; background:#0f172a; border:1px solid #1e293b; border-bottom:none; }' +
        '.pc-modal-bar { display:flex; justify-content:flex-end; gap:8px; padding:10px 2px 2px 2px; border-top:1px solid #1e293b; margin-top:10px; }' +
        '.pc-mbtn { border:none; border-radius:4px; padding:6px 14px; font-size:12px; font-weight:600; cursor:pointer; color:#ffffff; transition:background 0.15s ease; }' +
        '.pc-mbtn-draft { background:#2563eb; } .pc-mbtn-draft:hover { background:#1d4ed8; }' +
        '.pc-mbtn-approve { background:#16a34a; } .pc-mbtn-approve:hover { background:#15803d; }' +
        '.pc-mbtn-danger { background:#dc2626; } .pc-mbtn-danger:hover { background:#b91c1c; }' +
        '.pc-mbtn-cancel { background:#475569; } .pc-mbtn-cancel:hover { background:#334155; } ' +
        'div#divMainGrid .x-panel-tbar table tr:hover, div#divMainGrid .x-panel-tbar table tr:hover td, div#divMainGrid .x-toolbar table tr:hover td { background:transparent !important; background-color:transparent !important; }',
        'pcModalBtnStyle'
    );

    var CRD = main_url + '/php-crud/project.pettycashCRD.php';
    var fmtRp = function (v) { return Ext.util.Format.number(parseFloat(v) || 0, '0,000.00'); };
    var dataRecord = null;

    if (document.getElementById('editorWdw')) document.getElementById('editorWdw').style.display = 'none';
    if (document.getElementById('mainHeaderText')) document.getElementById('mainHeaderText').innerHTML = 'Petty Cash <em>Proyek</em>';

    window.mainDs = mainStore = new Ext.data.JsonStore({
        url: CRD, baseParams: { task: 'read', start: 0, limit: 100 },
        root: 'data', totalProperty: 'totalCount', idProperty: 'id', autoLoad: true,
        fields: [
            { name: 'id', type: 'int' }, 'voucher_no', 'trx_date',
            { name: 'project_id', type: 'int' }, 'project_name',
            { name: 'task_id', type: 'int' }, 'task_name',
            'paid_to', 'payment_method', { name: 'total_amount', type: 'float' },
            'notes', 'status'
        ]
    });

    var projStore = new Ext.data.JsonStore({
        url: CRD, baseParams: { task: 'list_projects' }, root: 'data', autoLoad: true,
        fields: [{ name: 'id', type: 'int' }, 'name', 'status']
    });

    var gridH = (typeof maxGridHeight === 'function') ? maxGridHeight(document.getElementById('divMainGrid')) : 460;

    var gridMain = new Ext.grid.GridPanel({
        store: mainStore, renderTo: 'divMainGrid', height: gridH,
        viewConfig: { forceFit: true }, loadMask: true,
        tbar: [
            '->',
            {
                xtype: 'box',
                autoEl: {
                    tag: 'div',
                    style: 'display:inline-flex;align-items:center;gap:6px;padding:2px 4px;',
                    html: '<input id="pcSearchInput" type="text" placeholder="Cari No Voucher / Penerima / Proyek..." ' +
                          'onkeydown="if(event.keyCode===13)pcDoSearch()" ' +
                          'style="background:#0f172a;color:#f8fafc;border:1px solid #334155;border-radius:4px;padding:5px 10px;width:250px;font-size:12px;" />' +
                          '<button type="button" class="pc-mbtn pc-mbtn-draft" style="padding:5px 12px;" onclick="pcDoSearch()">Cari</button>' +
                          '<button type="button" class="pc-mbtn pc-mbtn-cancel" style="padding:5px 12px;" onclick="pcDoRefresh()">Refresh</button>'
                }
            }
        ],
        columns: [
            { header: 'No. Voucher', dataIndex: 'voucher_no', width: 130 },
            { header: 'Tanggal', dataIndex: 'trx_date', width: 95, align: 'center' },
            { header: 'Proyek', dataIndex: 'project_name', width: 210 },
            { header: 'Task WBS', dataIndex: 'task_name', width: 160, renderer: function (v) { return v || '-'; } },
            { header: 'Dibayarkan Ke', dataIndex: 'paid_to', width: 150 },
            { header: 'Metode', dataIndex: 'payment_method', width: 90, align: 'center' },
            { header: 'Total (Rp)', dataIndex: 'total_amount', width: 130, align: 'right', renderer: function (v) { return '<b>' + fmtRp(v) + '</b>'; } },
            { header: 'Status', dataIndex: 'status', width: 100, align: 'center', renderer: function (v) {
                var c = v === 'Approved' ? '#4caf50' : (v === 'Dibatalkan' ? '#f44336' : '#ff9800');
                return '<b style="color:' + c + '">' + v + '</b>';
            }},
            { header: 'Keterangan', dataIndex: 'notes', width: 160 },
            {
                header: 'Aksi', dataIndex: 'id', width: 185, align: 'center',
                renderer: function (v, meta, r) {
                    var st = r.get('status');
                    var vno = Ext.util.Format.htmlEncode(r.get('voucher_no'));
                    var btnOk = '<button type="button" onclick="pcRowApprove(' + v + ',\'' + vno + '\')" style="background:#16a34a;color:#fff;border:none;border-radius:4px;padding:4px 10px;cursor:pointer;font-size:11px;font-weight:600;line-height:1.2;">Setujui</button>';
                    var btnNo = '<button type="button" onclick="pcRowCancel(' + v + ',\'' + vno + '\')" style="background:#dc2626;color:#fff;border:none;border-radius:4px;padding:4px 10px;cursor:pointer;font-size:11px;font-weight:600;line-height:1.2;">Batalkan</button>';
                    if (st === 'Draft') {
                        return '<div style="display:inline-flex;align-items:center;justify-content:center;gap:6px;white-space:nowrap;">' + btnOk + btnNo + '</div>';
                    } else if (st === 'Approved') {
                        return '<div style="display:inline-flex;align-items:center;justify-content:center;white-space:nowrap;">' + btnNo + '</div>';
                    }
                    return '<span style="color:#64748b;font-size:11px;">-</span>';
                }
            }
        ],
        bbar: new Ext.PagingToolbar({ store: mainStore, pageSize: 100, displayInfo: true }),
        listeners: {
            rowclick: function (g, idx) {
                var r = g.getStore().getAt(idx);
                if (r) {
                    dataRecord = r.data;
                    if (typeof mainBtnEnable === 'function') { mainBtnEnable('#editData'); mainBtnEnable('#deleteData'); }
                }
            }
        }
    });

    function openVoucherModal(rec) {
        var isEdit = !!rec;
        var taskStore = new Ext.data.JsonStore({
            url: CRD, baseParams: { task: 'list_project_tasks', project_id: isEdit ? rec.get('project_id') : 0 },
            root: 'data', autoLoad: isEdit, fields: [{ name: 'id', type: 'int' }, 'task_name']
        });
        var rabExpStore = new Ext.data.JsonStore({
            url: CRD, baseParams: { task: 'list_rab_expenses', project_id: isEdit ? rec.get('project_id') : 0, task_id: isEdit ? rec.get('task_id') : 0 },
            root: 'data', autoLoad: isEdit,
            fields: [{ name: 'id', type: 'int' }, 'category', 'item_name', 'unit', { name: 'unit_price_plan', type: 'float' }, { name: 'remaining_amount', type: 'float' }, 'label']
        });
        var itemStore = new Ext.data.JsonStore({
            url: CRD, baseParams: { task: 'load_items', id: isEdit ? rec.get('id') : 0 },
            root: 'data', autoLoad: isEdit,
            fields: [{ name: 'id', type: 'int' }, { name: 'budget_item_id', type: 'int' }, 'category', 'item_name', 'unit', 'description', { name: 'qty', type: 'float' }, { name: 'unit_price', type: 'float' }, { name: 'subtotal', type: 'float' }]
        });

        function recalc() {
            var tot = 0;
            itemStore.each(function (r) {
                var sub = (parseFloat(r.get('qty')) || 0) * (parseFloat(r.get('unit_price')) || 0);
                r.set('subtotal', sub); tot += sub;
            });
            var el = document.getElementById('pcModalTotalTxt');
            if (el) el.innerHTML = 'Total: Rp ' + fmtRp(tot);
        }
        itemStore.on('load', recalc);
        itemStore.on('update', recalc);
        itemStore.on('remove', recalc);

        var cbProj = new Ext.form.ComboBox({
            fieldLabel: 'Proyek *', store: projStore, valueField: 'id', displayField: 'name',
            mode: 'local', triggerAction: 'all', editable: true, forceSelection: true, anchor: '97%',
            value: isEdit ? rec.get('project_id') : null,
            listeners: { select: function (cb, r) {
                var pid = r.get('id'); cbTask.clearValue();
                taskStore.load({ params: { project_id: pid } });
                rabExpStore.removeAll();
                itemStore.removeAll(); recalc();
            }}
        });
        var cbTask = new Ext.form.ComboBox({
            fieldLabel: 'Task WBS *', store: taskStore, valueField: 'id', displayField: 'task_name',
            mode: 'local', triggerAction: 'all', editable: false, forceSelection: true, anchor: '97%',
            emptyText: '-- Pilih Task WBS terlebih dahulu --', value: isEdit ? rec.get('task_id') : null,
            listeners: { select: function (cb, r) {
                rabExpStore.load({ params: { project_id: cbProj.getValue(), task_id: r.get('id') } });
                itemStore.removeAll(); recalc();
            }}
        });
        var dtTrx = new Ext.form.DateField({ fieldLabel: 'Tanggal *', format: 'Y-m-d', value: isEdit ? rec.get('trx_date') : new Date(), anchor: '95%' });
        var txtPaidTo = new Ext.form.TextField({ fieldLabel: 'Dibayarkan Ke *', emptyText: 'Mandor / Toko / Penerima', value: isEdit ? rec.get('paid_to') : '', anchor: '97%' });
        var cbMethod = new Ext.form.ComboBox({
            fieldLabel: 'Metode Kas', store: ['Tunai', 'Transfer Kas'], mode: 'local', triggerAction: 'all',
            editable: false, value: isEdit ? rec.get('payment_method') : 'Tunai', anchor: '95%'
        });
        var txtNotes = new Ext.form.TextField({ fieldLabel: 'Keterangan', value: isEdit ? rec.get('notes') : '', anchor: '99%' });

        var cbRabExp = new Ext.form.ComboBox({
            store: rabExpStore, valueField: 'id', displayField: 'label', mode: 'local',
            triggerAction: 'all', editable: true, forceSelection: true,
            listeners: { select: function (cb, r) {
                var sel = itemGrid.getSelectionModel().getSelectedCell();
                if (!sel) return;
                var row = itemStore.getAt(sel[0]);
                row.set('category', r.get('category')); row.set('item_name', r.get('item_name')); row.set('unit', r.get('unit'));
                if (!row.get('unit_price')) row.set('unit_price', r.get('unit_price_plan'));
                recalc();
            }}
        });

        var itemGrid = new Ext.grid.EditorGridPanel({
            id: 'pcItemGrid', store: itemStore, height: 320, clicksToEdit: 1, columnLines: true, viewConfig: { forceFit: true },
            columns: [
                { header: 'Pos Biaya RAB (Non-Material) *', dataIndex: 'budget_item_id', width: 340, editor: cbRabExp,
                  renderer: function (v, m, r) {
                      var found = rabExpStore.getById(v);
                      var txt = found ? found.get('label') : (r.get('item_name') ? '[' + r.get('category') + '] ' + r.get('item_name') : '-- Pilih Pos RAB --');
                      return (found || r.get('item_name')) ? Ext.util.Format.htmlEncode(txt) : '<span style="color:#94a3b8">' + txt + '</span>';
                  }},
                { header: 'Uraian Pengeluaran (Multi-baris)', dataIndex: 'description', width: 320,
                  editor: new Ext.form.TextArea({ grow: true, height: 56 }),
                  renderer: function (v) {
                      return v ? Ext.util.Format.htmlEncode(v).replace(/\n/g, '<br>') : '<span style="color:#64748b">Klik untuk isi uraian detail...</span>';
                  }},
                { header: 'Qty', dataIndex: 'qty', width: 75, align: 'right', editor: new Ext.form.NumberField({ allowNegative: false, decimalPrecision: 2 }), renderer: function (v) { return Ext.util.Format.number(v || 0, '0,000.00'); } },
                { header: 'Harga Satuan', dataIndex: 'unit_price', width: 125, align: 'right', editor: new Ext.form.NumberField({ allowNegative: false, decimalPrecision: 2 }), renderer: fmtRp },
                { header: 'Subtotal', dataIndex: 'subtotal', width: 135, align: 'right', renderer: function (v) { return '<b>' + fmtRp(v) + '</b>'; } }
            ]
        });

        function submitForm(approveNow) {
            var items = [];
            itemStore.each(function (r) {
                if (r.get('budget_item_id') && r.get('qty') > 0) {
                    items.push({ budget_item_id: r.get('budget_item_id'), description: r.get('description'), qty: r.get('qty'), unit_price: r.get('unit_price') });
                }
            });
            Ext.Ajax.request({
                url: CRD,
                params: {
                    task: 'save', id: isEdit ? rec.get('id') : 0,
                    project_id: cbProj.getValue(), task_id: cbTask.getValue() || 0,
                    trx_date: dtTrx.getRawValue(),
                    paid_to: txtPaidTo.getValue(), payment_method: cbMethod.getValue(),
                    notes: txtNotes.getValue(), approve_now: approveNow ? 1 : 0,
                    items: Ext.encode(items)
                },
                success: function (resp) {
                    var res = Ext.decode(resp.responseText);
                    if (res.success) { win.close(); mainStore.reload(); Ext.Msg.alert('Sukses', res.message); }
                    else { Ext.Msg.alert('Gagal', res.message); }
                }
            });
        }

        window.pcModalSubmit = function (approveNow) {
            if (!approveNow) { submitForm(false); return; }
            Ext.Msg.confirm('Konfirmasi Persetujuan', 'Voucher akan langsung disetujui, memotong sisa budget RAB, dan tidak dapat diubah lagi. Lanjutkan?', function (btn) {
                if (btn === 'yes') submitForm(true);
            });
        };
        window.pcModalClose = function () { if (win) win.close(); };
        window.pcAddItemRow = function () {
            if (!cbProj.getValue() || !cbTask.getValue()) { Ext.Msg.alert('Info', 'Pilih Proyek dan Task WBS terlebih dahulu.'); return; }
            var Rec = itemStore.recordType;
            itemStore.add(new Rec({ id: 0, budget_item_id: null, category: '-', item_name: '', unit: 'Unit', description: '', qty: 1, unit_price: 0, subtotal: 0 }));
        };
        window.pcDelItemRow = function () {
            var cell = itemGrid.getSelectionModel().getSelectedCell();
            if (cell) { itemStore.removeAt(cell[0]); recalc(); }
        };

        var itemBar = new Ext.BoxComponent({
            autoEl: {
                tag: 'div', cls: 'pc-item-bar',
                html: '<div style="display:flex;gap:8px;">' +
                      '<button type="button" class="pc-mbtn pc-mbtn-draft" onclick="pcAddItemRow()">+ Tambah Baris Biaya</button>' +
                      '<button type="button" class="pc-mbtn pc-mbtn-danger" onclick="pcDelItemRow()">Hapus Baris</button>' +
                      '</div><div id="pcModalTotalTxt" style="color:#4dd0e1;font-size:13px;font-weight:700;">Total: Rp 0.00</div>'
            }
        });

        var btnBar = new Ext.BoxComponent({
            autoEl: {
                tag: 'div', cls: 'pc-modal-bar',
                html: '<button type="button" class="pc-mbtn pc-mbtn-draft" onclick="pcModalSubmit(false)">Simpan Draft</button>' +
                      '<button type="button" class="pc-mbtn pc-mbtn-approve" onclick="pcModalSubmit(true)">Simpan &amp; Setujui (Masuk RAB)</button>' +
                      '<button type="button" class="pc-mbtn pc-mbtn-cancel" onclick="pcModalClose()">Batal</button>'
            }
        });

        var win = new Ext.Window({
            title: isEdit ? ('Edit Petty Cash: ' + rec.get('voucher_no')) : 'Buat Voucher Petty Cash Proyek',
            width: 1160, height: 635, modal: true, layout: 'form', bodyStyle: 'padding:16px', labelWidth: 125,
            items: [
                { layout: 'column', border: false, items: [
                    { columnWidth: 0.55, layout: 'form', border: false, items: [cbProj, cbTask, txtPaidTo] },
                    { columnWidth: 0.45, layout: 'form', border: false, items: [dtTrx, cbMethod] }
                ]},
                txtNotes, itemBar, itemGrid, btnBar
            ]
        });
        win.show();
    }

    if (document.getElementById('addData')) document.getElementById('addData').onclick = function () { openVoucherModal(null); };
    if (document.getElementById('editData')) document.getElementById('editData').onclick = function () {
        if (!dataRecord || dataRecord.status !== 'Draft') { Ext.Msg.alert('Info', 'Pilih transaksi Draft terlebih dahulu.'); return; }
        openVoucherModal(gridMain.getSelectionModel().getSelected());
    };
    window.pcDoSearch = function () { var el = document.getElementById('pcSearchInput'); mainStore.load({ params: { query: el ? el.value : '' } }); };
    window.pcDoRefresh = function () { mainStore.reload(); };
    window.pcRowApprove = function (id, vno) {
        Ext.Msg.confirm('Konfirmasi Persetujuan', 'Setujui voucher ' + vno + ', masukkan ke Terpakai Biaya RAB, dan auto-posting jurnal?', function (b) {
            if (b !== 'yes') return;
            Ext.Ajax.request({ url: CRD, params: { task: 'approve', id: id }, success: function (r) {
                var d = Ext.decode(r.responseText);
                Ext.Msg.alert(d.success ? 'Sukses' : 'Gagal', d.message);
                mainStore.reload();
            }});
        });
    };
    window.pcRowCancel = function (id, vno) {
        Ext.Msg.confirm('Konfirmasi Pembatalan', 'Batalkan voucher ' + vno + '?', function (b) {
            if (b !== 'yes') return;
            Ext.Ajax.request({ url: CRD, params: { task: 'cancel', id: id }, success: function (r) {
                var d = Ext.decode(r.responseText);
                Ext.Msg.alert(d.success ? 'Informasi' : 'Gagal', d.message);
                mainStore.reload();
            }});
        });
    };
    if (document.getElementById('deleteData')) {
        document.getElementById('deleteData').onclick = function () {
            if (!dataRecord) { Ext.Msg.alert('Info', 'Pilih transaksi terlebih dahulu.'); return; }
            window.pcRowCancel(dataRecord.id, dataRecord.voucher_no);
        };
    }
    if (typeof editDataDisable === 'function') editDataDisable();
    if (typeof mainBtnDisable === 'function') mainBtnDisable('#deleteData');

    (function bindTopSearchQ() {
        var qEl = document.getElementById('q');
        if (!qEl || qEl._qBound) return;
        qEl._qBound = true;
        var tmr = null;
        var doFilter = function () {
            var v = (qEl.value || '').trim();
            mainStore.baseParams.query = v;
            mainStore.load({ params: { start: 0, limit: 100, query: v } });
        };
        qEl.addEventListener('keyup', function (e) {
            if (e.key === 'Enter' || e.keyCode === 13) { clearTimeout(tmr); doFilter(); return; }
            clearTimeout(tmr); tmr = setTimeout(doFilter, 300);
        });
    })();
});