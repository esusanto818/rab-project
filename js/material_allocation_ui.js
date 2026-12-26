window.initAllocSummaryAndDetail = function (mainDs, enc, fmtQty) {
    var activeFilter = 'ALL';
    var activeProjectId = 0;
    var divMain = document.getElementById('divMainGrid');
    if (!divMain || !divMain.parentNode) return function () {};

    var projBar = document.createElement('div');
    projBar.id = 'allocProjectBar';
    projBar.style.cssText = 'display:flex;flex-wrap:wrap;gap:8px;margin-bottom:8px;align-items:center;';
    divMain.parentNode.insertBefore(projBar, divMain);

    var summaryBar = document.createElement('div');
    summaryBar.id = 'allocSummaryBar';
    summaryBar.style.cssText = 'display:grid;grid-template-columns:repeat(auto-fit,minmax(185px,1fr));gap:10px;margin-bottom:10px;';
    divMain.parentNode.insertBefore(summaryBar, divMain);

    var dtlDiv = document.createElement('div');
    dtlDiv.id = 'allocDtlContainer';
    dtlDiv.style.cssText = 'display:none;margin-top:8px;padding:12px 16px;background:#0f172a;border:1px solid #334155;border-radius:8px;color:#e2e8f0;max-height:310px;overflow-y:auto;';
    divMain.parentNode.insertBefore(dtlDiv, divMain.nextSibling);

    function applyFilter() {
        mainDs.filterBy(function (rec) {
            if (activeProjectId > 0 && Number(rec.get('project_id')) !== activeProjectId) return false;
            var st = String(rec.get('status') || '').toUpperCase();
            var rem = parseFloat(rec.get('qty_remaining') || 0);
            if (activeFilter === 'READY_ISSUE') return ((st === 'ACTIVE' || st === 'PARTIAL_ISSUED') && rem > 0.0001);
            if (activeFilter === 'PENDING_PO') return (st === 'PENDING_PO');
            if (activeFilter === 'WAITING_PO') return (st === 'PO');
            return true;
        });
    }

    function renderProjectCards() {
        var projMap = {};
        (mainDs.snapshot || mainDs.data).each(function (r) {
            var pid = Number(r.get('project_id') || 0);
            if (!pid) return;
            if (!projMap[pid]) projMap[pid] = { id: pid, name: r.get('project_name') || ('Proyek #' + pid), total: 0, ready: 0 };
            projMap[pid].total++;
            var st = String(r.get('status') || '').toUpperCase();
            var rem = parseFloat(r.get('qty_remaining') || 0);
            if ((st === 'ACTIVE' || st === 'PARTIAL_ISSUED') && rem > 0.0001) projMap[pid].ready++;
        });
        var html = '<span style="font-size:11px;font-weight:700;color:#94a3b8;text-transform:uppercase;margin-right:4px;">Proyek:</span>';
        var allActive = (activeProjectId === 0);
        html += '<div class="alloc-prj-card" data-pid="0" style="cursor:pointer;padding:6px 12px;border-radius:6px;font-size:12px;font-weight:700;background:' + (allActive ? '#0284c7' : '#1e293b') + ';color:#fff;border:1px solid ' + (allActive ? '#38bdf8' : '#334155') + ';">Semua Proyek</div>';
        Object.keys(projMap).forEach(function (k) {
            var p = projMap[k];
            var isSel = (activeProjectId === p.id);
            html += '<div class="alloc-prj-card" data-pid="' + p.id + '" style="cursor:pointer;padding:6px 12px;border-radius:6px;font-size:12px;background:' + (isSel ? 'rgba(14,165,233,0.22)' : '#0f172a') + ';color:#f8fafc;border:' + (isSel ? '2px solid #38bdf8' : '1px solid #334155') + ';display:flex;align-items:center;gap:8px;">' +
                    '<b>' + enc(p.name) + '</b>' +
                    '<span style="font-size:10.5px;padding:1px 6px;border-radius:4px;background:#1e293b;color:#38bdf8;">' + p.total + ' item</span>' +
                    (p.ready > 0 ? '<span style="font-size:10.5px;padding:1px 6px;border-radius:4px;background:rgba(16,185,129,0.2);color:#34d399;">' + p.ready + ' siap issue</span>' : '') +
                    '</div>';
        });
        projBar.innerHTML = html;
        var pEls = projBar.querySelectorAll('.alloc-prj-card');
        for (var i = 0; i < pEls.length; i++) {
            pEls[i].onclick = function () {
                activeProjectId = Number(this.getAttribute('data-pid') || 0);
                renderProjectCards(); renderCards(); applyFilter();
                if (mainDs.getCount() > 0) renderDetail(mainDs.getAt(0).data);
            };
        }
    }

    function renderCards() {
        var cAll = 0, cIssue = 0, cPend = 0, cPo = 0;
        (mainDs.snapshot || mainDs.data).each(function (r) {
            if (activeProjectId > 0 && Number(r.get('project_id')) !== activeProjectId) return;
            cAll++;
            var st = String(r.get('status') || '').toUpperCase();
            var rem = parseFloat(r.get('qty_remaining') || 0);
            if ((st === 'ACTIVE' || st === 'PARTIAL_ISSUED') && rem > 0.0001) cIssue++;
            else if (st === 'PENDING_PO') cPend++;
            else if (st === 'PO') cPo++;
        });
        function box(mode, title, cnt, sub, col, bg) {
            var bd = (activeFilter === mode) ? ('2px solid ' + col) : '1px solid #334155';
            return '<div class="alloc-kpi" data-m="' + mode + '" style="cursor:pointer;padding:8px 12px;border-radius:8px;background:' + bg + ';border:' + bd + ';">' +
                   '<div style="display:flex;justify-content:space-between;align-items:center;"><span style="font-size:10.5px;font-weight:700;color:#94a3b8;">' + title + '</span>' +
                   '<span style="font-size:16px;font-weight:800;color:' + col + ';">' + cnt + '</span></div>' +
                   '<div style="font-size:11px;color:#cbd5e1;margin-top:2px;">' + sub + '</div></div>';
        }
        summaryBar.innerHTML =
            box('ALL', 'SEMUA ITEM', cAll, 'Tampilkan semua', '#38bdf8', '#0f172a') +
            box('READY_ISSUE', 'SIAP ISSUE (ACTIVE)', cIssue, 'Stok terkunci &rarr; Issue', '#34d399', 'rgba(16,185,129,0.08)') +
            box('PENDING_PO', 'PERLU BUAT PO', cPend, 'Stok kosong &rarr; Buat PO', '#fbbf24', 'rgba(245,158,11,0.08)') +
            box('WAITING_PO', 'MENUNGGU PO', cPo, 'Sudah PO &rarr; GRN/WH Rcv', '#60a5fa', 'rgba(59,130,246,0.08)');
        var els = summaryBar.querySelectorAll('.alloc-kpi');
        for (var i = 0; i < els.length; i++) {
            els[i].onclick = function () {
                var m = this.getAttribute('data-m');
                activeFilter = (activeFilter === m && m !== 'ALL') ? 'ALL' : m;
                renderCards(); applyFilter();
            };
        }
    }

    function renderDetail(d) {
        if (!d) { dtlDiv.style.display = 'none'; return; }
        dtlDiv.innerHTML = '<div style="padding:10px;color:#94a3b8;">Memuat riwayat transaksi <b>' + enc(d.material_name) + '</b>...</div>';
        dtlDiv.style.display = 'block';
        Ext.Ajax.request({
            url: '../php-crud/material_allocationCRD.php',
            method: 'POST',
            params: { task: 'get_material_history', project_id: d.project_id, material_id: d.material_id },
            success: function (resp) {
                var res = Ext.util.JSON.decode(resp.responseText);
                var items = (res.success && res.data && res.data.items) ? res.data.items : [];
                var rows = '';
                Ext.each(items, function (it, idx) {
                    var tp = String(it.trx_type || '');
                    var col = tp.indexOf('ISSUING') >= 0 ? '#f87171' : (tp.indexOf('RECEIVING') >= 0 ? '#34d399' : (tp.indexOf('GRN') >= 0 ? '#2dd4bf' : (tp.indexOf('SPK') >= 0 ? '#c084fc' : (tp.indexOf('ALOKASI') >= 0 ? '#38bdf8' : '#fbbf24'))));
                    var sign = tp.indexOf('ISSUING') >= 0 ? '-' : '';
                    rows += '<tr style="border-bottom:1px solid #1e293b;">' +
                        '<td style="padding:6px 8px;">' + (idx + 1) + '</td>' +
                        '<td style="padding:6px 8px;white-space:nowrap;">' + enc(it.trx_date || '-') + '</td>' +
                        '<td style="padding:6px 8px;"><span style="padding:2px 7px;border-radius:4px;font-size:10.5px;font-weight:700;background:rgba(30,41,59,0.9);color:' + col + ';border:1px solid ' + col + ';">' + enc(tp) + '</span></td>' +
                        '<td style="padding:6px 8px;font-weight:700;color:#f8fafc;">' + enc(it.doc_no || '-') + '</td>' +
                        '<td style="padding:6px 8px;color:#cbd5e1;">' + enc(it.ref_info || '-') + '</td>' +
                        '<td style="padding:6px 8px;text-align:right;font-weight:700;color:' + col + ';">' + sign + fmtQty(it.qty) + ' ' + enc(d.unit || '') + '</td>' +
                        '<td style="padding:6px 8px;text-align:center;"><span style="font-size:11px;font-weight:700;color:#94a3b8;">' + enc(String(it.doc_status || '-').toUpperCase()) + '</span></td></tr>';
                });
                var tblHead = '<tr style="background:#1e293b;color:#94a3b8;font-size:10.5px;text-transform:uppercase;">' +
                    '<th style="padding:6px 8px;text-align:left;">No</th><th style="padding:6px 8px;text-align:left;">Tanggal</th><th style="padding:6px 8px;text-align:left;">Jenis Transaksi</th>' +
                    '<th style="padding:6px 8px;text-align:left;">No. Dokumen</th><th style="padding:6px 8px;text-align:left;">Gudang / Supplier / Mandor</th>' +
                    '<th style="padding:6px 8px;text-align:right;">Qty</th><th style="padding:6px 8px;text-align:center;">Status</th></tr>';
                dtlDiv.innerHTML =
                    '<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:8px;">' +
                    '<div><b style="font-size:14px;color:#38bdf8;">History Transaksi Material: ' + enc(d.material_name) + ' (' + enc(d.material_code) + ')</b>' +
                    '<span style="font-size:12px;color:#94a3b8;margin-left:10px;">Proyek: <b style="color:#e2e8f0;">' + enc(d.project_name) + '</b></span></div>' +
                    '<div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;"><span style="font-size:12px;color:#cbd5e1;">RAB: <b>' + fmtQty(d.qty_rab) + '</b> &nbsp;|&nbsp; Alokasi: <b style="color:#38bdf8;">' + fmtQty(d.qty_allocated) + '</b> &nbsp;|&nbsp; Sudah Issue: <b style="color:#f87171;">' + fmtQty(d.qty_issued) + '</b> &nbsp;|&nbsp; Sisa Alokasi: <b style="color:#34d399;">' + fmtQty(d.qty_remaining) + ' ' + enc(d.unit || '') + '</b></span>' + ((parseFloat(d.qty_remaining || 0) > 0.0001 && (d.status === 'ACTIVE' || d.status === 'PARTIAL_ISSUED')) ? '<button type="button" onclick="window.location.href=\'router?id=144&allocation_id=' + d.id + '&project_id=' + d.project_id + '\'" style="padding:5px 12px;background:#0284c7;color:#fff;border:1px solid #38bdf8;border-radius:5px;font-size:11.5px;font-weight:700;cursor:pointer;">&#10148; Issue Material Ini</button>' : '') + '</div></div>' +
                    '<table style="width:100%;border-collapse:collapse;font-size:12px;">' + tblHead +
                    (rows || '<tr><td colspan="7" style="padding:12px;text-align:center;">Belum ada riwayat transaksi untuk material ini.</td></tr>') + '</table>';
            }
        });
    }

    mainDs.on('load', function () {
        renderProjectCards(); renderCards(); applyFilter();
        if (mainDs.getCount() > 0) renderDetail(mainDs.getAt(0).data);
    });
    return renderDetail;
};
