/*
  Document      : smart_grn.js
  Description   : Smart GRN Multimodal - ExtJS 3.4.1 Frontend Controller
  Backend       : php-crud/smart_grnCRD.php
  Features      : AI Vision extraction, PO matching, auto-approval, file upload
*/

Ext.onReady(function () {
    Ext.QuickTips.init();
    document.getElementById("mainHeaderText").innerHTML = "Smart GRN Multimodal";

    // Global variables (not var - explicit globals for template compatibility)
    task = '';
    dataRecord = null;
    uploadedFilePath = '';

    function getFormAccess() {
        return (typeof formAccess !== 'undefined') ? formAccess : (window.formAccess || 0);
    }

    // ============================================================
    // 0. Container Setup - Grid and Detail Panel
    // ============================================================
    var gridContainer = document.getElementById('divMainGrid');

    // Detail panel for comparison view (two-column layout)
    var detailContainer = document.createElement('div');
    detailContainer.id = 'detailPanelContainer';
    detailContainer.className = 'detail-panel-container';
    detailContainer.style.display = 'none';

    if (gridContainer && gridContainer.parentNode) {
        gridContainer.parentNode.insertBefore(detailContainer, gridContainer.nextSibling);
    }

    // ============================================================
    // 1. Fields & Stores
    // ============================================================
    var grnField = [
        { name: 'id' }, { name: 'grn_no' }, { name: 'po_id' }, { name: 'po_no' },
        { name: 'supplier_id' }, { name: 'supplier_name' },
        { name: 'delivery_note_no' }, { name: 'delivery_date' },
        { name: 'file_path' }, { name: 'file_type' },
        { name: 'ai_provider' }, { name: 'ai_model' },
        { name: 'match_status' }, { name: 'total_amount' },
        { name: 'discrepancy_notes' },
        { name: 'approval_status' }, { name: 'approved_by' }, { name: 'approved_at' },
        { name: 'created_by' }, { name: 'created_at' }, { name: 'updated_at' }
    ];

    var poField = [{ name: 'id' }, { name: 'po_no' }, { name: 'item_name' },
                   { name: 'qty' }, { name: 'unit_price' }, { name: 'uom' },
                   { name: 'supplier_name' }, { name: 'remaining_qty' }];

    poDs = new Ext.data.Store({
        url: '../php-crud/smart_grnCRD.php',
        baseParams: { task: 'get_open_po' },
        reader: new Ext.data.JsonReader({ root: 'data', totalProperty: 'totalCount' }, poField)
    });
    poDs.load();

    mainDs = new Ext.data.Store({
        url: '../php-crud/smart_grnCRD.php',
        idProperty: 'id',
        baseParams: { task: 'read' },
        reader: new Ext.data.JsonReader({ root: 'data', totalProperty: 'totalCount' }, grnField)
    });
    mainDs.load();

    // ============================================================
    // 2. Main Grid with Toolbar
    // ============================================================
    var screenHeight = window.innerHeight || document.documentElement.clientHeight;
    var gridHeight = Math.round(screenHeight * 0.45);

    gridMain = new stdGrid({
        store: mainDs,
        renderTo: 'divMainGrid',
        height: gridHeight,
        columns: [
            { header: 'GRN No', dataIndex: 'grn_no', width: 120, renderer: CellWrap },
            { header: 'PO No', dataIndex: 'po_no', width: 110, renderer: CellWrap },
            { header: 'Supplier', dataIndex: 'supplier_name', width: 170, renderer: CellWrap },
            { header: 'Delivery Note', dataIndex: 'delivery_note_no', width: 130, renderer: function(v) { return CellWrap(v || '-'); } },
            {
                header: 'Bukti Foto', dataIndex: 'file_path', width: 90, align: 'center', sortable: false,
                renderer: function(v) {
                    if (!v) return '<span style="opacity:.5">-</span>';
                    var isPdf = /\.pdf$/i.test(v);
                    return '<a href="javascript:void(0)" class="sg-proof-link" style="cursor:pointer;text-decoration:underline;color:inherit;" title="Lihat bukti surat jalan">' +
                           (isPdf ? '\uD83D\uDCC4 PDF' : '\uD83D\uDDBC\uFE0F Lihat') + '</a>';
                }
            },
            {
                header: 'Match Status', dataIndex: 'match_status', width: 120, align: 'center',
                renderer: function(v) {
                    if (v === 'MATCHED') return '<span class="sg-status-matched">MATCHED</span>';
                    if (v === 'PARTIAL_MISMATCH') return '<span class="sg-status-qty-diff">PARTIAL_MISMATCH</span>';
                    if (v === 'UNMATCHED') return '<span class="sg-status-unknown">UNMATCHED</span>';
                    return '<span class="sg-status-unknown">PENDING</span>';
                }
            },
            { header: 'Total', dataIndex: 'total_amount', width: 120, align: 'right',
              renderer: function(v) { return v ? ('Rp ' + Ext.util.Format.number(v, '0,000.00')) : '-'; } },
            { header: 'Tanggal', dataIndex: 'created_at', width: 100, renderer: Ext.util.Format.dateRenderer('Y-m-d H:i') }
        ],
        tbar: [
            { text: 'Upload File', iconCls: 'btn-upload', handler: function() { openUploadModal(); } }
        ],
        viewConfig: { forceFit: true, scrollOffset: 0 },
        listeners: {
            cellclick: function (grid, rowIndex, colIndex, e) {
                var rec = grid.getStore().getAt(rowIndex);
                if (!rec) return;
                dataRecord = rec.data;
                if (e && e.getTarget && e.getTarget('.sg-proof-link')) {
                    openProofViewer(rec.data);
                    return;
                }
                if (getFormAccess() >= 2 && typeof mainBtnEnable === 'function') mainBtnEnable('#deleteData');
                loadDetailContent(dataRecord.id);
            }
        }
    });
    editDataDisable();
    mainBtnDisable('#deleteData');

    // Grid selalu selebar container (maks), ikut berubah saat window di-resize
    Ext.EventManager.onWindowResize(function () {
        try {
            var w = gridContainer ? gridContainer.clientWidth : 0;
            if (gridMain && w > 0) {
                gridMain.setWidth(w);
                gridMain.getView().fitColumns();
            }
        } catch (e) { /* abaikan */ }
    });

    // Viewer bukti foto / PDF surat jalan
    function openProofViewer(rec) {
        var path = rec.file_path;
        if (!path) return;
        var url = '../php-crud/smart_grnCRD.php?task=preview&file_path=' + encodeURIComponent(path);
        var isPdf = /\.pdf$/i.test(path);
        var html = isPdf
            ? '<iframe src="' + url + '" style="width:100%;height:100%;border:0;"></iframe>'
            : '<div style="text-align:center;"><img src="' + url + '" style="max-width:100%;" alt="Bukti surat jalan" /></div>';
        new Ext.Window({
            title: 'Bukti Surat Jalan - ' + (rec.grn_no || ''),
            width: Math.min(900, window.innerWidth - 40),
            height: Math.min(700, window.innerHeight - 40),
            modal: true,
            maximizable: true,
            bodyStyle: 'overflow:auto;padding:8px;',
            html: html,
            buttons: [
                { text: 'Buka di Tab Baru', handler: function () { window.open(url, '_blank'); } },
                { text: 'Unduh', handler: function () { window.location.href = url + '&download=1'; } },
                { text: 'Tutup', handler: function () { this.ownerCt.ownerCt.close(); } }
            ]
        }).show();
    }

    // ============================================================
    // 3. Detail Panel - Two Column Layout
    // ============================================================
    function loadDetailContent(extractionId) {
        Ext.Ajax.request({
            url: '../php-crud/smart_grnCRD.php',
            method: 'POST',
            params: { task: 'get', id: extractionId },
            success: function (response) {
                var res = Ext.util.JSON.decode(response.responseText);
                if (!res.success) {
                    detailContainer.innerHTML = '<div class="empty-msg">Gagal memuat detail: ' + esc(res.message || '') + '</div>';
                    detailContainer.style.display = 'block';
                    return;
                }
                renderDetailView(res.data);
            },
            failure: function () {
                detailContainer.innerHTML = '<div class="empty-msg">Gagal terhubung ke server.</div>';
                detailContainer.style.display = 'block';
            }
        });
    }

    function renderDetailView(data) {
        if (!data) {
            detailContainer.style.display = 'none';
            return;
        }

        // Backend returns data.items as Array (not string)
        var items = Array.isArray(data.items) ? data.items : [];
        
        // Build two-column layout: left = preview + summary, right = comparison grid
        var itemsHtml = '';
        if (items.length === 0) {
            itemsHtml = '<div class="empty-msg">Tidak ada item yang diekstrak</div>';
        } else {
            var flagInfo = {
                'MATCH':    { label: 'COCOK',           bg: '#16a34a', fg: '#ffffff' },
                'QTY_DIFF': { label: 'SELISIH QTY',     bg: '#f59e0b', fg: '#1f2937' },
                'UNKNOWN':  { label: 'TIDAK ADA DI PO', bg: '#6b7280', fg: '#ffffff' }
            };
            itemsHtml = '<table class="detail-table sg-po-comparison-grid"><thead><tr>' +
                '<th>Item</th><th style="text-align:right">Qty PO</th><th style="text-align:right">Diterima</th>' +
                '<th style="text-align:center">Match</th><th style="text-align:right">Confidence</th>' +
                '</tr></thead><tbody>';
            Ext.each(items, function (item) {
                var flag = item.match_flag || (item.po_item_id ? 'MATCH' : 'UNKNOWN');
                var fi = flagInfo[flag] || { label: flag, bg: '#6b7280', fg: '#ffffff' };
                var qtyPo = Number(item.qty_po || 0);
                var qtyIn = Number(item.qty_extracted || 0);
                var conf = (item.confidence_score !== null && item.confidence_score !== undefined && item.confidence_score !== '')
                    ? ((Number(item.confidence_score) * 100).toFixed(1) + '%') : '-';
                itemsHtml += '<tr>' +
                    '<td>' + esc(item.item_name_matched || item.item_name_extracted || '-') + '</td>' +
                    '<td align="right">' + qtyPo + '</td>' +
                    '<td align="right">' + qtyIn + '</td>' +
                    '<td align="center"><span style="display:inline-block;padding:2px 10px;border-radius:10px;font-size:11px;font-weight:bold;white-space:nowrap;background:' + fi.bg + ';color:' + fi.fg + ';">' + esc(fi.label) + '</span></td>' +
                    '<td align="right">' + conf + '</td>' +
                    '</tr>';
            });
            itemsHtml += '</tbody></table>';
        }

        // Document preview using secure endpoint
        var filePath = data.file_path || '';
        var filePreview = '';
        if (filePath) {
            var previewUrl = '../php-crud/smart_grnCRD.php?task=preview&file_path=' + encodeURIComponent(filePath);
            var fileExt = filePath.split('.').pop().toLowerCase();
            if (fileExt === 'pdf') {
                filePreview = '<iframe src="' + previewUrl + '" class="sg-image-preview" sandbox="allow-scripts allow-same-origin"></iframe>';
            } else {
                filePreview = '<img src="' + previewUrl + '" class="sg-image-preview" />';
            }
        }

        detailContainer.innerHTML = '<div class="sg-detail-wrapper">' +
            '<div class="left-panel">' +
                filePreview +
                '<h3 class="detail-title">GRN: ' + (data.grn_no || '-') + '</h3>' +
                '<div class="detail-summary">' +
                    '<div class="detail-row"><strong>Supplier:</strong> ' + (data.supplier_name || '-') + '</div>' +
                    '<div class="detail-row"><strong>Delivery Note:</strong> ' + (data.delivery_note_no || '-') + '</div>' +
                    '<div class="detail-row"><strong>PO:</strong> ' + (data.po_no || '-') + '</div>' +
                    '<div class="detail-row"><strong>Match Status:</strong> ' + data.match_status + '</div>' +
                '</div>' +
            '</div>' +
            '<div class="right-panel">' +
                '<h4 class="detail-section">Items Extracted vs PO Match</h4>' +
                itemsHtml +
            '</div>' +
        '</div>';

        detailContainer.style.display = 'block';
    }

    // ============================================================
    // 4. Input Surat Jalan (Audit 3-Way Match) - Ext.Window
    //    Alur: pilih PO + foto/teks -> Audit AI -> hasil PO vs Surat Jalan
    //          -> "Terima Dokumen GRN" (simpan + foto tersimpan sbg bukti)
    // ============================================================
    var SG_URL = '../php-crud/smart_grnCRD.php';

    function esc(s) {
        return String(s === null || s === undefined ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    // CSS netral (rgba + inherit) supaya aman di tema light maupun dark
    Ext.util.CSS.createStyleSheet(
        '.sgi-h{font-weight:bold;font-size:14px;margin:12px 0 8px;padding-bottom:6px;border-bottom:1px solid rgba(128,128,128,.3);}' +
        '.sgi-grid2{display:flex;gap:10px;margin-bottom:10px;}' +
        '.sgi-card{flex:1;padding:8px 12px;border:1px solid rgba(128,128,128,.3);border-radius:6px;background:rgba(128,128,128,.10);}' +
        '.sgi-card small{display:block;opacity:.7;margin-bottom:2px;}' +
        '.sgi-card b{font-size:14px;}' +
        '.sgi-table{width:100%;border-collapse:collapse;margin:6px 0 10px;}' +
        '.sgi-table th,.sgi-table td{padding:7px 10px;border-bottom:1px solid rgba(128,128,128,.25);text-align:left;}' +
        '.sgi-table th{opacity:.8;}' +
        '.sgi-table .r{text-align:right;}' +
        '.sgi-banner{font-size:15px;font-weight:bold;margin:8px 0 4px;}' +
        '.sgi-preview{min-height:90px;max-height:260px;overflow:auto;text-align:center;border:1px dashed rgba(128,128,128,.5);border-radius:6px;padding:6px;margin-top:6px;}' +
        '.sgi-preview img{max-width:100%;max-height:240px;}' +
        '.sgi-muted{opacity:.6;font-size:12px;}' +
        '.sgi-json{max-height:220px;overflow:auto;padding:8px;border:1px solid rgba(128,128,128,.3);border-radius:6px;background:rgba(0,0,0,.25);font-family:monospace;font-size:12px;white-space:pre;}' +
        '.sgi-warn{margin:8px 0;padding:8px 12px;font-size:13px;line-height:1.5;border-left:3px solid #f59e0b;background:rgba(245,158,11,.12);}',
        'sgi-style'
    );

    // Daftar PO (1 baris per PO) untuk combo
    var poListDs = new Ext.data.Store({
        url: SG_URL,
        baseParams: { task: 'get_po_list' },
        reader: new Ext.data.JsonReader({ root: 'data', totalProperty: 'totalCount' },
            [{ name: 'id' }, { name: 'po_no' }, { name: 'supplier_name' }, { name: 'status' }, { name: 'label' }])
    });

    var uploadWindow = null, uploadForm = null;
    var poCombo, fileField, textArea, previewBox, resultPanel, btnAudit, btnAccept;
    var sgState = { fileKey: '', filePath: '', extraction: null, provider: '', model: '', audit: null, previewUrl: null };

    // Hapus file yang sudah diunggah tapi tidak jadi disimpan (audit ditolak / dibatalkan)
    function discardUpload() {
        if (!sgState.filePath) return;
        var path = sgState.filePath;
        sgState.filePath = '';
        sgState.fileKey = '';
        Ext.Ajax.request({ url: SG_URL, method: 'POST', params: { task: 'discard_file', file_path: path } });
    }

    function resetAudit() {
        sgState.extraction = null;
        sgState.audit = null;
        if (resultPanel && resultPanel.rendered) resultPanel.body.update('');
        if (btnAccept) btnAccept.hide();
    }

    function resetAll() {
        discardUpload();
        resetAudit();
        if (uploadForm) uploadForm.getForm().reset();
        if (fileField && fileField.rendered) {
            // input[type=file] tidak bisa di-reset lewat value, ganti dengan clone
            var dom = fileField.getEl().dom;
            var clone = dom.cloneNode(true);
            clone.value = '';
            dom.parentNode.replaceChild(clone, dom);
            fileField.el = Ext.get(clone);
            Ext.get(clone).on('change', onFileChosen);
        }
        showPreview(null);
    }

    function currentFile() {
        var dom = fileField && fileField.rendered ? fileField.getEl().dom : null;
        return (dom && dom.files && dom.files.length) ? dom.files[0] : null;
    }

    function showPreview(file) {
        if (!previewBox || !previewBox.rendered) return;
        if (sgState.previewUrl) { URL.revokeObjectURL(sgState.previewUrl); sgState.previewUrl = null; }
        var el = previewBox.getEl();
        if (!file) {
            el.update('<span class="sgi-muted">Preview foto surat jalan akan tampil di sini</span>');
        } else if (/^image\//.test(file.type)) {
            sgState.previewUrl = URL.createObjectURL(file);
            el.update('<img src="' + sgState.previewUrl + '" alt="Preview surat jalan" />');
        } else {
            el.update('<span class="sgi-muted">\uD83D\uDCC4 ' + esc(file.name) + ' (' + Math.round(file.size / 1024) + ' KB)</span>');
        }
    }

    function onFileChosen() {
        showPreview(currentFile());
        resetAudit();
    }

    function openUploadModal() {
        if (!uploadWindow) {
            poListDs.load();

            poCombo = new Ext.form.ComboBox({
                name: 'po_label',
                hiddenName: 'po_id',
                fieldLabel: 'Pilih Purchase Order (Disetujui / Parsial)',
                store: poListDs,
                displayField: 'label',
                valueField: 'id',
                mode: 'local',
                triggerAction: 'all',
                editable: false,
                emptyText: '-- Pilih PO (Opsional, AI akan membaca no. PO dari surat jalan) --',
                anchor: '97%'
            });

            fileField = new Ext.form.TextField({
                inputType: 'file',
                name: 'document',
                fieldLabel: 'Unggah Foto Surat Jalan Fisik (Opsional - JPG/PNG/PDF)',
                allowBlank: true,
                anchor: '97%',
                listeners: {
                    render: function (f) { f.getEl().on('change', onFileChosen); }
                }
            });

            previewBox = new Ext.BoxComponent({
                autoEl: { tag: 'div', cls: 'sgi-preview', html: '<span class="sgi-muted">Preview foto surat jalan akan tampil di sini</span>' }
            });

            textArea = new Ext.form.TextArea({
                name: 'wh_text',
                fieldLabel: 'Teks Surat Jalan / Laporan Gudang',
                emptyText: 'Masukkan nomor surat jalan, nama material, dan kuantitas yang diterima di gudang...',
                height: 80,
                anchor: '99%'
            });

            btnAudit = new Ext.Button({ text: 'Audit Surat Jalan (AI 3-Way Match)', handler: runAudit });

            uploadForm = new Ext.form.FormPanel({
                fileUpload: true,
                url: SG_URL,
                labelAlign: 'top',
                border: false,
                autoHeight: true,
                bodyStyle: 'padding:12px 14px 4px;',
                items: [
                    {
                        xtype: 'panel', layout: 'column', border: false, autoHeight: true,
                        items: [
                            { columnWidth: .5, layout: 'form', labelAlign: 'top', border: false, items: [poCombo] },
                            { columnWidth: .5, layout: 'form', labelAlign: 'top', border: false, items: [fileField, previewBox] }
                        ]
                    },
                    textArea,
                    {
                        xtype: 'panel', border: false, layout: 'column', autoHeight: true, bodyStyle: 'padding-bottom:6px;',
                        items: [
                            { width: 270, border: false, items: [btnAudit] },
                            { width: 110, border: false, items: [new Ext.Button({ text: 'Bersihkan', handler: resetAll })] }
                        ]
                    }
                ]
            });

            resultPanel = new Ext.Panel({ border: false, autoHeight: true, bodyStyle: 'padding:0 14px 10px;', html: '' });

            btnAccept = new Ext.Button({ text: 'Terima Dokumen GRN', hidden: true, handler: acceptGrn });

            uploadWindow = new Ext.Window({
                title: 'Input Surat Jalan / Penerimaan Fisik - Smart GRN & 3-Way Matching',
                width: Math.min(960, window.innerWidth - 30),
                height: Math.min(760, window.innerHeight - 30),
                modal: true,
                autoScroll: true,
                maximizable: true,
                closeAction: 'hide',
                items: [uploadForm, resultPanel],
                buttons: [
                    btnAccept,
                    { text: 'Tutup', handler: function () { discardUpload(); uploadWindow.hide(); } }
                ]
            });
        } else {
            poListDs.reload();
        }
        uploadWindow.show();
        resetAll();
    }

    // ---- Langkah 1: (upload file bila ada) -> ekstraksi AI -> hitung 3-way match ----
    function runAudit() {
        var file = currentFile();
        var text = Ext.util.Format.trim(textArea.getValue() || '');
        if (!file && !text) {
            Ext.Msg.alert('Peringatan', 'Unggah foto surat jalan atau isi teks surat jalan / laporan gudang.');
            return;
        }
        resetAudit();
        btnAudit.disable();

        if (!file) {
            runExtraction('', text);
            return;
        }
        var key = file.name + '|' + file.size + '|' + file.lastModified;
        if (sgState.filePath && sgState.fileKey === key) {
            runExtraction(sgState.filePath, text);   // file sama, tidak upload ulang
            return;
        }

        Ext.Msg.wait('Mengunggah foto surat jalan...', 'Audit');
        uploadForm.getForm().submit({
            params: { task: 'upload_file' },
            success: function (f, action) { afterUpload(action.response.responseText, key, text); },
            failure: function (f, action) { afterUpload(action.response ? action.response.responseText : '', key, text); }
        });
    }

    function afterUpload(rawText, key, text) {
        var raw = String(rawText || '').replace(/<\/?pre[^>]*>/gi, '').trim();
        var res = null;
        try { res = Ext.util.JSON.decode(raw); } catch (e) { res = null; }
        if (!res || res.success !== true) {
            Ext.Msg.hide();
            btnAudit.enable();
            Ext.Msg.alert('Gagal', (res && res.message) ? res.message : ('Upload gagal / response tidak valid: ' + esc(raw.substring(0, 120))));
            return;
        }
        sgState.filePath = res.path;
        sgState.fileKey = key;
        runExtraction(res.path, text);
    }

    function runExtraction(filePath, text) {
        Ext.Msg.wait('AI sedang membaca surat jalan...', 'Audit');
        Ext.Ajax.request({
            url: SG_URL,
            method: 'POST',
            timeout: 180000,   // vision model bisa lambat
            params: { task: 'run_extraction', file_path: filePath, po_id: poCombo.getValue() || '', wh_text: text },
            success: function (response) {
                var res = Ext.util.JSON.decode(response.responseText);
                if (!res.success) {
                    Ext.Msg.hide(); btnAudit.enable();
                    Ext.Msg.alert('Gagal', res.message || 'Ekstraksi AI gagal');
                    return;
                }
                sgState.extraction = res.data;
                sgState.provider = res.provider || '';
                sgState.model = res.model || '';
                Ext.Msg.updateText('Mencocokkan dengan Purchase Order...');
                Ext.Ajax.request({
                    url: SG_URL,
                    method: 'POST',
                    timeout: 60000,
                    params: { task: 'audit_match', po_id: poCombo.getValue() || '', extraction_data: Ext.util.JSON.encode(res.data) },
                    success: function (r2) {
                        Ext.Msg.hide(); btnAudit.enable();
                        var a = Ext.util.JSON.decode(r2.responseText);
                        if (!a.success) { Ext.Msg.alert('Gagal', a.message || 'Matching gagal'); return; }
                        sgState.audit = a.data;
                        renderAudit(a.data);
                    },
                    failure: function () { Ext.Msg.hide(); btnAudit.enable(); Ext.Msg.alert('Gagal', 'Gagal menjalankan matching PO'); }
                });
            },
            failure: function () { Ext.Msg.hide(); btnAudit.enable(); Ext.Msg.alert('Gagal', 'Gagal menghubungi server (timeout?)'); }
        });
    }

    // ---- Tampilan hasil: sama seperti "2. Hasil Audit 3-Way Matching" ----
    function renderAudit(d) {
        var canSave = d.can_save === true;
        var ds = d.delivery_status || (canSave ? 'FULL_MATCH' : 'REJECTED');
        var dsMap = {
            FULL_MATCH:       { bg: '#16a34a', fg: '#ffffff', label: 'FULL_MATCH' },
            PARTIAL_DELIVERY: { bg: '#f59e0b', fg: '#1f2937', label: 'PARTIAL_DELIVERY' },
            REJECTED:         { bg: '#dc2626', fg: '#ffffff', label: 'DITOLAK' }
        };
        var dsi = dsMap[ds] || dsMap.REJECTED;
        var reasonHtml = '';
        if (ds === 'REJECTED') {
            var rawReason = String(d.block_reason || 'Surat jalan tidak sama dengan PO.').replace(/\.$/, '');
            var parts = rawReason.split('; ');
            if (parts.length > 1) {
                reasonHtml = '<ul style="margin:6px 0 4px 18px;padding:0;line-height:1.6;">' +
                    parts.map(function (p) { return '<li>' + esc(p) + '</li>'; }).join('') +
                    '</ul>';
            } else {
                reasonHtml = '<span>' + esc(rawReason) + '.</span>';
            }
        }
        var msg = ds === 'FULL_MATCH'
            ? '<div style="font-size:13px;line-height:1.6;margin-top:6px;">Seluruh sisa qty PO diterima lengkap sesuai Surat Jalan. Dokumen GRN dapat disimpan.</div>'
            : ds === 'PARTIAL_DELIVERY'
            ? '<div style="font-size:13px;line-height:1.6;margin-top:6px;">Pengiriman parsial: qty Surat Jalan tidak melebihi sisa PO. Sisa yang belum dikirim tetap terutang ke vendor. Dokumen GRN dapat disimpan.</div>'
            : '<div style="font-size:13px;line-height:1.6;margin-top:8px;padding:10px 12px;border-radius:6px;border-left:4px solid #ef4444;background:rgba(239,68,68,0.12);">' +
              '<b style="color:#f87171;font-size:13.5px;">TIDAK DAPAT DISIMPAN</b>' + reasonHtml +
              '<div style="margin-top:4px;opacity:0.9;">Periksa kembali surat jalan / PO yang dipilih.</div></div>';

        var itemMap = {
            FULL:    { bg: '#16a34a', fg: '#ffffff', label: 'LUNAS' },
            PARTIAL: { bg: '#f59e0b', fg: '#1f2937', label: 'PARSIAL' },
            OVER:    { bg: '#dc2626', fg: '#ffffff', label: 'MELEBIHI SISA' },
            UNKNOWN: { bg: '#6b7280', fg: '#ffffff', label: 'TIDAK ADA DI PO' }
        };
        var fmt = function (n) { var v = parseFloat(n || 0); return (v % 1 === 0) ? Ext.util.Format.number(v, '0,000') : Ext.util.Format.number(v, '0,000.00'); };
        var rows = '';
        Ext.each(d.items || [], function (it) {
            var im = itemMap[it.status] || itemMap.UNKNOWN;
            rows += '<tr><td>' + esc(it.item_code || '-') + '</td><td>' + esc(it.item_name || '-') + '</td>' +
                '<td class="r">' + fmt(it.qty_po) + '</td>' +
                '<td class="r">' + fmt(it.qty_sudah_terima) + '</td>' +
                '<td class="r">' + fmt(it.qty_sisa) + '</td>' +
                '<td class="r"><b>' + fmt(it.qty_diterima) + '</b></td>' +
                '<td><span style="display:inline-block;padding:2px 10px;border-radius:10px;font-size:11px;font-weight:bold;white-space:nowrap;background:' + im.bg + ';color:' + im.fg + ';">' + im.label + '</span></td></tr>';
        });
        if (!rows) rows = '<tr><td colspan="7" class="sgi-muted">Tidak ada item yang berhasil diekstrak</td></tr>';

        var selectedPo = poCombo.getRawValue ? (poCombo.getValue() ? poCombo.getRawValue() : '') : '';
        var warn = '';
        if (selectedPo && d.po_no && selectedPo.indexOf(d.po_no) === -1) {
            warn = '<div class="sgi-warn">PO pada surat jalan (<b>' + esc(d.po_no) + '</b>) berbeda dengan PO yang dipilih. Sistem memakai PO hasil bacaan AI.</div>';
        }
        if (d.discrepancy_notes) {
            warn += '<div class="sgi-warn">' + esc(d.discrepancy_notes).replace(/\n/g, '<br/>') + '</div>';
        }

        var raw = JSON.stringify({ status: 'success', meta: { model_used: sgState.model, raw_extracted: sgState.extraction }, match: d }, null, 2);

        resultPanel.body.update(
            '<div class="sgi-h">2. Hasil Audit 3-Way Matching (PO vs Surat Jalan)</div>' +
            '<div class="sgi-grid2"><div class="sgi-card"><small>No. Purchase Order</small><b>' + esc(d.po_no || '-') + '</b></div>' +
            '<div class="sgi-card"><small>No. Surat Jalan</small><b>' + esc(d.delivery_note_no || '-') + '</b></div></div>' +
            '<div class="sgi-grid2"><div class="sgi-card"><small>Vendor</small><b>' + esc(d.supplier_name || '-') + '</b></div>' +
            '<div class="sgi-card"><small>Tanggal Terima</small><b>' + esc(d.delivery_date || '-') + '</b></div></div>' +
            '<table class="sgi-table"><thead><tr><th>Kode</th><th>Material</th><th class="r">Qty PO</th><th class="r">Sudah Terima</th><th class="r">Sisa PO</th><th class="r">Diterima (SJ)</th><th>Status</th></tr></thead><tbody>' + rows + '</tbody></table>' +
            '<div class="sgi-banner"><span style="display:inline-block;padding:3px 12px;border-radius:12px;background:' + dsi.bg + ';color:' + dsi.fg + ';">' + dsi.label + '</span></div><div>' + msg + '</div>' + warn +
            '<div class="sgi-h">Raw JSON Output (3-Way Match)</div><div class="sgi-json">' + esc(raw) + '</div>'
        );
        btnAccept.setVisible(canSave && (d.items || []).length > 0);
        if (!canSave) discardUpload();   // jangan tinggalkan file yatim
        uploadWindow.syncSize();
        uploadWindow.body.dom.scrollTop = uploadWindow.body.dom.scrollHeight;
    }

    // ---- Langkah 2: Terima Dokumen GRN (simpan; foto ikut tersimpan sbg bukti) ----
    function acceptGrn() {
        if (!sgState.extraction || !sgState.audit) return;
        var doSave = function () {
            Ext.Msg.wait('Menyimpan dokumen GRN...', 'Processing');
            Ext.Ajax.request({
                url: SG_URL,
                method: 'POST',
                timeout: 60000,
                params: {
                    task: 'create',
                    po_id: poCombo.getValue() || '',
                    file_path: sgState.filePath || '',
                    extraction_data: Ext.util.JSON.encode(sgState.extraction),
                    ai_provider: sgState.provider || 'gemini',
                    ai_model: sgState.model || ''
                },
                success: function (resp) {
                    Ext.Msg.hide();
                    var r = Ext.util.JSON.decode(resp.responseText);
                    if (r.success) {
                        Ext.Msg.alert('Berhasil', r.message);
                        sgState.filePath = '';   // sudah dipakai GRN, jangan di-discard
                        sgState.fileKey = '';
                        mainDs.reload();
                        uploadWindow.hide();
                    } else {
                        Ext.Msg.alert('Gagal', r.message);
                    }
                },
                failure: function () { Ext.Msg.hide(); Ext.Msg.alert('Gagal', 'Gagal menyimpan dokumen GRN'); }
            });
        };
        if (sgState.audit.can_save !== true) {
            Ext.Msg.alert('Tidak dapat disimpan', esc(sgState.audit.block_reason || 'Surat jalan tidak sama dengan PO.'));
            return;
        }
        doSave();
    }

    // ============================================================
    // 5. Action Functions
    // ============================================================
    function editExtraction() {
        if (!dataRecord) return;
        
        if (getFormAccess() >= 2) {
            Ext.Msg.prompt('Edit GRN AI', 'Masukkan catatan tambahan:', function(btn, text) {
                if (btn === 'ok') {
                    Ext.Ajax.request({
                        url: '../php-crud/smart_grnCRD.php',
                        method: 'POST',
                        params: {
                            task: 'update',
                            id: dataRecord.id,
                            discrepancy_notes: text
                        },
                        success: function(resp) {
                            var res = Ext.util.JSON.decode(resp.responseText);
                            Ext.Msg.alert('Berhasil', res.message);
                            mainDs.reload();
                        },
                        failure: function() {
                            Ext.Msg.alert('Gagal', 'Gagal mengupdate data');
                        }
                    });
                }
            });
        }
    }

    function deleteGrn() {
        if (!dataRecord) {
            Ext.Msg.alert('Info', 'Pilih baris GRN yang akan dihapus terlebih dahulu.');
            return;
        }
        if (getFormAccess() < 2) {
            Ext.Msg.alert('Akses ditolak', 'Anda tidak punya hak untuk menghapus GRN.');
            return;
        }
        var rec = dataRecord;
        Ext.Msg.confirm('Hapus GRN', 'Hapus <b>' + esc(rec.grn_no) + '</b> beserta foto buktinya? Tindakan ini tidak bisa dibatalkan.', function (btn) {
            if (btn !== 'yes') return;
            Ext.Msg.wait('Menghapus GRN...', 'Processing');
            Ext.Ajax.request({
                url: SG_URL,
                method: 'POST',
                params: { task: 'delete', id: rec.id },
                success: function (resp) {
                    Ext.Msg.hide();
                    var r = Ext.util.JSON.decode(resp.responseText);
                    if (r.success) {
                        dataRecord = null;
                        if (typeof mainBtnDisable === 'function') mainBtnDisable('#deleteData');
                        detailContainer.style.display = 'none';
                        detailContainer.innerHTML = '';
                        mainDs.reload();
                    } else {
                        Ext.Msg.alert('Gagal', esc(r.message || 'Gagal menghapus'));
                    }
                },
                failure: function () { Ext.Msg.hide(); Ext.Msg.alert('Gagal', 'Gagal menghubungi server'); }
            });
        });
    }

    function approveExtraction() {
        if (!dataRecord) return;
        
        if (dataRecord.approval_status === 'AUTO_APPROVED') {
            Ext.Msg.alert('Info', 'GRN ini sudah otomatis disetujui.');
            return;
        }

        Ext.Msg.confirm('Konfirmasi', 'Setujui ekstraksi GRN ini?', function(btn) {
            if (btn === 'yes') {
                Ext.Msg.wait('Memproses persetujuan...', 'Processing');
                Ext.Ajax.request({
                    url: '../php-crud/approvalQueueCRD.php',
                    method: 'POST',
                    params: {
                        module_code: 'GRN_AI',
                        ref_table: 'grn_ai_extractions',
                        ref_id: dataRecord.id,
                        status: 'APPROVED',
                        approved_by: window.userId || 0
                    },
                    success: function(resp) {
                        Ext.Msg.hide();
                        var res = Ext.util.JSON.decode(resp.responseText);
                        if (res.success) {
                            Ext.Msg.alert('Berhasil', 'Data disetujui');
                            mainDs.reload();
                        } else {
                            Ext.Msg.alert('Gagal', res.message);
                        }
                    },
                    failure: function() {
                        Ext.Msg.hide();
                        Ext.Msg.alert('Gagal', 'Gagal menyetujui data');
                    }
                });
            }
        });
    }

    // ============================================================
    // 6. Hide editor window
    // ============================================================
    var topDeleteBtn = document.getElementById('deleteData');
    if (topDeleteBtn) {
        topDeleteBtn.onclick = function () {
            if (topDeleteBtn.classList.contains('disabled') || topDeleteBtn.getAttribute('disabled')) return;
            deleteGrn();
        };
    }

    document.getElementById('editorWdw').style.display = 'none';

    // ============================================================
    // 7. Close modals when clicking outside
    // ============================================================
    window.onclick = function(e) {
        // No DOM modals to close - handled by Ext.Window
    };
});

// ============================================================
// End of Smart GRN Multimodal Controller
// ============================================================