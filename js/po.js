/*
  Document      : po.js
  Description   : Purchase Order. Grid utama = daftar PO; klik baris -> panel detail di bawah grid
                   (item, qty diterima, nilai dalam mata uang PO / anggaran, tombol aksi status).
                   Add/Edit membuka editor (header + grid item).
                   MULTI CURRENCY: satu PO = satu mata uang (mis. IDR untuk beli lokal, USD untuk impor).
                   Anggaran proyek punya mata uang sendiri (mis. USD). Nilai PO dikonversi ke mata uang
                   anggaran (nilai x kurs PO / kurs anggaran) lalu dibatasi:
                     - per baris RAB : qty <= kuota, nilai <= sisa nilai RAB
                     - total proyek  : total PO <= total RAB (dan <= budget proyek bila diisi)
                   Menerima draft dari Purchase Planning lewat sessionStorage 'po_draft_from_planning'.
                   Alur status: Draft -> Diajukan -> Disetujui -> Selesai (Dibatalkan dari Draft/Diajukan/Disetujui
                   selama belum ada GRN). Edit & Delete hanya untuk PO berstatus Draft.
                   [PPN - TAHAP 1] PPN Masukan (tarif default 11%). Mode per PO: NONE (tanpa PPN) /
                   EXCL (harga belum termasuk PPN) / INCL (harga sudah termasuk PPN). Kontrol anggaran RAB memakai DPP.
  Backend       : /proyek/php-crud/poCRD.php
*/

Ext.onReady(function () {
    /*Ext.util.CSS.createStyleSheet(
        '.grid-compact-wrap .x-grid3-hd-inner { white-space: normal !important; line-height: 1.2 !important; padding: 6px 4px !important; height: auto !important; }' +
        '.grid-compact-wrap .x-grid3-cell-inner { padding-left: 5px !important; padding-right: 5px !important; }',
        'po-grid-style'
    );
    Ext.util.CSS.createStyleSheet(
        '.grid-compact-wrap .x-grid3-hd-inner { white-space: normal !important; text-overflow: clip !important; line-height: 1.2 !important; padding: 6px 4px !important; height: auto !important; }' +
        '.grid-compact-wrap .x-grid3-cell-inner { padding-left: 5px !important; padding-right: 5px !important; }',
        'po-grid-style'
    );
        Ext.util.CSS.createStyleSheet(
        //1. Samakan tinggi dan ratakan posisi vertikal seluruh sel header 
        '.grid-compact-wrap .x-grid3-header td { vertical-align: middle !important; }' +
        '.grid-compact-wrap .x-grid3-hd-inner { ' +
            'white-space: normal !important; ' +
            'text-overflow: clip !important; ' +
            'line-height: 1.2 !important; ' +
            'padding: 4px 4px !important; ' +
            'height: 32px !important; ' +       //Tinggi seragam untuk 1 atau 2 baris 
            'display: flex !important; ' +
            'align-items: center !important; ' +   //Teks rata tengah vertikal 
            'justify-content: center !important; ' +  //Teks rata tengah horizontal 
            'text-align: center !important; ' +
        '}' +
         2. Khusus kolom pertama (Material) tetap rata kiri
        '.grid-compact-wrap .x-grid3-td-budget_item_id .x-grid3-hd-inner { justify-content: flex-start !important; text-align: left !important; }' +
         3. Padding sel data tetap ramping 
        '.grid-compact-wrap .x-grid3-cell-inner { padding-left: 5px !important; padding-right: 5px !important; }',
        'po-grid-style'
    );*/

    Ext.QuickTips.init();
    Ext.util.CSS.createStyleSheet(
        '#poHeaderCard { background: linear-gradient(180deg, #0b2236 0%, #071726 100%); border: 1px solid #1d4c6d; border-radius: 8px; padding: 14px 16px 10px 16px; margin-bottom: 12px; box-shadow: 0 4px 14px rgba(0,0,0,0.28); }' +
        'html[data-theme="light"] #poHeaderCard { background: #f8fafc !important; border-color: #cbd5e1 !important; box-shadow: 0 2px 8px rgba(15,23,42,0.06) !important; }' +
        '#poHdrForm .x-form-item, #poPpnForm .x-form-item, #poBudForm .x-form-item { margin-bottom: 8px !important; }' +
        '#poHdrForm .x-form-item-label, #poPpnForm .x-form-item-label, #poBudForm .x-form-item-label { font-size: 12.5px !important; font-weight: 600 !important; color: #93c5fd !important; padding-top: 4px !important; }' +
        'html[data-theme="light"] #poHdrForm .x-form-item-label, html[data-theme="light"] #poPpnForm .x-form-item-label, html[data-theme="light"] #poBudForm .x-form-item-label { color: #334155 !important; }' +
        '#poHdrForm .x-form-display-field, #poPpnForm .x-form-display-field, #poBudForm .x-form-display-field { font-size: 12.5px !important; line-height: 1.45 !important; padding-top: 4px !important; color: #cbd5e1 !important; }' +
        '#poPpnForm { border-top: 1px dashed rgba(56, 189, 248, 0.22); padding-top: 10px; margin-top: 2px; }' +
        '#poBudForm .x-form-display-field { background: rgba(14, 165, 233, 0.08); border: 1px solid rgba(56, 189, 248, 0.22); border-radius: 5px; padding: 6px 10px !important; color: #bae6fd !important; }' +
        'html[data-theme="light"] #poBudForm .x-form-display-field { background: #e0f2fe !important; border-color: #7dd3fc !important; color: #0369a1 !important; }' +
        '#btnAddPoRow { padding: 7px 14px !important; font-size: 12.5px !important; font-weight: 600 !important; border-radius: 6px !important; margin-bottom: 8px !important; background: #0284c7 !important; box-shadow: 0 2px 6px rgba(2,132,199,0.35); }' +
        '#btnAddPoRow:hover { background: #0369a1 !important; }' +
        '.po-editor-grid .x-grid3-hd-inner { white-space: normal !important; line-height: 1.25 !important; font-size: 11.5px !important; padding: 6px 4px !important; }' +
        '.po-editor-grid .x-grid3-cell-inner { font-size: 12.5px !important; padding: 6px 5px !important; }' +
        '.po-editor-grid .x-grid3-td-budget_item_id .x-grid3-cell-inner { white-space: normal !important; line-height: 1.35 !important; }',
        'po-readability-style'
    );
    document.getElementById("mainHeaderText").innerHTML = "Purchase <em>Order</em>";

    var CRD = main_url + '/php-crud/poCRD.php';

    var ACCESS_ADD = 2;
    var ACCESS_EDIT = 3;
    var EPS = 0.0001;
    var VEPS = 0.01;
    var PPN_DEFAULT_RATE = 11;
    var PPN_MODE_DATA = [
        ['NONE', 'Tanpa PPN'],
        ['EXCL', 'PPN belum termasuk harga (exclude)'],
        ['INCL', 'PPN sudah termasuk harga (include)']
    ];

    var dataRecord = null;
    var editingId = 0;
    var hdrForm = null, budForm = null;
    var fDate, fEtaDate, fProject, fSupplier, fCurrency, fRate, fRateInfo, fNotes, fBudRate, fBudInfo;
    var fPpnMode, fPpnRate, fPpnInfo, ppnForm = null;
    var ppnManual = false;
    var rateManual = false;
    var budRateManual = false;
    var rateReq = 0, budRateReq = 0;
    var budgetInfo = { id: null, code: '', isBase: true, baseCode: 'IDR', totalLimit: 0, totalCommitted: 0, ceiling: null };

    function getFormAccess() {
        return (typeof formAccess !== 'undefined') ? formAccess : (window.formAccess || 0);
    }

    function enc(v) { return Ext.util.Format.htmlEncode(v == null ? '' : v); }
    function num(v) {
        if (typeof v === 'number') return isFinite(v) ? v : 0;
        var n = parseFloat(String(v == null ? 0 : v).replace(/,/g, ''));
        return isFinite(n) ? n : 0;
    }
    function fmtDateParam(fld) {
        if (!fld) return '';
        var raw = String(fld.getRawValue ? fld.getRawValue() : '').trim();
        var m = raw.match(/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/);
        if (m) return m[3] + '-' + ('0' + m[2]).slice(-2) + '-' + ('0' + m[1]).slice(-2);
        var mIso = raw.match(/^(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})$/);
        if (mIso) return mIso[1] + '-' + ('0' + mIso[2]).slice(-2) + '-' + ('0' + mIso[3]).slice(-2);
        var v = fld.getValue();
        if (v instanceof Date && !isNaN(v.getTime())) {
            return v.getFullYear() + '-' + ('0' + (v.getMonth() + 1)).slice(-2) + '-' + ('0' + v.getDate()).slice(-2);
        }
        return raw;
    }
    function fmtQty(v) { return Ext.util.Format.number(num(v), '0,000.000'); }
    function fmtAmt(v) { return Ext.util.Format.number(num(v), '0,000.00'); }
    function round2(v) { return Math.round(num(v) * 100) / 100; }
    function round3(v) { return Math.round(num(v) * 1000) / 1000; }

    // [PPN] helper
    function ppnMode() { return (fPpnMode && fPpnMode.getValue()) || 'NONE'; }
    function ppnRate() { return ppnMode() === 'NONE' ? 0 : num(fPpnRate && fPpnRate.getValue()); }
    function ppnCalc(subtotal, mode, rate) {
        subtotal = round2(subtotal);
        rate = num(rate);
        if (mode === 'NONE' || !(rate > 0)) return { subtotal: subtotal, dpp: subtotal, ppn: 0, total: subtotal };
        if (mode === 'INCL') {
            var dpp = round2(subtotal / (1 + rate / 100));
            return { subtotal: subtotal, dpp: dpp, ppn: round2(subtotal - dpp), total: subtotal };
        }
        var ppn = round2(subtotal * rate / 100);
        return { subtotal: subtotal, dpp: subtotal, ppn: ppn, total: round2(subtotal + ppn) };
    }
    function ppnRowDpp(sub) {
        return ppnMode() === 'INCL' ? round2(num(sub) / (1 + ppnRate() / 100)) : num(sub);
    }
    function ppnText(mode, rate) {
        if (mode === 'EXCL') return 'Exclude ' + num(rate) + '%';
        if (mode === 'INCL') return 'Include ' + num(rate) + '%';
        return 'Tanpa PPN';
    }
    function supplierIsPkp(id) {
        var r = id ? supplierDs.getById(id) : null;
        return !!r && r.get('is_pkp') === true;
    }

    var ACTION_LABEL = {
        Diajukan: 'Ajukan', Disetujui: 'Setujui', Draft: 'Kembalikan ke Draft',
        Selesai: 'Tutup PO (Selesai)', Dibatalkan: 'Batalkan PO'
    };

    function ajax(params, onOk, onFail) {
        Ext.Ajax.request({
            url: CRD,
            method: 'POST',
            params: params,
            success: function (response) {
                var res;
                try { res = Ext.util.JSON.decode(response.responseText); }
                catch (e) { Ext.Msg.alert('Gagal', 'Respons server tidak valid (cek error_log PHP).'); return; }
                onOk(res);
            },
            failure: function () {
                if (onFail) onFail(); else Ext.Msg.alert('Gagal', 'Gagal menghubungi server.');
            }
        });
    }

    // ------------------------------------------------------------
    // 0. Panel Detail (di bawah grid utama)
    // ------------------------------------------------------------
    var gridContainer = document.getElementById('divMainGrid');
    var GridMainHeight = (maxGridHeight(document.getElementById('divMainGrid')));
    var DtlHeight = Math.round(GridMainHeight - (GridMainHeight * 0.6) - 30);

    var dtlDiv = document.createElement('div');
    dtlDiv.id = 'poDtlContainer';
    dtlDiv.className = 'detail-panel-container';
    dtlDiv.style.display = 'none';
    dtlDiv.style.maxHeight = DtlHeight + 'px';
    dtlDiv.style.overflowY = 'auto';

    if (gridContainer && gridContainer.parentNode) {
        gridContainer.parentNode.insertBefore(dtlDiv, gridContainer.nextSibling);
    }

    function loadDetailPanel(id) {
        ajax({ task: 'load_po', id: id }, function (res) {
            if (!res.success) {
                dtlDiv.innerHTML = '<div style="padding:10px">' + enc(res.message || 'Gagal memuat detail PO.') + '</div>';
                dtlDiv.style.display = 'block';
                return;
            }
            renderDetailPanel(res.data);
        }, function () {
            dtlDiv.innerHTML = '<div style="padding:10px">Gagal terhubung ke server.</div>';
            dtlDiv.style.display = 'block';
        });
    }

    function renderDetailPanel(d) {
        var h = d.header || {}, items = d.items || [], actions = d.allowed_actions || [], grand = 0;
        var cur = h.currency_code || 'IDR';
        var bud = h.budget_code || cur;
        var sameCur = (!h.budget_currency_id) || (h.budget_currency_id === h.currency_id) || (bud === cur);
        var hasPpn = !!h.ppn_mode && h.ppn_mode !== 'NONE';
        var extraTd = sameCur ? '' : '<td></td>';

        var csItems = [];
        Ext.each(items, function (i) {
            if (String(i.material_source || '').toUpperCase() === 'CLIENT_SUPPLIED') {
                csItems.push(i.description || i.item_name || '');
            }
        });
        var csBanner = csItems.length
            ? '<div style="margin-top:10px; padding:8px 12px; font-size:12px">' +
              '&#9432; ' + csItems.length + ' item <b>Titipan Klien</b> (' + enc(csItems.slice(0, 3).join(', ')) + (csItems.length > 3 ? ', …' : '') +
              '): harga beli Rp 0, tidak ada pembelian; penerimaan fisik & mutasi stok Rp 0 tanpa jurnal.</div>'
            : '';

                var topActionHtml = '<div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;justify-content:flex-end;">' +
            '<button type="button" id="btnPrintPoVendorTop" style="padding:7px 14px;background:#0284c7;color:#fff;border:1px solid #38bdf8;border-radius:5px;cursor:pointer;font-weight:700;font-size:12px;">&#128424; Print PO (Vendor)</button>';
        if (actions.length) {
            Ext.each(actions, function (to) {
                var bg = to === 'Dibatalkan' ? '#991b1b' : (to === 'Draft' ? '#475569' : '#047857');
                topActionHtml += '<button type="button" class="poActionBtn" data-to="' + enc(to) + '" style="padding:7px 14px;background:' + bg +
                        ';color:#fff;border:1px solid rgba(255,255,255,0.2);border-radius:5px;cursor:pointer;font-weight:700;font-size:12px;">' + enc(ACTION_LABEL[to] || to) + '</button>';
            });
        }
        topActionHtml += '</div>';
        var html = '<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:8px;">' +
                   '<h3 class="detail-title" style="margin:0;">Detail PO: ' + enc(h.po_number) +
                   ' <span>(' + enc(h.status) + ')</span></h3>' + topActionHtml + '</div>' +
                   '<hr class="detail-hr" />' +
                   '<div style="padding:4px 2px 10px 2px">Tanggal: <b>' + enc(h.po_date) + '</b> &nbsp;|&nbsp; Tgl ETA: <b>' + enc(h.eta_date || '-') + '</b> &nbsp;|&nbsp; Proyek: <b>' + enc(h.project_name) +
                   '</b> &nbsp;|&nbsp; Supplier: <b>' + enc(h.supplier_name || '-') + '</b> &nbsp;|&nbsp; Mata uang PO: <b>' + enc(cur) +
                   '</b> (kurs ' + fmtAmt(h.exch_rate) + ')' +
                   (sameCur ? '' : ' &nbsp;|&nbsp; Mata uang anggaran: <b>' + enc(bud) + '</b> (kurs ' + fmtAmt(h.budget_exch_rate) + ')') +
                   ' &nbsp;|&nbsp; PPN: <b>' + enc(ppnText(h.ppn_mode, h.ppn_rate)) + '</b>' +
                   (h.notes ? ' &nbsp;|&nbsp; Catatan: ' + enc(h.notes) : '') + '</div>' +
                   '<table class="detail-table" width="100%" cellSpacing="0" cellPadding="0">' +
                   '<thead><tr class="header-row">' +
                   '<th align="left">Material</th>' +
                   '<th align="right">Qty PO</th>' +
                   '<th align="right">Qty Diterima</th>' +
                   '<th align="right">Harga Satuan (' + enc(cur) + ')</th>' +
                   '<th align="right">Subtotal (' + enc(cur) + ')</th>' +
                   (sameCur ? '' : '<th align="right">Setara ' + enc(bud) + '</th>') +
                   '</tr></thead><tbody>';

        if (!items.length) {
            html += '<tr><td colspan="6" style="padding:15px; text-align:center">Belum ada item.</td></tr>';
        }
        Ext.each(items, function (i) {
            var sub = num(i.qty) * num(i.unit_price);
            grand += sub;
            html += '<tr class="data-row">' +
                    '<td align="left" style="white-space:normal !important; overflow-wrap:break-word; word-wrap:break-word">' + enc(i.description) + ' <span>(' + enc(i.material_code || '') + ')</span></td>' +
                    '<td align="right">' + fmtQty(i.qty) + ' ' + enc(i.unit || '') + '</td>' +
                    '<td align="right">' + fmtQty(i.qty_received) + '</td>' +
                    '<td align="right">' + fmtAmt(i.unit_price) + '</td>' +
                    '<td align="right" class="subtotal-val">' + fmtAmt(sub) + '</td>' +
                    (sameCur ? '' : '<td align="right">' + fmtAmt(i.amount_budget) + '</td>') +
                    '</tr>';
        });
        html += '<tr class="data-row"><td colspan="4" align="right"><b>' + (hasPpn ? 'Jumlah harga item' + (h.ppn_mode === 'INCL' ? ' (sudah termasuk PPN)' : '') : 'Total') + ' (' + enc(cur) + ')</b></td>' +
                '<td align="right" class="subtotal-val"><b>' + fmtAmt(grand) + '</b></td>' +
                (sameCur ? '' : '<td align="right" class="subtotal-val"><b>' + fmtAmt(h.total_budget) + ' ' + enc(bud) + '</b></td>') + '</tr>';
        if (hasPpn) {
            html += '<tr class="data-row"><td colspan="4" align="right">DPP (' + enc(cur) + ')</td><td align="right" class="subtotal-val">' + fmtAmt(h.dpp) + '</td>' + extraTd + '</tr>' +
                    '<tr class="data-row"><td colspan="4" align="right">PPN ' + enc(h.ppn_rate) + '% (' + enc(cur) + ')</td><td align="right" class="subtotal-val">' + fmtAmt(h.ppn_amount) + '</td>' + extraTd + '</tr>' +
                    '<tr class="data-row"><td colspan="4" align="right"><b>Total + PPN (' + enc(cur) + ')</b></td><td align="right" class="subtotal-val"><b>' + fmtAmt(h.grand_total) + '</b></td>' + extraTd + '</tr>';
            if (cur !== 'IDR') {
                html += '<tr class="data-row"><td colspan="4" align="right">PPN setara IDR (kurs PO ' + fmtAmt(h.exch_rate) + ')</td><td align="right">' + fmtAmt(h.ppn_idr) + '</td>' + extraTd + '</tr>';
            }
        }
        html += '</tbody></table>' + csBanner;

        if (actions.length && (h.status === 'Draft' || h.status === 'Diajukan')) {
            var warn = [];
            Ext.each(items, function (i) {
                if (i.qty_to_buy !== undefined && i.qty_to_buy !== null) {
                    var tb = num(i.qty_to_buy);
                    var qty = num(i.qty);
                    if (qty > tb + EPS) {
                        warn.push(enc(i.description || '') + ': qty PO ' + fmtQty(qty) + ' > kebutuhan bersih ' + fmtQty(tb) + ' ' + enc(i.unit || ''));
                    }
                }
            });
            if (warn.length) {
                html += '<div style="margin-top:10px; padding:8px 12px; font-size:12px">' +
                        '&#9888; Validasi release akan membaca ulang stok & kuota RAB. Baris berikut melebihi kebutuhan bersih:<br/>' +
                        warn.join('<br/>') + '</div>';
            }
        }

        

        dtlDiv.innerHTML = html;
        dtlDiv.style.display = 'block';

        var btnPrintVendorTop = document.getElementById('btnPrintPoVendorTop');
        if (btnPrintVendorTop) { btnPrintVendorTop.onclick = function () { printPoVendor(d); }; }
        var btnPrintVendor = document.getElementById('btnPrintPoVendor');
        if (btnPrintVendor) {
            btnPrintVendor.onclick = function () { printPoVendor(d); };
        }

        var btns = dtlDiv.querySelectorAll('.poActionBtn');
        for (var i = 0; i < btns.length; i++) {
            btns[i].onclick = function () { changeStatus(h.id, h.po_number, this.getAttribute('data-to')); };
        }
    }

    function printPoVendor(d) {
        var h = d.header || {}, items = d.items || [];
        var cur = h.currency_code || 'IDR';
        var hasPpn = !!h.ppn_mode && h.ppn_mode !== 'NONE';
        var itemRows = '';
        Ext.each(items, function (it, idx) {
            var sub = num(it.qty) * num(it.unit_price);
            itemRows += '<tr>' +
                '<td style="text-align:center">' + (idx + 1) + '</td>' +
                '<td>' + enc(it.material_code || '-') + '</td>' +
                '<td>' + enc(it.description || '') + '</td>' +
                '<td style="text-align:right">' + fmtQty(it.qty) + ' ' + enc(it.unit || '') + '</td>' +
                '<td style="text-align:right">' + fmtAmt(it.unit_price) + '</td>' +
                '<td style="text-align:right">' + fmtAmt(sub) + '</td>' +
            '</tr>';
        });

        var totalsHtml = '<tr><td colspan="5" style="text-align:right"><b>Subtotal (' + enc(cur) + ')</b></td><td style="text-align:right"><b>' + fmtAmt(h.subtotal) + '</b></td></tr>';
        if (hasPpn) {
            totalsHtml += '<tr><td colspan="5" style="text-align:right">DPP (' + enc(cur) + ')</td><td style="text-align:right">' + fmtAmt(h.dpp) + '</td></tr>' +
                '<tr><td colspan="5" style="text-align:right">PPN ' + enc(h.ppn_rate) + '% (' + enc(cur) + ')</td><td style="text-align:right">' + fmtAmt(h.ppn_amount) + '</td></tr>' +
                '<tr><td colspan="5" style="text-align:right"><b>GRAND TOTAL (' + enc(cur) + ')</b></td><td style="text-align:right"><b>' + fmtAmt(h.grand_total) + '</b></td></tr>';
        }

        var stPo = String(h.status || 'Draft');
        var wmText = '';
        if (stPo === 'Draft') wmText = 'DRAFT - BELUM DISETUJUI';
        else if (stPo === 'Diajukan') wmText = 'DIAJUKAN - BELUM DISETUJUI';
        else if (stPo === 'Dibatalkan') wmText = 'DIBATALKAN';
        var wmHtml = wmText ? ('<div class="wm-po">' + enc(wmText) + '</div>') : '';

        var htmlDoc = 
            '<html><head><title>PO ' + enc(h.po_number) + '</title>' +
            '<style>body{font-family:Arial,sans-serif;font-size:12px;margin:24px;color:#111;position:relative}' +
            'table{width:100%;border-collapse:collapse;margin-top:14px;position:relative;z-index:1}' +
            'th,td{border:1px solid #333;padding:7px 9px}th{background:#f3f4f6}' +
            '.meta td{border:none;padding:3px 4px}' +
            '.wm-po{position:fixed;top:46%;left:50%;transform:translate(-50%,-50%) rotate(-32deg);font-size:48px;font-weight:900;letter-spacing:4px;color:rgba(220,38,38,0.16);border:6px solid rgba(220,38,38,0.18);padding:16px 32px;border-radius:12px;white-space:nowrap;pointer-events:none;z-index:9999;text-transform:uppercase}' +
            '@media print{.no-print{display:none}.wm-po{-webkit-print-color-adjust:exact;print-color-adjust:exact}}</style></head><body>' +
            wmHtml +
            '<div class="no-print" style="text-align:right;margin-bottom:10px">' +
            '<button onclick="window.print()" style="padding:6px 14px;cursor:pointer">Cetak / Simpan PDF</button></div>' +
            '<h2 style="margin:0;border-bottom:2px solid #111;padding-bottom:6px">PURCHASE ORDER (PO)</h2>' +
            '<table class="meta" style="margin-top:10px"><tr>' +
            '<td width="55%"><b>Kepada Vendor:</b><br/>' + enc(h.supplier_name || '-') + '</td>' +
            '<td width="45%"><b>No. PO:</b> ' + enc(h.po_number) + '<br/><b>Tanggal:</b> ' + enc(h.po_date) + '<br/><b>Tgl ETA:</b> ' + enc(h.eta_date || '-') + '<br/><b>Proyek:</b> ' + enc(h.project_name) + '<br/><b>Status:</b> ' + enc(h.status) + '</td>' +
            '</tr></table>' +
            '<table><thead><tr>' +
            '<th width="35">No</th><th width="110">Kode</th><th>Deskripsi Material</th><th width="110">Qty</th><th width="120">Harga Satuan</th><th width="130">Total</th>' +
            '</tr></thead><tbody>' + itemRows + totalsHtml + '</tbody></table>' +
            (h.notes ? '<p style="margin-top:12px"><b>Catatan:</b> ' + enc(h.notes) + '</p>' : '') +
            '<table class="meta" style="margin-top:45px;text-align:center"><tr>' +
            '<td width="33%">Dibuat Oleh,<br/><br/><br/><br/>(___________________)</td>' +
            '<td width="33%">Disetujui Oleh,<br/><br/><br/><br/>(___________________)</td>' +
            '<td width="33%">Konfirmasi Vendor,<br/><br/><br/><br/>(___________________)</td>' +
            '</tr></table></body></html>'
        ;
        var oldFrame = document.getElementById('poPrintIframe');
        if (oldFrame) oldFrame.remove();
        var iframe = document.createElement('iframe');
        iframe.id = 'poPrintIframe';
        iframe.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;visibility:hidden;';
        document.body.appendChild(iframe);
        var doc = iframe.contentWindow.document;
        doc.open();
        doc.write(htmlDoc);
        doc.close();
        setTimeout(function () {
            iframe.contentWindow.focus();
            iframe.contentWindow.print();
        }, 180);
    }

    function changeStatus(id, poNumber, to) {
        if (getFormAccess() < ACCESS_EDIT) {
            Ext.Msg.alert('Akses Ditolak', 'Anda tidak memiliki hak akses untuk mengubah status PO.');
            return;
        }
        Ext.Msg.confirm('Ubah Status PO',
            'Ubah status PO <b>' + enc(poNumber) + '</b> menjadi <b>' + enc(to) + '</b>?',
            function (btn) {
                if (btn !== 'yes') return;
                ajax({ task: 'change_status', id: id, to: to }, function (res) {
                    Ext.Msg.alert(res.success ? 'Sukses' : 'Gagal', res.message || '');
                    if (res.success) {
                        mainDs.load();
                        if (dataRecord && dataRecord.id === id) dataRecord.status = to;
                        updateMainButtons();
                        loadDetailPanel(id);
                    }
                });
            });
    }

    // ------------------------------------------------------------
    // 1. Fields & Stores
    // ------------------------------------------------------------
    var poField = [
        { name: 'id' }, { name: 'po_number' }, { name: 'po_date' }, { name: 'eta_date' },
        { name: 'project_id' }, { name: 'project_name' },
        { name: 'supplier_id' }, { name: 'supplier_name' },
        { name: 'currency_id' }, { name: 'currency_code' }, { name: 'exch_rate', type: 'float' },
        { name: 'status' }, { name: 'posisi_po' }, { name: 'notes' },
        { name: 'item_count', type: 'int' }, { name: 'total_amount', type: 'float' },
        { name: 'total_budget', type: 'float' }, { name: 'budget_code' },
        { name: 'ppn_mode' }, { name: 'ppn_rate', type: 'float' }, { name: 'dpp', type: 'float' },
        { name: 'ppn_amount', type: 'float' }, { name: 'grand_total', type: 'float' }, { name: 'ppn_idr', type: 'float' }
    ];

    var projectDs = new Ext.data.Store({
        url: CRD, baseParams: { task: 'list_project_options' },
        reader: new Ext.data.JsonReader({ root: 'data', idProperty: 'id' },
            [{ name: 'id' }, { name: 'name' }, { name: 'budget_currency_id' }, { name: 'budget_code' }, { name: 'budget_is_base' }])
    });
    var supplierDs = new Ext.data.Store({
        url: CRD, baseParams: { task: 'list_suppliers' },
        reader: new Ext.data.JsonReader({ root: 'data', idProperty: 'id' }, [{ name: 'id' }, { name: 'name' }, { name: 'is_pkp' }, { name: 'npwp_no' }])
    });
    var currencyDs = new Ext.data.Store({
        url: CRD, baseParams: { task: 'list_currencies' },
        reader: new Ext.data.JsonReader({ root: 'data', idProperty: 'id' }, [{ name: 'id' }, { name: 'init' }, { name: 'name' }, { name: 'is_base' }])
    });

    var rabDs = new Ext.data.Store({
        url: CRD, baseParams: { task: 'list_rab_items' },
        reader: new Ext.data.JsonReader({ root: 'data', idProperty: 'budget_item_id' }, [
            { name: 'budget_item_id' }, { name: 'material_id' }, { name: 'material_code' }, { name: 'material_name' },
            { name: 'unit' }, { name: 'qty_plan', type: 'float' }, { name: 'tolerance_pct', type: 'float' },
            { name: 'unit_price_plan', type: 'float' }, { name: 'qty_ordered', type: 'float' },
            { name: 'qty_remaining', type: 'float' }, { name: 'qty_quota', type: 'float' },
            { name: 'value_plan', type: 'float' }, { name: 'value_limit', type: 'float' },
            { name: 'value_committed', type: 'float' }, { name: 'value_remaining', type: 'float' },
            { name: 'qty_on_hand', type: 'float' }, { name: 'qty_to_buy', type: 'float' },
            { name: 'material_source' },
            { name: 'label', convert: function (v, r) {
                return r.material_name + ' (' + r.material_code + ') - sisa RAB ' + round3(r.qty_remaining) + ' ' + r.unit;
            } }
        ])
    });

    var itemField = [
        { name: 'budget_item_id' }, { name: 'material_id' }, { name: 'material_code' }, { name: 'material_name' },
        { name: 'unit' }, { name: 'qty', type: 'float' }, { name: 'unit_price', type: 'float' },
        { name: 'subtotal', type: 'float' }, { name: 'amount_budget', type: 'float' },
        { name: 'quota', type: 'float' }, { name: 'qty_on_hand', type: 'float' }, { name: 'qty_to_buy', type: 'float' },
        { name: 'value_remaining', type: 'float' },
        { name: 'rab_price', type: 'float' }, { name: 'price_manual' }, { name: 'flag' },
        { name: 'material_source' }
    ];
    var itemDs = new Ext.data.Store({ reader: new Ext.data.JsonReader({ root: 'data' }, itemField) });

    mainDs = new Ext.data.Store({
        url: CRD,
        idProperty: 'id',
        baseParams: { task: 'list_pos' },
        reader: new Ext.data.JsonReader({ root: 'data', totalProperty: 'totalCount' }, poField)
    });
    mainDs.load();

    // ------------------------------------------------------------
    // 2. Main Grid (Daftar PO)
    // ------------------------------------------------------------
    var GridMainHeight = (maxGridHeight(document.getElementById('divMainGrid')));
    var mainHeight = Math.round(GridMainHeight * 0.6);
    var gridMain = new Ext.grid.GridPanel({
        store: mainDs,
        renderTo: 'divMainGrid',
        height: mainHeight,
        columns: [
            { header: 'No. PO', dataIndex: 'po_number', width: 135 },
            {
                header: 'Posisi PO', dataIndex: 'posisi_po', width: 155, align: 'center',
                renderer: function (v) {
                    var st = String(v || '-').toUpperCase();
                    var bg = 'rgba(100,116,139,0.22)', fg = '#cbd5e1', bd = '#64748b';
                    if (st === 'START ISSUE TO PROYEK') { bg = 'rgba(139,92,246,0.24)'; fg = '#c4b5fd'; bd = '#8b5cf6'; }
                    else if (st === 'ALOKASI') { bg = 'rgba(59,130,246,0.24)'; fg = '#93c5fd'; bd = '#3b82f6'; }
                    else if (st === 'W/H COMPLETED') { bg = 'rgba(16,185,129,0.24)'; fg = '#6ee7b7'; bd = '#10b981'; }
                    else if (st === 'COMPLETED') { bg = 'rgba(34,197,94,0.24)'; fg = '#86efac'; bd = '#22c55e'; }
                    else if (st === 'PARTIAL RCV') { bg = 'rgba(245,158,11,0.24)'; fg = '#fcd34d'; bd = '#f59e0b'; }
                    else if (st === 'OPEN (BELUM RCV)') { bg = 'rgba(14,165,233,0.18)'; fg = '#7dd3fc'; bd = '#0284c7'; }
                    return '<span style="display:inline-block;padding:3px 10px;border-radius:999px;font-size:10.5px;font-weight:700;letter-spacing:0.3px;background:' + bg + ';color:' + fg + ';border:1px solid ' + bd + ';white-space:nowrap;">' + enc(st) + '</span>';
                }
            },
            { header: 'Tanggal', dataIndex: 'po_date', width: 90, align: 'center' },
            { header: 'Tgl ETA', dataIndex: 'eta_date', width: 90, align: 'center', renderer: function (v) { return v || '-'; } },
            { header: 'Proyek', dataIndex: 'project_name', width: 170, renderer: CellWrap },
            { header: 'Supplier', dataIndex: 'supplier_name', width: 140, renderer: function (v) { return CellWrap(v || '-'); } },
            { header: 'Mata Uang', dataIndex: 'currency_code', width: 75, align: 'center', renderer: function (v) { return v || 'IDR'; } },
            { header: 'Item', dataIndex: 'item_count', width: 45, align: 'center' },
            { header: 'DPP', dataIndex: 'dpp', width: 115, align: 'right', renderer: function (v) { return fmtAmt(v); } },
            {
                header: 'PPN', dataIndex: 'ppn_amount', width: 100, align: 'right',
                renderer: function (v, meta, rec) { return rec.get('ppn_mode') === 'NONE' ? '-' : fmtAmt(v); }
            },
            { header: 'Total', dataIndex: 'grand_total', width: 120, align: 'right', renderer: function (v) { return '<b>' + fmtAmt(v) + '</b>'; } },
            {
                header: 'Setara Anggaran', dataIndex: 'total_budget', width: 135, align: 'right',
                renderer: function (v, meta, rec) { return fmtAmt(v) + ' ' + enc(rec.get('budget_code') || ''); }
            },
            {
                header: 'Status', dataIndex: 'status', width: 95, align: 'center',
                renderer: function (v) {
                    return '<span style="font-weight:bold">' + enc(v || '-') + '</span>';
                }
            }
        ],
        viewConfig: { forceFit: true, scrollOffset: 0 },
        loadMask: true,
        listeners: {
            rowclick: function (grid, rowIndex) {
                var rec = grid.getStore().getAt(rowIndex);
                if (!rec) return;
                dataRecord = rec.data;
                updateMainButtons();
                loadDetailPanel(dataRecord.id);
            }
        }
    });

    function updateMainButtons() {
        mainBtnEnable('#addData');
        if (dataRecord && dataRecord.status === 'Draft') {
            mainBtnEnable('#editData');
            mainBtnEnable('#deleteData');
        } else {
            mainBtnDisable('#editData');
            mainBtnDisable('#deleteData');
        }
    }
    editDataDisable();
    updateMainButtons();

    // ------------------------------------------------------------
    // 3. Editor PO: header (form) + item grid
    // ------------------------------------------------------------
    var editorDeleter = new Extensive.grid.ItemDeleter({
        header: '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#e05353" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:middle"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>'
    });
    itemDs.on('remove', function () { recalcAll(); });

    // Urutan kolom (indeks 0..12):
    // 0: budget_item_id | 1: unit | 2: quota | 3: qty_on_hand | 4: qty_to_buy |
    // 5: material_source | 6: value_remaining | 7: qty | 8: unit_price |
    // 9: subtotal | 10: amount_budget | 11: flag | 12: editorDeleter
    var itemGrid = new stdGridEditor({
        cls: 'grid-compact-wrap po-editor-grid',
        selModel: editorDeleter,
        store: itemDs,
        renderTo: 'editorFormGrid',
        viewConfig: { forceFit: true, autoFill: true, scrollOffset: 0 },
        height: 230,
        columns: [
            {
                header: 'Material (RAB proyek)', dataIndex: 'budget_item_id', width: 230,
                editor: new myComboField({
                    store: rabDs, displayField: 'label', valueField: 'budget_item_id',
                    mode: 'local', triggerAction: 'all', forceSelection: true,
                    listeners: {
                        select: function (combo, record) {
                            var row = itemGrid.getSelectionModel().getSelected();
                            if (row) {
                                row.set('budget_item_id', record.get('budget_item_id'));
                                row.set('material_id', record.get('material_id'));
                                row.set('material_code', record.get('material_code'));
                                row.set('material_name', record.get('material_name'));
                                row.set('unit', record.get('unit'));
                                row.set('rab_price', num(record.get('unit_price_plan')));
                                row.set('price_manual', false);
                                row.set('quota', num(record.get('qty_quota')));
                                row.set('qty_on_hand', num(record.get('qty_on_hand')));
                                row.set('qty_to_buy', num(record.get('qty_to_buy')));
                                row.set('value_remaining', num(record.get('value_remaining')));
                                row.set('material_source', record.get('material_source') || 'COMPANY');
                                if (!(num(row.get('qty')) > 0)) {
                                    row.set('qty', num(record.get('qty_to_buy')) || num(record.get('qty_remaining')));
                                }
                                onRatesChanged();
                            }
                        }
                    }
                }),
                renderer: function (v, meta, record) {
                    if (record && record.get('material_name')) {
                        return enc(record.get('material_name')) + ' <span>(' + enc(record.get('material_code')) + ')</span>';
                    }
                    return '<i>-- pilih material --</i>';
                }
            },
            { header: 'Satuan', dataIndex: 'unit', width: 55, align: 'center' },
            {
                header: 'Sisa Kuota', dataIndex: 'quota', width: 80, align: 'right',
                renderer: function (v, meta, record) { return record.get('budget_item_id') ? fmtQty(v) : ''; }
            },
            {
                header: 'Stok', dataIndex: 'qty_on_hand', width: 70, align: 'right',
                renderer: function (v, meta, record) { return record.get('budget_item_id') ? fmtQty(v) : ''; }
            },
            {
                header: 'Perlu Beli', dataIndex: 'qty_to_buy', width: 75, align: 'right',
                renderer: function (v, meta, record) { return record.get('budget_item_id') ? fmtQty(v) : ''; }
            },
            {
                header: 'Sumber', dataIndex: 'material_source', width: 85, align: 'center',
                renderer: function (v, meta, record) {
                    if (!record.get('budget_item_id')) return '';
                    var cs = String(v || '').toUpperCase() === 'CLIENT_SUPPLIED';
                    return cs
                        ? '<span style="font-weight:bold" title="Material titipan klien: tidak dibeli via PO (qty_to_buy = 0, Rp 0)">&#9679; Titipan Klien</span>'
                        : 'Perusahaan';
                }
            },
            {
                header: 'Sisa Nilai RAB', dataIndex: 'value_remaining', width: 105, align: 'right',
                renderer: function (v, meta, record) { return record.get('budget_item_id') ? fmtAmt(v) : ''; }
            },
            {
                header: 'Qty PO', dataIndex: 'qty', width: 80, align: 'right',
                editor: new myNumberField({ decimalPrecision: 3 }),
                renderer: function (v) { return fmtQty(v); }
            },
            {
                header: 'Harga Satuan', dataIndex: 'unit_price', width: 100, align: 'right',
                editor: new myNumberField({ decimalPrecision: 2 }),
                renderer: function (v) { return fmtAmt(v); }
            },
            {
                header: 'Subtotal', dataIndex: 'subtotal', width: 105, align: 'right',
                renderer: function (v) { return '<b>' + fmtAmt(v) + '</b>'; }
            },
            {
                header: 'Setara Anggaran', dataIndex: 'amount_budget', width: 105, align: 'right',
                renderer: function (v) { return '<span>' + fmtAmt(v) + '</span>'; }
            },
            {
                header: 'Status', dataIndex: 'flag', width: 65, align: 'center',
                renderer: function (v) {
                    if (!v) return '';
                    return '<span style="font-weight:bold">' + enc(v) + '</span>';
                }
            },
            editorDeleter
        ],
        listeners: {
            afteredit: function (e) {
                if (e.field === 'unit_price') e.record.set('price_manual', true);
                if (e.field === 'qty' || e.field === 'unit_price' || e.field === 'budget_item_id') recalcAll();
            }
        }
    });
    itemGrid.addClass('x-grid3-gridEditor');

    (function injectExtraUI() {
        var g = document.getElementById('editorFormGrid');
        if (g && !document.getElementById('poHdrForm')) {
            var card = document.createElement('div');
            card.id = 'poHeaderCard';
            g.parentNode.insertBefore(card, g);

            var hdr = document.createElement('div');
            hdr.id = 'poHdrForm';
            card.appendChild(hdr);

            var hdrPpn = document.createElement('div');
            hdrPpn.id = 'poPpnForm';
            card.appendChild(hdrPpn);

            var hdr2 = document.createElement('div');
            hdr2.id = 'poBudForm';
            card.appendChild(hdr2);

            var btn = document.createElement('button');
            btn.id = 'btnAddPoRow';
            btn.type = 'button';
            btn.innerHTML = '+ Tambah Material';
            btn.style.cssText = 'margin-bottom:6px; padding:5px 12px; background:#2e6da4; color:#fff; border:none; border-radius:3px; cursor:pointer;';
            btn.onclick = addBlankRow;
            g.parentNode.insertBefore(btn, g);

            var totalsDiv = document.createElement('div');
            totalsDiv.style.cssText = 'padding:10px 14px; margin-top:6px; font-weight:bold; font-size:14.5px; line-height:1.5; text-align:right; background:#1f2d3a; color:#ffffff !important; border:1px solid rgba(255,255,255,0.15); border-radius:4px;';
            totalsDiv.innerHTML = '<div>Total PO: <span id="lblPoTotal" style="font-size:15.5px; color:#38bdf8;">0.00</span></div>' +
                                  '<div id="lblPoPpn" style="font-size:12.5px; font-weight:normal; margin-top:3px; color:#e2e8f0;"></div>' +
                                  '<div id="lblPoBudget" style="font-size:12.5px; font-weight:normal; margin-top:3px; color:#cbd5e1;"></div>';
            g.parentNode.insertBefore(totalsDiv, g.nextSibling);
        }
    })();

    function ensureHdrForm() {
        if (hdrForm) { hdrForm.doLayout(); ppnForm.doLayout(); budForm.doLayout(); return; }

        fDate = new Ext.form.DateField({
            fieldLabel: 'Tanggal PO', format: 'd/m/Y', altFormats: 'Y-m-d|d/m/Y|j/n/Y', value: new Date(), allowBlank: false, width: 130,
            listeners: {
                select: function () { onDateChange(); },
                change: function () { onDateChange(); }
            }
        });
        fProject = new myComboField({
            fieldLabel: 'Proyek', store: projectDs, displayField: 'name', valueField: 'id',
            mode: 'local', triggerAction: 'all', forceSelection: true, allowBlank: false, anchor: '95%',
            listeners: { select: function () { onProjectChange(); } }
        });
        fSupplier = new myComboField({
            fieldLabel: 'Supplier', store: supplierDs, displayField: 'name', valueField: 'id',
            mode: 'local', triggerAction: 'all', forceSelection: true, anchor: '95%',
            listeners: { select: function () { onSupplierChange(); } }
        });
        fCurrency = new myComboField({
            fieldLabel: 'Mata Uang PO', store: currencyDs, displayField: 'init', valueField: 'id',
            mode: 'local', triggerAction: 'all', forceSelection: true, width: 100,
            listeners: { select: function () { onCurrencyChange(); } }
        });
        fRate = new myNumberField({
            fieldLabel: 'Kurs PO', decimalPrecision: 4, value: 1, width: 110,
            listeners: { change: function () { rateManual = true; onRatesChanged(); } }
        });
        fRateInfo = new Ext.form.DisplayField({ fieldLabel: 'Sumber Kurs', value: '-', anchor: '95%' });
        fNotes = new Ext.form.TextArea({ fieldLabel: 'Catatan', anchor: '95%', height: 52, style: 'resize:vertical;' });

        var col = function (w, items) {
            return { columnWidth: w, layout: 'form', border: false, labelWidth: 100, items: items };
        };
        fEtaDate = new Ext.form.DateField({
            fieldLabel: 'Tgl ETA', format: 'd/m/Y', altFormats: 'Y-m-d|d/m/Y|j/n/Y', width: 130
        });
        hdrForm = new Ext.form.FormPanel({
            renderTo: 'poHdrForm',
            border: false,
            layout: 'column',
            bodyStyle: 'padding:4px 2px 0 2px',
            items: [col(0.34, [fDate, fEtaDate, fProject]), col(0.34, [fSupplier, fCurrency]), col(0.32, [fRate, fRateInfo, fNotes])]
        });

        fBudRate = new myNumberField({
            fieldLabel: 'Kurs Anggaran', decimalPrecision: 4, value: 1, width: 110,
            listeners: { change: function () { budRateManual = true; onRatesChanged(); } }
        });
        fBudInfo = new Ext.form.DisplayField({ hideLabel: true, value: '', anchor: '98%' });
        budForm = new Ext.form.FormPanel({
            renderTo: 'poBudForm',
            border: false,
            layout: 'column',
            bodyStyle: 'padding:0 2px 4px 2px',
            items: [col(0.34, [fBudRate]), col(0.66, [fBudInfo])]
        });
        setBudRateVisible(false);

        fPpnMode = new myComboField({
            fieldLabel: 'PPN', store: new Ext.data.ArrayStore({ fields: ['v', 't'], data: PPN_MODE_DATA }),
            displayField: 't', valueField: 'v', mode: 'local', triggerAction: 'all', forceSelection: true,
            editable: false, value: 'EXCL', anchor: '95%',
            listeners: { select: function () { ppnManual = true; onPpnModeChange(); } }
        });
        fPpnRate = new myNumberField({
            fieldLabel: 'Tarif PPN (%)', decimalPrecision: 2, value: PPN_DEFAULT_RATE, width: 80, disabled: false,
            listeners: { change: function () { onRatesChanged(); } }
        });
        fPpnInfo = new Ext.form.DisplayField({ hideLabel: true, value: '', anchor: '98%' });
        ppnForm = new Ext.form.FormPanel({
            renderTo: 'poPpnForm',
            border: false,
            layout: 'column',
            bodyStyle: 'padding:0 2px 0 2px',
            items: [col(0.34, [fPpnMode]), col(0.22, [fPpnRate]), col(0.44, [fPpnInfo])]
        });
    }

    function setBudRateVisible(v) {
        if (!fBudRate || !fBudRate.getEl()) return;
        var item = fBudRate.getEl().up('.x-form-item');
        if (item) item.setDisplayed(v);
    }

    // ---- Mata uang & kurs --------------------------------------------------
    function baseCurrencyId() {
        var id = null;
        currencyDs.each(function (r) { if (id === null && r.get('is_base') === true) id = r.get('id'); });
        return id;
    }
    function baseCurrencyCode() {
        var c = 'IDR';
        currencyDs.each(function (r) { if (r.get('is_base') === true) c = r.get('init'); });
        return c;
    }
    function currencyCode(id) {
        var r = id ? currencyDs.getById(id) : null;
        return r ? r.get('init') : baseCurrencyCode();
    }
    function poCurId() { return Number((fCurrency && fCurrency.getValue()) || baseCurrencyId()) || null; }
    function isBaseCurrency(id) {
        var r = id ? currencyDs.getById(id) : null;
        return !!r && r.get('is_base') === true;
    }
    function poRate() { return isBaseCurrency(poCurId()) ? 1 : (num(fRate && fRate.getValue()) || 1); }
    function needBudRate() {
        return !!budgetInfo.id && poCurId() !== budgetInfo.id && !budgetInfo.isBase;
    }
    function budRate() {
        if (!budgetInfo.id) return 1;
        if (poCurId() === budgetInfo.id) return poRate();
        if (budgetInfo.isBase) return 1;
        return num(fBudRate && fBudRate.getValue());
    }
    // Jika PO dan anggaran berbeda mata uang dan kurs anggaran belum diisi, fallback ke 1 agar harga satuan RAB tetap tampil
    function factor() {
        if (!budgetInfo.id) return 1;
        if (poCurId() === budgetInfo.id) return 1;
        var rb = budRate();
        return rb > 0 ? poRate() / rb : 0;
    }

    // [FIX] Indeks kolom disesuaikan dengan urutan kolom itemGrid saat ini:
    // 6 = value_remaining, 8 = unit_price, 9 = subtotal, 10 = amount_budget
    function applyHeaders() {
        if (!itemGrid || !itemGrid.getColumnModel) return;
        var cm = itemGrid.getColumnModel();
        var poCode = currencyCode(poCurId()), budCode = budgetInfo.code || poCode;
        cm.setColumnHeader(6, 'Sisa Nilai RAB (' + budCode + ')');
        cm.setColumnHeader(8, 'Harga Satuan (' + poCode + (ppnMode() === 'INCL' ? ', incl. PPN' : '') + ')');
        cm.setColumnHeader(9, 'Subtotal (' + poCode + ')');
        cm.setColumnHeader(10, 'Setara ' + budCode);
        if (fBudRate && fBudRate.label) fBudRate.label.update('Kurs ' + budCode + ' *');
    }

    function describeConversion() {
        if (!budgetInfo.id || !fBudInfo) { if (fBudInfo) fBudInfo.setValue(''); return; }
        var poCode = currencyCode(poCurId()), budCode = budgetInfo.code;
        if (poCurId() === budgetInfo.id) {
            fBudInfo.setValue('<span>Anggaran proyek dalam <b>' + enc(budCode) + '</b> - sama dengan mata uang PO, tanpa konversi.</span>');
        } else {
            var f = factor();
            fBudInfo.setValue('<span>Anggaran proyek dalam <b>' + enc(budCode) + '</b>. Nilai PO dikonversi: 1 ' + enc(poCode) + ' = ' +
                              (f > 0 ? Ext.util.Format.number(f, '0,000.000000') : '?') + ' ' + enc(budCode) + '</span>');
        }
    }

    function refreshRate() {
        var cur = poCurId(), dt = fDate.getValue();
        if (!cur || !dt) return;
        var token = ++rateReq;
        fRateInfo.setValue('<span>memuat kurs...</span>');
        ajax({ task: 'get_exchange_rate', currency_id: cur, date: fmtDateParam(fDate) }, function (res) {
            if (token !== rateReq) return;
            if (!res.success) {
                fRateInfo.setValue('<span>' + enc(res.message || 'Gagal memuat kurs.') + '</span>');
                return;
            }
            var d = res.data || {};
            fRate.setReadOnly(d.source === 'BASE');
            if (d.rate) fRate.setValue(d.rate);
            if (d.source === 'BASE') {
                fRateInfo.setValue('<span>Mata uang dasar (' + enc(d.base_code || '') + ', kurs 1)</span>');
            } else if (d.source === 'periode') {
                fRateInfo.setValue('<span>KMK ' + enc(d.kmk_no) + ' (' + enc(d.start_date) + ' - ' + enc(d.end_date) + ')</span>');
            } else if (d.source === 'terakhir') {
                fRateInfo.setValue('<span>Belum ada kurs untuk tanggal PO, memakai kurs terakhir: KMK ' +
                                   enc(d.kmk_no) + ' (' + enc(d.start_date) + ' - ' + enc(d.end_date) + ')</span>');
            } else {
                fRateInfo.setValue('<span>Data kurs mata uang ini belum tersedia, isi manual.</span>');
            }
            onRatesChanged();
        });
    }

    function refreshBudRate() {
        var need = needBudRate();
        setBudRateVisible(need);
        applyHeaders();
        if (!need) { describeConversion(); onRatesChanged(); return; }
        if (budRateManual) { describeConversion(); onRatesChanged(); return; }
        var dt = fDate.getValue();
        if (!dt) return;
        var token = ++budRateReq;
        fBudInfo.setValue('<span>memuat kurs ' + enc(budgetInfo.code) + '...</span>');
        ajax({ task: 'get_exchange_rate', currency_id: budgetInfo.id, date: fmtDateParam(fDate) }, function (res) {
            if (token !== budRateReq) return;
            var d = (res && res.data) || {};
            if (res.success && d.rate) fBudRate.setValue(d.rate);
            describeConversion();
            if (res.success && d.source === 'terakhir') {
                fBudInfo.setValue(fBudInfo.getValue() + ' <span>(kurs terakhir KMK ' + enc(d.kmk_no) + ')</span>');
            } else if (!res.success || !d.rate) {
                fBudInfo.setValue(fBudInfo.getValue() + ' <span>Kurs ' + enc(budgetInfo.code) + ' belum tersedia, isi manual.</span>');
            }
            onRatesChanged();
        });
    }

    function onDateChange() {
        if (!rateManual) refreshRate();
        if (!budRateManual) refreshBudRate();
    }

    function onCurrencyChange() {
        rateManual = false;
        budRateManual = false;
        refreshRate();
        refreshBudRate();
    }

    function onRatesChanged() {
        describeConversion();
        repriceDefaults();
        recalcAll();
    }

    // [FIX] Isi harga satuan dari rab_price walau factor() sementara belum siap (fallback 1),
    // agar kolom Harga Satuan tidak kosong / 0 saat data awal dari Purchase Planning masuk.
    function repriceDefaults() {
        var f = factor();
        var effF = f > 0 ? f : 1;
        var inclMult = (ppnMode() === 'INCL' && ppnRate() > 0) ? (1 + ppnRate() / 100) : 1;
        itemDs.each(function (r) {
            if (r.get('budget_item_id') && r.get('price_manual') !== true) {
                var rp = num(r.get('rab_price'));
                r.set('unit_price', round2((rp / effF) * inclMult));
            }
        });
    }

    function onPpnModeChange() {
        var m = ppnMode();
        fPpnRate.setDisabled(m === 'NONE');
        if (m === 'NONE') fPpnRate.setValue(0);
        else if (!(ppnRate() > 0)) fPpnRate.setValue(PPN_DEFAULT_RATE);
        refreshPpnInfo();
        applyHeaders();
        onRatesChanged();
    }

    function onSupplierChange() {
        refreshPpnInfo();
    }

    function refreshPpnInfo() {
        if (!fPpnInfo) return;
        var sid = fSupplier && fSupplier.getValue(), m = ppnMode(), msg = '';
        if (m !== 'NONE' && sid && !supplierIsPkp(sid)) {
            msg = '<span>Supplier belum berstatus PKP di master supplier - pastikan PPN memang dikenakan.</span>';
        } else if (m === 'NONE' && sid && supplierIsPkp(sid)) {
            msg = '<span>Supplier berstatus PKP. Pilih mode PPN bila transaksi ini kena PPN.</span>';
        } else if (m === 'INCL') {
            msg = '<span>Harga satuan sudah termasuk PPN; kontrol anggaran RAB memakai DPP.</span>';
        }
        fPpnInfo.setValue(msg);
    }

    function defaultCurrencyId() { return baseCurrencyId(); }

    function resetHdrForm() {
        fDate.setValue(new Date());
        if (fEtaDate) fEtaDate.setValue('');
        fProject.clearValue();
        fSupplier.clearValue();
        fNotes.setValue('');
        var base = defaultCurrencyId();
        if (base !== null) fCurrency.setValue(base); else fCurrency.clearValue();
        fRate.setValue(1);
        fBudRate.setValue(1);
        ppnManual = false;
        fPpnMode.setValue('EXCL');
        fPpnRate.setValue(PPN_DEFAULT_RATE);
        fPpnRate.setDisabled(false);
        refreshPpnInfo();
        rateManual = false;
        budRateManual = false;
        budgetInfo = { id: null, code: '', isBase: true, baseCode: baseCurrencyCode(), totalLimit: 0, totalCommitted: 0, ceiling: null };
        setBudRateVisible(false);
        applyHeaders();
        describeConversion();
        refreshRate();
    }

    function loadRab(projectId, cb) {
        if (!projectId) {
            rabDs.removeAll();
            budgetInfo = { id: null, code: '', isBase: true, baseCode: baseCurrencyCode(), totalLimit: 0, totalCommitted: 0, ceiling: null };
            applyHeaders();
            if (cb) cb();
            return;
        }
        rabDs.load({
            params: { project_id: projectId, po_id: editingId || 0 },
            callback: function () {
                var sm = (rabDs.reader.jsonData || {}).summary;
                if (sm) {
                    budgetInfo = {
                        id: Number(sm.budget_currency_id) || null,
                        code: sm.budget_code,
                        isBase: !!sm.budget_is_base,
                        baseCode: sm.base_code || baseCurrencyCode(),
                        totalLimit: num(sm.total_limit),
                        totalCommitted: num(sm.total_committed),
                        ceiling: sm.ceiling !== null && sm.ceiling !== undefined ? num(sm.ceiling) : null
                    };
                }
                applyHeaders();
                if (cb) cb();
            }
        });
    }

    function onProjectChange() {
        budRateManual = false;
        loadRab(fProject.getValue(), function () {
            itemDs.each(function (r) {
                var b = r.get('budget_item_id');
                var s = b ? rabDs.getById(b) : null;
                if (b && !s) {
                    r.set('budget_item_id', null); r.set('material_id', null); r.set('material_code', '');
                    r.set('material_name', ''); r.set('unit', ''); r.set('qty', 0); r.set('unit_price', 0);
                    r.set('rab_price', 0); r.set('price_manual', false);
                    r.set('quota', 0); r.set('qty_on_hand', 0); r.set('qty_to_buy', 0); r.set('value_remaining', 0);
                } else if (s) {
                    r.set('rab_price', num(s.get('unit_price_plan')));
                    r.set('quota', num(s.get('qty_quota')));
                    r.set('qty_on_hand', num(s.get('qty_on_hand')));
                    r.set('qty_to_buy', num(s.get('qty_to_buy')));
                    r.set('value_remaining', num(s.get('value_remaining')));
                    r.set('material_source', s.get('material_source') || 'COMPANY');
                }
            });
            refreshBudRate();
        });
    }

    function recalcAll() {
        var f = factor();
        var sumsQty = {}, sumsAmt = {};
        itemDs.each(function (r) {
            var b = r.get('budget_item_id');
            if (!b) return;
            var q = num(r.get('qty'));
            var pr = num(r.get('unit_price'));
            var amt = round2(ppnRowDpp(round2(q * pr)) * f);
            sumsQty[b] = (sumsQty[b] || 0) + q;
            sumsAmt[b] = (sumsAmt[b] || 0) + amt;
        });

        var total = 0, totalBud = 0;
        itemDs.each(function (r) {
            var b = r.get('budget_item_id'), s = b ? rabDs.getById(b) : null;
            var q = num(r.get('qty'));
            var pr = num(r.get('unit_price'));
            var sub = round2(q * pr);
            var amt = round2(ppnRowDpp(sub) * f);
            r.set('qty', q);
            r.set('unit_price', pr);
            r.set('subtotal', sub);
            r.set('amount_budget', amt);
            total += sub;
            totalBud += amt;
            if (s) {
                var qQuota = num(s.get('qty_quota'));
                var vRem = num(s.get('value_remaining'));
                r.set('quota', qQuota);
                r.set('qty_on_hand', num(s.get('qty_on_hand')));
                r.set('qty_to_buy', num(s.get('qty_to_buy')));
                r.set('value_remaining', vRem);
                r.set('material_source', s.get('material_source') || 'COMPANY');
                var flag = 'OK';
                if (sumsQty[b] > qQuota + EPS) flag = 'OVER QTY';
                else if (sumsAmt[b] > vRem + VEPS) flag = 'OVER NILAI';
                r.set('flag', flag);
            } else {
                r.set('flag', '');
            }
        });

        var poCode = currencyCode(poCurId());
        var pc = ppnCalc(total, ppnMode(), ppnRate());
        var el = document.getElementById('lblPoTotal');
        if (el) {
            var html = fmtAmt(pc.total) + ' ' + enc(poCode);
            if (budgetInfo.id && poCurId() !== budgetInfo.id) {
                html += ' <span style="font-weight:normal">&asymp; ' + fmtAmt(totalBud) + ' ' + enc(budgetInfo.code) + '</span>';
            }
            el.innerHTML = html;
        }
        var elp = document.getElementById('lblPoPpn');
        if (elp) {
            if (ppnMode() === 'NONE') {
                elp.innerHTML = '';
            } else {
                var sp = 'Jumlah item ' + fmtAmt(pc.subtotal) + ' &nbsp;|&nbsp; DPP ' + fmtAmt(pc.dpp) +
                         ' &nbsp;|&nbsp; PPN ' + ppnRate() + '% ' + fmtAmt(pc.ppn) + ' ' + enc(poCode);
                if (!isBaseCurrency(poCurId())) sp += ' &nbsp;|&nbsp; PPN setara ' + enc(baseCurrencyCode()) + ' ' + fmtAmt(round2(pc.ppn * poRate()));
                elp.innerHTML = sp;
            }
        }
        updateBudgetBar(totalBud);
    }

    function updateBudgetBar(totalBud) {
        var el = document.getElementById('lblPoBudget');
        if (!el) return;
        if (!budgetInfo.id || !fProject || !fProject.getValue()) { el.innerHTML = ''; return; }
        if (!(factor() > 0)) {
            el.innerHTML = '<span>Isi kurs ' + enc(budgetInfo.code) + ' agar nilai PO dapat dibandingkan dengan anggaran.</span>';
            return;
        }
        var code = enc(budgetInfo.code);
        var after = num(budgetInfo.totalCommitted) + num(totalBud);
        var remain = num(budgetInfo.totalLimit) - after;
        var overRab = remain < -VEPS;
        var overCeil = budgetInfo.ceiling !== null && after > num(budgetInfo.ceiling) + VEPS;
        el.innerHTML = '<span>Anggaran RAB (' + code + '): batas ' + fmtAmt(budgetInfo.totalLimit) +
                       ' &nbsp;|&nbsp; PO lain ' + fmtAmt(budgetInfo.totalCommitted) +
                       ' &nbsp;|&nbsp; PO ini ' + fmtAmt(totalBud) +
                       ' &nbsp;|&nbsp; sisa ' + fmtAmt(remain) + (overRab ? ' (MELEBIHI RAB)' : '') +
                       (budgetInfo.ceiling !== null ? ' &nbsp;|&nbsp; budget proyek ' + fmtAmt(budgetInfo.ceiling) + (overCeil ? ' (MELEBIHI)' : '') : '') +
                       '</span>';
    }

    function newItemRecord(cfg) {
        var Rec = itemDs.recordType || Ext.data.Record.create(itemField);
        return new Rec(Ext.apply({
            budget_item_id: null, material_id: null, material_code: '', material_name: '', unit: '',
            qty: 0, unit_price: 0, subtotal: 0, amount_budget: 0,
            quota: 0, qty_on_hand: 0, qty_to_buy: 0, value_remaining: 0,
            rab_price: 0, price_manual: false, flag: '', material_source: 'COMPANY'
        }, cfg || {}));
    }

    function addBlankRow() {
        itemDs.add(newItemRecord());
        recalcAll();
    }

    function showEditor(title) {
        var addWdw = document.getElementById('addWdw');
        if (addWdw) addWdw.style.display = 'none';
        document.getElementById('editorWdw').style.display = 'block';
        document.getElementById('editorFormHeaderText').innerHTML = '&nbsp;&nbsp;' + enc(title);
        ensureHdrForm();
        if (itemGrid && itemGrid.rendered) { itemGrid.syncSize(); itemGrid.getView().fitColumns(); }
    }

    // ------------------------------------------------------------
    // 4. Action Handlers
    // ------------------------------------------------------------
    // [FIX] Mapping lengkap dari Purchase Planning ke itemDs + kalkulasi awal otomatis
    function openNewPo(draft) {
        editingId = 0;
        showEditor('Purchase Order Baru');
        resetHdrForm();
        itemDs.removeAll();
        rabDs.removeAll();

        if (draft && draft.project_id) {
            fProject.setValue(draft.project_id); if (draft.notes && typeof fNotes !== 'undefined' && fNotes.setValue) fNotes.setValue(draft.notes);
            loadRab(draft.project_id, function () {
                Ext.each(draft.items || [], function (d) {
                    var s = rabDs.getById(d.budget_item_id);
                    if (!s) return;
                    var rabPrice = num(s.get('unit_price_plan'));
                    var draftQty = num(d.qty);
                    var defaultQty = draftQty > 0 ? draftQty : (num(s.get('qty_to_buy')) || num(s.get('qty_remaining')));
                    itemDs.add(newItemRecord({
                        budget_item_id: s.get('budget_item_id'),
                        material_id: s.get('material_id'),
                        material_code: s.get('material_code'),
                        material_name: s.get('material_name'),
                        unit: s.get('unit'),
                        qty: defaultQty,
                        unit_price: rabPrice,
                        rab_price: rabPrice,
                        price_manual: false,
                        quota: num(s.get('qty_quota')),
                        qty_on_hand: num(s.get('qty_on_hand')),
                        qty_to_buy: num(s.get('qty_to_buy')),
                        value_remaining: num(s.get('value_remaining')),
                        material_source: s.get('material_source') || 'COMPANY'
                    }));
                });
                if (!itemDs.getCount()) addBlankRow();
                refreshBudRate();
                recalcAll();
            });
        } else {
            addBlankRow();
        }
    }

    document.getElementById('addData').onclick = function () {
        if (getFormAccess() < ACCESS_ADD) {
            Ext.Msg.alert('Akses Ditolak', 'Anda tidak memiliki hak akses untuk membuat PO.');
            return;
        }
        openNewPo(null);
    };

    document.getElementById('editData').onclick = function () {
        if (!dataRecord) { Ext.Msg.alert('Peringatan', 'Pilih PO terlebih dahulu dari tabel.'); return; }
        if (dataRecord.status !== 'Draft') { Ext.Msg.alert('Peringatan', 'Hanya PO berstatus Draft yang dapat diubah.'); return; }
        if (getFormAccess() < ACCESS_EDIT) {
            Ext.Msg.alert('Akses Ditolak', 'Anda tidak memiliki hak akses untuk mengedit PO.');
            return;
        }
        ajax({ task: 'load_po', id: dataRecord.id }, function (res) {
            if (!res.success) { Ext.Msg.alert('Gagal', res.message || 'Gagal memuat PO.'); return; }
            var h = res.data.header;
            editingId = h.id;
            showEditor('Edit PO ' + h.po_number);

            fDate.setValue(Date.parseDate(h.po_date, 'Y-m-d') || new Date());
            if (fEtaDate) fEtaDate.setValue(h.eta_date ? Date.parseDate(h.eta_date, 'Y-m-d') : '');
            fProject.setValue(h.project_id);
            if (h.supplier_id) fSupplier.setValue(h.supplier_id); else fSupplier.clearValue();
            if (h.currency_id) fCurrency.setValue(h.currency_id); else fCurrency.clearValue();
            fRate.setValue(num(h.exch_rate) || 1);
            fRate.setReadOnly(isBaseCurrency(poCurId()));
            fBudRate.setValue(num(h.budget_exch_rate) || 1);
            rateManual = true;
            budRateManual = true;
            fRateInfo.setValue('<span>Kurs tersimpan pada PO (ganti mata uang untuk ambil ulang)</span>');
            fNotes.setValue(h.notes || '');
            ppnManual = true;
            fPpnMode.setValue(h.ppn_mode || 'NONE');
            fPpnRate.setValue(num(h.ppn_rate));
            fPpnRate.setDisabled(ppnMode() === 'NONE');
            refreshPpnInfo();

            itemDs.removeAll();
            loadRab(h.project_id, function () {
                Ext.each(res.data.items, function (i) {
                    var s = i.budget_item_id ? rabDs.getById(i.budget_item_id) : null;
                    itemDs.add(newItemRecord({
                        budget_item_id: i.budget_item_id,
                        material_id: i.material_id,
                        material_code: i.material_code || '',
                        material_name: i.description,
                        unit: i.unit || '',
                        qty: num(i.qty),
                        unit_price: num(i.unit_price),
                        rab_price: s ? num(s.get('unit_price_plan')) : 0,
                        price_manual: true,
                        quota: s ? num(s.get('qty_quota')) : 0,
                        qty_on_hand: s ? num(s.get('qty_on_hand')) : 0,
                        qty_to_buy: s ? num(s.get('qty_to_buy')) : 0,
                        value_remaining: s ? num(s.get('value_remaining')) : 0,
                        material_source: (s && s.get('material_source')) || i.material_source || 'COMPANY'
                    }));
                });
                if (!itemDs.getCount()) addBlankRow();
                setBudRateVisible(needBudRate());
                applyHeaders();
                describeConversion();
                recalcAll();
            });
        });
    };

    document.getElementById('saveEdit').onclick = function () {
        if (!fProject || !fProject.getValue()) { Ext.Msg.alert('Peringatan', 'Proyek wajib dipilih.'); return; }
        var poDateStr = fmtDateParam(fDate);
        var etaDateStr = fmtDateParam(fEtaDate);
        if (!poDateStr) { Ext.Msg.alert('Peringatan', 'Tanggal PO wajib diisi.'); return; }
        if (etaDateStr && etaDateStr < poDateStr) { Ext.Msg.alert('Peringatan', 'Tanggal ETA tidak boleh lebih awal dari Tanggal PO.'); return; }
        if (ppnMode() !== 'NONE' && !(ppnRate() > 0 && ppnRate() <= 100)) {
            Ext.Msg.alert('Peringatan', 'Tarif PPN harus lebih dari 0 dan maksimal 100%.');
            return;
        }
        if (needBudRate() && !(num(fBudRate.getValue()) > 0)) {
            Ext.Msg.alert('Peringatan', 'Kurs ' + budgetInfo.code + ' (mata uang anggaran) wajib diisi.');
            return;
        }

        recalcAll();
        var arr = [], err = '';
        itemDs.each(function (r) {
            var b = r.get('budget_item_id'), q = num(r.get('qty')), n = 'Baris ' + (itemDs.indexOf(r) + 1);
            if (!b && q <= 0) return;
            if (!b || q <= 0) { err = err || (n + ': material dan qty (> 0) wajib diisi.'); return; }
            if (r.get('flag') === 'OVER QTY') { err = err || (n + ': qty melebihi sisa kuota RAB.'); return; }
            if (r.get('flag') === 'OVER NILAI') { err = err || (n + ': nilai melebihi sisa anggaran RAB baris ini.'); return; }
            arr.push({ budget_item_id: b, qty: q, unit_price: num(r.get('unit_price')) });
        });
        if (err) { Ext.Msg.alert('Peringatan', err); return; }
        if (!arr.length) { Ext.Msg.alert('Peringatan', 'Isi minimal satu material.'); return; }

        var totalBud = 0;
        itemDs.each(function (r) { totalBud += num(r.get('amount_budget')); });
        var after = num(budgetInfo.totalCommitted) + totalBud;
        if (after > num(budgetInfo.totalLimit) + VEPS) {
            Ext.Msg.alert('Peringatan', 'Total PO proyek setara ' + fmtAmt(after) + ' ' + budgetInfo.code + ' melebihi total RAB (' + fmtAmt(budgetInfo.totalLimit) + ' ' + budgetInfo.code + ').');
            return;
        }
        if (budgetInfo.ceiling !== null && after > num(budgetInfo.ceiling) + VEPS) {
            Ext.Msg.alert('Peringatan', 'Total PO proyek setara ' + fmtAmt(after) + ' ' + budgetInfo.code + ' melebihi budget proyek (' + fmtAmt(budgetInfo.ceiling) + ' ' + budgetInfo.code + ').');
            return;
        }

        ajax({
            task: 'save_po',
            id: editingId,
            project_id: fProject.getValue(),
            supplier_id: fSupplier.getValue() || 0,
            currency_id: fCurrency.getValue() || 0,
            exch_rate: poRate(),
            budget_exch_rate: needBudRate() ? (num(fBudRate.getValue()) || 0) : 0,
            po_date: poDateStr,
            eta_date: etaDateStr,
            notes: fNotes.getValue(),
            ppn_mode: ppnMode(),
            ppn_rate: ppnRate(),
            items: Ext.util.JSON.encode(arr)
        }, function (res) {
            if (res.success) {
                Ext.Msg.alert('Sukses', res.message || 'PO berhasil disimpan.');
                mainDs.load();
                document.getElementById('editorWdw').style.display = 'none';
                if (res.data && res.data.id) {
                    dataRecord = { id: res.data.id, status: 'Draft' };
                    updateMainButtons();
                    loadDetailPanel(res.data.id);
                }
            } else {
                Ext.Msg.alert('Gagal', res.message || 'Terjadi kesalahan sistem.');
                loadRab(fProject.getValue(), recalcAll);
            }
        });
    };

    document.getElementById('deleteData').onclick = function () {
        if (!dataRecord || dataRecord.status !== 'Draft') {
            Ext.Msg.alert('Peringatan', 'Pilih PO berstatus Draft terlebih dahulu. PO lain dapat dibatalkan dari panel detail.');
            return;
        }
        if (getFormAccess() < ACCESS_EDIT) {
            Ext.Msg.alert('Akses Ditolak', 'Anda tidak memiliki hak akses untuk menghapus PO.');
            return;
        }
        Ext.Msg.confirm('Hapus PO', 'Hapus PO <b>' + enc(dataRecord.po_number) + '</b>? Tindakan ini tidak dapat dibatalkan.', function (btn) {
            if (btn !== 'yes') return;
            ajax({ task: 'delete_po', id: dataRecord.id }, function (res) {
                Ext.Msg.alert(res.success ? 'Sukses' : 'Gagal', res.message || '');
                if (res.success) {
                    dataRecord = null;
                    dtlDiv.style.display = 'none';
                    mainDs.load();
                    updateMainButtons();
                }
            });
        });
    };

    document.getElementById('popOK').onclick = function () {
        document.getElementById('popWdw').style.display = 'none';
        if (document.getElementById('popCancel')) {
            document.getElementById('popCancel').style.display = 'none';
        }
    };

    var btnPrintList = document.getElementById('printData');
    if (btnPrintList) {
        btnPrintList.onclick = function () {
            var rows = '';
            var grandTotal = 0;
            mainDs.each(function (rec, idx) {
                var d = rec.data;
                grandTotal += num(d.total_budget);
                rows += '<tr>' +
                    '<td style="text-align:center">' + (idx + 1) + '</td>' +
                    '<td>' + enc(d.po_number) + '</td>' +
                    '<td style="text-align:center">' + enc(d.po_date) + '</td>' +
                    '<td>' + enc(d.project_name) + '</td>' +
                    '<td>' + enc(d.supplier_name || '-') + '</td>' +
                    '<td style="text-align:center">' + enc(d.currency_code || 'IDR') + '</td>' +
                    '<td style="text-align:right">' + fmtAmt(d.dpp) + '</td>' +
                    '<td style="text-align:right">' + (d.ppn_mode === 'NONE' ? '-' : fmtAmt(d.ppn_amount)) + '</td>' +
                    '<td style="text-align:right"><b>' + fmtAmt(d.grand_total) + '</b></td>' +
                    '<td style="text-align:center">' + enc(d.status) + '</td>' +
                '</tr>';
            });
            if (!rows) {
                Ext.Msg.alert('Info', 'Tidak ada data PO untuk dicetak.');
                return;
            }
            var w = window.open('', '_blank', 'width=1050,height=700');
            w.document.write(
                '<html><head><title>Daftar Purchase Order</title>' +
                '<style>body{font-family:Arial,sans-serif;font-size:12px;margin:20px;color:#111}' +
                'table{width:100%;border-collapse:collapse;margin-top:12px}' +
                'th,td{border:1px solid #444;padding:6px 8px}th{background:#f0f0f0}' +
                '@media print{.no-print{display:none}}</style></head><body>' +
                '<div class="no-print" style="text-align:right;margin-bottom:10px">' +
                '<button onclick="window.print()" style="padding:6px 14px;cursor:pointer">Cetak / Simpan PDF</button></div>' +
                '<h2 style="margin:0">DAFTAR PURCHASE ORDER</h2>' +
                '<div style="font-size:11px;color:#555;margin-top:4px">Dicetak pada: ' + new Date().toLocaleString('id-ID') + '</div>' +
                '<table><thead><tr>' +
                '<th>No</th><th>No. PO</th><th>Tanggal</th><th>Proyek</th><th>Supplier</th>' +
                '<th>Kurs</th><th>DPP</th><th>PPN</th><th>Total</th><th>Status</th>' +
                '</tr></thead><tbody>' + rows + '</tbody></table>' +
                '<div style="margin-top:10px;text-align:right;font-weight:bold">Total Setara Anggaran: ' + fmtAmt(grandTotal) + '</div>' +
                '</body></html>'
            );
            w.document.close();
        };
    }

    document.getElementById('editorWdw').style.display = 'none';

    function checkDraftFromPlanning() {
        var raw = null;
        try { raw = sessionStorage.getItem('po_draft_from_planning'); } catch (e) {}
        if (!raw) return;
        try { sessionStorage.removeItem('po_draft_from_planning'); } catch (e) {}
        var draft = null;
        try { draft = Ext.util.JSON.decode(raw); } catch (e) { return; }
        if (!draft || !draft.project_id || !draft.items || !draft.items.length) return;
        if (getFormAccess() < ACCESS_ADD) {
            Ext.Msg.alert('Akses Ditolak', 'Anda tidak memiliki hak akses untuk membuat PO.');
            return;
        }
        openNewPo(draft);
    }

    var pendingStores = 3;
    function storeReady() { if (--pendingStores === 0) checkDraftFromPlanning(); }
    projectDs.load({ callback: storeReady });
    supplierDs.load({ callback: storeReady });
    currencyDs.load({ callback: storeReady });
});