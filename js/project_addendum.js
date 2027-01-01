Ext.onReady(function () {
    Ext.QuickTips.init();
    var CRD = '../php-crud/project_addendumCRD.php', selProj = null;
    document.getElementById("mainHeaderText").innerHTML = "Adendum / VO &amp; <em>Retensi</em>";
    ['addData', 'editData', 'deleteData'].forEach(function (id) { var el = document.getElementById(id); if (el) el.style.display = 'none'; });

    function enc(v) { return Ext.util.Format.htmlEncode(v == null ? '' : String(v)); }
    function fmt(v) { return Ext.util.Format.number(v || 0, '0,000.00'); }

    var gc = document.getElementById('divMainGrid'), parentEl = gc.parentNode;
    var splitH = Math.max(540, (window.innerHeight || 700) - 185);
    var kpiEl = document.createElement('div'); kpiEl.className = 'pr-kpi-strip';
    kpiEl.innerHTML =
        '<div class="pr-kpi-card"><div><div class="pr-kpi-label">Nilai Kontrak Aktif</div><div class="pr-kpi-val" id="adKpiContract" style="color:#38bdf8;">Rp 0</div><div class="pr-kpi-sub" id="adKpiEnd">Selesai: -</div></div><div class="pr-kpi-icon" style="background:rgba(56,189,248,0.15);color:#38bdf8;">📑</div></div>' +
        '<div class="pr-kpi-card"><div><div class="pr-kpi-label">Total Adendum / VO Disetujui</div><div class="pr-kpi-val" id="adKpiVo" style="color:#34d399;">Rp 0</div><div class="pr-kpi-sub" id="adKpiVoSub">0 dokumen VO</div></div><div class="pr-kpi-icon" style="background:rgba(16,185,129,0.15);color:#34d399;">➕</div></div>' +
        '<div class="pr-kpi-card"><div><div class="pr-kpi-label">Retensi Masih Tertahan (HELD)</div><div class="pr-kpi-val" id="adKpiHeld" style="color:#fbbf24;">Rp 0</div><div class="pr-kpi-sub" id="adKpiHeldSub">Menunggu masa pemeliharaan</div></div><div class="pr-kpi-icon" style="background:rgba(245,158,11,0.15);color:#fbbf24;">🔒</div></div>' +
        '<div class="pr-kpi-card"><div><div class="pr-kpi-label">Retensi Sudah Dicairkan</div><div class="pr-kpi-val" id="adKpiRel" style="color:#a78bfa;">Rp 0</div><div class="pr-kpi-sub">Status RELEASED</div></div><div class="pr-kpi-icon" style="background:rgba(167,139,250,0.15);color:#a78bfa;">🔓</div></div>';

    var wrap = document.createElement('div'); wrap.className = 'pr-split-wrap';
    var leftCol = document.createElement('div'), rightCol = document.createElement('div');
    parentEl.insertBefore(kpiEl, gc); parentEl.insertBefore(wrap, gc);
    leftCol.appendChild(gc); wrap.appendChild(leftCol); wrap.appendChild(rightCol);

    var dtl = document.createElement('div'); dtl.className = 'pr-task-card';
    dtl.style.cssText = 'height:' + splitH + 'px;max-height:' + splitH + 'px;overflow-y:auto;margin-bottom:0;';
    dtl.innerHTML = '<div class="pr-task-hdr"><span>Adendum / VO &amp; Retensi Termin</span></div><div style="padding:24px;text-align:center;color:#94a3b8;">Pilih proyek di panel kiri.</div>';
    rightCol.appendChild(dtl);
    var mainDs = new Ext.data.Store({
        url: CRD, baseParams: { task: 'list_projects' },
        reader: new Ext.data.JsonReader({ root: 'data', totalProperty: 'totalCount' }, [
            { name: 'id', type: 'int' }, 'name', 'status', { name: 'contract_value', type: 'float' }, { name: 'vo_count', type: 'int' }, { name: 'ret_held', type: 'float' }
        ]),
        listeners: { load: function (st) { if (st.getCount() > 0 && !selProj) { grid.getSelectionModel().selectFirstRow(); selProj = st.getAt(0).data; loadDetail(selProj.id); } } }
    });
    mainDs.load();

    var grid = new Ext.grid.GridPanel({
        store: mainDs, renderTo: 'divMainGrid', height: splitH, stripeRows: true, autoExpandColumn: 'colName',
        sm: new Ext.grid.RowSelectionModel({ singleSelect: true, listeners: { rowselect: function (sm, idx, rec) { selProj = rec.data; loadDetail(selProj.id); } } }),
        columns: [
            { id: 'colName', header: 'Proyek', dataIndex: 'name', renderer: function (v, m, r) { return '<b>' + enc(v) + '</b><br><span style="font-size:11px;color:#94a3b8;">Kontrak: Rp ' + fmt(r.data.contract_value) + '</span>'; } },
            { header: 'VO', dataIndex: 'vo_count', width: 45, align: 'center' },
            { header: 'Retensi', dataIndex: 'ret_held', width: 95, align: 'right', renderer: function (v) { return '<span style="color:#fbbf24;">Rp ' + fmt(v) + '</span>'; } }
        ]
    });

    window.approveVo = function (id, pid) {
        if (!confirm('Setujui Adendum/VO ini? Nilai kontrak, budget RAB, dan tanggal selesai proyek akan otomatis diperbarui.')) return;
        Ext.Ajax.request({ url: CRD, method: 'POST', params: { task: 'approve_addendum', id: id }, success: function (r) { var res = Ext.decode(r.responseText || '{}'); alert(res.message || 'Selesai'); mainDs.reload(); loadDetail(pid); } });
    };

    window.releaseRet = function (invId, invNo, pid) {
        var note = prompt('Catatan pelepasan retensi untuk ' + invNo + ':', 'Masa pemeliharaan selesai & disetujui');
        if (note === null) return;
        Ext.Ajax.request({ url: CRD, method: 'POST', params: { task: 'release_retention', invoice_id: invId, release_note: note }, success: function (r) { var res = Ext.decode(r.responseText || '{}'); alert(res.message || 'Selesai'); mainDs.reload(); loadDetail(pid); } });
    };
    function loadDetail(pid) {
        Ext.Ajax.request({ url: CRD, params: { task: 'get_detail', project_id: pid }, success: function (resp) {
            var res = Ext.decode(resp.responseText || '{}'); if (!res.success || !res.data) return;
            var pj = res.data.project || {}, vos = res.data.addendums || [], rets = res.data.retentions || [];
            var voSum = 0, voApp = 0, heldSum = 0, relSum = 0;
            vos.forEach(function (v) { if (v.status === 'APPROVED') { voSum += parseFloat(v.amount_delta || 0); voApp++; } });
            rets.forEach(function (r) { var ra = parseFloat(r.retention_amount || 0); if (r.ret_status === 'RELEASED') relSum += ra; else heldSum += ra; });

            document.getElementById('adKpiContract').innerHTML = 'Rp ' + fmt(pj.contract_value);
            document.getElementById('adKpiEnd').innerHTML = 'Selesai: ' + enc(pj.end_date || '-');
            document.getElementById('adKpiVo').innerHTML = 'Rp ' + fmt(voSum);
            document.getElementById('adKpiVoSub').innerHTML = voApp + ' VO disetujui dari ' + vos.length + ' total';
            document.getElementById('adKpiHeld').innerHTML = 'Rp ' + fmt(heldSum);
            document.getElementById('adKpiRel').innerHTML = 'Rp ' + fmt(relSum);

            var voRows = vos.length === 0 ? '<tr><td colspan="7" style="text-align:center;color:#94a3b8;">Belum ada dokumen Adendum / VO.</td></tr>' : vos.map(function (v) {
                var act = v.status === 'DRAFT' ? '<button type="button" class="pr-btn-all-mat" onclick="approveVo(' + v.id + ',' + pid + ')">Approve</button>' : '<span style="color:#34d399;font-weight:700;">APPROVED</span>';
                return '<tr><td><b>' + enc(v.addendum_no) + '</b></td><td>' + enc(v.addendum_date) + '</td><td>' + enc(v.vo_type) + '</td><td>' + enc(v.description) + '</td><td style="text-align:right;">Rp ' + fmt(v.amount_delta) + '</td><td style="text-align:center;">' + v.days_delta + ' hr</td><td style="text-align:center;">' + act + '</td></tr>';
            }).join('');

            var retRows = rets.length === 0 ? '<tr><td colspan="7" style="text-align:center;color:#94a3b8;">Belum ada termin/invoice proyek.</td></tr>' : rets.map(function (r) {
                var isRel = r.ret_status === 'RELEASED';
                var btn = isRel ? '<span style="color:#a78bfa;font-weight:700;">' + enc(r.release_no) + '</span>' : (parseFloat(r.retention_amount) > 0 ? '<button type="button" class="pr-btn-all-mat" onclick="releaseRet(' + r.id + ',\'' + enc(r.inv_no) + '\',' + pid + ')">Release</button>' : '-');
                return '<tr><td><b>' + enc(r.inv_no) + '</b></td><td>' + enc(r.termin_name) + '</td><td>' + enc(r.invoice_date) + '</td><td style="text-align:right;">Rp ' + fmt(r.amount) + '</td><td style="text-align:right;color:#fbbf24;">Rp ' + fmt(r.retention_amount) + ' (' + r.retention_pct + '%)</td><td style="text-align:center;">' + enc(r.ret_status) + '</td><td style="text-align:center;">' + btn + '</td></tr>';
            }).join('');

            dtl.innerHTML = '<div class="pr-task-hdr"><span>Adendum / VO &amp; Retensi: ' + enc(pj.name) + '</span></div><div style="padding:12px 14px;">' +
                '<div class="sc-chart-box" style="margin-bottom:12px;"><div style="font-weight:700;margin-bottom:8px;color:#e2e8f0;">Input Adendum / Variation Order (VO) Baru</div>' +
                '<div style="display:grid;grid-template-columns:130px 120px 1fr 150px 90px 90px;gap:6px;align-items:center;">' +
                '<input type="date" id="voDate" value="' + new Date().toISOString().slice(0, 10) + '" style="padding:5px;border-radius:4px;background:#0f172a;color:#e2e8f0;border:1px solid #334155;">' +
                '<select id="voType" style="padding:5px;border-radius:4px;background:#0f172a;color:#e2e8f0;border:1px solid #334155;"><option value="TAMBAH">VO TAMBAH</option><option value="KURANG">VO KURANG</option><option value="WAKTU">PERPANJANG WAKTU</option></select>' +
                '<input type="text" id="voDesc" placeholder="Uraian pekerjaan tambah/kurang..." style="padding:5px;border-radius:4px;background:#0f172a;color:#e2e8f0;border:1px solid #334155;">' +
                '<input type="number" id="voAmt" placeholder="Nilai Rp" value="0" style="padding:5px;border-radius:4px;background:#0f172a;color:#e2e8f0;border:1px solid #334155;">' +
                '<input type="number" id="voDays" placeholder="Hari" value="0" style="padding:5px;border-radius:4px;background:#0f172a;color:#e2e8f0;border:1px solid #334155;">' +
                '<button type="button" id="btnSaveVo" class="pr-btn-all-mat">Simpan VO</button></div></div>' +
                '<div style="font-weight:700;margin-bottom:6px;color:#e2e8f0;">Daftar Adendum / Variation Order (VO)</div>' +
                '<table class="pr-task-tbl" width="100%" cellspacing="0" cellpadding="0" style="margin-bottom:14px;"><thead><tr><th>No. VO</th><th>Tanggal</th><th>Jenis</th><th>Uraian</th><th style="text-align:right;">Perubahan Nilai</th><th style="text-align:center;">Durasi</th><th style="text-align:center;">Status/Aksi</th></tr></thead><tbody>' + voRows + '</tbody></table>' +
                '<div style="font-weight:700;margin-bottom:6px;color:#e2e8f0;">Monitoring &amp; Pelepasan Retensi Termin Proyek</div>' +
                '<table class="pr-task-tbl" width="100%" cellspacing="0" cellpadding="0"><thead><tr><th>No. Invoice</th><th>Termin</th><th>Tanggal</th><th style="text-align:right;">Nilai Tagihan</th><th style="text-align:right;">Retensi</th><th style="text-align:center;">Status</th><th style="text-align:center;">Aksi</th></tr></thead><tbody>' + retRows + '</tbody></table></div>';

            document.getElementById('btnSaveVo').onclick = function () {
                Ext.Ajax.request({ url: CRD, method: 'POST', params: { task: 'save_addendum', project_id: pid, addendum_date: document.getElementById('voDate').value, vo_type: document.getElementById('voType').value, description: document.getElementById('voDesc').value, amount_delta: document.getElementById('voAmt').value, days_delta: document.getElementById('voDays').value }, success: function (r) { var res = Ext.decode(r.responseText || '{}'); alert(res.message || 'Tersimpan'); mainDs.reload(); loadDetail(pid); } });
            };
        }});
    }
    var ew = document.getElementById('editorWdw'); if (ew) ew.style.display = 'none';
    var ok = document.getElementById('popOK'); if (ok) ok.onclick = function () { var pw = document.getElementById('popWdw'); if (pw) pw.style.display = 'none'; };
});
