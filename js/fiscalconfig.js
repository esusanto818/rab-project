/*
  Document      : m.fiscalconfig.js
  Description   : Fiscal Config - Grid + Detail View + Editor Form
  Backend       : /rab-project/dev/php-crud/fiscalconfigCRD.php
*/

Ext.onReady(function () {
    Ext.QuickTips.init();
    document.getElementById("mainHeaderText").innerHTML = "Fiscal <em>Config</em>";

    var task = '';
    var dataRecord = null;

    function getFormAccess() {
        return (typeof formAccess !== 'undefined') ? formAccess : (window.formAccess || 0);
    }

    // 0. Container Detail Fiscal Rule (Samakan class dengan PO Detail)
    var gridContainer = document.getElementById('divMainGrid');

    var fiscalDtlDiv = document.createElement('div');
    fiscalDtlDiv.id = 'fiscalDtlContainer';
    fiscalDtlDiv.className = 'detail-panel-container';
    fiscalDtlDiv.style.display = 'none';

    if (gridContainer && gridContainer.parentNode) {
        gridContainer.parentNode.insertBefore(fiscalDtlDiv, gridContainer.nextSibling);
    }

    // ------------------------------------------------------------
    // 1. Field definitions & stores
    // ------------------------------------------------------------
    var configField = [
        { name: 'id' }, { name: 'rule_code' }, { name: 'rule_name' },
        { name: 'debit_account_id' }, { name: 'debit_code' }, { name: 'debit_name' },
        { name: 'credit_account_id' }, { name: 'credit_code' }, { name: 'credit_name' },
        { name: 'is_active', type: 'boolean' }
    ];

    var coaField = [{ name: 'id' }, { name: 'account_code' }, { name: 'account_name' }];
    var coaDs = new Ext.data.Store({
        url: '../php-crud/m.coaCRD.php',
        baseParams: { task: 'read_parent' },
        reader: new Ext.data.JsonReader({ root: 'data', idProperty: 'id' }, coaField)
    });
    coaDs.load();

    var mainDs = new Ext.data.Store({
        url: '../php-crud/fiscalconfigCRD.php',
        idProperty: 'id',
        baseParams: { task: 'read' },
        reader: new Ext.data.JsonReader({ root: 'data', totalProperty: 'totalCount' }, configField)
    });
    var fcSumDiv = document.createElement('div');
    fcSumDiv.className = 'fc-sum-bar';
    if (gridContainer && gridContainer.parentNode) gridContainer.parentNode.insertBefore(fcSumDiv, gridContainer);
    var fcCurFlt = 'ALL';
    window.filterFiscalByStatus = function (st) {
        fcCurFlt = (fcCurFlt === st) ? 'ALL' : st;
        if (fcCurFlt === 'ALL') mainDs.clearFilter();
        else mainDs.filterBy(function (r) { return fcCurFlt === 'ON' ? !!r.get('is_active') : !r.get('is_active'); });
        document.querySelectorAll('.fc-flt-btn').forEach(function (el) {
            var on = el.getAttribute('data-st') === fcCurFlt;
            el.style.outline = on ? '2px solid #f8fafc' : 'none';
            el.style.opacity = (fcCurFlt === 'ALL' || on) ? '1' : '0.45';
        });
    };
    mainDs.on('load', function (st) {
        if (mainDs.isFiltered()) return;
        var onCnt = 0, offCnt = 0;
        st.each(function (r) { if (r.get('is_active')) onCnt++; else offCnt++; });
        var mk = function (k, cls, lbl) { return '<span data-st="'+k+'" onclick="filterFiscalByStatus(\''+k+'\')" class="fc-flt-btn '+cls+'" style="cursor:pointer;user-select:none;">'+lbl+'</span>'; };
        fcSumDiv.innerHTML = '<div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">' +
            mk('ALL', 'coa-code-pill', 'Semua Rule: ' + st.getCount()) +
            mk('ON', 'coa-st-on', '&#9679; Aktif: ' + onCnt) +
            mk('OFF', 'coa-st-off', '&#9679; Nonaktif: ' + offCnt) +
            '</div><span style="opacity:.75;font-size:11.5px;">Klik baris rule untuk melihat simulasi posting jurnal otomatis</span>';
        var bAll = document.querySelector('.fc-flt-btn[data-st="ALL"]'); if (bAll) bAll.style.outline = '2px solid #f8fafc';
    });
    mainDs.load();

    // ------------------------------------------------------------
    // 2. Main Grid
    // ------------------------------------------------------------
    var GridDtlHeight = (maxGridHeight(document.getElementById('divMainGrid')));
    var mainHeight = Math.round(GridDtlHeight - (GridDtlHeight * 0.45));
    var detailHeight = (GridDtlHeight - mainHeight);
    var gridMain = new Ext.grid.GridPanel({
        store: mainDs,
        renderTo: 'divMainGrid',
        height: mainHeight,
        columns: [
            { header: 'Rule Code', dataIndex: 'rule_code', width: 145, renderer: function(v){ return '<span class="fc-rule-pill">' + Ext.util.Format.htmlEncode(v || '-') + '</span>'; } },
            { header: 'Nama Rule', dataIndex: 'rule_name', width: 210, renderer: function(v){ return '<strong>' + Ext.util.Format.htmlEncode(v || '-') + '</strong>'; } },
            { header: 'Akun Debit', dataIndex: 'debit_code', width: 195, renderer: function (v, m, r) { return '<span class="fc-acc-dr">' + Ext.util.Format.htmlEncode(r.get('debit_code')||'-') + '</span>' + Ext.util.Format.htmlEncode(r.get('debit_name')||''); } },
            { header: 'Akun Kredit', dataIndex: 'credit_code', width: 195, renderer: function (v, m, r) { return '<span class="fc-acc-cr">' + Ext.util.Format.htmlEncode(r.get('credit_code')||'-') + '</span>' + Ext.util.Format.htmlEncode(r.get('credit_name')||''); } },
            {
                header: 'Status', dataIndex: 'is_active', width: 80, align: 'center',
                renderer: function (v) { return v ? '<span class="coa-st-on">&#9679; Aktif</span>' : '<span class="coa-st-off">&#9679; Nonaktif</span>'; }
            }
        ],
        stripeRows: true,
        viewConfig: { forceFit: true },
        loadMask: true,
        listeners: {
            rowclick: function (grid, rowIndex) {
                var rec = grid.getStore().getAt(rowIndex);
                if (rec) {
                    dataRecord = rec.data;
                    editDataEnable();
                    mainBtnEnable('#deleteData');
                    document.getElementById('fiscalDtlContainer').style.display = 'block';
                    loadFiscalDetail(dataRecord.id, dataRecord.rule_code);
                }
            }
        }
    });
    editDataDisable();
    mainBtnDisable('#deleteData');

    // ------------------------------------------------------------
    // 3. Detail View Renderer (Diperbarui dengan CSS PO Detail)
    // ------------------------------------------------------------
    function loadFiscalDetail(id, ruleCode) {
        Ext.Ajax.request({
            url: '../php-crud/fiscalconfigCRD.php',
            method: 'POST',
            params: { task: 'read_detail', id: id },
            success: function (response) {
                var res = Ext.util.JSON.decode(response.responseText);
                if (!res.success) {
                    fiscalDtlDiv.innerHTML = '<div >Gagal memuat detail rule.</div>';
                    fiscalDtlDiv.style.display = 'block';
                    return;
                }
                renderFiscalDetailView(res.data || {}, ruleCode);
            },
            failure: function () {
                fiscalDtlDiv.innerHTML = '<div >Gagal terhubung ke server.</div>';
                fiscalDtlDiv.style.display = 'block';
            }
        });
    }

    function renderFiscalDetailView(data, ruleCode) {
        var enc = Ext.util.Format.htmlEncode;
        var stBadge = data.is_active ? '<span class="coa-st-on">&#9679; Aktif</span>' : '<span class="coa-st-off">&#9679; Nonaktif</span>';
        var html = '<div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;padding-bottom:10px;border-bottom:1px solid rgba(148,163,184,.2);">' +
                   '<div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;"><h3 class="detail-title" style="margin:0;">Detail Posting Rule: <span class="fc-rule-pill">' + enc(ruleCode || '') + '</span></h3>' +
                   '<span style="font-weight:700;font-size:13.5px;">' + enc(data.rule_name || '-') + '</span>' + stBadge + '</div>' +
                   '<span style="font-size:11.5px;opacity:.75;">Mapping Jurnal Otomatis Sistem</span></div>' +
                   '<div class="fc-map-grid">' +
                   '<div class="fc-map-box" style="border-left:4px solid #38bdf8;"><div style="font-size:11px;font-weight:700;color:#38bdf8;text-transform:uppercase;letter-spacing:.04em;">&#8599; Posisi Debit (DR)</div>' +
                   '<div style="margin-top:6px;font-size:14px;"><span class="fc-acc-dr">' + enc(data.debit_code || '-') + '</span><strong>' + enc(data.debit_name || '-') + '</strong></div></div>' +
                   '<div class="fc-map-box" style="border-left:4px solid #34d399;"><div style="font-size:11px;font-weight:700;color:#34d399;text-transform:uppercase;letter-spacing:.04em;">&#8600; Posisi Kredit (CR)</div>' +
                   '<div style="margin-top:6px;font-size:14px;"><span class="fc-acc-cr">' + enc(data.credit_code || '-') + '</span><strong>' + enc(data.credit_name || '-') + '</strong></div></div>' +
                   '</div>';
        fiscalDtlDiv.innerHTML = html;
        fiscalDtlDiv.style.display = 'block';
    }

        // ------------------------------------------------------------
    // 4. Editor Form
    // ------------------------------------------------------------
    var fldCode = new myTextField({
        fieldLabel: 'Rule Code', id: 'rule_code', name: 'rule_code', allowBlank: false,
        autoCreate: { tag: "input", maxlength: 15, type: "text", size: "15", autocomplete: "off" },
        listeners: { change: function (f) { f.setValue(f.getValue().toUpperCase()); } }
    });
    var fldName = new myTextField({ fieldLabel: 'Nama Rule', id: 'rule_name', name: 'rule_name', allowBlank: false });
    var fldDebit = new myComboField({
        fieldLabel: 'Akun Debit', id: 'debit_account_id', name: 'debit_account_id', hiddenName: 'debit_account_id',
        store: coaDs, displayField: 'account_name', valueField: 'id', allowBlank: false
    });
    var fldCredit = new myComboField({
        fieldLabel: 'Akun Kredit', id: 'credit_account_id', name: 'credit_account_id', hiddenName: 'credit_account_id',
        store: coaDs, displayField: 'account_name', valueField: 'id', allowBlank: false
    });
    var fldActive = new Ext.form.Checkbox({
        fieldLabel: 'Status Aktif', labelSeparator: '&nbsp;&nbsp;-&nbsp;&nbsp;',
        id: 'is_active', name: 'is_active', cls: 'fieldCheckClass regular-checkbox',
        inputValue: 'true', checked: true
    });
    var fldId = new myTextField({ name: 'id', id: 'id', hidden: true });

    var frmEditor = new stdForm({
        id: 'frmEditor',
        renderTo: 'editorFormMain',
        labelWidth: 130,
        defaults: { xtype: 'container', layout: 'form', columnWidth: 0.5, baseCls: 'x-plain' },
        items: [
            { columnWidth: 1, items: FieldSpace },
            { items: fldCode },
            { items: fldName },
            { items: fldDebit },
            { items: fldCredit },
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
            task = 'create';
            document.getElementById('editorWdw').style.display = 'block';
            document.getElementById('editorFormHeaderText').innerHTML = '&nbsp;&nbsp;Tambah Rule';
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
            task = 'update';
            frmEditor.getForm().load({ url: '../php-crud/fiscalconfigCRD.php', params: { id: dataRecord.id, task: 'read_edit' } });
            document.getElementById('editorWdw').style.display = 'block';
            document.getElementById('editorFormHeaderText').innerHTML = '&nbsp;&nbsp;Edit Rule';
        } else {
            document.getElementById('popWdwTxt').innerHTML = 'Anda tidak memiliki hak akses ke halaman ini.';
            document.getElementById('popWdw').style.display = 'block';
        }
    };

    document.getElementById('deleteData').onclick = function () {
        if (!dataRecord) {
            document.getElementById('popWdwTxt').innerHTML = 'Pilih data terlebih dahulu.';
            document.getElementById('popWdw').style.display = 'block';
            return;
        }
        if (getFormAccess() == 4) {
            task = 'delete';
            document.getElementById('popWdw').style.display = 'block';
            document.getElementById('popCancel').style.display = 'block';
            document.getElementById('popWdwTxt').innerHTML = 'Hapus rule \'' + dataRecord.rule_code + '\' ?';
        } else {
            document.getElementById('popWdwTxt').innerHTML = 'Anda tidak memiliki hak akses untuk menghapus data.';
            document.getElementById('popWdw').style.display = 'block';
        }
    };

    document.getElementById('printData').onclick = function (event) {
        window.open("../pdf/fiscalconfig.php", 'sub', 'toolbar=no', 'location=no', 'status=no', 'directories=no', 'menubar=no');
    };

    document.getElementById('saveEdit').onclick = function () {
        frmEditor.getForm().submit({
            url: '../php-crud/fiscalconfigCRD.php',
            method: 'POST',
            params: { task: task },
            waitTitle: 'Connecting',
            waitMsg: 'Sending data...',
            success: function (form, action) {
                var res = Ext.util.JSON.decode(action.response.responseText);
                document.getElementById('popWdwTxt').innerHTML = res.message;
                document.getElementById('popWdw').style.display = 'block';
                fiscalDtlDiv.style.display = 'none';
                mainDs.load({ params: { task: 'read' } });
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
        if (task == 'delete') {
            var deleteDs = new Ext.data.Store({ url: '../php-crud/fiscalconfigCRD.php' });
            deleteDs.load({
                params: { task: 'delete', id: dataRecord.id },
                callback: function () {
                    document.getElementById('popWdw').style.display = 'none';
                    document.getElementById('popCancel').style.display = 'none';
                    task = '';
                    fiscalDtlDiv.style.display = 'none';
                    var fcSumDiv = document.createElement('div');
    fcSumDiv.className = 'fc-sum-bar';
    if (gridContainer && gridContainer.parentNode) gridContainer.parentNode.insertBefore(fcSumDiv, gridContainer);
    var fcCurFlt = 'ALL';
    window.filterFiscalByStatus = function (st) {
        fcCurFlt = (fcCurFlt === st) ? 'ALL' : st;
        if (fcCurFlt === 'ALL') mainDs.clearFilter();
        else mainDs.filterBy(function (r) { return fcCurFlt === 'ON' ? !!r.get('is_active') : !r.get('is_active'); });
        document.querySelectorAll('.fc-flt-btn').forEach(function (el) {
            var on = el.getAttribute('data-st') === fcCurFlt;
            el.style.outline = on ? '2px solid #f8fafc' : 'none';
            el.style.opacity = (fcCurFlt === 'ALL' || on) ? '1' : '0.45';
        });
    };
    mainDs.on('load', function (st) {
        if (mainDs.isFiltered()) return;
        var onCnt = 0, offCnt = 0;
        st.each(function (r) { if (r.get('is_active')) onCnt++; else offCnt++; });
        var mk = function (k, cls, lbl) { return '<span data-st="'+k+'" onclick="filterFiscalByStatus(\''+k+'\')" class="fc-flt-btn '+cls+'" style="cursor:pointer;user-select:none;">'+lbl+'</span>'; };
        fcSumDiv.innerHTML = '<div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">' +
            mk('ALL', 'coa-code-pill', 'Semua Rule: ' + st.getCount()) +
            mk('ON', 'coa-st-on', '&#9679; Aktif: ' + onCnt) +
            mk('OFF', 'coa-st-off', '&#9679; Nonaktif: ' + offCnt) +
            '</div><span style="opacity:.75;font-size:11.5px;">Klik baris rule untuk melihat simulasi posting jurnal otomatis</span>';
        var bAll = document.querySelector('.fc-flt-btn[data-st="ALL"]'); if (bAll) bAll.style.outline = '2px solid #f8fafc';
    });
    mainDs.load();
                }
            });
        } else {
            document.getElementById('popWdw').style.display = 'none';
            document.getElementById('popCancel').style.display = 'none';
        }
    };

    document.getElementById('editorWdw').style.display = 'none';
    document.getElementById('fiscalDtlContainer').style.display = 'none';
});