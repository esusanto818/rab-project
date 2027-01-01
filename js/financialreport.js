Ext.onReady(function () {
    Ext.QuickTips.init();
    var CRD = main_url + '/php-crud/financialreportCRD.php', lastData = null;
    document.getElementById("mainHeaderText").innerHTML = "Financial <em>Report</em>";
    ['addData', 'editData', 'deleteData'].forEach(function (id) { var el = document.getElementById(id); if (el) el.style.display = 'none'; });
    var gc = document.getElementById('divMainGrid');
    if (gc) gc.style.display = 'none';
    var wrap = document.createElement('div');
    wrap.className = 'fr-wrap';
    wrap.innerHTML = '<div class="fr-filter-card"><div id="frFilterBar" style="flex:1;"></div>' +
        '<label style="display:flex;align-items:center;gap:6px;font-size:12px;color:#94a3b8;cursor:pointer;">' +
        '<input type="checkbox" id="frHideZero" checked /> Sembunyikan saldo nol</label></div>' +
        '<div id="frKpiBar" class="fr-kpi-grid"></div>' +
        '<div class="fr-cols"><div id="frBalanceSheet" class="fr-card"></div><div id="frIncomeStatement" class="fr-card"></div></div>';
    if (gc && gc.parentNode) gc.parentNode.insertBefore(wrap, gc);

    function pickPeriod(st) {
        var d = new Date(), m = d.getMonth() + 1, day = d.getDate();
        var t = d.getFullYear() + '-' + (m < 10 ? '0' + m : m) + '-' + (day < 10 ? '0' + day : day);
        var idx = st.findBy(function (r) { return r.get('start_date') <= t && t <= r.get('end_date'); });
        return st.getAt(idx >= 0 ? idx : 0).get('id');
    }
    var periodDs = new Ext.data.Store({
        url: CRD, baseParams: { task: 'read_periods' },
        reader: new Ext.data.JsonReader({ root: 'data', idProperty: 'id' }, [{ name: 'id' }, { name: 'period_name' }, { name: 'start_date' }, { name: 'end_date' }]),
        listeners: { load: function (st) { if (st.getCount() > 0 && !fldPeriod.getValue()) { fldPeriod.setValue(pickPeriod(st)); loadReport(); } } }
    });
    periodDs.load();
    var fldPeriod = new myComboField({ fieldLabel: 'Periode', width: 220, store: periodDs, displayField: 'period_name', valueField: 'id', allowBlank: false });
    var btnShow = new Ext.Button({ text: 'Tampilkan', cls: 'btn-dark', handler: loadReport });
    new Ext.Panel({ renderTo: 'frFilterBar', layout: 'column', border: false, bodyStyle: 'background:transparent;', defaults: { border: false, bodyStyle: 'background:transparent;' },
        items: [{ columnWidth: 0.45, layout: 'form', labelWidth: 60, items: fldPeriod }, { columnWidth: 0.2, style: 'padding-top:2px;', items: btnShow }] });
    document.getElementById('frHideZero').onchange = function () { if (lastData) renderAll(lastData); };
    function fmt(v) { return Ext.util.Format.number(v || 0, '0,000.00'); }
    function esc(v) { return Ext.util.Format.htmlEncode(v == null ? '' : String(v)); }
    function hz() { return document.getElementById('frHideZero').checked; }
    window.frOpenGl = function (id) { if (id) window.open('router?id=125&account_id=' + encodeURIComponent(id) + '&period_id=' + encodeURIComponent(fldPeriod.getValue() || ''), '_blank'); };

    function renderKpi(bs, is) {
        var niP = parseFloat(is.net_income_period || 0), niY = parseFloat(is.net_income_ytd || 0), col = niY >= 0 ? '#34d399' : '#fb7185';
        document.getElementById('frKpiBar').innerHTML =
            '<div class="fr-kpi"><div class="fr-kpi-lbl">Total Aset</div><div class="fr-kpi-val" style="color:#38bdf8;">' + fmt(bs.asset_total) + '</div><div class="fr-kpi-sub">Posisi akhir periode</div></div>' +
            '<div class="fr-kpi"><div class="fr-kpi-lbl">Liabilitas + Ekuitas</div><div class="fr-kpi-val">' + fmt((bs.liability_total || 0) + (bs.equity_total || 0)) + '</div><div class="fr-kpi-sub" style="color:' + (bs.is_balance ? '#34d399' : '#fb7185') + ';font-weight:700;">' + (bs.is_balance ? 'BALANCE &#10003;' : 'TIDAK BALANCE &#10007;') + '</div></div>' +
            '<div class="fr-kpi"><div class="fr-kpi-lbl">Pendapatan (YTD)</div><div class="fr-kpi-val" style="color:#38bdf8;">' + fmt(is.revenue_total_ytd) + '</div><div class="fr-kpi-sub">Periode ini: ' + fmt(is.revenue_total) + '</div></div>' +
            '<div class="fr-kpi"><div class="fr-kpi-lbl">' + (niY >= 0 ? 'Laba Bersih (YTD)' : 'Rugi Bersih (YTD)') + '</div><div class="fr-kpi-val" style="color:' + col + ';">' + fmt(Math.abs(niY)) + '</div><div class="fr-kpi-sub">Periode ini: ' + fmt(niP) + '</div></div>';
    }
    function accRows(items) {
        var f = (items || []).filter(function (it) { return !hz() || Math.abs(parseFloat(it.balance !== undefined ? it.balance : it.amount) || 0) > 0.004; });
        if (!f.length) return '<tr><td colspan="2" style="padding:8px 18px;color:#64748b;font-style:italic;">Tidak ada saldo aktif.</td></tr>';
        return f.map(function (it) {
            var v = it.balance !== undefined ? it.balance : it.amount, aid = it.account_id || it.id || '';
            return '<tr class="fr-acc-row" title="Klik untuk melihat Buku Besar (GL)" onclick="window.frOpenGl(\'' + esc(aid) + '\')"><td style="padding-left:18px;"><span class="fr-acc-code">' + esc(it.account_code) + '</span>' + esc(it.account_name) + '</td><td style="text-align:right;">' + fmt(v) + '</td></tr>';
        }).join('');
    }
    function isRows(items) {
        var f = (items || []).filter(function (it) { return !hz() || Math.abs(parseFloat(it.amount) || 0) > 0.004 || Math.abs(parseFloat(it.amount_ytd) || 0) > 0.004; });
        if (!f.length) return '<tr><td colspan="3" style="padding:8px 18px;color:#64748b;font-style:italic;">Tidak ada mutasi.</td></tr>';
        return f.map(function (it) {
            var aid = it.account_id || it.id || '';
            return '<tr class="fr-acc-row" title="Klik untuk melihat Buku Besar (GL)" onclick="window.frOpenGl(\'' + esc(aid) + '\')"><td style="padding-left:18px;"><span class="fr-acc-code">' + esc(it.account_code) + '</span>' + esc(it.account_name) + '</td><td style="text-align:right;">' + fmt(it.amount) + '</td><td style="text-align:right;">' + fmt(it.amount_ytd) + '</td></tr>';
        }).join('');
    }
    function renderAll(res) {
        var bs = res.balance_sheet, is = res.income_statement, niY = parseFloat(is.net_income_ytd || 0), col = niY >= 0 ? '#34d399' : '#fb7185';
        renderKpi(bs, is);
        document.getElementById('frBalanceSheet').innerHTML =
            '<div class="fr-card-hdr"><h3 class="fr-card-title">NERACA (BALANCE SHEET)</h3>' + (bs.is_balance ? '<span class="fr-badge-ok">BALANCE &#10003;</span>' : '<span class="fr-badge-err">TIDAK BALANCE &#10007;</span>') + '</div>' +
            '<table class="fr-table"><tr class="fr-sec-row"><td colspan="2">Aset</td></tr>' + accRows(bs.asset) +
            '<tr class="fr-sub-row"><td>Total Aset</td><td style="text-align:right;color:#38bdf8;">' + fmt(bs.asset_total) + '</td></tr><tr class="fr-spacer"><td colspan="2"></td></tr>' +
            '<tr class="fr-sec-row"><td colspan="2">Liabilitas</td></tr>' + accRows(bs.liability) +
            '<tr class="fr-sub-row"><td>Total Liabilitas</td><td style="text-align:right;">' + fmt(bs.liability_total) + '</td></tr><tr class="fr-spacer"><td colspan="2"></td></tr>' +
            '<tr class="fr-sec-row"><td colspan="2">Ekuitas</td></tr>' + accRows(bs.equity) +
            '<tr class="fr-acc-row"><td style="padding-left:18px;">Laba (Rugi) Kumulatif s/d Periode Ini</td><td style="text-align:right;color:#34d399;">' + fmt(bs.net_income_cumulative) + '</td></tr>' +
            '<tr class="fr-sub-row"><td>Total Ekuitas</td><td style="text-align:right;">' + fmt(bs.equity_total) + '</td></tr><tr class="fr-spacer"><td colspan="2"></td></tr>' +
            '<tr class="fr-grand-row"><td>Total Liabilitas + Ekuitas</td><td style="text-align:right;">' + fmt((bs.liability_total || 0) + (bs.equity_total || 0)) + '</td></tr></table>';
        document.getElementById('frIncomeStatement').innerHTML =
            '<div class="fr-card-hdr"><h3 class="fr-card-title">LAPORAN LABA RUGI</h3><span style="font-size:11px;color:#94a3b8;">Klik akun &rarr; GL</span></div>' +
            '<table class="fr-table"><colgroup><col/><col style="width:130px"/><col style="width:150px"/></colgroup>' +
            '<tr class="fr-sec-row"><td>Pendapatan</td><td style="text-align:right;">Periode Ini</td><td style="text-align:right;">Tahun Berjalan (YTD)</td></tr>' + isRows(is.revenue) +
            '<tr class="fr-sub-row"><td>Total Pendapatan</td><td style="text-align:right;">' + fmt(is.revenue_total) + '</td><td style="text-align:right;">' + fmt(is.revenue_total_ytd) + '</td></tr><tr class="fr-spacer"><td colspan="3"></td></tr>' +
            '<tr class="fr-sec-row"><td>Beban</td><td style="text-align:right;">Periode Ini</td><td style="text-align:right;">Tahun Berjalan (YTD)</td></tr>' + isRows(is.expense) +
            '<tr class="fr-sub-row"><td>Total Beban</td><td style="text-align:right;">' + fmt(is.expense_total) + '</td><td style="text-align:right;">' + fmt(is.expense_total_ytd) + '</td></tr><tr class="fr-spacer"><td colspan="3"></td></tr>' +
            '<tr class="fr-grand-row"><td>' + (niY >= 0 ? 'LABA BERSIH' : 'RUGI BERSIH') + '</td><td style="text-align:right;color:' + col + ';">' + fmt(Math.abs(is.net_income_period)) + '</td><td style="text-align:right;color:' + col + ';">' + fmt(Math.abs(niY)) + '</td></tr></table>';
    }
    function loadReport() {
        var perId = fldPeriod.getValue();
        if (!perId) return;
        Ext.Ajax.request({ url: CRD, method: 'POST', params: { task: 'read_report', period_id: perId },
            success: function (r) { var res = Ext.util.JSON.decode(r.responseText); if (!res.success) { Ext.Msg.alert('Error', res.message || 'Gagal memuat laporan.'); return; } lastData = res; renderAll(res); } });
    }
    document.getElementById('printData').onclick = function () {
        var perId = fldPeriod.getValue();
        if (!perId) { document.getElementById('popWdwTxt').innerHTML = 'Pilih periode terlebih dahulu.'; document.getElementById('popWdw').style.display = 'block'; return; }
        window.open('../pdf/financialreport.php?period_id=' + perId, '_blank', 'width=900,height=800,scrollbars=yes,resizable=yes');
    };
});
