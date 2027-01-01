/*
  Document      : generalledger.js
  Description   : General Ledger - Laporan read-only, filter Akun & Periode
                   OPSIONAL. Kalau tidak dipilih, tampilkan semua akun /
                   semua periode, dikelompokkan per akun (GroupingView).
  Backend       : /rab-project/dev/php-crud/generalledgerCRD.php
*/

Ext.onReady(function () {
    var CRD = main_url + '/php-crud/generalledgerCRD.php';
    Ext.QuickTips.init();
    document.getElementById("mainHeaderText").innerHTML = "General <em>Ledger</em>";

    ['addData', 'editData', 'deleteData'].forEach(function (id) {
        var el = document.getElementById(id);
        if (el) el.style.display = 'none';
    });

    // ============================================================
    // 0. Buat elemen filter bar & summary secara dinamis
    // ============================================================
    var gridContainer = document.getElementById('divMainGrid');
    var filterBarDiv = document.createElement('div');
    filterBarDiv.id = 'glFilterBar';
    filterBarDiv.style.padding = '0 10px';
    var summaryDiv = document.createElement('div');
    summaryDiv.id = 'glSummary';
    summaryDiv.className = 'gl-sum-bar';
    if (gridContainer && gridContainer.parentNode) {
        gridContainer.parentNode.insertBefore(filterBarDiv, gridContainer);
        gridContainer.parentNode.insertBefore(summaryDiv, gridContainer);
    }

    // ============================================================
    // 1. Field definitions & stores
    // ============================================================
    var ledgerField = [
        { name: 'account_id' }, { name: 'account_code' }, { name: 'account_name' }, { name: 'account_label' },
        { name: 'journal_date', type: 'date', dateFormat: 'Y-m-d' },
        { name: 'journal_no' }, { name: 'description' },
        { name: 'debit', type: 'float' }, { name: 'credit', type: 'float' }, { name: 'balance', type: 'float' }
    ];

    var accountField = [{ name: 'id' }, { name: 'account_code' }, { name: 'account_name' }, { name: 'account_type' }];
    var accountDs = new Ext.data.Store({
        url: CRD,
        baseParams: { task: 'read_accounts' },
        reader: new Ext.data.JsonReader({ root: 'data', idProperty: 'id' }, accountField)
    });
    accountDs.load();

    var periodField = [{ name: 'id' }, { name: 'period_name' }, { name: 'start_date' }, { name: 'end_date' }];
    var periodDs = new Ext.data.Store({
        url: CRD,
        baseParams: { task: 'read_periods' },
        reader: new Ext.data.JsonReader({ root: 'data', idProperty: 'id' }, periodField)
    });
    periodDs.load();

    // GroupingStore supaya laporan "semua akun" tersusun rapi per kelompok
    var ledgerDs = new Ext.data.GroupingStore({
        url: CRD,
        reader: new Ext.data.JsonReader({ root: 'data', totalProperty: 'totalCount' }, ledgerField),
        groupField: 'account_label',
        sortInfo: { field: 'journal_date', direction: 'ASC' },
        remoteGroup: false,
        remoteSort: false
    });

    // ============================================================
    // 2. Filter bar (Akun + Periode, keduanya OPSIONAL + tombol Tampilkan)
    // ============================================================
    var fldAccount = new myComboField({
        fieldLabel: 'Akun', width: 280, store: accountDs, displayField: 'account_name', valueField: 'id',
        emptyText: '-- Semua Akun --'
    });
    var fldPeriod = new myComboField({
        fieldLabel: 'Periode', width: 180, store: periodDs, displayField: 'period_name', valueField: 'id',
        emptyText: '-- Semua Periode --'
    });
    var btnShow = new Ext.Button({ text: 'Tampilkan', cls: 'btn-dark' });
    var btnClearFilter = new Ext.Button({ text: 'Reset', cls: 'btn-dark' });

    var filterPanel = new Ext.Panel({
        renderTo: 'glFilterBar',
        layout: 'column',
        border: false,
        bodyStyle: 'padding:8px 0',
        defaults: { border: false,  },
        items: [
            { columnWidth: 0.35, layout: 'form', labelWidth: 60, items: fldAccount },
            { columnWidth: 0.25, layout: 'form', labelWidth: 60, items: fldPeriod },
            { columnWidth: 0.15, style: 'padding-top:2px', items: btnShow },
            { columnWidth: 0.1, style: 'padding-top:2px', items: btnClearFilter }
        ]
    });

    function loadLedger(overrideAccId, overridePerId, overrideCode) {
        var accId = (overrideAccId !== undefined) ? overrideAccId : (fldAccount.getValue() || 0);
        var perId = (overridePerId !== undefined) ? overridePerId : (fldPeriod.getValue() || 0);
        var accCode = (overrideCode !== undefined) ? overrideCode : '';

        var reqParams = { task: 'read_ledger', account_id: accId, period_id: perId };
        if (accCode) { reqParams.account_code = accCode; }

        ledgerDs.load({ params: reqParams });

        Ext.Ajax.request({
            url: CRD,
            method: 'POST',
            params: reqParams,
            success: function (response) {
                var res = Ext.util.JSON.decode(response.responseText);
                if (!res.success) { summaryDiv.innerHTML = ''; return; }
                if (res.period_fallback && typeof fldPeriod !== 'undefined') {
                    fldPeriod.clearValue();
                }
                var totDr = 0, totCr = 0, fmtN = function(v){ return Ext.util.Format.number(v || 0, '0,000.00'); };
                Ext.each(res.data || [], function(r){ totDr += parseFloat(r.debit) || 0; totCr += parseFloat(r.credit) || 0; });
                summaryDiv.innerHTML =
                    '<div class="gl-meta-group">' +
                    '<span class="gl-chip">&#128210; Akun: <b>' + Ext.util.Format.htmlEncode(res.account_label || 'Semua Akun') + '</b></span>' +
                    '<span class="gl-chip">&#128197; Periode: <b>' + Ext.util.Format.htmlEncode(res.period_name || 'Semua Periode') + '</b></span>' +
                    '<span class="gl-chip">&#128203; <b>' + (res.totalCount || 0) + '</b> Baris</span></div>' +
                    '<div class="gl-meta-group">' +
                    '<span class="gl-tot-chip" style="background:rgba(56,189,248,.12);color:#38bdf8;border:1px solid rgba(56,189,248,.3);">Total Debit: ' + fmtN(totDr) + '</span>' +
                    '<span class="gl-tot-chip" style="background:rgba(52,211,153,.12);color:#34d399;border:1px solid rgba(52,211,153,.3);">Total Kredit: ' + fmtN(totCr) + '</span></div>';
            }
        });
    }

    btnShow.on('click', function () { loadLedger(); });
    btnClearFilter.on('click', function () {
        fldAccount.clearValue();
        fldPeriod.clearValue();
        loadLedger();
    });

    // ============================================================
    // 3. Grid mutasi, dikelompokkan per akun
    // ============================================================
    let mainHeight=(maxGridHeight(document.getElementById('divMainGrid')));

    var gridMain = new Ext.grid.GridPanel({
        store: ledgerDs,
        renderTo: 'divMainGrid',
        height : mainHeight,

        stripeRows: true,
        loadMask: { msg: 'Loading Data ...' },
        view: new Ext.grid.GroupingView({
            forceFit: true,
            groupTextTpl: '<span class="gl-grp-title">&#128194; {text} <span class="gl-grp-cnt">{[values.rs.length]} mutasi</span></span>',
            hideGroupedColumn: true,
            startCollapsed: false
        }),
        colModel: new Ext.grid.ColumnModel({
            columnLines: true,
            defaults: { menuDisabled: true, resizable: false, sortable: false },
            columns: [
                { header: 'Akun', dataIndex: 'account_label', hidden: true },
                { header: 'Tanggal', dataIndex: 'journal_date', width: 90, renderer: Ext.util.Format.dateRenderer('d M Y') },
                { header: 'No. Jurnal', dataIndex: 'journal_no', width: 130, renderer: function(v){ return (v && v !== '-') ? '<span class="gl-jrnl-pill">' + Ext.util.Format.htmlEncode(v) + '</span>' : '<span style="opacity:.45;">-</span>'; } },
                { header: 'Keterangan', dataIndex: 'description', width: 250, renderer: CellWrap },
                {
                    header: 'Debit', dataIndex: 'debit', width: 110, align: 'right',
                    renderer: function (v, m, r, ri, ci) { if (!v) return '<span style="opacity:.35;">-</span>'; var cls = ci === 4 ? 'gl-num-dr' : 'gl-num-cr'; return '<span class="' + cls + '">' + Ext.util.Format.number(v, '0,000.00') + '</span>'; }
                },
                {
                    header: 'Kredit', dataIndex: 'credit', width: 110, align: 'right',
                    renderer: function (v, m, r, ri, ci) { if (!v) return '<span style="opacity:.35;">-</span>'; var cls = ci === 4 ? 'gl-num-dr' : 'gl-num-cr'; return '<span class="' + cls + '">' + Ext.util.Format.number(v, '0,000.00') + '</span>'; }
                },
                {
                    header: 'Saldo', dataIndex: 'balance', width: 120, align: 'right',
                    renderer: function (v) { var n = parseFloat(v) || 0; var cls = n < 0 ? 'gl-bal-neg' : 'gl-bal-pos'; return '<span class="' + cls + '">' + Ext.util.Format.number(n, '0,000.00') + '</span>'; }
                }
            ]
        })
    });

    document.getElementById('printData').onclick = function () {
        var accId = fldAccount.getValue() || 0;
        var perId = fldPeriod.getValue() || 0;
        window.open('../pdf/generalledger.php?account_id=' + accId + '&period_id=' + perId, 'sub', 'toolbar=no', 'location=no', 'status=no', 'directories=no', 'menubar=no');
    };

    // ============================================================
    // 3b. Dukungan Drill-Down dari Balance Sheet / Profit & Loss (?account_code=&period_id=)
    // ============================================================
    var hasDrillParams = (function () {
        var qs = window.location.search || "";
        var mCode = qs.match(/[?&]account_code=([^&]+)/);
        var mAccId = qs.match(/[?&]account_id=([^&]+)/);
        var mPerId = qs.match(/[?&]period_id=([^&]+)/);
        if (!mCode && !mAccId && !mPerId) return false;

        var targetCode = mCode ? decodeURIComponent(mCode[1]).trim() : "";
        var targetAccId = mAccId ? decodeURIComponent(mAccId[1]).trim() : "";
        var targetPerId = mPerId ? decodeURIComponent(mPerId[1]).trim() : "";

        // Langsung muat grid & summary berdasarkan parameter URL (backend resolve account_code)
        loadLedger(targetAccId ? parseInt(targetAccId, 10) : 0, targetPerId ? parseInt(targetPerId, 10) : 0, targetCode);

        // Sinkronkan tampilan ComboBox Akun setelah accountDs selesai load
        function syncAccountCombo() {
            var idx = accountDs.findBy(function (r) {
                if (targetAccId) return String(r.get("id")).trim() === targetAccId;
                return String(r.get("account_code")).trim() === targetCode;
            });
            if (idx >= 0) {
                fldAccount.setValue(accountDs.getAt(idx).get("id"));
            }
        }
        if (accountDs.getCount() > 0) { syncAccountCombo(); }
        else { accountDs.on("load", syncAccountCombo); }

        // Sinkronkan tampilan ComboBox Periode setelah periodDs selesai load
        function syncPeriodCombo() {
            if (!targetPerId) return;
            var pIdx = periodDs.findBy(function (r) {
                return String(r.get("id")).trim() === targetPerId;
            });
            if (pIdx >= 0) {
                fldPeriod.setValue(periodDs.getAt(pIdx).get("id"));
            }
        }
        if (periodDs.getCount() > 0) { syncPeriodCombo(); }
        else { periodDs.on("load", syncPeriodCombo); }

        return true;
    })();

    // ============================================================
    // 4. Auto-load semua data saat halaman dibuka tanpa parameter drill-down
    // ============================================================
    if (!hasDrillParams) { loadLedger(); }
    if (document.getElementById('popOK')) {
        document.getElementById('popOK').onclick = function () {
            document.getElementById('popWdw').style.display = 'none';
        };
    }
});
