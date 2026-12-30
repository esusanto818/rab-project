/*
  Document      : trialbalance.js
  Description   : Trial Balance - Rekap saldo semua akun per periode,
                   dengan indikator total Debit = Kredit.
  Backend       : /rab-project/dev/php-crud/trialbalanceCRD.php
*/

Ext.onReady(function () {
    Ext.QuickTips.init();
    document.getElementById("mainHeaderText").innerHTML = "Trial <em>Balance</em>";
    var CRD = main_url + '/php-crud/trialbalanceCRD.php';

    ['addData', 'editData', 'deleteData'].forEach(function (id) {
        var el = document.getElementById(id);
        if (el) el.style.display = 'none';
    });

    // [FIX-BTN][NEW] CSS khusus halaman ini: menimpa style tema yang merusak tombol Tampilkan & ikon Refresh
    Ext.util.CSS.removeStyleSheet('tbFixCss');
    Ext.util.CSS.createStyleSheet(
        '#tbBtnShow{display:inline-block !important;width:120px !important;height:30px !important;margin:0 !important;padding:0 !important;' +
        'border:1px solid #29b6f6 !important;border-radius:6px !important;background:#0288d1 !important;box-shadow:none !important;' +
        'color:#fff !important;font:bold 12px/28px Arial,sans-serif !important;cursor:pointer;}' +
        '#tbBtnShow:hover{background:#039be5 !important;}' +
        '#tbBtnShow:focus-visible{outline:2px solid #fff !important;outline-offset:2px;}' +
        '#divMainGrid .x-toolbar .x-tbar-loading{width:16px !important;height:16px !important;border:0 !important;box-shadow:none !important;' +
        'background:transparent url("data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'%23cfe3f5\' stroke-width=\'2.4\' stroke-linecap=\'round\' stroke-linejoin=\'round\'%3E%3Cpath d=\'M20 11a8 8 0 1 0-2.3 6.3M20 4v7h-7\'/%3E%3C/svg%3E") no-repeat center / 16px 16px !important;}',
        'tbFixCss'
    );

    // ============================================================
    // 0. Buat elemen filter bar & summary secara dinamis
    // ============================================================
    var gridContainer = document.getElementById('divMainGrid');
    var filterBarDiv = document.createElement('div');
    filterBarDiv.id = 'tbFilterBar';
    filterBarDiv.style.padding = '0 10px';
    var summaryDiv = document.createElement('div');
    summaryDiv.id = 'tbSummary';
    summaryDiv.style.cssText = 'padding:8px 12px; font-size:13px; margin:0 10px 10px 10px; border-radius:4px;';
    if (gridContainer && gridContainer.parentNode) {
        gridContainer.parentNode.insertBefore(filterBarDiv, gridContainer);
        gridContainer.parentNode.insertBefore(summaryDiv, gridContainer);
    }

    // ============================================================
    // 1. Field definitions & stores
    // ============================================================
    var tbField = [
        { name: 'account_code' }, { name: 'account_name' }, { name: 'account_type' },
        { name: 'debit', type: 'float' }, { name: 'credit', type: 'float' }
    ];

    // [DEFAULT-PERIOD][NEW] Periode default = periode yang memuat tanggal hari ini; bila tidak ada -> periode terbaru (baris pertama)
    function pickDefaultPeriod(store) {
        var d = new Date(), m = d.getMonth() + 1, day = d.getDate();
        var today = d.getFullYear() + '-' + (m < 10 ? '0' + m : m) + '-' + (day < 10 ? '0' + day : day);
        var idx = store.findBy(function (r) { return r.get('start_date') <= today && today <= r.get('end_date'); });
        return store.getAt(idx >= 0 ? idx : 0).get('id');
    }

    var periodField = [{ name: 'id' }, { name: 'period_name' }, { name: 'start_date' }, { name: 'end_date' }];
    var periodDs = new Ext.data.Store({
        url: CRD,
        baseParams: { task: 'read_periods' },
        reader: new Ext.data.JsonReader({ root: 'data', idProperty: 'id' }, periodField),
        listeners: {
            load: function (store) {
                // [DEFAULT-PERIOD] Auto-pilih periode yang memuat hari ini (bila tidak ada: periode terbaru)
                if (store.getCount() > 0 && !fldPeriod.getValue()) {
                    fldPeriod.setValue(pickDefaultPeriod(store));
                    loadTrialBalance();
                }
            }
        }
    });
    periodDs.load();

    var tbDs = new Ext.data.Store({
        url: CRD,
        reader: new Ext.data.JsonReader({ root: 'data', totalProperty: 'totalCount' }, tbField)
    });

    // ============================================================
    // 2. Filter bar
    // ============================================================
    var fldPeriod = new myComboField({
        fieldLabel: 'Periode', width: 200, store: periodDs, displayField: 'period_name', valueField: 'id', allowBlank: false
    });
    var fldHideZero = new Ext.form.Checkbox({ boxLabel: 'Sembunyikan saldo nol', checked: true });
    // [FIX-BTN] <button> biasa, bukan Ext.Button (markup tabel Ext.Button bentrok dengan class btn-dark)
    var btnShow = new Ext.BoxComponent({ autoEl: { tag: 'button', type: 'button', id: 'tbBtnShow', html: 'Tampilkan' } });

    var filterPanel = new Ext.Panel({
        renderTo: 'tbFilterBar',
        layout: 'column',
        border: false,
        bodyStyle: 'padding:8px 0',
        defaults: { border: false,  },
        items: [
            { width: 290, layout: 'form', labelWidth: 60, items: fldPeriod },
            { width: 180, style: 'padding-top:4px', items: fldHideZero },
            { width: 130, items: btnShow }
        ]
    });

    // [FIT-GRID][NEW] Tinggi grid = sisa tinggi layar di bawah posisi grid (setelah filter bar & summary), sisakan ruang
    //                 untuk toolbar paging di bawah agar tidak terpotong. gridMain dibuat di bawah (dipakai setelah ada).
    function fitGrid() {
        if (typeof gridMain === 'undefined' || !gridMain || !gridMain.rendered) return;
        var top = gridContainer.getBoundingClientRect().top;
        var h = (window.innerHeight || document.documentElement.clientHeight) - top - 24;
        gridMain.setHeight(Math.max(h, 220));
    }
    window.onresize = fitGrid;

    function loadTrialBalance() {
        var perId = fldPeriod.getValue();
        if (!perId) return;

        Ext.Ajax.request({
            url: CRD,
            method: 'POST',
            params: { task: 'read_trial_balance', period_id: perId },
            failure: function () {
                summaryDiv.innerHTML = 'Gagal memuat data. Coba klik Tampilkan lagi.';
                enableRefresh();
            },
            success: function (response) {
                var res = Ext.util.JSON.decode(response.responseText);
                if (!res.success) {
                    summaryDiv.innerHTML = res.message || 'Gagal memuat data.';
                    enableRefresh();
                    return;
                }

                var rows = res.data;
                if (fldHideZero.getValue()) {
                    rows = rows.filter(function (r) { return r.debit != 0 || r.credit != 0; });
                }
                var reader = tbDs.reader;
                tbDs.loadData({ data: rows, totalCount: rows.length }, false);

                var balanceText = res.is_balance ? 'BALANCE ✓' : 'TIDAK BALANCE ✗';
                var badgeCls = res.is_balance ? 'tb-kpi-status is-ok' : 'tb-kpi-status is-err';
                var gridStateCls = res.is_balance ? 'tb-kpi-grid is-balance' : 'tb-kpi-grid is-unbalanced';
                summaryDiv.className = 'tb-kpi-strip';
                summaryDiv.style.cssText = 'margin: 0 10px 12px 10px;';
                summaryDiv.innerHTML =
                    '<table class="' + gridStateCls + '" width="100%" cellspacing="10" cellpadding="0"><tr>' +
                    '<td class="tb-kpi-box" width="28%"><div class="tb-kpi-label">PERIODE LAPORAN</div><div class="tb-kpi-val">' + Ext.util.Format.htmlEncode(res.period_name) + '</div><div class="tb-kpi-sub">Per tanggal ' + Ext.util.Format.htmlEncode(res.as_of_date) + '</div></td>' +
                    '<td class="tb-kpi-box" width="26%"><div class="tb-kpi-label">TOTAL DEBIT</div><div class="tb-kpi-val tb-num">' + Ext.util.Format.number(res.total_debit, '0,000.00') + '</div><div class="tb-kpi-sub">Mutasi &amp; saldo debit</div></td>' +
                    '<td class="tb-kpi-box" width="26%"><div class="tb-kpi-label">TOTAL KREDIT</div><div class="tb-kpi-val tb-num">' + Ext.util.Format.number(res.total_credit, '0,000.00') + '</div><div class="tb-kpi-sub">Mutasi &amp; saldo kredit</div></td>' +
                    '<td class="tb-kpi-box tb-kpi-status-wrap" width="20%"><div class="tb-kpi-label">STATUS NERACA</div><div class="' + badgeCls + '">' + balanceText + '</div></td>' +
                    '</tr></table>';
                fitGrid();     // [FIT-GRID] summary mengubah posisi grid -> sesuaikan tinggi
            }
        });
    }

    function enableRefresh() {
        var bar = gridMain && gridMain.getBottomToolbar();
        if (bar && bar.refresh) bar.refresh.enable();
    }

    // [FIX-REFRESH][NEW] Refresh di paging memanggil tbDs.load() tanpa task/period_id -> alihkan ke loadTrialBalance
    tbDs.on('beforeload', function () {
        loadTrialBalance();
        return false;
    });

    Ext.get('tbBtnShow').on('click', loadTrialBalance);
    fldHideZero.on('check', loadTrialBalance);

    // ============================================================
    // 3. Grid Trial Balance
    // ============================================================
    let mainHeight=(maxGridHeight(document.getElementById('divMainGrid')));

    var gridMain = new stdGridPaging({
        store: tbDs,
        renderTo: 'divMainGrid',
        height : mainHeight,

        columns: [
            { header: 'Kode Akun', dataIndex: 'account_code', width: 100, renderer: CellWrap },
            { header: 'Nama Akun', dataIndex: 'account_name', width: 260, renderer: CellWrap },
            { header: 'Tipe', dataIndex: 'account_type', width: 100, renderer: function (v) { return v ? v.charAt(0).toUpperCase() + v.slice(1) : ''; } },
            {
                header: 'Debit', dataIndex: 'debit', width: 140, align: 'right',
                renderer: function (v) { return v ? Ext.util.Format.number(v, '0,000.00') : ''; }
            },
            {
                header: 'Kredit', dataIndex: 'credit', width: 140, align: 'right',
                renderer: function (v) { return v ? Ext.util.Format.number(v, '0,000.00') : ''; }
            }
        ],
        pageSize: 500,
        pageStore: tbDs
    });
    fitGrid();     // [FIT-GRID] tinggi awal sesuai layar

    document.getElementById('printData').onclick = function () {
        var perId = fldPeriod.getValue();
        if (!perId) {
            document.getElementById('popWdwTxt').innerHTML = 'Pilih periode terlebih dahulu.';
            document.getElementById('popWdw').style.display = 'block';
            return;
        }
        window.open('../pdf/trialbalance.php?period_id=' + perId, 'sub', 'toolbar=no', 'location=no', 'status=no', 'directories=no', 'menubar=no');
    };
       document.getElementById('popOK').onclick = function () {
        document.getElementById('popWdw').style.display = 'none';

    }
});