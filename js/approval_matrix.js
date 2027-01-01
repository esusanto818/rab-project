/*
  Document      : m.approval_matrix.js
  Description   : Approval Matrix - Grid + Detail View + Editor Form
  Backend       : /php-crud/approval_matrixCRD.php
  Pattern       : Based on m.fiscalconfig.js (r2.1.0)
*/

Ext.onReady(function () {
    Ext.QuickTips.init();
    // Optimize hover/QuickTips delay for better responsiveness
    Ext.apply(Ext.QuickTips.getQuickTip(), {
        showDelay: 100,
        hideDelay: 100,
        dismissDelay: 3000
    });
    document.getElementById("mainHeaderText").innerHTML = "Matriks Approval <em>Berjenjang</em>";

    var task = '';
    var dataRecord = null;

    function getFormAccess() {
        return (typeof formAccess !== 'undefined') ? formAccess : (window.formAccess || 0);
    }

    // 0. Container Detail Approval (Samakan class dengan PO Detail)
    var gridContainer = document.getElementById('divMainGrid');

    var approvalDtlDiv = document.createElement('div');
    approvalDtlDiv.id = 'approvalDtlContainer';
    approvalDtlDiv.className = 'detail-panel-container';
    approvalDtlDiv.style.display = 'none';
    // Tambahkan overflow untuk tabel detail yang panjang
    approvalDtlDiv.style.overflowY = 'auto';
    approvalDtlDiv.style.overflowX = 'hidden';

    if (gridContainer && gridContainer.parentNode) {
        gridContainer.parentNode.insertBefore(approvalDtlDiv, gridContainer.nextSibling);
    }

    // ------------------------------------------------------------
    // 1. Field definitions & stores
    // ------------------------------------------------------------
    var ruleField = [
        { name: 'id' }, { name: 'module_code' }, { name: 'rule_name' },
        { name: 'condition_type' }, { name: 'min_value' }, { name: 'max_value' },
        { name: 'approver_level' }, { name: 'approver_role_id' }, { name: 'approver_user_id' },
        { name: 'allow_wa_approval', type: 'boolean' }, { name: 'allow_desktop_approval', type: 'boolean' },
        { name: 'is_active', type: 'boolean' }, { name: 'created_by' }, { name: 'created_at' }
    ];

    var mainDs = new Ext.data.Store({
        url: '../php-crud/approval_matrixCRD.php',
        idProperty: 'id',
        baseParams: { task: 'read_rules' },
        reader: new Ext.data.JsonReader({ root: 'data', totalProperty: 'totalCount' }, ruleField)
    });
    mainDs.load();

    // ------------------------------------------------------------
    // 2. Main Grid
    // ------------------------------------------------------------
    var GridDtlHeight = (maxGridHeight(document.getElementById('divMainGrid')));
    // Perbaikan: Grid utama 45% tinggi, detail panel 55% (overflow-auto untuk tabel panjang)
    var mainHeight = Math.round(GridDtlHeight * 0.45);
    var detailHeight = Math.round(GridDtlHeight * 0.52);
    // Pastikan detail container memiliki overflow untuk scrollbar vertical
    var gridMain = new Ext.grid.GridPanel({
        store: mainDs,
        renderTo: 'divMainGrid',
        height: mainHeight,
        columns: [
            { header: 'Modul', dataIndex: 'module_code', width: 100, renderer: CellWrap },
            { header: 'Rule Name', dataIndex: 'rule_name', width: 200, renderer: CellWrap },
            { header: 'Kondisi', dataIndex: 'condition_type', width: 100, renderer: CellWrap },
            { header: 'Rentang', dataIndex: 'min_value', width: 120, renderer: function(v, m, r) {
                var min = r.get('min_value') || 0;
                var max = r.get('max_value') ? formatCurrency(r.get('max_value')) : '∞';
                return formatCurrency(min) + ' - ' + max;
            }},
            { header: 'Level', dataIndex: 'approver_level', width: 80, renderer: CellWrap },
            { header: 'WA', dataIndex: 'allow_wa_approval', width: 60,
              renderer: function (v) { return v ? '<span style="color:#10b981">Y</span>' : '<span style="color:#6b7280">N</span>'; } },
            { header: 'Desktop', dataIndex: 'allow_desktop_approval', width: 80,
              renderer: function (v) { return v ? '<span style="color:#10b981">Y</span>' : '<span style="color:#6b7280">N</span>'; } },
            {
                header: 'Status', dataIndex: 'is_active', width: 80, align: 'center',
                renderer: function (v) { return v ? '<span style="font-weight:bold;color:#10b981">Aktif</span>' : '<span style="font-weight:bold;color:#ef4444">Nonaktif</span>'; }
            }
        ],
        stripeRows: true,
        viewConfig: { forceFit: true },
        loadMask: true,
        tbar: [
            '-',
            { text: 'Tambah Aturan', handler: function () { openRuleModal(); } },
            '-',
            { text: 'Refresh', handler: function () { mainDs.load(); } }
        ],
        listeners: {
            rowclick: function (grid, rowIndex) {
                var rec = grid.getStore().getAt(rowIndex);
                if (rec) {
                    dataRecord = rec.data;
                    editDataEnable();
                    mainBtnEnable('#deleteData');
                    document.getElementById('approvalDtlContainer').style.display = 'block';
                    loadApprovalDetail(dataRecord.id);
                }
            }
        }
    });
    editDataDisable();
    mainBtnDisable('#deleteData');

    // Helper for currency formatting
    function formatCurrency(value) {
        return Ext.util.Format.number(value, '?0,0.00?');
    }

    // ------------------------------------------------------------
    // 3. Detail View Renderer
    // ------------------------------------------------------------
    function loadApprovalDetail(id) {
        Ext.Ajax.request({
            url: '../php-crud/approval_matrixCRD.php',
            method: 'POST',
            params: { task: 'read_one_rule', id: id },
            success: function (response) {
                var res = Ext.util.JSON.decode(response.responseText);
                if (!res.success) {
                    approvalDtlDiv.innerHTML = '<div >Gagal memuat detail aturan.</div>';
                    approvalDtlDiv.style.display = 'block';
                    return;
                }
                renderApprovalDetailView(res.data || {});
            },
            failure: function () {
                approvalDtlDiv.innerHTML = '<div >Gagal terhubung ke server.</div>';
                approvalDtlDiv.style.display = 'block';
            }
        });
    }

    function renderApprovalDetailView(data) {
        var conditionDisplay = data.condition_type || 'AMOUNT';
        var valueRange = '';
        if (conditionDisplay === 'AMOUNT') {
            var min = data.min_value || 0;
            var max = data.max_value ? formatCurrency(data.max_value) : '∞';
            valueRange = formatCurrency(min) + ' - ' + max;
        } else {
            valueRange = '-';
        }

        var waStatus = data.allow_wa_approval ? '<span style="color:#10b981">Aktif</span>' : '<span style="color:#6b7280">Nonaktif</span>';
        var desktopStatus = data.allow_desktop_approval ? '<span style="color:#10b981">Aktif</span>' : '<span style="color:#6b7280">Nonaktif</span>';
        var isActiveStatus = data.is_active ? '<span style="font-weight:bold;color:#10b981">Aktif</span>' : '<span style="font-weight:bold;color:#ef4444">Nonaktif</span>';

        var html = '<h3 class="detail-title">Detail Approval Rule: ' + Ext.util.Format.htmlEncode(data.rule_name || '') + '</h3>' +
                   '<hr class="detail-hr" />' +
                   '<table class="detail-table" width="100%" cellSpacing="0" cellPadding="0">' +
                   '<thead>' +
                   '<tr class="header-row">' +
                   '<th align="left" width="200">Parameter</th>' +
                   '<th align="left">Informasi</th>' +
                   '</tr>' +
                   '</thead>' +
                   '<tbody>' +
                   '<tr class="data-row">' +
                   '<td align="left">Modul</td>' +
                   '<td align="left" style="font-weight:bold">' + Ext.util.Format.htmlEncode(data.module_code || '-') + '</td>' +
                   '</tr>' +
                   '<tr class="data-row">' +
                   '<td align="left">Nama Rule</td>' +
                   '<td align="left" style="font-weight:bold">' + Ext.util.Format.htmlEncode(data.rule_name || '-') + '</td>' +
                   '</tr>' +
                   '<tr class="data-row">' +
                   '<td align="left">Tipe Kondisi</td>' +
                   '<td align="left" style="font-weight:bold">' + Ext.util.Format.htmlEncode(conditionDisplay || '-') + '</td>' +
                   '</tr>' +
                   '<tr class="data-row">' +
                   '<td align="left">Rentang Nilai</td>' +
                   '<td align="left" style="font-weight:bold">' + valueRange + '</td>' +
                   '</tr>' +
                   '<tr class="data-row">' +
                   '<td align="left">Level Approver</td>' +
                   '<td align="left" style="font-weight:bold">' + (data.approver_level || '-') + '</td>' +
                   '</tr>' +
                   '<tr class="data-row">' +
                   '<td align="left">Notifikasi WA</td>' +
                   '<td align="left">' + waStatus + '</td>' +
                   '</tr>' +
                   '<tr class="data-row">' +
                   '<td align="left">Notifikasi Desktop</td>' +
                   '<td align="left">' + desktopStatus + '</td>' +
                   '</tr>' +
                   '<tr class="data-row">' +
                   '<td align="left">Status Rule</td>' +
                   '<td align="left">' + isActiveStatus + '</td>' +
                   '</tr>' +
                   '</tbody>' +
                   '</table>';

        approvalDtlDiv.innerHTML = html;
        approvalDtlDiv.style.display = 'block';
    }

    // ------------------------------------------------------------
    // 4. Editor Form
    // ------------------------------------------------------------
    var fldId = new Ext.form.Hidden({ name: 'id', id: 'id' });
    var fldModule = new myTextField({ fieldLabel: 'Modul', id: 'module_code', name: 'module_code', allowBlank: false });
    var fldRuleName = new myTextField({ fieldLabel: 'Rule Name', id: 'rule_name', name: 'rule_name', allowBlank: false });
    var fldCondition = new myComboField({
        fieldLabel: 'Tipe Kondisi', id: 'condition_type', name: 'condition_type',
        store: new Ext.data.ArrayStore({
            fields: ['value', 'text'],
            data: [['AMOUNT', 'Amount'], ['OVER_DELIVERY_PCT', 'Over Delivery %'], ['ALL', 'All']]
        }),
        valueField: 'value',
        displayField: 'text',
        allowBlank: false
    });
    var fldMinValue = new myNumberField({ fieldLabel: 'Min Value', id: 'min_value', name: 'min_value', value: 0, decimalPrecision: 2 });
    var fldMaxValue = new myNumberField({ fieldLabel: 'Max Value', id: 'max_value', name: 'max_value', allowBlank: true, decimalPrecision: 2 });
    var fldApproverLevel = new myNumberField({ fieldLabel: 'Level', id: 'approver_level', name: 'approver_level', value: 1, decimalPrecision: 0 });
    var fldAllowWA = new Ext.form.Checkbox({
        fieldLabel: 'WA', labelSeparator: '&nbsp;&nbsp;-&nbsp;&nbsp;',
        id: 'allow_wa_approval', name: 'allow_wa_approval', cls: 'fieldCheckClass regular-checkbox',
        inputValue: 'true', checked: true
    });
    var fldAllowDesktop = new Ext.form.Checkbox({
        fieldLabel: 'Desktop', labelSeparator: '&nbsp;&nbsp;-&nbsp;&nbsp;',
        id: 'allow_desktop_approval', name: 'allow_desktop_approval', cls: 'fieldCheckClass regular-checkbox',
        inputValue: 'true', checked: true
    });
    var fldActive = new Ext.form.Checkbox({
        fieldLabel: 'Status Aktif', labelSeparator: '&nbsp;&nbsp;-&nbsp;&nbsp;',
        id: 'is_active', name: 'is_active', cls: 'fieldCheckClass regular-checkbox',
        inputValue: 'true', checked: true
    });

    var frmEditor = new stdForm({
        id: 'frmEditor',
        renderTo: 'editorFormMain',
        labelWidth: 130,
        defaults: { xtype: 'container', layout: 'form', columnWidth: 0.5, baseCls: 'x-plain' },
        items: [
            { columnWidth: 1, items: FieldSpace },
            { items: fldModule },
            { items: fldRuleName },
            { items: fldCondition },
            { items: fldMinValue },
            { items: fldMaxValue },
            { items: fldApproverLevel },
            { columnWidth: 0.5, labelAlign: 'right', labelWidth: 130, items: fldAllowWA },
            { columnWidth: 0.5, labelAlign: 'right', labelWidth: 130, items: fldAllowDesktop },
            { columnWidth: 0.5, labelAlign: 'right', labelWidth: 130, items: fldActive },
            { items: fldId },
            { columnWidth: 1, items: FieldSpace },
            { columnWidth: 1, items: FieldSpace }
        ]
    });
    frmEditor.on('clientvalidation', function (f, valid) { if (!valid) { saveEditDisable(); } else { saveEditEnable(); } });

    // ------------------------------------------------------------
    // 5. Toolbar Actions
    // ------------------------------------------------------------
    document.getElementById('addData').onclick = function () {
        task = '';
        frmEditor.getForm().reset();
        if (getFormAccess() == 2 || getFormAccess() == 3 || getFormAccess() == 4) {
            task = 'save_rule';
            fldModule.setValue('');
            fldRuleName.setValue('');
            fldCondition.setValue('AMOUNT');
            fldMinValue.setValue(0);
            fldMaxValue.setValue('');
            fldApproverLevel.setValue(1);
            fldAllowWA.setValue(true);
            fldAllowDesktop.setValue(true);
            fldActive.setValue(true);
            document.getElementById('editorWdw').style.display = 'block';
            document.getElementById('editorFormHeaderText').innerHTML = '&nbsp;&nbsp;Tambah Aturan Approval';
        } else {
            document.getElementById('popWdwTxt').innerHTML = 'Anda tidak memiliki hak akses ke halaman ini.';
            document.getElementById('popWdw').style.display = 'block';
        }
    };

    document.getElementById('editData').onclick = function () {
        task = '';
        if (!dataRecord) {
            document.getElementById('popWdwTxt').innerHTML = 'Pilih data terlebih dahulu.';
            document.getElementById('popWdw').style.display = 'block';
            return;
        }
        if (getFormAccess() == 3 || getFormAccess() == 4) {
            frmEditor.getForm().reset();
            task = 'save_rule';
            frmEditor.getForm().load({ url: '../php-crud/approval_matrixCRD.php', params: { id: dataRecord.id, task: 'read_one_rule' } });
            document.getElementById('editorWdw').style.display = 'block';
            document.getElementById('editorFormHeaderText').innerHTML = '&nbsp;&nbsp;Edit Aturan Approval';
        } else {
            document.getElementById('popWdwTxt').innerHTML = 'Anda tidak memiliki hak akses ke halaman ini.';
            document.getElementById('popWdw').style.display = 'block';
        }
    };

    // Delete button handler
    document.getElementById('deleteData').onclick = function () {
        if (!dataRecord) {
            document.getElementById('popWdwTxt').innerHTML = 'Pilih data terlebih dahulu.';
            document.getElementById('popWdw').style.display = 'block';
            return;
        }
        if (getFormAccess() == 4) {
            task = 'delete_rule';
            document.getElementById('popWdw').style.display = 'block';
            document.getElementById('popCancel').style.display = 'block';
            document.getElementById('popWdwTxt').innerHTML = 'Hapus aturan \'' + dataRecord.rule_name + '\' ?';
        } else {
            document.getElementById('popWdwTxt').innerHTML = 'Anda tidak memiliki hak akses untuk menghapus data.';
            document.getElementById('popWdw').style.display = 'block';
        }
    };

    // Save handler
    document.getElementById('saveEdit').onclick = function () {
        frmEditor.getForm().submit({
            url: '../php-crud/approval_matrixCRD.php',
            method: 'POST',
            params: { task: task },
            waitTitle: 'Connecting',
            waitMsg: 'Sending data...',
            success: function (form, action) {
                var res = Ext.util.JSON.decode(action.response.responseText);
                document.getElementById('popWdwTxt').innerHTML = res.message;
                document.getElementById('popWdw').style.display = 'block';
                approvalDtlDiv.style.display = 'none';
                mainDs.load({ params: { task: 'read_rules' } });
                frmEditor.getForm().reset();
                document.getElementById('editorWdw').style.display = 'none';
            },
            failure: function (form, action) {
                var res = Ext.util.JSON.decode(action.response.responseText);
                document.getElementById('popWdwTxt').innerHTML = res.message;
                document.getElementById('popWdw').style.display = 'block';
            }
        });
    };

    document.getElementById('popOK').onclick = function () {
        if (task == 'delete_rule') {
            var deleteDs = new Ext.data.Store({ url: '../php-crud/approval_matrixCRD.php' });
            deleteDs.load({
                params: { task: 'delete_rule', id: dataRecord.id },
                callback: function () {
                    document.getElementById('popWdw').style.display = 'none';
                    document.getElementById('popCancel').style.display = 'none';
                    task = '';
                    approvalDtlDiv.style.display = 'none';
                    mainDs.load();
                }
            });
        } else {
            document.getElementById('popWdw').style.display = 'none';
            document.getElementById('popCancel').style.display = 'none';
        }
    };

    // Open rule modal for add
    function openRuleModal() {
        document.getElementById('addData').click();
    }

    // Hide editors when loaded (must be last)
    if (document.getElementById('editorWdw')) {
        document.getElementById('editorWdw').style.display = 'none';
    }
    if (document.getElementById('approvalDtlContainer')) {
        document.getElementById('approvalDtlContainer').style.display = 'none';
    }
});
Ext.onReady(function () {
    setTimeout(function () {
        var gc = document.getElementById('divMainGrid'); if (!gc || !gc.parentNode) return;
        var parent = gc.parentNode;
        var bar = document.createElement('div'); bar.className = 'apv-tabs';
        bar.innerHTML = '<button type="button" id="apvTabInbox" class="apv-tab active">📥 Kotak Approval Pengadaan (PR &amp; PO)</button>' +
                        '<button type="button" id="apvTabRule" class="apv-tab">⚙️ Matriks Approval Berjenjang</button>';
        var box = document.createElement('div'); box.id = 'apvInboxBox'; box.className = 'apv-box';
        parent.insertBefore(bar, gc); parent.insertBefore(box, gc);

        function toggleMatrixElems(show) {
            Array.from(parent.children).forEach(function (el) {
                if (el === bar || el === box) return;
                if (!show) { if (el.style.display !== 'none') { el.dataset.prevD = el.style.display || 'block'; el.style.display = 'none'; } }
                else if (el.dataset.prevD) { el.style.display = el.dataset.prevD === 'block' ? '' : el.dataset.prevD; delete el.dataset.prevD; }
            });
        }

        window.actApprovalDoc = function (id, docNo, toStatus) {
            Ext.Msg.confirm('Konfirmasi Approval', 'Ubah status dokumen <b>' + Ext.util.Format.htmlEncode(docNo) + '</b> menjadi <b>' + toStatus + '</b>?', function (btn) {
                if (btn !== 'yes') return;
                Ext.Ajax.request({
                    url: '../php-crud/poCRD.php', method: 'POST', params: { task: 'change_status', id: id, to: toStatus },
                    success: function (r) { var res = Ext.decode(r.responseText || '{}'); Ext.Msg.alert(res.success ? 'Sukses' : 'Ditolak Aturan Dokumen', res.message || ''); loadInbox(); }
                });
            });
        };

        function loadInbox() {
            box.innerHTML = '<div style="padding:14px;color:#38bdf8;">Memuat antrean approval PR &amp; PO...</div>';
            Ext.Ajax.request({ url: '../php-crud/poCRD.php', params: { task: 'list_pos', limit: 200 }, success: function (r) {
                var res = Ext.decode(r.responseText || '{}'), all = res.data || [];
                var pend = all.filter(function (x) { var s = String(x.status || ''); return s === 'Diajukan' || s === 'Submitted' || s === 'PR Submitted' || s === 'Draft'; });
                var prCnt = pend.filter(function (x) { return String(x.po_number || '').indexOf('PR-') === 0; }).length;
                var poCnt = pend.length - prCnt;
                var enc = Ext.util.Format.htmlEncode, fmt = function (v) { return Ext.util.Format.number(v || 0, '0,000.00'); };
                var tr = !pend.length ? '<tr><td colspan="7" style="padding:18px;text-align:center;color:#94a3b8;">Tidak ada antrean PR maupun PO yang menunggu persetujuan.</td></tr>' : pend.map(function (x) {
                    var isPr = String(x.po_number || '').indexOf('PR-') === 0;
                    var badge = isPr ? '<span style="padding:2px 8px;border-radius:999px;background:rgba(168,85,247,0.18);border:1px solid #a855f7;color:#d8b4fe;font-size:11px;font-weight:700;">PR</span>'
                                     : '<span style="padding:2px 8px;border-radius:999px;background:rgba(56,189,248,0.18);border:1px solid #38bdf8;color:#7dd3fc;font-size:11px;font-weight:700;">PO</span>';
                    var canAct = String(x.status) === 'Diajukan' || String(x.status) === 'Submitted' || String(x.status) === 'PR Submitted';
                    var btns = canAct
                        ? '<button type="button" onclick="actApprovalDoc(' + x.id + ',\'' + enc(x.po_number) + '\',\'Disetujui\')" style="background:#16a34a;color:#fff;border:0;padding:4px 10px;border-radius:4px;cursor:pointer;font-weight:700;font-size:11.5px;">✔ Approve</button> ' +
                          '<button type="button" onclick="actApprovalDoc(' + x.id + ',\'' + enc(x.po_number) + '\',\'Dibatalkan\')" style="background:#dc2626;color:#fff;border:0;padding:4px 8px;border-radius:4px;cursor:pointer;font-size:11.5px;">✖ Tolak</button>'
                        : '<span style="font-size:11px;color:#94a3b8;">Menunggu Diajukan</span>';
                    return '<tr><td>' + badge + ' <b>' + enc(x.po_number) + '</b></td><td>' + enc(x.project_name || '-') + '</td><td>' + enc(x.supplier_name || '-') + '</td><td>' + enc(x.po_date || '-') + '</td><td style="text-align:right;font-weight:700;">Rp ' + fmt(x.grand_total || x.total_amount || 0) + '</td><td style="text-align:center;"><b>' + enc(x.status) + '</b></td><td style="text-align:center;">' + btns + '</td></tr>';
                }).join('');
                box.innerHTML = '<div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;margin-bottom:12px;">' +
                    '<div><b style="font-size:14.5px;color:#38bdf8;">📥 Kotak Approval Terpadu (PR &amp; PO)</b><div style="font-size:12px;color:#94a3b8;">Antrean PR: <b style="color:#d8b4fe;">' + prCnt + '</b> &bull; Antrean PO: <b style="color:#7dd3fc;">' + poCnt + '</b> &bull; Aturan validasi tetap berjalan sesuai jenis dokumen</div></div>' +
                    '<div style="display:flex;gap:8px;"><button type="button" id="apvRefBtn" class="apv-tab active" style="padding:5px 12px;font-size:12px;">🔄 Refresh</button><a href="router?id=24" target="_blank" class="apv-tab" style="padding:5px 12px;font-size:12px;text-decoration:none;">Buka Modul PO/PR (id=24) ↗</a></div></div>' +
                    '<div style="overflow-x:auto;max-height:420px;"><table class="apv-tbl"><thead><tr><th>Jenis &amp; No. Dokumen</th><th>Proyek</th><th>Supplier</th><th>Tanggal</th><th style="text-align:right;">Total Nilai</th><th style="text-align:center;">Status</th><th style="text-align:center;">Keputusan</th></tr></thead><tbody>' + tr + '</tbody></table></div>';
                document.getElementById('apvRefBtn').onclick = loadInbox;
            }});
        }

        document.getElementById('apvTabInbox').onclick = function () { this.className = 'apv-tab active'; document.getElementById('apvTabRule').className = 'apv-tab'; toggleMatrixElems(false); box.style.display = 'block'; loadInbox(); };
        document.getElementById('apvTabRule').onclick = function () { this.className = 'apv-tab active'; document.getElementById('apvTabInbox').className = 'apv-tab'; toggleMatrixElems(true); box.style.display = 'none'; };
        toggleMatrixElems(false); loadInbox();
    }, 150);
});
