/*
  Document      : financial_balance_sheet.js
  Description   : Balance Sheet (Neraca Keuangan) - Read-only report
  Backend       : /rab-project/dev/php-crud/balancesheetCRD.php
*/

Ext.onReady(function () {
    Ext.QuickTips.init();
    var CRD = main_url + '/php-crud/balancesheetCRD.php';

    document.getElementById("mainHeaderText").innerHTML = "Balance <em>Sheet</em>";

    ['addData', 'editData', 'deleteData'].forEach(function (id) {
        var el = document.getElementById(id);
        if (el) el.style.display = 'none';
    });

    // 0. Container filter & report
    var gridContainer = document.getElementById('divMainGrid');
    var filterBarDiv = document.createElement('div');
    filterBarDiv.id = 'bsFilterBar';
    filterBarDiv.style.padding = '0 10px';

    var reportDiv = document.createElement('div');
    reportDiv.id = 'bsReportContainer';
    reportDiv.className = 'rpt';

    if (gridContainer && gridContainer.parentNode) {
        gridContainer.parentNode.insertBefore(filterBarDiv, gridContainer);
        gridContainer.parentNode.insertBefore(reportDiv, gridContainer);
    }

    // 1. Store Periode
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
                if (store.getCount() > 0 && !fldPeriod.getValue()) {
                    fldPeriod.setValue(pickDefaultPeriod(store));     // [DEFAULT-PERIOD]
                    loadBalanceSheet();
                }
            }
        }
    });
    periodDs.load();

    // 2. Filter Bar
    var fldPeriod = new myComboField({
        fieldLabel: 'Periode', width: 220, store: periodDs, displayField: 'period_name', valueField: 'id', allowBlank: false
    });
    var btnShow = new Ext.Button({ text: 'Tampilkan', cls: 'btn-dark' });

    var filterPanel = new Ext.Panel({
        renderTo: 'bsFilterBar',
        layout: 'column',
        border: false,
        bodyStyle: 'padding:8px 0',
        defaults: { border: false,  },
        items: [
            { columnWidth: 0.35, layout: 'form', labelWidth: 60, items: fldPeriod },
            { columnWidth: 0.15, style: 'padding-top:2px', items: btnShow }
        ]
    });

    // [SCROLL][NEW] Tinggi kontainer report = sisa tinggi layar di bawahnya, sehingga scrollbar muncul bila isi lebih panjang
    function fitReport() {
        var top = reportDiv.getBoundingClientRect().top;
        var h = (window.innerHeight || document.documentElement.clientHeight) - top - 20;
        reportDiv.style.maxHeight = Math.max(h, 200) + 'px';
    }
    window.onresize = fitReport;

    function loadBalanceSheet() {
        var perId = fldPeriod.getValue();
        if (!perId) {
            document.getElementById('popWdwTxt').innerHTML = 'Pilih periode terlebih dahulu.';
            document.getElementById('popWdw').style.display = 'block';
            return;
        }

        Ext.Ajax.request({
            url: CRD,
            method: 'POST',
            params: { task: 'read_balance_sheet', period_id: perId },
            success: function (response) {
                var res = Ext.util.JSON.decode(response.responseText);
                if (!res.success) {
                    reportDiv.innerHTML = '<div >' + (res.message || 'Gagal memuat data.') + '</div>';
                    return;
                }
                renderBSView(res);
            }
        });
    }

    function renderBSView(res) {
        var enc = Ext.util.Format.htmlEncode;
        var fmt = function (v) { return Ext.util.Format.number(v || 0, '0,000.00'); };
        var selisih = (parseFloat(res.total_asset) || 0) - (parseFloat(res.total_liability_equity) || 0);
        var status = res.is_balanced ? 'BALANCE ✓' : 'TIDAK BALANCE ✗ (selisih ' + fmt(selisih) + ')';

        // Akun induk (kode berakhiran 000) tampil sebagai judul kelompok; akun bersaldo nol disembunyikan
        var rowsHtml = function (rows) {
            var h = '';
            Ext.each(rows, function (r) {
                var code = String(r.account_code), val = parseFloat(r.balance) || 0;
                var group = /000$/.test(code);
                if (!group && val === 0) return;
                var perParam = fldPeriod.getValue() ? '&period_id=' + encodeURIComponent(fldPeriod.getValue()) : '';
                var glHref = 'router?id=125&account_code=' + encodeURIComponent(code) + perParam;
                var nameCell = group ? enc(r.account_name) : '<a class="gl-drill-link" href="' + glHref + '" target="_blank" title="Klik untuk melihat mutasi akun di General Ledger">' + enc(r.account_name) + ' <span class="gl-drill-icon">↗</span></a>';
                var codeCell = group ? enc(code) : '<a class="gl-drill-link" href="' + glHref + '" target="_blank" title="Lihat mutasi di General Ledger">' + enc(code) + '</a>';
                h += '<tr' + (group ? ' class="rpt-group"' : ' class="rpt-drill-row"') + '><td class="rpt-code">' + codeCell + '</td><td>' + nameCell +
                     '</td><td class="rpt-num' + (val < 0 ? ' rpt-neg' : '') + '">' + (group && val === 0 ? '' : fmt(val)) + '</td></tr>';
            });
            return h;
        };
        var section = function (title, rows, label, total) {
            return '<div class="rpt-card"><h3 class="rpt-title">' + title + '</h3><table>' + rowsHtml(rows) +
                   '<tr class="rpt-sum"><td colspan="2">' + label + '</td><td class="rpt-num">' + fmt(total) + '</td></tr></table></div>';
        };
        var total = function (label, v) { return '<div><span class="rpt-sub">' + label + '</span><b>' + fmt(v) + '</b></div>'; };

        reportDiv.innerHTML =
            '<div class="rpt-card rpt-head"><div><h2 class="rpt-title">Neraca Keuangan</h2><div class="rpt-sub">Per tanggal ' +
                enc(res.as_of_date) + ', periode ' + enc(res.period_name) + '. Akun bersaldo nol disembunyikan.</div></div>' +
                '<span class="rpt-badge' + (res.is_balanced ? '' : ' is-bad') + '">' + status + '</span></div>' +
            '<div class="rpt-card rpt-totals">' + total('Total aset', res.total_asset) + total('Total liabilitas', res.total_liability) +
                total('Total ekuitas', res.total_equity) + '</div>' +
            '<div class="rpt-cols"><div>' + section('Aset', res.assets, 'Total aset', res.total_asset) + '</div><div>' +
                section('Liabilitas', res.liabilities, 'Total liabilitas', res.total_liability) +
                section('Ekuitas', res.equities, 'Total ekuitas', res.total_equity) +
                '<div class="rpt-card"><table><tr class="rpt-sum"><td>Total liabilitas dan ekuitas</td><td class="rpt-num">' +
                fmt(res.total_liability_equity) + '</td></tr></table></div></div></div>';
        fitReport();     // [SCROLL] hitung ulang tinggi maksimum setelah isi berubah
    }

    btnShow.on('click', loadBalanceSheet);

    document.getElementById('printData').onclick = function () {
        var perId = fldPeriod.getValue();
        if (!perId) {
            document.getElementById('popWdwTxt').innerHTML = 'Pilih periode terlebih dahulu.';
            document.getElementById('popWdw').style.display = 'block';
            return;
        }
        window.open('../pdf/balancesheet.php?period_id=' + perId, '_blank', 'width=900,height=800,scrollbars=yes,resizable=yes');     // [PRINT-BS] argumen fitur window.open dijadikan satu string (sebelumnya terpisah & diabaikan)
    };

    if (document.getElementById('popOK')) {
        document.getElementById('popOK').onclick = function () {
            document.getElementById('popWdw').style.display = 'none';
        };
    }
});


