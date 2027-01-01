Ext.onReady(function () {
    Ext.QuickTips.init();
    document.getElementById("mainHeaderText").innerHTML = "Kartu <em>Piutang &amp; Hutang</em> (AR/AP)";
    ['addData', 'editData', 'deleteData'].forEach(function (id) { var el = document.getElementById(id); if (el) el.style.display = 'none'; });

    var mode = 'ar', activeKey = 'cards', grids = {}, inLoadAll = false;
    var MONTHS = [[1,'Januari'],[2,'Februari'],[3,'Maret'],[4,'April'],[5,'Mei'],[6,'Juni'],[7,'Juli'],[8,'Agustus'],[9,'September'],[10,'Oktober'],[11,'November'],[12,'Desember']];
    var enc = function (v) { return Ext.util.Format.htmlEncode(v == null ? '' : v); };
    var fmtAmt = function (v) { return Ext.util.Format.number(v || 0, '0,000.00'); };
    var fF = function (n) { return { name: n, type: 'float' }; };
    var crdUrl = function () { return main_url + (mode === 'ar' ? '/php-crud/ar.agingCRD.php' : '/php-crud/ap.agingCRD.php'); };

    mainDs = new Ext.data.JsonStore({ url: crdUrl(), baseParams: { task: 'list_cards' }, root: 'data', totalProperty: 'totalCount',
        fields: ['client_id','client_name','supplier_id','supplier_name','period_start','period_end',fF('saldo_awal'),fF('faktur'),fF('pembayaran'),fF('alokasi'),fF('sisa'),'invoice_count',fF('bucket_0_30'),fF('bucket_31_60'),fF('bucket_61_90'),fF('bucket_90_plus'),fF('outstanding_all')] });
    var detDs = new Ext.data.JsonStore({ url: crdUrl(), baseParams: { task: 'list_details' }, root: 'data', totalProperty: 'totalCount',
        fields: ['client_name','supplier_name','project_name','inv_no','termin_name','supplier_invoice_no','status','invoice_date','aging_date','due_date',fF('invoice_amount'),fF('paid_amount'),fF('outstanding'),'age_days',fF('bucket_0_30'),fF('bucket_31_60'),fF('bucket_61_90'),fF('bucket_90_plus')] });

    var host = document.getElementById('divMainGrid');
    host.innerHTML =
        '<div class="arap-switch"><button type="button" id="swAr" class="arap-btn active">📥 Piutang Klien (AR)</button><button type="button" id="swAp" class="arap-btn">📤 Hutang Supplier (AP)</button><button type="button" id="swSub" class="arap-btn">📋 Info Tagihan Subkon (Read-Only)</button><span style="font-size:12px;color:#94a3b8;margin-left:6px;">Laporan terpadu umur piutang &amp; hutang</span></div>' +
        '<div class="arap-kpi"><div class="arap-card"><div class="arap-lbl">Saldo Awal Periode</div><div class="arap-val" id="kArapAwal" style="color:#94a3b8;">0.00</div></div>' +
        '<div class="arap-card"><div class="arap-lbl">Faktur Periode Ini</div><div class="arap-val" id="kArapFak" style="color:#38bdf8;">0.00</div></div>' +
        '<div class="arap-card"><div class="arap-lbl">Pembayaran / Alokasi</div><div class="arap-val" id="kArapBay" style="color:#34d399;">0.00</div></div>' +
        '<div class="arap-card"><div class="arap-lbl">Sisa Saldo &amp; &gt;90 Hari</div><div class="arap-val" id="kArapSisa" style="color:#fbbf24;">0.00</div></div></div>' +
        '<div class="ar-tabs" id="arTabs"><div class="ar-tab active" id="arTab_cards"><span><span class="tt" id="ttCard">Kartu Piutang</span><span class="st" id="stCard">Per klien, periode berjalan</span></span></div>' +
        '<div class="ar-tab" id="arTab_details"><span><span class="tt">Aging Detail</span><span class="st">Per invoice, rentang tanggal bebas</span></span></div></div>' +
        '<div class="ar-filter" id="arFilter"><label>Bulan</label><select id="arMonth"></select><label>Tahun</label><input type="number" id="arYear" min="2000" max="2100" />' +
        '<label>Dari</label><input type="text" id="arFrom" size="10" /><label>s/d</label><input type="text" id="arTo" size="10" />' +
        '<label id="lblParty">Klien</label><select id="arParty"><option value="0">(Semua)</option></select>' +
        '<button type="button" class="btn go" id="arGo">Tampilkan</button><button type="button" class="btn exp" id="arExport">Export CSV (Excel)</button></div>' +
        '<div class="ar-panel" id="arPanel_cards"><div id="arGrid_cards"></div></div><div class="ar-panel" id="arPanel_details" style="display:none"><div id="arGrid_details"></div></div><div class="ar-panel" id="arPanel_sub" style="display:none;padding:8px 10px;"></div>';
    var now = new Date(), selMonth = document.getElementById('arMonth'), selParty = document.getElementById('arParty'), inYear = document.getElementById('arYear');
    MONTHS.forEach(function (m) { var o = document.createElement('option'); o.value = m[0]; o.text = m[1]; if (m[0] === now.getMonth() + 1) o.selected = true; selMonth.appendChild(o); });
    inYear.value = now.getFullYear();

    var amtC = function (h, di, w) { return { header: h, dataIndex: di, width: w || 115, align: 'right', renderer: fmtAmt }; };
    var partyRen = function (v, m, r) { return enc(r.get('client_name') || r.get('supplier_name') || v); };
    var gridH = Math.max(280, (window.innerHeight || 700) - 340);

    function buildGrids() {
        ['arGrid_cards','arGrid_details'].forEach(function (id) { document.getElementById(id).innerHTML = ''; });
        grids.cards = new Ext.grid.GridPanel({ renderTo: 'arGrid_cards', height: gridH, store: mainDs, loadMask: true, stripeRows: true, viewConfig: { forceFit: false },
            columns: [{ header: mode === 'ar' ? 'Klien' : 'Supplier', dataIndex: 'client_name', width: 210, renderer: partyRen },
                { header: 'Awal', dataIndex: 'period_start', width: 90, align: 'center' }, { header: 'Akhir', dataIndex: 'period_end', width: 90, align: 'center' },
                amtC('Saldo Awal','saldo_awal'), amtC('Faktur','faktur'), amtC('Pembayaran','pembayaran'), amtC('Alokasi','alokasi'),
                { header: 'Sisa', dataIndex: 'sisa', width: 125, align: 'right', renderer: function (v) { return '<b>' + fmtAmt(v) + '</b>'; } },
                { header: 'Faktur', dataIndex: 'invoice_count', width: 65, align: 'center' },
                amtC('0-30','bucket_0_30',95), amtC('31-60','bucket_31_60',95), amtC('61-90','bucket_61_90',95), amtC('>90','bucket_90_plus',95), amtC('Total Outstanding','outstanding_all',140)] });
        var detCols = mode === 'ar'
            ? [{ header: 'Klien', dataIndex: 'client_name', width: 170, renderer: enc }, { header: 'Proyek', dataIndex: 'project_name', width: 170, renderer: enc }, { header: 'No. Invoice', dataIndex: 'inv_no', width: 120 }, { header: 'Termin', dataIndex: 'termin_name', width: 130, renderer: enc }, { header: 'Tgl Invoice', dataIndex: 'invoice_date', width: 90, align: 'center' }, { header: 'Jatuh Tempo', dataIndex: 'due_date', width: 95, align: 'center' }]
            : [{ header: 'Supplier', dataIndex: 'supplier_name', width: 180, renderer: enc }, { header: 'No. Invoice', dataIndex: 'inv_no', width: 125 }, { header: 'Inv. Supplier', dataIndex: 'supplier_invoice_no', width: 135, renderer: enc }, { header: 'Status', dataIndex: 'status', width: 85, align: 'center' }, { header: 'Tgl Invoice', dataIndex: 'invoice_date', width: 90, align: 'center' }, { header: 'Tgl Aging', dataIndex: 'aging_date', width: 90, align: 'center' }];
        detCols = detCols.concat([amtC('Nilai','invoice_amount'), amtC('Dibayar','paid_amount'), { header: 'Outstanding', dataIndex: 'outstanding', width: 125, align: 'right', renderer: function (v) { return '<b>' + fmtAmt(v) + '</b>'; } }, { header: 'Umur', dataIndex: 'age_days', width: 65, align: 'center' }, amtC('0-30','bucket_0_30',95), amtC('31-60','bucket_31_60',95), amtC('61-90','bucket_61_90',95), amtC('>90','bucket_90_plus',95)]);
        grids.details = new Ext.grid.GridPanel({ renderTo: 'arGrid_details', height: gridH, store: detDs, loadMask: true, stripeRows: true, viewConfig: { forceFit: false }, columns: detCols });
    }

    function loadPartiesAndData() {
        mainDs.proxy.setUrl(crdUrl(), true); detDs.proxy.setUrl(crdUrl(), true);
        Ext.Ajax.request({ url: crdUrl(), params: { task: mode === 'ar' ? 'list_clients' : 'list_suppliers' }, success: function (r) {
            var res = Ext.decode(r.responseText || '{}'); selParty.innerHTML = '';
            (res.data || []).forEach(function (x) { var o = document.createElement('option'); o.value = x.id; o.text = x.name; selParty.appendChild(o); });
            loadAll();
        }});
    }
    function loadAll() {
        var y = parseInt(inYear.value, 10) || now.getFullYear(), m = parseInt(selMonth.value, 10) || 1, pid = parseInt(selParty.value, 10) || 0;
        var df = document.getElementById('arFrom').value, dt = document.getElementById('arTo').value, q = (mainDs.baseParams && mainDs.baseParams.query) || '';
        inLoadAll = true;
        Ext.apply(mainDs.baseParams, { task: 'list_cards', year: y, month: m, query: q }); mainDs.load();
        var dp = { task: 'list_details', date_from: df, date_to: dt, query: q };
        if (mode === 'ar') dp.client_id = pid; else dp.supplier_id = pid;
        Ext.apply(detDs.baseParams, dp); detDs.load();
        inLoadAll = false;
    }
    function switchMode(m) {
        mode = m;
        document.getElementById('swAr').className = 'arap-btn' + (m === 'ar' ? ' active' : '');
        document.getElementById('swAp').className = 'arap-btn' + (m === 'ap' ? ' active' : '');
        document.getElementById('ttCard').textContent = m === 'ar' ? 'Kartu Piutang' : 'Kartu Hutang';
        document.getElementById('stCard').textContent = m === 'ar' ? 'Per klien, periode berjalan' : 'Per supplier, periode berjalan';
        document.getElementById('lblParty').textContent = m === 'ar' ? 'Klien' : 'Supplier';
        buildGrids(); loadPartiesAndData();
    }
    mainDs.on('load', function (st) {
        var t = (st.reader.jsonData || {}).totals || {};
        document.getElementById('kArapAwal').textContent = fmtAmt(t.saldo_awal);
        document.getElementById('kArapFak').textContent = fmtAmt(t.faktur);
        document.getElementById('kArapBay').textContent = fmtAmt(t.pembayaran);
        document.getElementById('kArapSisa').innerHTML = fmtAmt(t.sisa) + ' <span style="font-size:11px;color:#f87171;">(>90: ' + fmtAmt(t.bucket_90_plus) + ')</span>';
    });
    mainDs.on('beforeload', function (st) { detDs.baseParams.query = st.baseParams.query || ''; if (!inLoadAll && detDs.lastOptions) detDs.load(); });
    document.getElementById('swAr').onclick = function () { document.getElementById('swSub').className='arap-btn'; document.getElementById('arTabs').style.display=''; document.getElementById('arFilter').style.display=''; document.getElementById('arPanel_'+activeKey).style.display='block'; document.getElementById('arPanel_sub').style.display='none'; switchMode('ar'); };
    document.getElementById('swAp').onclick = function () { document.getElementById('swSub').className='arap-btn'; document.getElementById('arTabs').style.display=''; document.getElementById('arFilter').style.display=''; document.getElementById('arPanel_'+activeKey).style.display='block'; document.getElementById('arPanel_sub').style.display='none'; switchMode('ap'); };
    document.getElementById('arTab_cards').onclick = function () { activeKey = 'cards'; this.className = 'ar-tab active'; document.getElementById('arTab_details').className = 'ar-tab'; document.getElementById('arPanel_cards').style.display = 'block'; document.getElementById('arPanel_details').style.display = 'none'; };
    document.getElementById('arTab_details').onclick = function () { activeKey = 'details'; this.className = 'ar-tab active'; document.getElementById('arTab_cards').className = 'ar-tab'; document.getElementById('arPanel_details').style.display = 'block'; document.getElementById('arPanel_cards').style.display = 'none'; if (grids.details) grids.details.syncSize(); };
    document.getElementById('arGo').onclick = loadAll;
    document.getElementById('arExport').onclick = function () {
        var y = parseInt(inYear.value, 10) || now.getFullYear(), m = parseInt(selMonth.value, 10) || 1, pid = parseInt(selParty.value, 10) || 0;
        var pKey = mode === 'ar' ? 'client_id' : 'supplier_id';
        window.open(crdUrl() + '?task=export_csv&type=' + activeKey + '&year=' + y + '&month=' + m + '&' + pKey + '=' + pid + '&date_from=' + encodeURIComponent(document.getElementById('arFrom').value || '') + '&date_to=' + encodeURIComponent(document.getElementById('arTo').value || ''));
    };
    document.getElementById('swSub').onclick = function () {
        mode = 'sub';
        ['swAr','swAp','swSub'].forEach(function (id) { document.getElementById(id).className = 'arap-btn' + (id === 'swSub' ? ' active' : ''); });
        ['arTabs','arFilter','arPanel_cards','arPanel_details'].forEach(function (id) { document.getElementById(id).style.display = 'none'; });
        var box = document.getElementById('arPanel_sub'); box.style.display = 'block';
        box.innerHTML = '<div style="padding:14px;color:#38bdf8;">Memuat tagihan subkontraktor (status INFO)...</div>';
        Ext.Ajax.request({ url: main_url + '/php-crud/ar.agingCRD.php', params: { task: 'list_subcon_info' }, success: function (r) {
            var res = Ext.decode(r.responseText || '{}'), rows = res.data || [], tot = 0, paid = 0, out = 0;
            rows.forEach(function (x) { tot += parseFloat(x.total_amount||0); paid += parseFloat(x.paid_amount||0); out += parseFloat(x.outstanding||0); });
            document.getElementById('kArapAwal').textContent = 'INFO ONLY';
            document.getElementById('kArapFak').textContent = fmtAmt(tot);
            document.getElementById('kArapBay').textContent = fmtAmt(paid);
            document.getElementById('kArapSisa').textContent = fmtAmt(out);
            var tr = !rows.length ? '<tr><td colspan="7" style="padding:16px;text-align:center;color:#94a3b8;">Belum ada tagihan subkon.</td></tr>' : rows.map(function (x) {
                return '<tr style="border-bottom:1px solid rgba(148,163,184,0.12);"><td style="padding:8px;"><b>' + enc(x.invoice_no) + '</b></td><td style="padding:8px;">' + enc(x.subcon_name) + '</td><td style="padding:8px;">' + enc(x.project_name) + '</td><td style="padding:8px;">' + enc(x.invoice_date||'-') + '</td><td style="padding:8px;text-align:right;">' + fmtAmt(x.total_amount) + '</td><td style="padding:8px;text-align:right;font-weight:700;color:#fbbf24;">' + fmtAmt(x.outstanding) + '</td><td style="padding:8px;text-align:center;"><span style="padding:2px 8px;border-radius:999px;background:rgba(56,189,248,0.15);border:1px solid #38bdf8;color:#38bdf8;font-size:11px;font-weight:700;">INFO (' + enc(x.status||'DRAFT') + ')</span></td></tr>';
            }).join('');
            box.innerHTML = '<div style="background:rgba(15,23,42,0.85);border:1px solid #1e3a5f;border-radius:10px;padding:12px;"><div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;"><b style="color:#38bdf8;">📋 Tagihan Subkon (Status INFO — Read-Only, Tanpa Jurnal/Pembayaran)</b><a href="router?id=163" target="_blank" style="color:#34d399;font-size:12px;">Buka Subcon Invoice (id=163) ↗</a></div><div style="overflow-x:auto;max-height:380px;"><table style="width:100%;border-collapse:collapse;font-size:12.5px;color:#e2e8f0;"><thead><tr style="background:#091524;color:#38bdf8;"><th style="padding:8px;text-align:left;">No. Invoice</th><th style="padding:8px;text-align:left;">Subkontraktor</th><th style="padding:8px;text-align:left;">Proyek</th><th style="padding:8px;text-align:left;">Tgl Inv</th><th style="padding:8px;text-align:right;">Nilai</th><th style="padding:8px;text-align:right;">Sisa</th><th style="padding:8px;text-align:center;">Status</th></tr></thead><tbody>' + tr + '</tbody></table></div></div>';
        }});
    };
    switchMode('ar');
});
