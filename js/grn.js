/*
  Document      : grn00_5.js
  Description   : Purchase GRN (Goods Receipt Note) - ExtJS 3.x Frontend Controller
  Backend       : /inv/dev/php-crud/grnCRD.php
  Multi currency: GRN membekukan mata uang & kurs PO. Harga satuan GRN dalam mata uang PO (bisa diedit);
                  nilai dalam mata uang dasar (= harga x kurs PO) dihitung server dan dipakai WH Rcv.
                  GRN hanya bisa dibuat dari PO berstatus Disetujui.
  [NEW 2026-10-12] No. DO Supplier (grn_hdr.supplier_do_no): diinput di sini, lalu diturunkan read-only ke W/H RCV dan Retur Pembelian
                  (trace GRN -> W/H RCV -> Retur). Field dikirim lewat form submit (name 'supplier_do_no'); edit memuat via task read_edit.
  [NEW 2026-10-12] Plat No. Kendaraan & Nama Driver (grn_hdr.vehicle_plate_no / driver_name, opsional) di form entry, grid, dan panel detail.
                  Tombol 'Cetak Tanda Terima' di panel detail (task backend: read_grn_print) -> dokumen TANPA harga untuk driver/supplier.
*/

Ext.onReady(function () {
    Ext.QuickTips.init();
    document.getElementById("mainHeaderText").innerHTML = "Goods Receipt Note";

    var task = '';
    var dataRecord = null;
    var grnCur = { code: 'IDR', base: 'IDR', rate: 1 };      // mata uang GRN yang sedang dilihat/diedit

    function getFormAccess() {
        return (typeof formAccess !== 'undefined') ? formAccess : (window.formAccess || 0);
    }

    // ------------------------------------------------------------
    // 0. Container Detail Item GRN
    // ------------------------------------------------------------
    var gridContainer = document.getElementById('divMainGrid');

    var grnDtlDiv = document.createElement('div');
    grnDtlDiv.id = 'grnDtlContainer';
    grnDtlDiv.className = 'detail-panel-container';
    grnDtlDiv.style.display = 'none';

    if (gridContainer && gridContainer.parentNode) {
        gridContainer.parentNode.insertBefore(grnDtlDiv, gridContainer.nextSibling);
    }

    function uploadGrnSjPhoto(grnId, fileObj, onDone) {
        if (!grnId || !fileObj) { if (onDone) onDone(false); return; }
        var fd = new FormData();
        fd.append('task', 'upload_sj_photo');
        fd.append('grn_id', grnId);
        fd.append('sj_photo', fileObj);
        var xhr = new XMLHttpRequest();
        xhr.open('POST', '../php-crud/grnCRD.php', true);
        xhr.onload = function () {
            try {
                var res = Ext.util.JSON.decode(xhr.responseText);
                if (onDone) onDone(!!res.success, res);
            } catch (e) {
                if (onDone) onDone(false, { message: 'Respons server tidak valid saat unggah foto SJ.' });
            }
        };
        xhr.onerror = function () {
            if (onDone) onDone(false, { message: 'Gagal mengunggah foto Surat Jalan.' });
        };
        xhr.send(fd);
    }

    function openSjAuditModal(rec) {
        if (!rec || !rec.id) return;
        var hasPhoto = !!rec.sj_photo_path;
        var imgUrl = hasPhoto ? ('../' + rec.sj_photo_path + '?t=' + Date.now()) : '';
        var winId = 'grnSjAuditModal';
        var oldM = document.getElementById(winId);
        if (oldM) oldM.remove();

        var ov = document.createElement('div');
        ov.id = winId;
        ov.style.cssText = 'position:fixed;inset:0;background:rgba(2,6,23,0.82);z-index:20000;display:flex;align-items:center;justify-content:center;padding:18px;box-sizing:border-box;';
        ov.innerHTML =
            '<div style="background:#0b2236;border:1px solid #1d4c6d;border-radius:10px;max-width:820px;width:100%;max-height:92vh;display:flex;flex-direction:column;color:#f8fafc;box-shadow:0 20px 50px rgba(0,0,0,0.6);box-sizing:border-box;overflow:hidden;">' +
              '<div style="display:flex;align-items:center;justify-content:space-between;padding:14px 18px;border-bottom:1px solid #1d4c6d;background:#081828;">' +
                '<div style="font-size:15px;font-weight:700;">&#128247; Bukti Audit Foto Surat Jalan &mdash; ' + Ext.util.Format.htmlEncode(rec.ref_no || '') + '</div>' +
                '<button type="button" id="btnCloseSjModal" style="background:#334155;color:#fff;border:none;border-radius:5px;padding:5px 11px;cursor:pointer;font-weight:700;">&#10005;</button>' +
              '</div>' +
              '<div style="padding:16px 18px;overflow-y:auto;width:100%;box-sizing:border-box;">' +
                '<div style="background:#061320;border:1px solid #1e3a5f;border-radius:6px;padding:10px 14px;margin-bottom:12px;font-size:12px;line-height:1.6;">' +
                  'No. GRN: <b>' + Ext.util.Format.htmlEncode(rec.ref_no || '-') + '</b> &nbsp;|&nbsp; ' +
                  'No. PO: <b>' + Ext.util.Format.htmlEncode(rec.po_ref_no || '-') + '</b> &nbsp;|&nbsp; ' +
                  'No. DO Supplier: <b>' + Ext.util.Format.htmlEncode(rec.supplier_do_no || '-') + '</b><br/>' +
                  'Waktu Unggah Audit: <b>' + Ext.util.Format.htmlEncode(rec.sj_photo_uploaded_at || 'Belum diunggah') + '</b> &nbsp;|&nbsp; ' +
                  'SHA-256 Checksum: <code style="color:#38bdf8;">' + Ext.util.Format.htmlEncode(rec.sj_photo_hash || '-') + '</code>' +
                '</div>' +
                (hasPhoto
                  ? '<div style="text-align:center;background:#040d17;border:1px solid #1d4c6d;border-radius:8px;padding:10px;"><img src="' + imgUrl + '" style="max-width:100%;max-height:54vh;border-radius:6px;object-fit:contain;" /></div>'
                  : '<div style="text-align:center;padding:36px 16px;border:1px dashed #334155;border-radius:8px;color:#94a3b8;">Belum ada foto Surat Jalan yang diunggah untuk GRN ini.</div>') +
                '<div style="margin-top:14px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;">' +
                  '<div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">' +
                    '<input type="file" id="inpQuickSjFile" accept="image/*" capture="environment" style="color:#e2e8f0;font-size:12px;" />' +
                    '<button type="button" id="btnUploadQuickSj" style="padding:7px 14px;background:#047857;color:#fff;border:1px solid #10b981;border-radius:5px;cursor:pointer;font-weight:700;font-size:12px;">&#11014; Simpan Foto SJ (Bukti Audit)</button>' +
                  '</div>' +
                  (hasPhoto ? '<button type="button" id="btnPrintSjAudit" style="padding:7px 14px;background:#0284c7;color:#fff;border:1px solid #38bdf8;border-radius:5px;cursor:pointer;font-weight:700;font-size:12px;">&#128424; Cetak Bukti Audit</button>' : '') +
                '</div>' +
              '</div>' +
            '</div>';
        document.body.appendChild(ov);

        document.getElementById('btnCloseSjModal').onclick = function () { ov.remove(); };
        document.getElementById('btnUploadQuickSj').onclick = function () {
            var fi = document.getElementById('inpQuickSjFile');
            if (!fi || !fi.files || !fi.files[0]) {
                Ext.Msg.alert('Peringatan', 'Pilih atau ambil foto Surat Jalan terlebih dahulu.');
                return;
            }
            var btn = this;
            btn.disabled = true;
            btn.innerHTML = 'Mengunggah...';
            uploadGrnSjPhoto(rec.id, fi.files[0], function (ok, res) {
                btn.disabled = false;
                btn.innerHTML = '&#11014; Simpan Foto SJ (Bukti Audit)';
                if (ok) {
                    rec.sj_photo_path = res.sj_photo_path;
                    rec.sj_photo_hash = res.sj_photo_hash;
                    rec.sj_photo_uploaded_at = res.sj_photo_uploaded_at;
                    mainDs.reload();
                    Ext.Msg.alert('Sukses', res.message || 'Foto SJ tersimpan sebagai bukti audit.');
                    openSjAuditModal(rec);
                } else {
                    Ext.Msg.alert('Gagal', (res && res.message) || 'Gagal mengunggah foto SJ.');
                }
            });
        };

        var btnPrintAudit = document.getElementById('btnPrintSjAudit');
        if (btnPrintAudit) {
            btnPrintAudit.onclick = function () {
                var iframe = document.createElement('iframe');
                iframe.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;visibility:hidden;';
                document.body.appendChild(iframe);
                var doc = iframe.contentWindow.document;
                doc.open();
                doc.write('<html><head><title>Bukti Audit SJ ' + Ext.util.Format.htmlEncode(rec.ref_no || '') + '</title>' +
                    '<style>body{font-family:Arial,sans-serif;font-size:12px;margin:24px;color:#111}table{width:100%;border-collapse:collapse;margin-bottom:14px}td{border:1px solid #333;padding:6px 8px}</style></head><body>' +
                    '<h2 style="margin:0 0 10px 0;border-bottom:2px solid #111;padding-bottom:6px;">BUKTI AUDIT PENERIMAAN BARANG (FOTO SURAT JALAN)</h2>' +
                    '<table><tr><td><b>No. GRN:</b> ' + Ext.util.Format.htmlEncode(rec.ref_no || '-') + '</td><td><b>Tanggal GRN:</b> ' + Ext.util.Format.htmlEncode(rec.grn_date ? (rec.grn_date.format ? rec.grn_date.format('Y-m-d') : String(rec.grn_date)) : '-') + '</td></tr>' +
                    '<tr><td><b>No. PO:</b> ' + Ext.util.Format.htmlEncode(rec.po_ref_no || '-') + '</td><td><b>No. DO Supplier:</b> ' + Ext.util.Format.htmlEncode(rec.supplier_do_no || '-') + '</td></tr>' +
                    '<tr><td><b>Supplier:</b> ' + Ext.util.Format.htmlEncode(rec.supplier_name || '-') + '</td><td><b>Waktu Unggah:</b> ' + Ext.util.Format.htmlEncode(rec.sj_photo_uploaded_at || '-') + '</td></tr>' +
                    '<tr><td colspan="2"><b>SHA-256 Integrity Hash:</b> <code>' + Ext.util.Format.htmlEncode(rec.sj_photo_hash || '-') + '</code></td></tr></table>' +
                    '<div style="text-align:center;"><img src="' + imgUrl + '" style="max-width:100%;max-height:680px;border:1px solid #333;" /></div>' +
                    '</body></html>');
                doc.close();
                setTimeout(function () { iframe.contentWindow.focus(); iframe.contentWindow.print(); }, 250);
            };
        }
    }

    (function injectExtraUI() {
        var gridEditorContainer = document.getElementById('editorFormGrid');
        if (gridEditorContainer && !document.getElementById('grnSjPhotoBox')) {
            var sjBox = document.createElement('div');
            sjBox.id = 'grnSjPhotoBox';
            sjBox.style.cssText = 'background:linear-gradient(180deg,#0b2236 0%,#061320 100%);border:1px solid #1d4c6d;border-radius:8px;padding:12px 16px;margin:10px 0;box-shadow:0 4px 12px rgba(0,0,0,0.25);';
            sjBox.innerHTML =
                '<div style=\"display:block;;;gap:12px;margin-bottom:8px;\">' +
                  '<div>' +
                    '<div style=\"font-weight:700;color:#38bdf8;font-size:13px;\">&#129302; Smart GRN &amp; AI 3-Way Matching &mdash; Bukti Foto Surat Jalan (SJ)</div>' +
                    '<div style=\"color:#94a3b8;font-size:11.5px;margin-top:2px;\">Unggah foto SJ dan/atau isi teks SJ. AI otomatis mencocokkan qty terhadap PO &amp; menyimpan foto sebagai bukti audit SHA-256.</div>' +
                  '</div>' +
                  '<div style=\"display:block;gap:10px;\">' +
                    '<input type=\"file\" id=\"inpGrnSjPhoto\" accept=\"image/*\" capture=\"environment\" style=\"color:#e2e8f0;font-size:12px;\" />' +
                    '<img id=\"imgGrnSjPreview\" style=\"display:none;height:46px;width:46px;object-fit:cover;border-radius:5px;border:1px solid #38bdf8;\" />' +
                  '</div>' +
                '</div>' +
                '<div style=\"margin-top:8px;\"><label style=\"color:#f8fafc;font-size:12px;font-weight:700;cursor:pointer;\"><input type=\"checkbox\" id=\"chkClientSupplied\" style=\"margin-right:8px;\"/> Centang jika material ini adalah <b>Material Titipan Klien (Client-Supplied)</b></label></div>' +
                '<div style=\"display:block;gap:10px;\">' +
                  '<div style="width:100%;min-width:260px;">' +
                    '<div style="font-size:11.5px;font-weight:600;color:#cbd5e1;margin-bottom:4px;">Teks Surat Jalan / Laporan Gudang (Opsional jika sudah unggah foto SJ):</div>' +
                    '<textarea id="txtGrnSjInput" rows="2" placeholder="Contoh: SJ-2026-088, Sopir Budi B 9123 CD, diterima Atap Spandek 200 m2..." style="width:100%;box-sizing:border-box;background:#04101c;color:#fff;border:1px solid #1d4c6d;border-radius:5px;padding:6px 10px;font-size:12px;"></textarea>' +
                  '</div>' +
                  '<div style="display:block;gap:8px;">' +
                    '<button type="button" id="btnAi3WayMatch" style="padding:8px 14px;background:#0284c7;color:#fff;border:1px solid #38bdf8;border-radius:5px;cursor:pointer;font-weight:700;font-size:12px;">&#128269; Audit Surat Jalan (AI 3-Way Match)</button>' +
                    '<button type="button" id="btnClearAi3Way" style="padding:8px 12px;background:#334155;color:#e2e8f0;border:1px solid #475569;border-radius:5px;cursor:pointer;font-weight:600;font-size:12px;">Bersihkan</button>' +
                  '</div>' +
                '</div>' +
                '<div id="ai3WayResultPanel" style="display:none;margin-top:12px;background:#040f1a;border:1px solid #1e3a5f;border-radius:6px;padding:10px 12px;">' +
                  '<div style="display:block;;margin-bottom:6px;">' +
                    '<span style="font-weight:700;color:#34d399;font-size:12px;">&#9989; Hasil Audit 3-Way Matching (PO vs Surat Jalan)</span>' +
                    '<button type="button" id="btnToggleRawJson" style="background:transparent;color:#38bdf8;border:1px solid #1d4c6d;border-radius:4px;padding:2px 8px;font-size:11px;cursor:pointer;">Lihat Raw JSON</button>' +
                  '</div>' +
                  '<div id="ai3WayHeaderCards" style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin:8px 0 12px 0;">' +'<div style="background:#081626;border:1px solid #1e3a5f;border-radius:6px;padding:10px 14px;"><div style="font-size:11px;color:#94a3b8;margin-bottom:4px;">No. Purchase Order</div><div id="aiCardPoNo" style="font-size:13.5px;font-weight:700;color:#f8fafc;">-</div></div>' +'<div style="background:#081626;border:1px solid #1e3a5f;border-radius:6px;padding:10px 14px;"><div style="font-size:11px;color:#94a3b8;margin-bottom:4px;">No. Surat Jalan</div><div id="aiCardSjNo" style="font-size:13.5px;font-weight:700;color:#38bdf8;">-</div></div>' +'<div style="background:#081626;border:1px solid #1e3a5f;border-radius:6px;padding:10px 14px;"><div style="font-size:11px;color:#94a3b8;margin-bottom:4px;">Proyek &amp; Vendor</div><div id="aiCardProjVendor" style="font-size:13.5px;font-weight:700;color:#f8fafc;">-</div></div>' +'<div style="background:#081626;border:1px solid #1e3a5f;border-radius:6px;padding:10px 14px;"><div style="font-size:11px;color:#94a3b8;margin-bottom:4px;">Tanggal Terima</div><div id="aiCardRecvDate" style="font-size:13.5px;font-weight:700;color:#f8fafc;">-</div></div>' +'</div>' +
                  '<div id="ai3WayTableWrap" style="overflow-x:auto;"></div>' +
                  '<div id="ai3WaySummaryBox" style="margin-top:8px;padding:8px 10px;background:rgba(16,185,129,0.1);border-left:3px solid #10b981;color:#d1fae5;font-size:13.5px;line-height:1.5;border-radius:4px;"></div>' +
                  '<pre id="ai3WayRawJson" style="display:none;margin-top:8px;background:#020813;color:#7dd3fc;padding:8px;border-radius:4px;font-size:11px;max-height:140px;overflow:auto;"></pre>' +
                '</div>';
            gridEditorContainer.parentNode.insertBefore(sjBox, gridEditorContainer);
            var inpFile = document.getElementById('inpGrnSjPhoto');
            var imgPrev = document.getElementById('imgGrnSjPreview');
            if (inpFile && imgPrev) {
                inpFile.onchange = function () {
                    if (this.files && this.files[0]) { imgPrev.src = URL.createObjectURL(this.files[0]); imgPrev.style.display = 'inline-block'; }
                    else { imgPrev.style.display = 'none'; }
                };
            }
            document.getElementById('btnToggleRawJson').onclick = function () {
                var pre = document.getElementById('ai3WayRawJson');
                if (pre) pre.style.display = (pre.style.display === 'none') ? 'block' : 'none';
            };
            document.getElementById('btnClearAi3Way').onclick = function () {
                if (inpFile) inpFile.value = '';
                if (imgPrev) imgPrev.style.display = 'none';
                var tx = document.getElementById('txtGrnSjInput'); if (tx) tx.value = '';
                var pnl = document.getElementById('ai3WayResultPanel'); if (pnl) pnl.style.display = 'none';
            };
            document.getElementById("chkClientSupplied").onclick = function() {
                var isChecked = this.checked;
                if (isChecked) {
                    fldPoHdr.hide();
                    fldPoHdr.disable();
                    fldPoHdr.setValue("");
                    fldProject.el.up('.x-form-item').setDisplayed(true);
                    fldProject.show();
                    fldProject.enable();
                    fldProject.getStore().load();
                    fldProject.syncSize();
                    itemGridDs.removeAll();
                    frmEditor.doLayout();
                } else {
                    fldProject.hide();
                    fldProject.disable();
                    fldProject.setValue("");
                    fldPoHdr.el.up('.x-form-item').setDisplayed(true);
                    fldPoHdr.show();
                    fldPoHdr.enable();
                    fldPoHdr.syncSize();
                    itemGridDs.removeAll();
                    frmEditor.doLayout();
                }
            };
            document.getElementById('btnAi3WayMatch').onclick = function () {
                var poId = fldPoHdr ? (fldPoHdr.getValue() || 0) : 0;
                var sjFile = (inpFile && inpFile.files && inpFile.files[0]) ? inpFile.files[0] : null;
                var sjTxt = (document.getElementById('txtGrnSjInput') ? document.getElementById('txtGrnSjInput').value : '').trim();
                if (!sjFile && !sjTxt) { Ext.Msg.alert('Peringatan', 'Unggah foto Surat Jalan atau isi teks Surat Jalan terlebih dahulu.'); return; }
                var btn = this; btn.disabled = true; btn.innerHTML = '&#9203; Mengaudit SJ dengan AI...';
                var fd = new FormData();
                fd.append('task', 'ai_3way_match'); fd.append('po_id', poId); fd.append('sj_text', sjTxt);
                if (sjFile) fd.append('sj_photo', sjFile);
                var xhr = new XMLHttpRequest();
                xhr.open('POST', '../php-crud/grnCRD.php', true);
                xhr.onload = function () {
                    btn.disabled = false; btn.innerHTML = '&#128269; Audit Surat Jalan (AI 3-Way Match)';
                    try {
                        var res = Ext.util.JSON.decode(xhr.responseText);
                        if (!res.success) { Ext.Msg.alert('Gagal Audit AI', res.message || 'Gagal memproses Surat Jalan.'); return; }
                        var au = res.audit || {};
                        if (au.supplier_do_no && typeof fldSupplierDo !== 'undefined' && fldSupplierDo.setValue) fldSupplierDo.setValue(au.supplier_do_no);
                        if (au.vehicle_plate_no && typeof fldPlate !== 'undefined' && fldPlate.setValue) fldPlate.setValue(au.vehicle_plate_no);
                        if (au.driver_name && typeof fldDriver !== 'undefined' && fldDriver.setValue) fldDriver.setValue(au.driver_name);
                        var fmtQty = function(v){ return Ext.util.Format.number(parseFloat(v)||0, '0,000.0000'); }; var mItems = au.matched_items || [], qtyMap = {};
                        var tbl = '<table style="width:100%;border-collapse:collapse;font-size:13.5px;line-height:1.45;color:#e2e8f0;"><thead><tr style="background:#0b2236;"><th style="padding:9px 10px;border:1px solid #1d4c6d;text-align:left;">Kode</th><th style="padding:9px 10px;border:1px solid #1d4c6d;text-align:left;">Material</th><th style="padding:9px 10px;border:1px solid #1d4c6d;text-align:center;">UM</th><th style="padding:9px 10px;border:1px solid #1d4c6d;text-align:right;">Qty PO</th><th style="padding:9px 10px;border:1px solid #1d4c6d;text-align:right;">Diterima (SJ)</th><th style="padding:9px 10px;border:1px solid #1d4c6d;text-align:right;">Selisih</th><th style="padding:9px 10px;border:1px solid #1d4c6d;text-align:center;">Status</th></tr></thead><tbody>';
                        Ext.each(mItems, function (mi) {
                            var pidKey = parseInt(mi.po_dtl_id || 0, 10), qRcv = parseFloat(mi.qty_received) || 0;
                            if (pidKey > 0) qtyMap[pidKey] = qRcv;
                            var st = String(mi.status || 'MATCH');
                            var stColor = st === 'MATCH' ? '#34d399' : (st === 'PARTIAL' ? '#fbbf24' : '#f87171');
                            tbl += '<tr><td style="padding:8px 10px;border:1px solid #1d4c6d;">' + Ext.util.Format.htmlEncode(mi.item_code || '-') + '</td><td style="padding:8px 10px;border:1px solid #1d4c6d;">' + Ext.util.Format.htmlEncode(mi.item_name || '-') + '</td><td style="padding:8px 10px;border:1px solid #1d4c6d;text-align:center;">' + Ext.util.Format.htmlEncode(mi.unit || '-') + '</td><td style="padding:8px 10px;border:1px solid #1d4c6d;text-align:right;">' + grnQty(mi.qty_po || 0) + '</td><td style="padding:8px 10px;border:1px solid #1d4c6d;text-align:right;font-weight:700;color:#38bdf8;">' + fmtQty(qRcv) + '</td><td style="padding:8px 10px;border:1px solid #1d4c6d;text-align:right;">' + grnQty(mi.diff_qty || 0) + '</td><td style="padding:8px 10px;border:1px solid #1d4c6d;text-align:center;font-weight:700;color:' + stColor + ';">' + Ext.util.Format.htmlEncode(st) + '</td></tr>';
                        });
                        tbl += '</tbody></table>';
                        var applyQtyToGrid = function () {
                            itemGridDs.each(function (r) {
                                var dId = parseInt(r.get('po_dtl_id') || 0, 10);
                                if (qtyMap.hasOwnProperty(dId)) r.set('qty_input', qtyMap[dId]);
                            });
                            updateGrnTotalLabel();
                        };
                        var detectedPoId = parseInt(res.po_id || (res.po_header && res.po_header.id) || 0, 10);
                        if (detectedPoId > 0 && fldPoHdr && parseInt(fldPoHdr.getValue() || 0, 10) !== detectedPoId) {
                            poDs.load({
                                callback: function () {
                                    var idx = poDs.findBy(function (r) { return parseInt(r.get('id'), 10) === detectedPoId; });
                                    var poRec = idx >= 0 ? poDs.getAt(idx) : null;
                                    fldPoHdr.setValue(poRec ? poRec.get('id') : detectedPoId);
                                    if (poRec) {
                                        fldPoHdr.fireEvent('select', fldPoHdr, poRec, idx);
                                    } else if (res.po_header && res.po_header.supplier_id && typeof fldSupplierIdHidden !== 'undefined') {
                                        fldSupplierIdHidden.setValue(res.po_header.supplier_id);
                                    }
                                    itemGridDs.load({
                                        params: { po_id: detectedPoId, grn_id: (task === 'update' && dataRecord) ? dataRecord.id : 0 },
                                        callback: function () { applyQtyToGrid(); }
                                    });
                                }
                            });
                        } else {
                            applyQtyToGrid();
                        }
                        var poh = res.po_header || {};
                        var poText = poh.po_number || au.po_number || '-';
                        var sjText = au.supplier_do_no || (typeof fldSupplierDo !== 'undefined' ? fldSupplierDo.getValue() : '') || '-';
                        var projName = poh.project_name || '';
                        var vendName = poh.supplier_name || '';
                        var pvText = (projName && vendName) ? (projName + ' — ' + vendName) : (projName || vendName || '-');
                        var tglVal = au.delivery_date || (typeof fldGrnDate !== 'undefined' && fldGrnDate.getValue() ? (function(d){ if(d instanceof Date){ var m=d.getMonth()+1,dd=d.getDate(); return d.getFullYear()+'-'+(m<10?'0'+m:m)+'-'+(dd<10?'0'+dd:dd); } return String(d); })(fldGrnDate.getValue()) : '-');
                        var elPo = document.getElementById('aiCardPoNo'); if (elPo) elPo.textContent = poText;
                        var elSj = document.getElementById('aiCardSjNo'); if (elSj) elSj.textContent = sjText;
                        var elPv = document.getElementById('aiCardProjVendor'); if (elPv) elPv.textContent = pvText;
                        var elDt = document.getElementById('aiCardRecvDate'); if (elDt) elDt.textContent = tglVal;
                        document.getElementById('ai3WayTableWrap').innerHTML = tbl;
                        document.getElementById('ai3WaySummaryBox').innerHTML = '<b>Evaluasi Agen Penerimaan:</b> ' + Ext.util.Format.htmlEncode(au.audit_summary || 'Pencocokan selesai.');
                        document.getElementById('ai3WayRawJson').textContent = JSON.stringify(res.raw_json || au, null, 2);
                        document.getElementById('ai3WayResultPanel').style.display = 'block';
                    } catch (e) { console.error(e); Ext.Msg.alert('Error JS', e.message + ' | ' + String(xhr.responseText || '').substring(0, 140)); }
                };
                xhr.onerror = function () { btn.disabled = false; btn.innerHTML = '&#128269; Audit Surat Jalan (AI 3-Way Match)'; Ext.Msg.alert('Error', 'Gagal menghubungi server.'); };
                xhr.send(fd);
            };
        }
        if (gridEditorContainer && !document.getElementById('lblGrnTotal')) {
            var totalsDiv = document.createElement('div');
            totalsDiv.className = 'invoice-totals';
            totalsDiv.style.cssText = 'padding:8px 0; font-weight:bold; font-size:14px; color:#fff; text-align:right;';
            totalsDiv.innerHTML = 'Total Nilai GRN: <span id="lblGrnTotal">0.00</span>';
            gridEditorContainer.parentNode.insertBefore(totalsDiv, gridEditorContainer.nextSibling);
        }
    })();

    // ------------------------------------------------------------
    // 1. Fields & Stores
    // ------------------------------------------------------------
    var grnField = [
        { name: 'id' }, { name: 'ref_no' }, { name: 'grn_date', type: 'date', dateFormat: 'Y-m-d' },
        { name: 'po_id' }, { name: 'po_ref_no' }, { name: 'supplier_id' }, { name: 'supplier_name' },
        { name: 'status' }, { name: 'remark' },
        { name: 'total_qty', type: 'float' }, { name: 'total_amount', type: 'float' },
        { name: 'currency_code' }, { name: 'exch_rate', type: 'float' }, { name: 'total_base', type: 'float' },
        { name: 'supplier_do_no' }, { name: 'vehicle_plate_no' }, { name: 'driver_name' },      // [NEW] No. DO Supplier, Plat No., Driver
        { name: 'approval_status' }, { name: 'approved_by' }, { name: 'approved_at' }, { name: 'approved_note' },
        { name: 'sj_photo_path' }, { name: 'sj_photo_hash' }, { name: 'sj_photo_uploaded_at' }, { name: 'is_client_supplied' }
    ];

    var itemField = [
        { name: 'po_dtl_id' }, { name: 'item_id' }, { name: 'item_name' }, { name: 'unit' },
        { name: 'qty_ordered', type: 'float' }, { name: 'unit_price', type: 'float' },
        { name: 'qty_received', type: 'float' },
        { name: 'sisa_qty_po', type: 'float' },
        { name: 'qty_max_allowed', type: 'float' },
        { name: 'qty_receivable_max', type: 'float' },
        { name: 'qty_received_this_grn', type: 'float' },
        { name: 'unit_cost_this_grn', type: 'float' },
        { name: 'qty_input', type: 'float' },
        { name: 'unit_cost', type: 'float' },
        { name: 'lot_no' }, { name: 'expiry_date' }
    ];

    var poField = [{ name: 'id' }, { name: 'ref_no' }, { name: 'supplier_id' }, { name: 'supplier_name' },
                   { name: 'currency_code' }, { name: 'exch_rate', type: 'float' }];
    var poDs = new Ext.data.Store({
        url: '../php-crud/grnCRD.php',
        baseParams: { task: 'list_po_open' },
        reader: new Ext.data.JsonReader({ root: 'data', idProperty: 'id' }, poField)
    });
    poDs.load();

    var itemGridDs = new Ext.data.Store({
        url: '../php-crud/grnCRD.php',
        baseParams: { task: 'read_po_items' },
        reader: new Ext.data.JsonReader({ root: 'data', totalProperty: 'totalCount' }, itemField),
        listeners: {
            load: function (store) {
                var cu = store.reader.jsonData && store.reader.jsonData.currency;
                if (cu) {
                    grnCur = { code: cu.code || 'IDR', base: cu.base_code || 'IDR', rate: parseFloat(cu.exch_rate) || 1 };
                    applyCurrencyHeaders();
                }
                store.each(function (r) {
                    var existingQty = parseFloat(r.get('qty_received_this_grn')) || 0;
                    if (existingQty > 0 && task === 'update') {
                        r.set('qty_input', existingQty);
                    } else {
                        var defaultQty = parseFloat(r.get('sisa_qty_po')) || 0;
                        r.set('qty_input', defaultQty);
                    }

                    var existingCost = r.get('unit_cost_this_grn');
                    var poUnitPrice = parseFloat(r.get('unit_price')) || 0;
                    r.set('unit_cost', (existingCost !== null && existingCost !== undefined && existingCost !== '') ? existingCost : poUnitPrice);
                    r.set('lot_no', r.get('lot_no') || '');
                    r.set('expiry_date', r.get('expiry_date') || '');
                });
                updateGrnTotalLabel();
            }
        }
    });

    var mainDs = new Ext.data.Store({
        url: '../php-crud/grnCRD.php',
        idProperty: 'id',
        baseParams: { task: 'read' },
        reader: new Ext.data.JsonReader({ root: 'data', totalProperty: 'totalCount' }, grnField)
    });
    mainDs.load();

    // ------------------------------------------------------------
    // 2. Main Grid
    // ------------------------------------------------------------
    var GridDtlHeight = (maxGridHeight(document.getElementById('divMainGrid')));
    var mainHeight = Math.round(GridDtlHeight - (GridDtlHeight * 0.45));

    var gridMain = new stdGrid({
        store: mainDs,
        renderTo: 'divMainGrid',
        height: mainHeight,
        columns: [
            { header: 'No. GRN', dataIndex: 'ref_no', width: 110, renderer: CellWrap },
            { header: 'Tanggal', dataIndex: 'grn_date', width: 90, renderer: Ext.util.Format.dateRenderer('d M Y') },
            { header: 'No. PO', dataIndex: 'po_ref_no', width: 120, renderer: function(v, m, r) { if (v === 'Titipan Klien') { return '<span class="badge-titipan-klien">Titipan Klien</span>'; } return CellWrap(v); } },
            { header: 'Supplier', dataIndex: 'supplier_name', width: 170, renderer: CellWrap },
            { header: 'No. DO Supplier', dataIndex: 'supplier_do_no', width: 130, renderer: function (v) { return CellWrap(v || '-'); } },      // [NEW]
            { header: 'Plat No.', dataIndex: 'vehicle_plate_no', width: 90, align: 'center', renderer: function (v) { return CellWrap(v || '-'); } },      // [NEW]
            { header: 'Driver', dataIndex: 'driver_name', width: 110, renderer: function (v) { return CellWrap(v || '-'); } },      // [NEW]
            {
                header: 'Total Qty', dataIndex: 'total_qty', width: 100, align: 'right',
                renderer: function (v) { return Ext.util.Format.number(v || 0, '0,000.0000'); }
            },
            { header: 'Mata Uang', dataIndex: 'currency_code', width: 80, align: 'center', renderer: function (v) { return v || '-'; } },
            {
                header: 'Total Nilai (Mata Uang PO)', dataIndex: 'total_amount', width: 150, align: 'right',
                renderer: function (v) { return '<b>' + Ext.util.Format.number(v || 0, '0,000.00') + '</b>'; }
            },
            {
                header: 'Total Nilai (Dasar)', dataIndex: 'total_base', width: 140, align: 'right',
                renderer: function (v) { return Ext.util.Format.number(v || 0, '0,000.00'); }
            },
            {
                header: 'Status', dataIndex: 'status', width: 110, align: 'center', hidden: true,
                renderer: function (v) {
                    if (v === 'draft') return '<span style="font-weight:bold">Draft</span>';
                    if (v === 'cancelled') return '<span style="font-weight:bold">Cancelled</span>';
                    return '<span style="font-weight:bold">Confirmed</span>';
                }
            },
            {
                header: 'Approval', dataIndex: 'approval_status', width: 100, align: 'center', hidden: true,  // [GAP #7] GRN Approval Gate
                renderer: function (v) {
                    if (v === 'APPROVED') return '<span style="font-weight:bold">APPROVED</span>';
                    if (v === 'REJECTED') return '<span style="font-weight:bold">REJECTED</span>';
                    return '<span style="font-weight:bold">PENDING</span>';
                }
            },
            { header: 'Keterangan', dataIndex: 'remark', width: 160, renderer: CellWrap }
        ],
        listeners: {
            cellclick: function (grid, rowIndex) {
                var rec = grid.getStore().getAt(rowIndex);
                if (rec) {
                    dataRecord = rec.data; window._currentGrnDetailRec = rec.data;
                    mainBtnEnable('#deleteData');
                    editDataEnable();
                    loadGrnDetail(dataRecord.id, dataRecord.ref_no);
                }
            }
        }
    });
    editDataDisable();
    mainBtnDisable('#deleteData');

    // ------------------------------------------------------------
    // 3. Detail View Renderer
    // ------------------------------------------------------------
    function loadGrnDetail(grnId, grnNo) {
        Ext.Ajax.request({
            url: '../php-crud/grnCRD.php',
            method: 'POST',
            params: { task: 'read_grn_items', grn_id: grnId },
            success: function (response) {
                var res = Ext.util.JSON.decode(response.responseText);
                if (!res.success) {
                    grnDtlDiv.innerHTML = '<div >Gagal memuat detail GRN.</div>';
                    grnDtlDiv.style.display = 'block';
                    return;
                }
                renderGrnDetailView(res.data || [], grnNo, res.currency);
            },
            failure: function () {
                grnDtlDiv.innerHTML = '<div >Gagal terhubung ke server.</div>';
                grnDtlDiv.style.display = 'block';
            }
        });
    }

    function renderGrnDetailView(rows, grnNo, cur) {
        var fmtQty = function (v) { return Ext.util.Format.number(v || 0, '0,000.0000'); };
        var fmtAmt = function (v) { return Ext.util.Format.number(v || 0, '0,000.00'); };

        var code = (cur && cur.code) || 'IDR', baseCode = (cur && cur.base_code) || 'IDR';
        var diff = code !== baseCode;
        var html = '<h3 class="detail-title">Detail Item GRN: ' + Ext.util.Format.htmlEncode(grnNo || '') + '</h3>' +
                   '<hr class="detail-hr" />' +
                   '<div style="padding:4px 2px 10px 2px">No. DO Supplier: <b>' + Ext.util.Format.htmlEncode((dataRecord && dataRecord.supplier_do_no) || '-') + '</b>' +
                   ' &nbsp;|&nbsp; Plat No.: <b>' + Ext.util.Format.htmlEncode((dataRecord && dataRecord.vehicle_plate_no) || '-') + '</b>' +
                   ' &nbsp;|&nbsp; Driver: <b>' + Ext.util.Format.htmlEncode((dataRecord && dataRecord.driver_name) || '-') + '</b>' +
                   '<button type="button" id="btnPrintGrn" style="margin-left:10px;padding:5px 12px;cursor:pointer;font-weight:600;">Cetak Tanda Terima</button>' +
                   '<button type="button" id="btnSjAuditPhoto" style="margin-left:8px;padding:5px 12px;background:' + ((dataRecord && dataRecord.sj_photo_path) ? '#047857;border:1px solid #10b981;' : '#1e293b;border:1px solid #475569;') + 'color:#fff;border-radius:4px;cursor:pointer;font-weight:700;">' + ((dataRecord && dataRecord.sj_photo_path) ? '&#128247; Lihat Foto SJ (Audit &#10003;)' : '&#128247; Upload Foto SJ (Audit)') + '</button>' +
                   '</div>' +      // [NEW] info DO / kendaraan / driver + tombol cetak
                   '<table class="detail-table" width="100%" cellSpacing="0" cellPadding="0">' +
                   '<thead>' +
                   '<tr class="header-row">' +
                   '<th align="left">Nama Item</th><th align="center">UM</th><th align="left">Lot No.</th><th align="center">Exp. Date</th>' +
                    '<th style="text-align:right">Qty PO</th>' +
                    '<th style="text-align:right">Qty Diterima</th>' +
                    '<th style="text-align:right">Kurang / Lebih PO</th>' +
                    '<th style="text-align:right">Harga Satuan (' + Ext.util.Format.htmlEncode(code) + ')</th>' +
                    '<th style="text-align:right">Subtotal (' + Ext.util.Format.htmlEncode(code) + ')</th>' +
                    (diff ? '<th style="text-align:right">Subtotal Dasar (' + Ext.util.Format.htmlEncode(baseCode) + ')</th>' : '') +
                   '</tr>' +
                   '</thead>' +
                   '<tbody>';

        var grandTotal = 0, grandBase = 0;

        if (!rows || rows.length === 0) {
            html += '<tr><td colspan="10" class="empty-msg">Tidak ada item detail.</td></tr>';
        } else {
            Ext.each(rows, function (r) {
                var qtyPo = parseFloat(r.qty_po) || 0;
                var qty = parseFloat(r.qty) || 0;
                var qtyCum = parseFloat(r.qty_cum) || qty;
                var diffPo = qtyCum - qtyPo;
                var diffHtml = '<span style="color:#34d399;font-weight:700;">0 (Lengkap)</span>';
                if (diffPo < -0.0001) {
                    diffHtml = '<span style="color:#fbbf24;font-weight:700;">Kurang ' + fmtQty(Math.abs(diffPo)) + '</span>';
                } else if (diffPo > 0.0001) {
                    diffHtml = '<span style="color:#38bdf8;font-weight:700;">Lebih +' + fmtQty(diffPo) + '</span>';
                }
                var cost = parseFloat(r.unit_price) || 0;
                var subtotal = qty * cost;
                var subBase = qty * (parseFloat(r.unit_cost_base) || 0);
                grandTotal += subtotal;
                grandBase += subBase;

                html += '<tr class="data-row">' +
                        '<td align="left">' + Ext.util.Format.htmlEncode(r.item_name || '-') + '</td><td align="center">' + Ext.util.Format.htmlEncode(r.unit || '-') + '</td><td align="left" style="font-weight:bold;color:#38bdf8">' + Ext.util.Format.htmlEncode(r.lot_no || '-') + '</td><td align="center">' + Ext.util.Format.htmlEncode(r.expiry_date || '-') + '</td>' +
                        '<td align="right">' + fmtQty(qtyPo) + '</td>' +
                        '<td align="right" style="font-weight:bold">' + fmtQty(qty) + '</td>' +
                        '<td align="right">' + diffHtml + '</td>' +
                        '<td align="right">' + fmtAmt(cost) + '</td>' +
                        '<td align="right" class="subtotal-val">' + fmtAmt(subtotal) + '</td>' +
                        (diff ? '<td align="right" >' + fmtAmt(subBase) + '</td>' : '') +
                        '</tr>';
            });
        }

        html += '</tbody>' +
                '<tfoot>' +
                '<tr class="total-row">' +
                '<td colspan="8" align="right" class="total-label">Total Nilai GRN:</td>' +
                '<td align="right" class="total-val">' + fmtAmt(grandTotal) + ' ' + Ext.util.Format.htmlEncode(code) + '</td>' +
                (diff ? '<td align="right" class="total-val">' + fmtAmt(grandBase) + ' ' + Ext.util.Format.htmlEncode(baseCode) + '</td>' : '') +
                '</tr>' +
                '</tfoot>' +
                '</table>';

        grnDtlDiv.innerHTML = html;
        grnDtlDiv.style.display = 'block';
        var pb = document.getElementById('btnPrintGrn'), printId = dataRecord ? dataRecord.id : 0;      // [NEW] tombol Cetak Tanda Terima
        if (pb && printId) { pb.onclick = function () { printGrn(printId); }; }
        var btnSj = document.getElementById('btnSjAuditPhoto');
        if (btnSj && dataRecord) { btnSj.onclick = function () { openSjAuditModal(dataRecord); }; }
    }

    // ------------------------------------------------------------
    // 3b. [NEW] Cetak Tanda Terima GRN (tanpa harga). Jendela dibuka saat klik (lolos popup blocker),
    //     data dari task 'read_grn_print', lalu HTML ditulis ke jendela dan window.print() dipanggil.
    // ------------------------------------------------------------
    var COMPANY_NAME = '';      // isi sama seperti di warehouse.issuing.js?v=20261222g
    var COMPANY_ADDR = '';

    function grnEnc(v) { return Ext.util.Format.htmlEncode(v == null ? '' : v); }
    function grnDmy(str) {
        var m = /^(\d{4})-(\d{2})-(\d{2})/.exec(str || '');
        return m ? (m[3] + '/' + m[2] + '/' + m[1]) : (str || '-');
    }
    // [FIX-DATE] Date.format('d/m/Y H:i') bermasalah di browser ini (token Y tidak terformat) -> susun manual
    function grnNow() {
        var d = new Date(), p2 = function (n) { return n < 10 ? '0' + n : n; };
        return p2(d.getDate()) + '/' + p2(d.getMonth() + 1) + '/' + d.getFullYear() + ' ' + p2(d.getHours()) + ':' + p2(d.getMinutes());
    }
    function grnQty(v) { return Ext.util.Format.number(parseFloat(v) || 0, '0,000.0000').replace(/\.?0+$/, ''); }

    function printGrn(grnId) {
        var w = window.open('', '_blank', 'width=900,height=700');
        if (!w) { Ext.Msg.alert('Popup Diblokir', 'Izinkan popup untuk situs ini, lalu klik Cetak Tanda Terima lagi.'); return; }
        w.document.open('text/html','replace');
        w.document.write('<html><body style="padding:20px">Memuat Tanda Terima GRN...</body></html>');
        w.document.close();
        Ext.Ajax.request({
            url: '../php-crud/grnCRD.php',
            method: 'POST',
            params: { task: 'read_grn_print', grn_id: grnId },
            success: function (response) {
                var res;
                try { res = Ext.util.JSON.decode(response.responseText); }
                catch (e) { w.close(); Ext.Msg.alert('Gagal', 'Respons server tidak valid.'); return; }
                if (!res.success) { w.close(); Ext.Msg.alert('Gagal', res.message || 'Gagal memuat data cetak.'); return; }
                w.document.open('text/html','replace');
                w.document.write(buildGrnPrintHtml(res.data.header || {}, res.data.items || []));
                w.document.close();
                w.focus();
                setTimeout(function () { w.print(); }, 400);
            },
            failure: function () { w.close(); Ext.Msg.alert('Gagal', 'Gagal menghubungi server.'); }
        });
    }

    function buildGrnPrintHtml(h, items) {
        var BLANK = '..............................';
        var rows = '', no = 0;
        Ext.each(items, function (i) {
            no++;
            var po = parseFloat(i.qty_po) || 0, cum = parseFloat(i.qty_cum) || 0;
            rows += '<tr><td class="c">' + no + '</td><td>' + grnEnc(i.material_code || '') + '</td><td>' + grnEnc(i.item_name) + '</td>' +
                    '<td class="r">' + grnQty(po) + '</td><td class="r"><b>' + grnQty(i.qty) + '</b></td><td class="r">' + grnQty(cum) + '</td>' +
                    '<td class="r">' + grnQty(Math.max(po - cum, 0)) + '</td><td class="c">' + grnEnc(i.unit || '') + '</td><td>' + grnEnc(i.remark || '') + '</td></tr>';
        });
        var css = '@page{size:A4;margin:12mm;}body{font-family:Arial,Helvetica,sans-serif;font-size:12px;color:#000;margin:0;}' +
                  'h1{font-size:18px;margin:0 0 2px 0;text-align:center;letter-spacing:1px;}.sub{text-align:center;margin-bottom:10px;font-size:11px;}' +
                  'table{border-collapse:collapse;width:100%;}.meta td{padding:2px 4px;vertical-align:top;}' +
                  '.items th,.items td{border:1px solid #000;padding:5px 6px;}.items th{background:#eee;}' +
                  '.c{text-align:center;}.r{text-align:right;}.sign td{width:33%;text-align:center;padding-top:6px;}' +
                  '.sign .box{height:70px;}hr{border:0;border-top:2px solid #000;margin:8px 0;}';
        return '<html><head><meta charset="utf-8"><title>Tanda Terima GRN ' + grnEnc(h.ref_no) + '</title></head><body>' +
               (COMPANY_NAME ? '<div style="font-size:15px;font-weight:bold;text-align:center">' + grnEnc(COMPANY_NAME) + '</div>' : '') +
               (COMPANY_ADDR ? '<div class="sub">' + grnEnc(COMPANY_ADDR) + '</div>' : '') +
               '<hr/><h1>TANDA TERIMA BARANG (GRN)</h1><div class="sub">Bukti penerimaan barang dari supplier</div>' +
               '<table class="meta"><tr>' +
               '<td width="16%">No. GRN</td><td width="34%">: <b>' + grnEnc(h.ref_no) + '</b></td>' +
               '<td width="16%">Tanggal Terima</td><td width="34%">: ' + grnDmy(h.grn_date) + '</td></tr><tr>' +
               '<td>Supplier</td><td>: <b>' + grnEnc(h.supplier_name || '-') + '</b></td>' +
               '<td>No. DO Supplier</td><td>: <b>' + grnEnc(h.supplier_do_no || '-') + '</b></td></tr><tr>' +
               '<td>No. PO</td><td>: ' + grnEnc(h.po_ref_no || '-') + (h.po_date ? ' (' + grnDmy(h.po_date) + ')' : '') + '</td>' +
               '<td>Proyek</td><td>: ' + grnEnc(h.project_name || '-') + '</td></tr><tr>' +
               '<td>Plat No. Kendaraan</td><td>: ' + (h.vehicle_plate_no ? grnEnc(h.vehicle_plate_no) : BLANK) + '</td>' +
               '<td>Driver</td><td>: ' + (h.driver_name ? grnEnc(h.driver_name) : BLANK) + '</td></tr></table>' +
               '<br/><table class="items"><thead><tr><th width="4%">No</th><th width="11%">Kode</th><th>Material</th><th width="9%">Qty PO</th>' +
               '<th width="10%">Diterima</th><th width="10%">Akumulasi</th><th width="8%">Sisa</th><th width="6%">Sat</th><th width="14%">Keterangan</th></tr></thead><tbody>' + rows +
               '</tbody></table><div style="margin-top:6px">Total item: <b>' + no + '</b>' +
               (h.remark ? ' &nbsp;|&nbsp; Catatan: ' + grnEnc(h.remark) : '') + '</div><br/>' +
               '<table class="sign"><tr><td>Diterima oleh<br/>(Gudang)</td><td>Pengirim / Driver</td><td>Dibuat oleh<br/>(Admin)</td></tr>' +
               '<tr><td class="box"></td><td class="box"></td><td class="box"></td></tr>' +
               '<tr><td>(................................)</td><td>(' + (h.driver_name ? grnEnc(h.driver_name) : '................................') + ')</td>' +
               '<td>(' + (h.created_by_name ? grnEnc(h.created_by_name) : '................................') + ')</td></tr></table>' +
               '<div style="margin-top:14px;font-size:10px">Dicetak: ' + grnNow() + '</div></body></html>';
    }

    // ------------------------------------------------------------
    // 4. Item Grid Editor
    // ------------------------------------------------------------
    function toleranceRenderer(v, meta, record) {
        var qtyOrdered = parseFloat(record.get('qty_ordered')) || 0;
        var qtyMax = parseFloat(record.get('qty_max_allowed')) || (qtyOrdered * 1.10);
        var qtyInput = parseFloat(v) || 0;

        var pctOfOrdered = qtyOrdered > 0 ? (qtyInput / qtyOrdered) * 100 : 0;
        var color = '#2e9e4f';
        if (qtyInput > qtyOrdered && qtyInput <= qtyMax) {
            color = '#e08e0b';
        } else if (qtyInput > qtyMax) {
            color = '#c0392b';
        }
        return '<b >' + Ext.util.Format.number(qtyInput, '0,000.0000') +
               '</b> <span style="font-size:11px">(' + pctOfOrdered.toFixed(0) + '% dari PO)</span>';
    }

    var itemGrid = new stdGridEditor({
        store: itemGridDs,
        renderTo: 'editorFormGrid',
        viewConfig: { forceFit: true, scrollOffset: 0 },
        height: 240,
        columns: [
            { header: 'Item', dataIndex: 'item_name', width: 170, renderer: CellWrap },
            { header: 'UM', dataIndex: 'unit', width: 65, align: 'center', renderer: function (v) { return Ext.util.Format.htmlEncode(v || '-'); } },
            {
                header: 'Qty PO', dataIndex: 'qty_ordered', width: 90, align: 'right',
                renderer: function (v) { return Ext.util.Format.number(v || 0, '0,000.0000'); }
            },
            {
                header: 'Sisa Qty PO', dataIndex: 'sisa_qty_po', width: 90, align: 'right',
                renderer: function (v) { return '<b >' + Ext.util.Format.number(v || 0, '0,000.0000') + '</b>'; }
            },
            {
                header: 'Batas +10%', dataIndex: 'qty_max_allowed', width: 90, align: 'right',
                renderer: function (v) { return Ext.util.Format.number(v || 0, '0,000.0000'); }
            },
            {
                header: 'Qty Diterima', dataIndex: 'qty_input', width: 150, align: 'right',
                editor: new myNumberField({ decimalPrecision: 4 }),
                renderer: toleranceRenderer
            },
            {
                header: 'Lot No.', dataIndex: 'lot_no', width: 130,
                renderer: function(v){ return v ? ('<b style="color:#38bdf8">'+Ext.util.Format.htmlEncode(v)+'</b>') : '<span style="color:#94a3b8;font-style:italic">Auto by System</span>'; }
            },
            {
                header: 'Exp. Date', dataIndex: 'expiry_date', width: 105, align: 'center',
                editor: new myDateField({ format: 'Y-m-d' }),
                renderer: function(v){ if(!v) return '-'; if(v instanceof Date){ var m=v.getMonth()+1,d=v.getDate(); return v.getFullYear()+'-'+(m<10?'0'+m:m)+'-'+(d<10?'0'+d:d); } return Ext.util.Format.htmlEncode(String(v).substring(0,10)); }
            },
            {
                header: 'Harga Satuan', dataIndex: 'unit_cost', width: 110, align: 'right',
                editor: new myNumberField({ decimalPrecision: 2 }),
                renderer: function (v) { return Ext.util.Format.number(v || 0, '0,000.00'); }
            },
            {
                header: 'Subtotal', dataIndex: 'qty_input', width: 130, align: 'right',
                renderer: function (v, meta, record) {
                    var subtotal = (parseFloat(record.get('qty_input')) || 0) * (parseFloat(record.get('unit_cost')) || 0);
                    return '<b>' + Ext.util.Format.number(subtotal, '0,000.00') + '</b>';
                }
            },
            {
                header: 'Subtotal Dasar', dataIndex: 'unit_cost', width: 130, align: 'right', hidden: true,
                renderer: function (v, meta, record) {
                    var base = (parseFloat(record.get('qty_input')) || 0) * (parseFloat(record.get('unit_cost')) || 0) * grnCur.rate;
                    return '<span >' + Ext.util.Format.number(base, '0,000.00') + '</span>';
                }
            }
        ],
        listeners: {
            afteredit: function (e) {
                if (e.field === 'qty_input') {
                    var qtyMax = parseFloat(e.record.get('qty_max_allowed')) || 0;
                    var qtyInput = parseFloat(e.value) || 0;
                    if (qtyInput > qtyMax) {
                        e.record.set('qty_input', qtyMax);
                        Ext.Msg.alert('Peringatan', 'Qty diterima melebihi batas toleransi 10% dari PO. Otomatis dibatasi ke ' + Ext.util.Format.number(qtyMax, '0,000.0000') + '.');
                    }
                    if (qtyInput < 0) {
                        e.record.set('qty_input', 0);
                    }
                }
                updateGrnTotalLabel();
            }
        }
    });
    itemGrid.addClass('x-grid3-gridEditor');

    // Judul kolom mengikuti mata uang PO; kolom "Subtotal Dasar" hanya tampil bila mata uang PO bukan mata uang dasar
    function applyCurrencyHeaders() {
        var cm = itemGrid.getColumnModel();
        var diff = grnCur.code !== grnCur.base;
        cm.setColumnHeader(8, 'Harga Satuan (' + grnCur.code + ')');
        cm.setColumnHeader(9, 'Subtotal (' + grnCur.code + ')');
        cm.setColumnHeader(10, 'Subtotal Dasar (' + grnCur.base + ')');
        cm.setHidden(10, !diff);
        setCurInfo();
        itemGrid.getView().refresh();
    }

    function setCurInfo() {
        if (!fldCurInfo) return;
        fldCurInfo.setValue('<b>' + Ext.util.Format.htmlEncode(grnCur.code) + '</b>' +
            (grnCur.code !== grnCur.base
                ? ' &nbsp;(kurs PO: 1 ' + Ext.util.Format.htmlEncode(grnCur.code) + ' = ' + Ext.util.Format.number(grnCur.rate, '0,000.0000') + ' ' + Ext.util.Format.htmlEncode(grnCur.base) + ')'
                : ' &nbsp;(mata uang dasar)'));
    }

    function updateGrnTotalLabel() {
        var total = 0;
        itemGridDs.each(function (r) {
            var qty = parseFloat(r.get('qty_input')) || 0;
            var cost = parseFloat(r.get('unit_cost')) || 0;
            total += qty * cost;
        });
        var el = document.getElementById('lblGrnTotal');
        if (el) {
            var html = Ext.util.Format.number(total, '0,000.00') + ' ' + Ext.util.Format.htmlEncode(grnCur.code);
            if (grnCur.code !== grnCur.base) {
                html += ' <span style="font-weight:normal">&asymp; ' + Ext.util.Format.number(total * grnCur.rate, '0,000.00') + ' ' + Ext.util.Format.htmlEncode(grnCur.base) + '</span>';
            }
            el.innerHTML = html;
        }
    }

    // ------------------------------------------------------------
    // 5. Editor Form
    // ------------------------------------------------------------
    // [CHANGED 2026-10-30] semua field diberi lebar eksplisit (anchor / width) dan dikelompokkan per kolom seperti form PO / Purchase Invoice;
    // sebelumnya tiap field berdiri sendiri tanpa lebar -> input dan pembungkusnya tampil sebagai dua kotak (form berantakan).
    var fldRefNo = new myTextField({ fieldLabel: 'No. GRN', id: 'ref_no', name: 'ref_no', readOnly: true, emptyText: 'Auto-generate', anchor: '95%' });
    var fldPoHdr = new myComboField({
        fieldLabel: 'Purchase Order', id: 'po_id', name: 'po_id', hiddenName: 'po_id',
        store: poDs, displayField: 'ref_no', valueField: 'id', allowBlank: false, anchor: '95%',
        triggerAction: 'all', editable: false, hideMode: 'visibility',
        listeners: {
            select: function (combo, record) {
                Ext.getCmp('supplier_id_hidden') && Ext.getCmp('supplier_id_hidden').setValue(record.get('supplier_id'));
                grnCur = { code: record.get('currency_code') || grnCur.base, base: grnCur.base, rate: parseFloat(record.get('exch_rate')) || 1 };
                setCurInfo();
                itemGridDs.load({
                    params: {
                        po_id: record.get('id'),
                        grn_id: (task === 'update' && dataRecord) ? dataRecord.id : 0
                    }
                });
            }
        }
    });
    var fldCurInfo = new Ext.form.DisplayField({ fieldLabel: 'Mata Uang PO', value: '-' });
    var fldGrnDate = new myDateField({ fieldLabel: 'Tgl GRN', id: 'grn_date', name: 'grn_date', allowBlank: false, value: new Date(), anchor: '95%' });
    var fldSupplierIdHidden = new myTextField({ id: 'supplier_id_hidden', name: 'supplier_id', hidden: true });
    var fldRemark = new myTextArea({ fieldLabel: 'Keterangan', id: 'remark', name: 'remark', anchor: '95%', height: 60 });
    // [NEW] No. DO Supplier (nomor surat jalan dari supplier) -> acuan trace ke W/H RCV dan Retur Pembelian
    var fldSupplierDo = new myTextField({ fieldLabel: 'No. DO Supplier', id: 'supplier_do_no', name: 'supplier_do_no', maxLength: 100, anchor: '95%' });
    // [NEW] Plat No. Kendaraan & Nama Driver (opsional; backend merapikan plat jadi huruf besar)
    var fldPlate = new myTextField({ fieldLabel: 'Plat No. Kendaraan', id: 'vehicle_plate_no', name: 'vehicle_plate_no', maxLength: 20, anchor: '95%',
        listeners: { blur: function (f) { f.setValue(String(f.getValue() || '').toUpperCase()); } } });
    var fldDriver = new myTextField({ fieldLabel: 'Nama Driver', id: 'driver_name', name: 'driver_name', maxLength: 100, anchor: '95%' });
    var fldProject = new myComboField({
        fieldLabel: 'Proyek', id: 'project_id', name: 'project_id', hiddenName: 'project_id',
        anchor: '95%', hideMode: 'visibility',
        triggerAction: 'all', editable: false,
        store: new Ext.data.Store({
            url: '../php-crud/grnCRD.php',
            baseParams: { task: 'list_client_supplied_projects' },
            reader: new Ext.data.JsonReader({ root: 'data', idProperty: 'id' }, [{name: 'id'}, {name: 'name'}])
        }),
        displayField: 'name', valueField: 'id',
        listeners: {
            afterrender: function(c) { c.hide(); },
            select: function(combo, record) {
                itemGridDs.load({
                    params: {
                        task: 'read_client_supplied_items',
                        project_id: record.get('id')
                    }
                });
            }
        }
    });

    var frmEditor = new stdForm({
        id: 'frmEditor',
        renderTo: 'editorFormMain',
        labelWidth: 120,
        defaults: { xtype: 'container', layout: 'form', columnWidth: 0.5, baseCls: 'x-plain' },
        items: [
            // [CHANGED] tiga kolom, field dikelompokkan dalam array (pola sama dengan form PO / Purchase Invoice)
            { columnWidth: .34, items: [fldRefNo, fldGrnDate, fldPoHdr, fldProject] },
            { columnWidth: .33, items: [fldSupplierDo, fldPlate, fldDriver] },      // [NEW] DO, plat, driver
            { columnWidth: .33, items: [fldCurInfo, fldRemark, fldSupplierIdHidden] }
        ]
    });

    document.getElementById('addData').onclick = function () {
        if (getFormAccess() >= 2) {
            document.getElementById('editorWdw').style.display = 'block';
            document.getElementById('editorFormHeaderText').innerHTML = 'GRN Baru';
            task = 'create';
            frmEditor.getForm().reset();
            var chkCs = document.getElementById('chkClientSupplied');
            if (chkCs) {
                chkCs.checked = false;
            }
            fldProject.hide();
            fldProject.disable();
            fldProject.setValue("");
            fldPoHdr.show();
            fldPoHdr.enable();
            frmEditor.doLayout();
            itemGridDs.removeAll();
            grnCur = { code: 'IDR', base: grnCur.base, rate: 1 };
            grnCur.code = grnCur.base;
            applyCurrencyHeaders();
            poDs.load(); // Reload PO outstanding
            updateGrnTotalLabel();
            document.getElementById('editorWdw').style.display = 'block';
            document.getElementById('editorFormHeaderText').innerHTML = 'GRN Baru';
        }
    };

    document.getElementById('editData').onclick = function () {
        task = '';
        if (!dataRecord) {
            Ext.Msg.alert('Peringatan', 'Pilih data GRN yang ingin diedit.');
            return;
        }

        if (getFormAccess() >= 3) {
            frmEditor.getForm().reset();
            task = 'update';

            if (!poDs.getById(dataRecord.po_id)) {
                var PoRecord = Ext.data.Record.create(poField);
                poDs.add(new PoRecord({
                    id: dataRecord.po_id,
                    ref_no: dataRecord.po_ref_no + ' (sudah selesai diterima)',
                    supplier_id: dataRecord.supplier_id,
                    supplier_name: dataRecord.supplier_name,
                    currency_code: dataRecord.currency_code,
                    exch_rate: dataRecord.exch_rate
                }, dataRecord.po_id));
            }

            frmEditor.getForm().load({
                url: '../php-crud/grnCRD.php',
                params: { id: dataRecord.id, task: 'read_edit' },
                success: function (form, action) {
                    fldPoHdr.setDisabled(true);
                    itemGridDs.load({
                        params: {
                            po_id: dataRecord.po_id,
                            grn_id: dataRecord.id
                        },
                        callback: function () {
                            updateGrnTotalLabel();
                        }
                    });
                }
            });

            document.getElementById('editorWdw').style.display = 'block';
            document.getElementById('editorFormHeaderText').innerHTML = 'Edit GRN';
        } else {
            Ext.Msg.alert('Akses Ditolak', 'Anda tidak memiliki hak akses untuk mengedit.');
        }
    };

    document.getElementById('deleteData').onclick = function () {
        if (!dataRecord) {
            Ext.Msg.alert('Peringatan', 'Pilih data GRN yang ingin dihapus.');
            return;
        }
        if (getFormAccess() >= 4) {
            Ext.Msg.confirm('Konfirmasi Hapus', 'Hapus GRN \'' + dataRecord.ref_no + '\'? Jurnal & status outstanding PO akan dibatalkan otomatis.', function (btn) {
                if (btn === 'yes') {
                    Ext.Ajax.request({
                        url: '../php-crud/grnCRD.php',
                        method: 'POST',
                        params: { task: 'delete', id: dataRecord.id },
                        success: function (response) {
                            var res = Ext.util.JSON.decode(response.responseText);
                            Ext.Msg.alert('Informasi', res.message);
                            grnDtlDiv.style.display = 'none';
                            mainDs.load();
                        },
                        failure: function () {
                            Ext.Msg.alert('Gagal', 'Gagal menghubungi server.');
                        }
                    });
                }
            });
        } else {
            Ext.Msg.alert('Akses Ditolak', 'Anda tidak memiliki hak akses menghapus data.');
        }
    };

    document.getElementById('saveEdit').onclick = function () {
        var isClientSupplied = document.getElementById('chkClientSupplied') && document.getElementById('chkClientSupplied').checked;
        var poHdrId = isClientSupplied ? null : fldPoHdr.getValue();
        var projId = isClientSupplied ? fldProject.getValue() : null;

        if (!isClientSupplied && !poHdrId) {
            Ext.Msg.alert('Peringatan', 'Pilih Purchase Order terlebih dahulu.');
            return;
        }
        if (isClientSupplied && !projId) {
            Ext.Msg.alert('Peringatan', 'Pilih Proyek terlebih dahulu.');
            return;
        }

        var arrItems = [];
        itemGridDs.each(function (r) {
            var qty = parseFloat(r.get('qty_input')) || 0;
            if (qty > 0) {
                arrItems.push({
                    po_dtl_id: r.get('po_dtl_id'),
                    item_id: r.get('item_id'),
                    item_name: r.get('item_name'),
                    qty_received: qty,
                    unit_cost: isClientSupplied ? 0 : (parseFloat(r.get('unit_cost')) || 0),
                    lot_no: String(r.get('lot_no') || '').trim(),
                    expiry_date: (function(ed){ if(!ed) return ''; if(ed instanceof Date){ var m=ed.getMonth()+1,d=ed.getDate(); return ed.getFullYear()+'-'+(m<10?'0'+m:m)+'-'+(d<10?'0'+d:d); } return String(ed).substring(0,10); })(r.get('expiry_date')),
                    remark: ''
                });
            }
        });

        if (arrItems.length === 0) {
            Ext.Msg.alert('Peringatan', 'Minimal 1 item dengan qty diterima > 0.');
            return;
        }

        var currentId = (task === 'update' && dataRecord) ? dataRecord.id : null;
        var supplierId = fldSupplierIdHidden.getValue();
        if (!supplierId && task === 'update' && dataRecord) {
            supplierId = dataRecord.supplier_id;
        }

        var params = {
            task: task,
            id: currentId,
            supplier_id: supplierId,
            arrItems: JSON.stringify(arrItems),
            is_client_supplied: isClientSupplied ? 1 : 0
        };
        if (isClientSupplied) {
            params.project_id = projId;
        } else {
            params.po_id = poHdrId;
        }

        frmEditor.getForm().submit({
            url: '../php-crud/grnCRD.php',
            method: 'POST',
            params: params,
            waitTitle: 'Menyimpan',
            waitMsg: 'Memproses GRN & auto-jurnal...',
            success: function (form, action) {
                var res = Ext.util.JSON.decode(action.response.responseText);
                var savedId = res.id || currentId;
                var inpSj = document.getElementById('inpGrnSjPhoto');
                var sjFile = (inpSj && inpSj.files && inpSj.files[0]) ? inpSj.files[0] : null;
                var finishUi = function (extraMsg) {
                    if (inpSj) inpSj.value = '';
                    var prev = document.getElementById('imgGrnSjPreview');
                    if (prev) prev.style.display = 'none';
                    Ext.Msg.alert('Sukses', (res.message || 'GRN tersimpan.') + (extraMsg ? ('\n' + extraMsg) : ''));
                    grnDtlDiv.style.display = 'none';
                    mainDs.load();
                    document.getElementById('editorWdw').style.display = 'none';
                };
                if (sjFile && savedId) {
                    uploadGrnSjPhoto(savedId, sjFile, function (ok, upRes) {
                        finishUi(ok ? (upRes.message || 'Foto SJ tersimpan sebagai bukti audit.') : ('Peringatan foto SJ: ' + ((upRes && upRes.message) || 'gagal diunggah.')));
                    });
                } else {
                    finishUi('');
                }
            },
            failure: function (form, action) {
                var res = Ext.util.JSON.decode(action.response.responseText);
                Ext.Msg.alert('Gagal', res.message || 'Terjadi kesalahan sistem.');
            }
        });
    };

    document.getElementById('editorWdw').style.display = 'none';
    document.getElementById('grnDtlContainer').style.display = 'none';
});