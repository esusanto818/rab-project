/*
  Document      : profitloss.js
  Description   : Profit & Loss (Laporan Rugi Laba) - Read-only report.
                  Kolom ganda: "Periode Ini" (mutasi dalam periode) dan "Kumulatif s/d Periode" (dari awal s/d akhir periode).
                  Periode default = periode yang memuat tanggal hari ini.
  Backend       : /rab-project/dev/php-crud/profitlossCRD.php
  CATATAN       : File ini disusun ulang mengikuti pola balancesheet.js dan tampilan layar Profit & Loss sebelumnya.
*/

Ext.onReady(function () {
    Ext.QuickTips.init();
    var CRD = main_url + '/php-crud/profitlossCRD.php';

    document.getElementById("mainHeaderText").innerHTML = "Profit &amp; <em>Loss</em>";

    ['addData', 'editData', 'deleteData'].forEach(function (id) {
        var el = document.getElementById(id);
        if (el) el.style.display = 'none';
    });

    // 0. Container filter & report
    var gridContainer = document.getElementById('divMainGrid');
    var filterBarDiv = document.createElement('div');
    filterBarDiv.id = 'plFilterBar';
    filterBarDiv.style.padding = '0 10px';

    var reportDiv = document.createElement('div');
    reportDiv.id = 'plReportContainer';
    reportDiv.className = 'report-shell';

    if (gridContainer && gridContainer.parentNode) {
        gridContainer.parentNode.insertBefore(filterBarDiv, gridContainer);
        gridContainer.parentNode.insertBefore(reportDiv, gridContainer);
    }

    // Tinggi kontainer report = sisa tinggi layar (scrollbar muncul bila isi lebih panjang)
    function fitReport() {
        var top = reportDiv.getBoundingClientRect().top;
        var h = (window.innerHeight || document.documentElement.clientHeight) - top - 20;
        reportDiv.style.maxHeight = Math.max(h, 200) + 'px';
    }
    window.onresize = fitReport;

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
                    loadProfitLoss();
                }
            },
            exception: function () {
                reportDiv.innerHTML = '<div >Gagal memuat daftar periode.</div>';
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
        renderTo: 'plFilterBar',
        layout: 'column',
        border: false,
        bodyStyle: 'padding:8px 0',
        defaults: { border: false,  },
        items: [
            { columnWidth: 0.35, layout: 'form', labelWidth: 60, items: fldPeriod },
            { columnWidth: 0.15, style: 'padding-top:2px', items: btnShow }
        ]
    });

    function loadProfitLoss() {
        var perId = fldPeriod.getValue();
        if (!perId) {
            document.getElementById('popWdwTxt').innerHTML = 'Pilih periode terlebih dahulu.';
            document.getElementById('popWdw').style.display = 'block';
            return;
        }

        Ext.Ajax.request({
            url: CRD,
            method: 'POST',
            params: { task: 'read_profit_loss', period_id: perId },
            success: function (response) {
                var res;
                try { res = Ext.util.JSON.decode(response.responseText); }
                catch (e) { reportDiv.innerHTML = '<div >Respons server tidak valid.</div>'; return; }
                if (!res.success) {
                    reportDiv.innerHTML = '<div >' + (res.message || 'Gagal memuat data.') + '</div>';
                    return;
                }
                renderPLView(res);
            },
            failure: function () {
                reportDiv.innerHTML = '<div >Gagal menghubungi server.</div>';
            }
        });
    }

    function renderPLView(res) {
        var fmt = function (val) { return Ext.util.Format.number(val || 0, '0,000.00'); };
        var enc = Ext.util.Format.htmlEncode;
        var rev = parseFloat(res.total_revenue) || 0, exp = parseFloat(res.total_expense) || 0, net = parseFloat(res.net_profit_loss) || 0;
        var marginPct = rev > 0 ? ((net / rev) * 100).toFixed(1) + '%' : '-';

        function fmtCell(v, isExp) {
            var n = parseFloat(v) || 0;
            if (Math.abs(n) < 0.005) return '<span class="pl-zero">0.00</span>';
            var cls = isExp ? 'pl-num-neg' : 'pl-num-pos';
            return '<span class="' + cls + '">' + fmt(n) + '</span>';
        }

        function section(title, accent, items, totalLabel, total, totalCum, isExp) {
            var h = '<div class="pl-sec-card"><h3 class="pl-sec-title" style="color:' + accent + ';">' + title + '</h3>' +
                    '<table class="pl-tbl"><thead><tr>' +
                    '<th align="left" width="100">Kode</th><th align="left">Nama Akun</th>' +
                    '<th align="right" width="180">Periode Ini</th><th align="right" width="200">Kumulatif s/d Periode</th>' +
                    '</tr></thead><tbody>';
            Ext.each(items, function (a) {
                var perParam = fldPeriod.getValue() ? '&period_id=' + encodeURIComponent(fldPeriod.getValue()) : '';
                var glHref = 'router?id=125&account_code=' + encodeURIComponent(a.account_code) + perParam;
                var isHdr = String(a.account_code || '').slice(-3) === '000';
                var nameHtml = isHdr ? '<strong>' + enc(a.account_name) + '</strong>' : enc(a.account_name);
                h += '<tr class="rpt-drill-row"' + (isHdr ? ' style="background:rgba(148,163,184,0.06);"' : '') + '>' +
                     '<td><a class="gl-drill-link" href="' + glHref + '" target="_blank"><span class="pl-code-chip">' + enc(a.account_code) + '</span></a></td>' +
                     '<td><a class="gl-drill-link" href="' + glHref + '" target="_blank">' + nameHtml + ' <span class="gl-drill-icon">&#8599;</span></a></td>' +
                     '<td align="right">' + fmtCell(a.amount, isExp) + '</td>' +
                     '<td align="right">' + fmtCell(a.amount_cum, isExp) + '</td></tr>';
            });
            h += '</tbody><tfoot><tr style="font-weight:700;font-size:14.5px;border-top:2px solid rgba(148,163,184,.25);">' +
                 '<td colspan="2" style="padding:10px;">' + totalLabel + '</td>' +
                 '<td align="right" style="padding:10px;">' + fmtCell(total, isExp) + '</td>' +
                 '<td align="right" style="padding:10px;">' + fmtCell(totalCum, isExp) + '</td></tr></tfoot></table></div>';
            return h;
        }

        var isProfit = net >= 0;
        var netBg = isProfit ? 'background:rgba(52,211,153,.12);border:1px solid rgba(52,211,153,.38);' : 'background:rgba(248,113,113,.12);border:1px solid rgba(248,113,113,.38);';
        var netCol = isProfit ? '#34d399' : '#f87171';

        var html = '<div style="text-align:center;margin-bottom:6px;"><h2 style="margin:0;font-size:20px;font-weight:700;letter-spacing:.05em;">LAPORAN RUGI LABA</h2>' +
                   '<div style="font-size:12.5px;color:var(--text-sub,#94a3b8);margin-top:3px;">Periode: <b>' + enc(res.period_name) + '</b> (' + enc(res.start_date) + ' s/d ' + enc(res.end_date) + ')</div></div>' +
                   '<div class="pl-kpi-grid">' +
                   '<div class="pl-kpi-card" style="border-left:4px solid #38bdf8;"><div class="pl-kpi-lbl">Total Pendapatan (Periode Ini)</div><div class="pl-kpi-val" style="color:#38bdf8;">Rp ' + fmt(rev) + '</div></div>' +
                   '<div class="pl-kpi-card" style="border-left:4px solid #fbbf24;"><div class="pl-kpi-lbl">Total Beban / Biaya (Periode Ini)</div><div class="pl-kpi-val" style="color:#fbbf24;">Rp ' + fmt(exp) + '</div></div>' +
                   '<div class="pl-kpi-card" style="border-left:4px solid ' + netCol + ';"><div class="pl-kpi-lbl">' + (isProfit ? 'Laba Bersih' : 'Rugi Bersih') + ' (Margin: ' + marginPct + ')</div><div class="pl-kpi-val" style="color:' + netCol + ';">Rp ' + fmt(net) + '</div></div>' +
                   '</div>';

        if (res.total_revenue_cum === undefined) {
            html += '<div style="padding:8px 10px;margin-bottom:8px;">Kolom kumulatif belum tersedia pada profitlossCRD.php.</div>';
        }
        html += section('&#128200; Pendapatan', '#38bdf8', res.revenues, 'TOTAL PENDAPATAN', res.total_revenue, res.total_revenue_cum, false);
        html += section('&#128184; Beban / Biaya', '#fbbf24', res.expenses, 'TOTAL BEBAN', res.total_expense, res.total_expense_cum, true);
        html += '<div class="pl-net-box" style="' + netBg + '">' +
                '<div style="font-size:16px;color:' + netCol + ';">' + (isProfit ? 'LABA BERSIH' : 'RUGI BERSIH') + '</div>' +
                '<div style="display:flex;gap:28px;font-family:monospace;font-size:16px;">' +
                '<div><span style="font-size:11px;display:block;color:var(--text-sub,#94a3b8);font-family:sans-serif;">PERIODE INI</span><span style="color:' + netCol + ';">Rp ' + fmt(net) + '</span></div>' +
                '<div><span style="font-size:11px;display:block;color:var(--text-sub,#94a3b8);font-family:sans-serif;">KUMULATIF S/D PERIODE</span><span style="color:' + netCol + ';">Rp ' + fmt(res.net_profit_loss_cum) + '</span></div>' +
                '</div></div>';

        reportDiv.innerHTML = html;
        fitReport();
    }

        btnShow.on('click', loadProfitLoss);

    document.getElementById('printData').onclick = function () {
        var perId = fldPeriod.getValue();
        if (!perId) {
            document.getElementById('popWdwTxt').innerHTML = 'Pilih periode terlebih dahulu.';
            document.getElementById('popWdw').style.display = 'block';
            return;
        }
        window.open('../pdf/profitloss.php?period_id=' + perId, '_blank', 'width=900,height=800,scrollbars=yes,resizable=yes');
    };

    if (document.getElementById('popOK')) {
        document.getElementById('popOK').onclick = function () {
            document.getElementById('popWdw').style.display = 'none';
        };
    }
});