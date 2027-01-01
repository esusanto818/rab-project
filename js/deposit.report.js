Ext.onReady(function () {
    Ext.QuickTips.init();
    document.getElementById("mainHeaderText").innerHTML = "Deposit <em>Monitoring</em>";
    ['addData', 'editData', 'deleteData'].forEach(function (id) { var el = document.getElementById(id); if (el) el.style.display = 'none'; });

    var currentPartyType = 'customer', currentPartyId = null, currentPartyName = '';
    var fmt = function (v) { return Ext.util.Format.number(v || 0, '0,000.00'); };
    var enc = function (v) { return Ext.util.Format.htmlEncode(v == null ? '' : String(v)); };

    var gc = document.getElementById('divMainGrid'), parentEl = gc.parentNode;
    gc.style.display = 'none';

    var topBar = document.createElement('div');
    topBar.style.cssText = 'padding:10px 14px 4px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;';
    topBar.innerHTML = '<div style="display:flex;gap:8px;">' +
        '<button type="button" id="btnDepCust" style="padding:8px 16px;border-radius:6px;font-weight:700;font-size:13px;cursor:pointer;border:1px solid #38bdf8;background:#0284c7;color:#fff;">👤 Customer Deposit</button>' +
        '<button type="button" id="btnDepSupp" style="padding:8px 16px;border-radius:6px;font-weight:700;font-size:13px;cursor:pointer;border:1px solid #334155;background:#0f172a;color:#94a3b8;">🏭 Supplier Deposit</button></div>' +
        '<div style="font-size:12px;color:#94a3b8;">Klik salah satu baris untuk melihat rincian buku besar mutasi deposit</div>';

    var kpiEl = document.createElement('div');
    kpiEl.className = 'dep-kpi-strip';
    kpiEl.innerHTML =
        '<div class="dep-kpi-card"><div><div class="dep-kpi-lbl" id="depKpiTitle1">Total Customer Terdaftar</div><div class="dep-kpi-val" id="depKpiCount" style="color:#38bdf8;">0</div><div class="dep-kpi-sub" id="depKpiActiveSub">0 memiliki saldo aktif</div></div><div style="font-size:24px;">👥</div></div>' +
        '<div class="dep-kpi-card"><div><div class="dep-kpi-lbl">Total Deposit Masuk (Lifetime)</div><div class="dep-kpi-val" id="depKpiIn" style="color:#34d399;">Rp 0.00</div><div class="dep-kpi-sub">Akumulasi uang muka / lebih bayar</div></div><div style="font-size:24px;">📥</div></div>' +
        '<div class="dep-kpi-card"><div><div class="dep-kpi-lbl">Total Deposit Terpakai</div><div class="dep-kpi-val" id="depKpiOut" style="color:#fbbf24;">Rp 0.00</div><div class="dep-kpi-sub">Sudah dipotongkan ke tagihan</div></div><div style="font-size:24px;">📤</div></div>' +
        '<div class="dep-kpi-card"><div><div class="dep-kpi-lbl">Sisa Saldo Deposit Aktif</div><div class="dep-kpi-val" id="depKpiBal" style="color:#a78bfa;">Rp 0.00</div><div class="dep-kpi-sub">Saldo berjalan siap pakai</div></div><div style="font-size:24px;">💰</div></div>';

    var splitEl = document.createElement('div');
    splitEl.className = 'dep-split';
    splitEl.innerHTML = '<div class="dep-panel"><div style="font-weight:700;color:#e2e8f0;margin-bottom:8px;font-size:14px;" id="depGridTitle">Daftar Saldo Customer Deposit</div><div id="depSummaryContainer"></div></div>' +
        '<div class="dep-panel" id="depMutationContainer"><div style="padding:40px 20px;text-align:center;color:#94a3b8;">Pilih nama pada tabel kiri untuk melihat rincian mutasi deposit.</div></div>';

    parentEl.insertBefore(topBar, gc);
    parentEl.insertBefore(kpiEl, gc);
    parentEl.insertBefore(splitEl, gc);
    var summaryDs = new Ext.data.Store({
        reader: new Ext.data.JsonReader({ root: 'data', totalProperty: 'totalCount' }, [
            { name: 'party_id' }, { name: 'party_name' }, { name: 'total_in', type: 'float' },
            { name: 'total_out', type: 'float' }, { name: 'current_balance', type: 'float' }, { name: 'last_movement_date' }
        ])
    });

    var summaryGrid = new Ext.grid.GridPanel({
        store: summaryDs, renderTo: 'depSummaryContainer', height: 380, stripeRows: true, cls: 'x-grid-panel-dark',
        columns: [
            { header: 'Nama Mitra', dataIndex: 'party_name', width: 180, renderer: function (v) { return '<b>' + enc(v) + '</b>'; } },
            { header: 'Total Masuk', dataIndex: 'total_in', width: 120, align: 'right', renderer: function (v) { return '<span style="color:#34d399;">' + fmt(v) + '</span>'; } },
            { header: 'Terpakai', dataIndex: 'total_out', width: 120, align: 'right', renderer: function (v) { return '<span style="color:#fbbf24;">' + fmt(v) + '</span>'; } },
            { header: 'Saldo Kini', dataIndex: 'current_balance', width: 120, align: 'right', renderer: function (v) {
                var c = v > 0.01 ? '#a78bfa' : '#64748b';
                return '<b style="color:' + c + ';">' + fmt(v) + '</b>';
            }},
            { header: 'Terakhir', dataIndex: 'last_movement_date', width: 95, align: 'center' }
        ],
        viewConfig: { forceFit: true }, loadMask: true,
        listeners: { rowclick: function (g, idx) {
            var r = g.getStore().getAt(idx);
            currentPartyId = r.get('party_id'); currentPartyName = r.get('party_name'); loadMutation();
        }}
    });

    function switchPartyType(type) {
        currentPartyType = type;
        var bC = document.getElementById('btnDepCust'), bS = document.getElementById('btnDepSupp');
        bC.style.background = type === 'customer' ? '#0284c7' : '#0f172a'; bC.style.color = type === 'customer' ? '#fff' : '#94a3b8'; bC.style.borderColor = type === 'customer' ? '#38bdf8' : '#334155';
        bS.style.background = type === 'supplier' ? '#0284c7' : '#0f172a'; bS.style.color = type === 'supplier' ? '#fff' : '#94a3b8'; bS.style.borderColor = type === 'supplier' ? '#38bdf8' : '#334155';
        document.getElementById('depKpiTitle1').textContent = type === 'customer' ? 'Total Customer Terdaftar' : 'Total Supplier Terdaftar';
        document.getElementById('depGridTitle').textContent = type === 'customer' ? 'Daftar Saldo Customer Deposit' : 'Daftar Saldo Supplier Deposit';
        loadSummary();
    }

    function loadSummary() {
        summaryGrid.el.mask('Memuat...');
        Ext.Ajax.request({
            url: '../php-crud/deposit.reportCRD.php', method: 'POST', params: { task: 'read_summary', party_type: currentPartyType },
            success: function (resp) {
                summaryGrid.el.unmask();
                var res = Ext.util.JSON.decode(resp.responseText || '{}'); if (!res.success) return;
                summaryDs.loadData(res);
                var sumIn = 0, sumOut = 0, sumBal = 0, actCnt = 0;
                (res.data || []).forEach(function (r) {
                    sumIn += parseFloat(r.total_in) || 0; sumOut += parseFloat(r.total_out) || 0;
                    var b = parseFloat(r.current_balance) || 0; sumBal += b; if (b > 0.01) actCnt++;
                });
                document.getElementById('depKpiCount').textContent = (res.data || []).length;
                document.getElementById('depKpiActiveSub').textContent = actCnt + ' mitra memiliki saldo aktif';
                document.getElementById('depKpiIn').textContent = 'Rp ' + fmt(sumIn);
                document.getElementById('depKpiOut').textContent = 'Rp ' + fmt(sumOut);
                document.getElementById('depKpiBal').textContent = 'Rp ' + fmt(sumBal);
                if (res.data && res.data.length > 0) {
                    summaryGrid.getSelectionModel().selectFirstRow();
                    currentPartyId = res.data[0].party_id; currentPartyName = res.data[0].party_name; loadMutation();
                } else {
                    document.getElementById('depMutationContainer').innerHTML = '<div style="padding:40px 20px;text-align:center;color:#94a3b8;">Belum ada data deposit.</div>';
                }
            },
            failure: function () { summaryGrid.el.unmask(); }
        });
    }

    function loadMutation() {
        var box = document.getElementById('depMutationContainer');
        Ext.Ajax.request({
            url: '../php-crud/deposit.reportCRD.php', method: 'POST', params: { task: 'read_mutation', party_type: currentPartyType, party_id: currentPartyId },
            success: function (resp) {
                var res = Ext.util.JSON.decode(resp.responseText || '{}');
                var rows = (res.success && res.data) ? res.data : [];
                var tr = !rows.length ? '<tr><td colspan="6" style="padding:18px;text-align:center;color:#94a3b8;">Belum ada riwayat mutasi.</td></tr>' : rows.map(function (r) {
                    var mv = parseFloat(r.movement) || 0;
                    return '<tr><td>' + enc(r.journal_date) + '</td><td><b>' + enc(r.ref_no) + '</b></td><td>' + enc(r.description || '') + '</td>' +
                        '<td style="text-align:right;color:#34d399;font-weight:700;">' + (mv > 0 ? '+' + fmt(mv) : '-') + '</td>' +
                        '<td style="text-align:right;color:#fbbf24;font-weight:700;">' + (mv < 0 ? '-' + fmt(-mv) : '-') + '</td>' +
                        '<td style="text-align:right;font-weight:700;color:#38bdf8;">' + fmt(r.running_balance) + '</td></tr>';
                }).join('');
                box.innerHTML = '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">' +
                    '<div style="font-weight:700;color:#e2e8f0;font-size:14px;">📜 Buku Besar Mutasi: <span style="color:#38bdf8;">' + enc(currentPartyName) + '</span></div>' +
                    '<span style="font-size:11px;color:#94a3b8;">' + rows.length + ' transaksi</span></div>' +
                    '<div style="overflow-x:auto;max-height:360px;"><table class="dep-mut-tbl"><thead><tr><th>Tanggal</th><th>No. Ref</th><th>Keterangan</th><th style="text-align:right;">Masuk</th><th style="text-align:right;">Terpakai</th><th style="text-align:right;">Saldo</th></tr></thead><tbody>' + tr + '</tbody></table></div>';
            }
        });
    }

    document.getElementById('btnDepCust').onclick = function () { switchPartyType('customer'); };
    document.getElementById('btnDepSupp').onclick = function () { switchPartyType('supplier'); };
    var qEl = document.getElementById('q');
    if (qEl) qEl.addEventListener('keyup', function () {
        var v = (qEl.value || '').trim().toLowerCase();
        if (!v) summaryDs.clearFilter(); else summaryDs.filter('party_name', v, true, false);
    });
    document.getElementById('printData').onclick = function () {
        var url = '../pdf/deposit.report.php?party_type=' + currentPartyType + (currentPartyId ? '&party_id=' + currentPartyId : '');
        window.open(url, 'sub', 'toolbar=no,location=no,status=no,directories=no,menubar=no');
    };
    switchPartyType('customer');
});
