/*
  Document      : material.leftover.js
  Description   : Material Left Over = RETUR SISA MATERIAL PROYEK ke gudang. Material yang sudah di-issue ke proyek (masuk WIP)
                   tetapi tidak terpakai dikembalikan: stok gudang bertambah (biaya = rata-rata issue bersih proyek, membentuk layer FIFO)
                   dan WIP proyek berkurang (Dr Persediaan Bahan Baku / Cr WIP).
                   Tab 1 "Dokumen Retur Sisa": daftar dokumen (klik baris -> detail; Add = retur sisa baru; Delete = reverse).
                   Tab 2 "Posisi per Proyek": per proyek & material: RAB, di-issue, retur sisa, terpakai bersih (qty, nilai, % RAB).
                   Qty retur dibatasi qty issue bersih proyek; reverse hanya bila stok hasil retur belum terpakai.
  Backend       : /proyek/php-crud/material.leftoverCRD.php
*/
Ext.onReady(function () {
    Ext.QuickTips.init();
    document.getElementById("mainHeaderText").innerHTML = "Material <em>Left Over</em>";

    var CRD = main_url + '/php-crud/material.leftoverCRD.php';
    var ACCESS_ADD = 2;                 // buat retur sisa
    var ACCESS_EDIT = 3;                // reverse
    var EPS = 0.00005;
    var BTN_CLS = 'btn-dark';     // gaya tombol template (tombol Ext bawaan tidak terbaca di tema gelap)
    var dataRecord = null;              // dokumen terpilih (tab 1)
    var activeKey = 'docs';

    function getFormAccess() { return (typeof formAccess !== 'undefined') ? formAccess : (window.formAccess || 0); }
    function enc(v) { return Ext.util.Format.htmlEncode(v == null ? '' : v); }
    function fmtQty(v) { return Ext.util.Format.number(v || 0, '0,000.0000'); }
    function fmtAmt(v) { return Ext.util.Format.number(v || 0, '0,000.00'); }
    function showErr(msg) { Ext.Msg.show({ title: 'Peringatan', msg: msg, buttons: Ext.Msg.OK, icon: Ext.Msg.WARNING }); }
    function ymd(d) { return d ? d.dateFormat('Y-m-d') : ''; }      // Date.format('Y-m-d') pernah salah di browser (lihat catatan), pakai dateFormat

    function ajax(params, onOk, onFail) {
        Ext.Ajax.request({
            url: CRD, method: 'POST', params: params,
            success: function (r) {
                var o;
                try { o = Ext.decode(r.responseText); } catch (e) { showErr('Respons server tidak valid (cek error_log PHP).'); return; }
                onOk(o);
            },
            failure: function () { if (onFail) onFail(); else showErr('Gagal menghubungi server.'); }
        });
    }
    function storeError(proxy, type, action, opt, res) {
        var m = 'Gagal memuat data dari server.';
        if (res && res.message) { m = res.message; } else if (res && res.status) { m += ' (HTTP ' + res.status + ')'; }
        showErr(m);
    }
    function jsonStore(task, fields) {
        return new Ext.data.JsonStore({ url: CRD, baseParams: { task: task }, root: 'data', totalProperty: 'totalCount', fields: fields,
                                         listeners: { exception: storeError } });
    }
    var fl = function (n) { return { name: n, type: 'float' }; };

    // ------------------------------------------------------------
    // 0. Gaya & kerangka (tab seperti Pengaturan Sistem, tema gelap)
    // ------------------------------------------------------------
    /* [CSS-UNIFIED] Style dipindahkan ke css/app-theme.css */

    var ICON = {
        docs: '<svg viewBox="0 0 24 24"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/></svg>',
        pos:  '<svg viewBox="0 0 24 24"><path d="M3 7l9-4 9 4-9 4-9-4zM3 12l9 4 9-4M3 17l9 4 9-4"/></svg>',
        sell: '<svg viewBox="0 0 24 24"><path d="M7 18h10v-2H7v2zm0-4h10v-2H7v2zm0-4h10V8H7v2zm-2 8c0 1.1.9 2 2 2h10c1.1 0 2-.9 2-2V8H5v10z"/></svg>'
    };
    var TABS = [
        { key: 'docs', title: 'Dokumen Retur Sisa', sub: 'Sisa material kembali ke gudang' },
        { key: 'pos',  title: 'Posisi per Proyek',  sub: 'Issue, retur sisa, terpakai vs RAB' },
        { key: 'sell', title: 'Jual / Buy-Back Sisa', sub: 'Jual sisa atau Beli Kembali' }
    ];
    var host = document.getElementById('divMainGrid');
    var html = '<div class="lo-tabs" id="loTabs">';
    Ext.each(TABS, function (t) {
        html += '<div class="lo-tab" id="loTab_' + t.key + '">' + ICON[t.key] + '<span><span class="tt">' + t.title + '</span><span class="st">' + t.sub + '</span></span></div>';
    });
    html += '</div><div class="lo-filter" id="loFilter" style="display:flex;align-items:center;gap:10px;padding:8px 10px;min-height:42px;box-sizing:border-box;">' +
            '<label style="font-weight:600;">Proyek</label>' +
            '<select id="loProject" style="height:30px;padding:4px 8px;border-radius:4px;"><option value="0">(Semua proyek)</option></select>' +
            '<button type="button" class="btn" id="loGo" class="app-btn app-btn-primary" style="height:30px;">Tampilkan</button></div>';
    Ext.each(TABS, function (t) {
        html += '<div class="lo-panel" id="loPanel_' + t.key + '" style="display:none"><div id="loGrid_' + t.key + '"></div>' +
                (t.key === 'docs' ? '<div id="loDtl" class="detail-panel-container" style="display:none;overflow-y:auto;margin-top:8px"></div>' : '') + '</div>';
    });
    host.innerHTML = html;

    // ------------------------------------------------------------
    // 1. Stores
    // ------------------------------------------------------------
    // PENTING: assignment polos (bukan var/let) -- konvensi search box global. mainDs = store dokumen (tab 1).
    mainDs = jsonStore('list', ['id', 'ref_no', 'doc_date', 'status', 'remark', 'project_id', 'project_name', 'warehouse_id', 'warehouse_name', 'owner_type',
                                { name: 'line_count', type: 'int' }, fl('total_amount')]);
    var posDs = jsonStore('position', ['project_id', 'project_name', 'material_id', 'material_code', 'material_name', 'unit',
                                       fl('rab_qty'), fl('issued_qty'), fl('issued_amt'), fl('lo_qty'), fl('lo_amt'), fl('net_qty'), fl('net_amt'), 'used_pct']);
    var projectDs = jsonStore('lookup_projects', ['id', 'name']);
    var warehouseDs = jsonStore('lookup_warehouses', ['id', 'code', 'name']);
    var materialDs = jsonStore('lookup_materials', ['material_id', 'material_code', 'material_name', 'unit', fl('net_qty'), fl('avg_cost')]);

    var selProject = document.getElementById('loProject');
    function filterProject() { return parseInt(selProject.value, 10) || 0; }
    function loadAll() {
        var p = filterProject();
        mainDs.baseParams.project_id = p;
        posDs.baseParams.project_id = p;
        mainDs.load();
        posDs.load();
    }
    document.getElementById('loGo').onclick = loadAll;
    // pencarian global template memuat ulang mainDs saja -> samakan query ke posisi
    mainDs.on('beforeload', function (s) { posDs.baseParams.query = s.baseParams.query || ''; });

    // ------------------------------------------------------------
    // 2. Grid
    // ------------------------------------------------------------
    var h = Math.max(Math.round(maxGridHeight(host)) - 120, 260);
    var statusRenderer = function (v) {
        var c = (v === 'posted') ? '#00ff4c' : ((v === 'reversed') ? '#fb7185' : '#e6a817');
        return '<span style="font-weight:bold;color:' + c + '">' + enc(v) + '</span>';
    };
    var ownerTypeRenderer = function (v) {
        var val = v || 'OWNED';
        if (val === 'CLIENT_SUPPLIED') {
            return '<span class="badge-client-supplied">Client Supplied</span>';
        }
        return '<span class="badge-owned">Owned</span>';
    };
    var builders = {
        docs: function () {
            return new Ext.grid.GridPanel({
                renderTo: 'loGrid_docs', height: Math.round(h * 0.55), store: mainDs, loadMask: true, stripeRows: true,
                viewConfig: { forceFit: true, deferEmptyText: false, emptyText: '<div style="padding:16px">Belum ada retur sisa material. Klik Add untuk mengembalikan sisa material proyek ke gudang.</div>' },
                columns: [
                    { header: 'No. Dokumen', dataIndex: 'ref_no', width: 120 },
                    { header: 'Tanggal', dataIndex: 'doc_date', width: 85, align: 'center' },
                    { header: 'Proyek', dataIndex: 'project_name', width: 200, renderer: CellWrap },
                    { header: 'Gudang Tujuan', dataIndex: 'warehouse_name', width: 130, renderer: CellWrap },
                    { header: 'Kepemilikan', dataIndex: 'owner_type', width: 110, align: 'center', renderer: ownerTypeRenderer },
                    { header: 'Item', dataIndex: 'line_count', width: 45, align: 'center' },
                    { header: 'Nilai (Rp)', dataIndex: 'total_amount', width: 110, align: 'right', renderer: function (v) { return fmtAmt(v); } },
                    { header: 'Catatan', dataIndex: 'remark', width: 150, renderer: function (v) { return CellWrap(v || ''); } },
                    { header: 'Status', dataIndex: 'status', width: 75, align: 'center', renderer: statusRenderer }
                ],
                listeners: {
                    rowclick: function (g, i) {
                        var r = g.getStore().getAt(i);
                        dataRecord = r ? r.data : null;
                        updateButtons();
                        if (dataRecord) loadDetail(dataRecord);
                    }
                }
            });
        },
        pos: function () {
            return new Ext.grid.GridPanel({
                renderTo: 'loGrid_pos', height: h, store: posDs, loadMask: true, stripeRows: true,
                viewConfig: { forceFit: true, deferEmptyText: false, emptyText: '<div style="padding:16px">Belum ada material yang di-issue ke proyek.</div>' },
                columns: [
                    { header: 'Proyek', dataIndex: 'project_name', width: 190, renderer: CellWrap },
                    { header: 'Kode', dataIndex: 'material_code', width: 80 },
                    { header: 'Material', dataIndex: 'material_name', width: 190, renderer: CellWrap },
                    { header: 'Sat', dataIndex: 'unit', width: 45, align: 'center' },
                    { header: 'RAB', dataIndex: 'rab_qty', width: 85, align: 'right', renderer: fmtQty },
                    { header: 'Di-issue', dataIndex: 'issued_qty', width: 90, align: 'right', renderer: fmtQty },
                    { header: 'Retur Sisa', dataIndex: 'lo_qty', width: 90, align: 'right', renderer: function (v) { return v > EPS ? '<span >' + fmtQty(v) + '</span>' : '-'; } },
                    { header: 'Terpakai Bersih', dataIndex: 'net_qty', width: 100, align: 'right', renderer: function (v) { return '<b>' + fmtQty(v) + '</b>'; } },
                    { header: '% RAB', dataIndex: 'used_pct', width: 65, align: 'right',
                      renderer: function (v) { return v === null || v === undefined ? '-' : '<span >' + v + '%</span>'; } },
                    { header: 'Nilai Di-issue', dataIndex: 'issued_amt', width: 110, align: 'right', renderer: fmtAmt },
                    { header: 'Nilai Retur Sisa', dataIndex: 'lo_amt', width: 110, align: 'right', renderer: function (v) { return v > 0 ? fmtAmt(v) : '-'; } },
                    { header: 'Nilai Bersih (WIP)', dataIndex: 'net_amt', width: 120, align: 'right', renderer: function (v) { return '<b>' + fmtAmt(v) + '</b>'; } }
                ]
            });
        },
        sell: function () {
            return new Ext.grid.GridPanel({
                renderTo: 'loGrid_sell', height: h, store: new Ext.data.JsonStore({ url: CRD, baseParams: { task: 'list_sellable_lots' }, root: 'data', fields: ['material_id', 'material_name', 'material_code', fl('available_qty')] }),
                loadMask: true, stripeRows: true, viewConfig: { forceFit: true },
                columns: [
                    { header: 'Kode', dataIndex: 'material_code', width: 80 },
                    { header: 'Material', dataIndex: 'material_name', width: 250 },
                    { header: 'Qty Tersedia', dataIndex: 'available_qty', width: 100, align: 'right', renderer: fmtQty },
                    { header: 'Tindakan', dataIndex: 'material_id', width: 100, renderer: function(v, m, r) {
                        return '<button onclick="openSellModal(' + v + ', \'' + enc(r.get('material_name')) + '\', ' + r.get('available_qty') + ')">Jual / Beli</button>';
                    } }
                ]
            });
        }
    };
    var grids = {};
    function showTab(key) {
        activeKey = key;
        Ext.each(TABS, function (t) {
            document.getElementById('loTab_' + t.key).className = 'lo-tab' + (t.key === key ? ' active' : '');
            document.getElementById('loPanel_' + t.key).style.display = (t.key === key) ? 'block' : 'none';
        });
        if (!grids[key]) grids[key] = builders[key]();          // dibuat saat tab pertama dibuka (container visible -> lebar kolom benar)
        updateButtons();
    }
    Ext.each(TABS, function (t) { document.getElementById('loTab_' + t.key).onclick = function () { showTab(t.key); }; });

    function updateButtons() {
        mainBtnEnable('#addData');
        if (activeKey === 'docs' && dataRecord && dataRecord.status === 'posted') {
            mainBtnEnable('#deleteData');
            if (dataRecord.owner_type === 'CLIENT_SUPPLIED') {
                if (document.getElementById('btn-return-client')) document.getElementById('btn-return-client').style.display = 'inline-flex';
                if (document.getElementById('btn-convert-purchase')) document.getElementById('btn-convert-purchase').style.display = 'inline-flex';
            } else {
                if (document.getElementById('btn-return-client')) document.getElementById('btn-return-client').style.display = 'none';
                if (document.getElementById('btn-convert-purchase')) document.getElementById('btn-convert-purchase').style.display = 'none';
            }
        } else {
            mainBtnDisable('#deleteData');
            if (document.getElementById('btn-return-client')) document.getElementById('btn-return-client').style.display = 'none';
            if (document.getElementById('btn-convert-purchase')) document.getElementById('btn-convert-purchase').style.display = 'none';
        }
        mainBtnDisable('#editData');
    }
    editDataDisable();

    // Detail dokumen
    function loadDetail(rec) {
        var el = document.getElementById('loDtl');
        ajax({ task: 'detail', id: rec.id }, function (res) {
            if (!res.success) { el.innerHTML = '<div style="padding:10px">' + enc(res.message) + '</div>'; el.style.display = 'block'; return; }
            var tot = 0;
            var t = '<h3 class="detail-title">Dokumen: ' + enc(rec.ref_no) + ' <span style="font-weight:normal">(' + enc(rec.project_name) + ' &rarr; ' + enc(rec.warehouse_name) + ')</span></h3><hr class="detail-hr" />' +
                    '<table class="detail-table" width="100%" cellSpacing="0" cellPadding="0"><thead><tr class="header-row"><th align="left">Material</th>' +
                    '<th align="right">Qty</th><th align="right">Biaya Satuan</th><th align="right">Nilai</th><th align="left">Catatan</th></tr></thead><tbody>';
            Ext.each(res.data, function (r) {
                tot += r.amount;
                t += '<tr class="data-row"><td>' + enc(r.material_name) + ' <span >(' + enc(r.material_code) + ')</span></td><td align="right">' + fmtQty(r.qty) + ' ' + enc(r.unit) +
                     '</td><td align="right">' + fmtAmt(r.unit_cost) + '</td><td align="right">' + fmtAmt(r.amount) + '</td><td>' + enc(r.notes || '') + '</td></tr>';
            });
            t += '<tr class="data-row"><td colspan="3" align="right"><b>Total</b></td><td align="right" class="subtotal-val"><b>' + fmtAmt(tot) + '</b></td><td></td></tr></tbody></table>';
            el.innerHTML = t;
            el.style.display = 'block';
        });
    }

    // ------------------------------------------------------------
    // 3. Jendela retur sisa baru
    // ------------------------------------------------------------
    var editStore = new Ext.data.JsonStore({ root: 'data', fields: ['material_id', 'material_code', 'material_name', 'unit', fl('net_qty'), fl('avg_cost'), fl('qty'), 'notes'] });

    function openEditor() {
        editStore.removeAll();
        var fProject = new Ext.form.ComboBox({
            fieldLabel: 'Proyek', store: projectDs, displayField: 'name', valueField: 'id', mode: 'local', triggerAction: 'all',
            forceSelection: true, allowBlank: false, anchor: '95%',
            listeners: { select: function () { editStore.removeAll(); fMat.clearValue(); } }
        });
        var binDs = jsonStore('lookup_bins', ['id', 'code', 'name', 'label']);
        var fBin = new Ext.form.ComboBox({
            fieldLabel: 'Bin / Rak Tujuan', store: binDs, displayField: 'label', valueField: 'id', mode: 'local', triggerAction: 'all',
            forceSelection: true, allowBlank: false, anchor: '95%', emptyText: 'Pilih gudang dulu...'
        });
        var fWh = new Ext.form.ComboBox({
            fieldLabel: 'Gudang Tujuan', store: warehouseDs, displayField: 'name', valueField: 'id', mode: 'local', triggerAction: 'all',
            forceSelection: true, allowBlank: false, anchor: '95%',
            listeners: { select: function () { fBin.clearValue(); binDs.removeAll(); binDs.load({ params: { warehouse_id: fWh.getValue() } }); } }
        });
        var fDate = new Ext.form.DateField({ fieldLabel: 'Tanggal', format: 'd/m/Y', value: new Date(), allowBlank: false, width: 120 });
        var fRemark = new Ext.form.TextField({ fieldLabel: 'Catatan', anchor: '95%' });

        var fMat = new Ext.form.ComboBox({
            store: materialDs, displayField: 'material_name', valueField: 'material_id', mode: 'remote', queryParam: 'query', minChars: 0,
            triggerAction: 'all', forceSelection: true, width: 400, listWidth: 540, emptyText: 'Cari material yang pernah di-issue ke proyek...',
            tpl: '<tpl for="."><div class="x-combo-list-item">{material_code} - {material_name} <b>(issue bersih {net_qty} {unit}, biaya rata-rata {avg_cost})</b></div></tpl>',
            listeners: {
                beforequery: function () {
                    if (!fProject.getValue()) { showErr('Pilih proyek terlebih dahulu.'); return false; }
                    materialDs.baseParams.project_id = fProject.getValue();
                }
            }
        });
        function addMaterial() {
            var rec = fMat.findRecord('material_id', fMat.getValue());
            if (!rec) { showErr('Pilih material terlebih dahulu.'); return; }
            if (editStore.find('material_id', rec.get('material_id')) >= 0) { showErr('Material sudah ada di daftar.'); return; }
            var R = editStore.recordType;
            editStore.add(new R({
                material_id: rec.get('material_id'), material_code: rec.get('material_code'), material_name: rec.get('material_name'), unit: rec.get('unit'),
                net_qty: rec.get('net_qty'), avg_cost: rec.get('avg_cost'), qty: rec.get('net_qty'), notes: ''
            }));
            fMat.clearValue();
        }
        var detailGrid = new Ext.grid.EditorGridPanel({
            region: 'center', store: editStore, clicksToEdit: 1, stripeRows: true, viewConfig: { forceFit: true },
            tbar: [
                fMat,
                ' ',
                {
                    xtype: 'box',
                    autoEl: {
                        tag: 'button',
                        type: 'button',
                        html: '+ Tambah Item',
                        style: 'height:26px;padding:0 14px;margin-left:6px;background:#066b78;color:#fff;border:none;border-radius:4px;font-weight:bold;cursor:pointer;'
                    },
                    listeners: { render: function (c) { c.getEl().on('click', addMaterial); } }
                }
            ],
            bbar: ['Qty retur dibatasi qty issue bersih proyek. Nilai = biaya rata-rata issue bersih; WIP proyek berkurang sebesar nilai ini.'],
            columns: [
                { header: 'Kode', dataIndex: 'material_code', width: 80 },
                { header: 'Material', dataIndex: 'material_name', width: 200 },
                { header: 'Sat', dataIndex: 'unit', width: 45, align: 'center' },
                { header: 'Issue Bersih', dataIndex: 'net_qty', width: 100, align: 'right', renderer: fmtQty },
                { header: 'Biaya Rata-rata', dataIndex: 'avg_cost', width: 105, align: 'right', renderer: fmtAmt },
                { header: 'Qty Retur Sisa', dataIndex: 'qty', width: 100, align: 'right', renderer: fmtQty, editor: new Ext.form.NumberField({ allowNegative: false, decimalPrecision: 4 }) },
                { header: 'Nilai', dataIndex: 'qty', width: 110, align: 'right', renderer: function (v, m, r) { return fmtAmt(Math.round(v * r.get('avg_cost') * 100) / 100); } },
                { header: 'Catatan', dataIndex: 'notes', width: 150, editor: new Ext.form.TextField() },
                { header: '', dataIndex: 'material_id', width: 30, align: 'center', fixed: true,
                  renderer: function () { return '<span style="cursor:pointer;font-weight:bold">&#10005;</span>'; } }
            ],
            listeners: {
                validateedit: function (e) {
                    if (e.field === 'qty' && parseFloat(e.value) > e.record.get('net_qty') + EPS) {
                        showErr('Qty melebihi issue bersih proyek (' + fmtQty(e.record.get('net_qty')) + ').');
                        e.cancel = true;
                    }
                },
                cellclick: function (g, row, col) { if (col === g.getColumnModel().getColumnCount() - 1) g.getStore().removeAt(row); }
            }
        });
        var form = new Ext.form.FormPanel({
            region: 'north', height: 110, border: false, layout: 'column', bodyStyle: 'padding:8px 6px 0 6px',
            items: [
                { columnWidth: 0.5, layout: 'form', border: false, labelWidth: 110, items: [fProject, fWh, fBin] },
                { columnWidth: 0.5, layout: 'form', border: false, labelWidth: 110, items: [fDate, fRemark] }
            ]
        });
        function doSaveLeftover() {
            if (!fProject.getValue() || !fWh.getValue() || !fDate.getValue()) { showErr('Proyek, gudang tujuan, dan tanggal wajib diisi.'); return; }
            if (binDs.getCount() > 0 && !fBin.getValue()) { showErr('Bin / Rak Tujuan wajib dipilih agar stok per rak sinkron saat opname.'); return; }
            var arr = [], err = '';
            editStore.each(function (r) {
                var q = parseFloat(r.get('qty')) || 0;
                if (q <= 0) { err = 'Qty retur ' + r.get('material_name') + ' harus lebih besar dari 0.'; return false; }
                arr.push({ material_id: r.get('material_id'), qty: q, notes: r.get('notes') || '' });
            });
            if (err) { showErr(err); return; }
            if (!arr.length) { showErr('Tambahkan minimal satu material.'); return; }
            ajax({ task: 'save', project_id: fProject.getValue(), warehouse_id: fWh.getValue(), bin_location_id: fBin.getValue() || '', doc_date: ymd(fDate.getValue()),
                   remark: fRemark.getValue(), details: Ext.util.JSON.encode(arr) }, function (res) {
                if (res.success) { win.close(); Ext.Msg.alert('Sukses', res.message); loadAll(); }
                else showErr(res.message || 'Proses gagal.');
            });
        }
        var win = new Ext.Window({
            title: 'Retur Sisa Material (Left Over) Baru', width: 1020, height: 580, modal: true, layout: 'border', items: [form, detailGrid],
            fbar: [
                {
                    xtype: 'box',
                    autoEl: {
                        tag: 'button',
                        type: 'button',
                        html: 'Simpan &amp; Posting',
                        style: 'padding:8px 20px;background:#066b78;color:#fff;border:none;border-radius:4px;font-weight:bold;cursor:pointer;'
                    },
                    listeners: { render: function (c) { c.getEl().on('click', doSaveLeftover); } }
                },
                {
                    xtype: 'box',
                    autoEl: {
                        tag: 'button',
                        type: 'button',
                        html: 'Batal',
                        style: 'margin-left:8px;padding:8px 20px;background:#800020;color:#fff;border:none;border-radius:4px;font-weight:bold;cursor:pointer;'
                    },
                    listeners: { render: function (c) { c.getEl().on('click', function () { win.close(); }); } }
                }
            ]
        });
        win.show();
        projectDs.load();
        warehouseDs.load();
    }

    // ------------------------------------------------------------
    // 4. Tombol template
    // ------------------------------------------------------------
    document.getElementById('addData').onclick = function () {
        if (getFormAccess() < ACCESS_ADD) { Ext.Msg.alert('Akses Ditolak', 'Anda tidak memiliki hak akses untuk membuat retur sisa material.'); return; }
        openEditor();
    };
    document.getElementById('deleteData').onclick = function () {      // Delete = Reverse dokumen
        if (!dataRecord) { showErr('Pilih dokumen terlebih dahulu.'); return; }
        if (dataRecord.status !== 'posted') { showErr('Hanya dokumen posted yang dapat di-reverse.'); return; }
        if (getFormAccess() < ACCESS_EDIT) { Ext.Msg.alert('Akses Ditolak', 'Anda tidak memiliki hak akses untuk reverse dokumen.'); return; }
        Ext.Msg.confirm('Reverse Retur Sisa', 'Reverse dokumen <b>' + enc(dataRecord.ref_no) + '</b>? Stok hasil retur ditarik kembali dan jurnal dibatalkan.', function (b) {
            if (b !== 'yes') return;
            ajax({ task: 'reverse', id: dataRecord.id }, function (res) {
                Ext.Msg.alert(res.success ? 'Sukses' : 'Gagal', res.message || '');
                if (res.success) { dataRecord = null; document.getElementById('loDtl').style.display = 'none'; loadAll(); updateButtons(); }
            });
        });
    };

    // Aksi Client-Supplied
    var actionClient = document.createElement('a');
    actionClient.href = 'javascript:void(0);';
    actionClient.id = 'btn-return-client';
    actionClient.style.display = 'none';
    actionClient.innerHTML = '<t>Return</t><i class="material-icons md-22 white">undo</i>';
    document.getElementById('iconMenuL').appendChild(actionClient);
    actionClient.onclick = function() {
        if(!dataRecord || dataRecord.owner_type !== 'CLIENT_SUPPLIED') return;
        ajax({ task: 'return_to_client', id: dataRecord.id }, function(res) {
            Ext.Msg.alert(res.success ? 'Sukses' : 'Gagal', res.message || '');
            if(res.success) loadAll();
        });
    };

    var actionConvert = document.createElement('a');
    actionConvert.href = 'javascript:void(0);';
    actionConvert.id = 'btn-convert-purchase';
    actionConvert.style.display = 'none';
    actionConvert.innerHTML = '<t>Convert</t><i class="material-icons md-22 white">shopping_cart</i>';
    document.getElementById('iconMenuL').appendChild(actionConvert);
    actionConvert.onclick = function() {
        if(!dataRecord || dataRecord.owner_type !== 'CLIENT_SUPPLIED') return;
        ajax({ task: 'convert_to_purchase', id: dataRecord.id }, function(res) {
            Ext.Msg.alert(res.success ? 'Sukses' : 'Gagal', res.message || '');
            if(res.success) loadAll();
        });
    };

    if (document.getElementById('popOK')) document.getElementById('popOK').onclick = function () { document.getElementById('popWdw').style.display = 'none'; };

    // Global helper untuk modal Jual/Buy-Back
    window.openSellModal = function(matId, matName, maxQty) {
        var fType = new Ext.form.ComboBox({
            fieldLabel: 'Tipe Transaksi', store: new Ext.data.SimpleStore({ fields: ['id', 'name'], data: [['SELL', 'Jual (Sell)'], ['BUY_BACK', 'Beli Kembali (Buy-Back)']] }),
            displayField: 'name', valueField: 'id', mode: 'local', triggerAction: 'all', value: 'SELL', anchor: '95%', allowBlank: false
        });
        var fQty = new Ext.form.NumberField({ fieldLabel: 'Kuantitas', value: maxQty, maxValue: maxQty, minValue: 0.0001, decimalPrecision: 4, anchor: '95%', allowBlank: false });
        var fPrice = new Ext.form.NumberField({ fieldLabel: 'Harga Satuan (Rp)', value: 0, minValue: 0, decimalPrecision: 2, anchor: '95%', allowBlank: false });
        var fRemark = new Ext.form.TextField({ fieldLabel: 'Keterangan', anchor: '95%' });

        var frm = new Ext.form.FormPanel({
            frame: true, bodyStyle: 'padding:10px;', labelWidth: 120, defaultType: 'textfield',
            items: [
                { xtype: 'displayfield', fieldLabel: 'Material', value: matName },
                { xtype: 'displayfield', fieldLabel: 'Max Qty Tersedia', value: fmtQty(maxQty) },
                fType, fQty, fPrice, fRemark
            ]
        });

        var w = new Ext.Window({
            title: 'Transaksi Jual / Buy-Back Sisa Material', width: 450, height: 280, modal: true, layout: 'fit', items: [frm],
            buttons: [
                {
                    text: 'Kirim / Simpan',
                    handler: function() {
                        var pid = filterProject();
                        if (!pid) { showErr('Pilih proyek terlebih dahulu.'); return; }
                        var qtyVal = fQty.getValue();
                        if (qtyVal <= 0 || qtyVal > maxQty) { showErr('Kuantitas tidak valid.'); return; }
                        ajax({
                            task: 'post_sell_buyback',
                            project_id: pid,
                            type: fType.getValue(),
                            details: Ext.util.JSON.encode([{ material_id: matId, qty: qtyVal, price: fPrice.getValue(), remark: fRemark.getValue() }])
                        }, function(res) {
                            Ext.Msg.alert(res.success ? 'Sukses' : 'Gagal', res.message || '');
                            if (res.success) { w.close(); loadAll(); }
                        });
                    }
                },
                { text: 'Batal', handler: function() { w.close(); } }
            ]
        });
        w.show();
    };

    // ------------------------------------------------------------
    // 5. Data awal
    // ------------------------------------------------------------
    showTab('docs');
    projectDs.load({ callback: function () {
        projectDs.each(function (r) {
            var o = document.createElement('option');
            o.value = r.get('id'); o.text = r.get('name');
            selProject.appendChild(o);
        });
    } });
    document.getElementById('editorWdw').style.display = 'none';
    loadAll();
});
