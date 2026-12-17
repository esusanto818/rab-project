/*
  Document      : smart_grn.js
  Description   : Smart GRN Multimodal - ExtJS 3.4.1 Frontend Controller
  Features      : AI Vision extraction, PO matching, auto-approval, file upload, 3-Way Match Display
  Backend       : php-crud/smart_grnCRD.php
*/

Ext.onReady(function () {
    Ext.QuickTips.init();
    document.getElementById("mainHeaderText").innerHTML = "Smart GRN Multimodal";

    // Global variables (not var - explicit globals for template compatibility)
    task = '';
    dataRecord = null;
    uploadedFilePath = '';
    uploadedFilePreview = '';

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
            { header: 'PO No', dataIndex: 'po_no', width: 110, renderer: function(v) { return CellWrap(v || '-'); } },
            { header: 'Supplier', dataIndex: 'supplier_name', width: 170, renderer: CellWrap },
            { header: 'Delivery Note', dataIndex: 'delivery_note_no', width: 130, renderer: function(v) { return CellWrap(v || '-'); } },
            {
                header: 'Match Status', dataIndex: 'match_status', width: 120, align: 'center',
                renderer: function(v) {
                    if (v === 'MATCHED') return '<span class="sg-status-matched">MATCHED</span>';
                    if (v === 'PARTIAL_MISMATCH') return '<span class="sg-status-qty-diff">PARTIAL_MISMATCH</span>';
                    if (v === 'UNMATCHED') return '<span class="sg-status-unknown">UNMATCHED</span>';
                    return '<span class="sg-status-unknown">PENDING</span>';
                }
            },
            {
                header: 'Approval', dataIndex: 'approval_status', width: 120, align: 'center',
                renderer: function(v) {
                    if (v === 'AUTO_APPROVED') return '<span class="badge-success">AUTO_APPROVED</span>';
                    if (v === 'APPROVED') return '<span class="badge-success">APPROVED</span>';
                    if (v === 'REJECTED') return '<span class="badge-error">REJECTED</span>';
                    return '<span class="badge-warning">PENDING</span>';
                }
            },
            { header: 'Total', dataIndex: 'total_amount', width: 120, align: 'right',
              renderer: function(v) { return v ? ('Rp ' + Ext.util.Format.number(v, '0,000.00')) : '-'; } },
            { header: 'Tanggal', dataIndex: 'created_at', width: 100, renderer: Ext.util.Format.dateRenderer('Y-m-d H:i') }
        ],
        tbar: [
            { text: 'Upload File', iconCls: 'btn-upload', handler: function() { openUploadModal(); } }
        ],
        viewConfig: { forceFit: false, scrollOffset: 0 },
        listeners: {
            cellclick: function (grid, rowIndex) {
                var rec = grid.getStore().getAt(rowIndex);
                if (rec) {
                    dataRecord = rec.data;
                    loadDetailContent(dataRecord.id);
                }
            }
        }
    });
    editDataDisable();
    mainBtnDisable('#deleteData');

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
                    detailContainer.innerHTML = '<div class="empty-msg">Gagal memuat detail.</div>';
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

        var approvalBadge = '';
        if (data.approval_status === 'AUTO_APPROVED') {
            approvalBadge = '<span class="badge-success">AUTO_APPROVED</span>';
        } else if (data.approval_status === 'APPROVED') {
            approvalBadge = '<span class="badge-success">APPROVED</span>';
        } else if (data.approval_status === 'REJECTED') {
            approvalBadge = '<span class="badge-error">REJECTED</span>';
        } else {
            approvalBadge = '<span class="badge-warning">PENDING</span>';
        }

        // Panel Ringkasan Header (4 Kartu Info)
        var headerCards = '<div class="sg-header-cards">' +
            '<div class="sg-card">' +
                '<div class="sg-card-title">No. Purchase Order</div>' +
                '<div class="sg-card-value">' + (data.po_no || '<span class="text-muted">Tidak ditentukan</span>') + '</div>' +
            '</div>' +
            '<div class="sg-card">' +
                '<div class="sg-card-title">No. Surat Jalan</div>' +
                '<div class="sg-card-value">' + (data.delivery_note_no || '-') + '</div>' +
            '</div>' +
            '<div class="sg-card">' +
                '<div class="sg-card-title">Proyek &amp; Vendor</div>' +
                '<div class="sg-card-value">' + (data.supplier_name || '-') + '</div>' +
            '</div>' +
            '<div class="sg-card">' +
                '<div class="sg-card-title">Tanggal Terima</div>' +
                '<div class="sg-card-value">' + (data.delivery_date ? Ext.util.Format.date(new Date(data.delivery_date), 'Y-m-d') : '-') + '</div>' +
            '</div>' +
            '</div>';

        // Build two-column layout: left = header + summary, right = comparison grid
        var itemsHtml = '';
        if (items.length === 0) {
            itemsHtml = '<div class="empty-msg">Tidak ada item yang diekstrak</div>';
        } else {
            itemsHtml = '<table class="detail-table sg-po-comparison-grid"><thead><tr>' +
                '<th>Kode</th><th>Material</th><th>Qty PO</th><th>Diterima</th>' +
                '<th>Selisih</th><th>Satuan</th><th>Status</th>' +
                '</tr></thead><tbody>';
            Ext.each(items, function (item) {
                var qtyDiff = (item.qty_received || 0) - (item.qty_po || 0);
                var diffClass = qtyDiff === 0 ? 'sg-diff-match' : (qtyDiff > 0 ? 'sg-diff-positive' : 'sg-diff-negative');
                var matchClass = item.match_flag === 'MATCH' ? 'sg-status-matched' :
                                item.match_flag === 'QTY_DIFF' ? 'sg-status-qty-diff' : 'sg-status-unknown';

                itemsHtml += '<tr class="' + matchClass + '">' +
                    '<td>' + (item.item_code || '-') + '</td>' +
                    '<td>' + (item.item_name_matched || item.item_name_extracted || '-') + '</td>' +
                    '<td align="right">' + (item.qty_po || 0) + '</td>' +
                    '<td align="right">' + (item.qty_received || 0) + '</td>' +
                    '<td align="right" class="' + diffClass + '">' + (qtyDiff >= 0 ? '+' : '') + qtyDiff + '</td>' +
                    '<td>' + (item.uom || '-') + '</td>' +
                    '<td><span class="sg-status-' + item.match_flag.toLowerCase() + '">' + item.match_flag + '</span></td>' +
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

        // AI Evaluation Summary
        var aiEvalHtml = '';
        if (data.ai_provider) {
            aiEvalHtml = '<div class="sg-ai-evaluation">' +
                '<h4>Evaluasi AI</h4>' +
                '<div class="sg-eval-item"><strong>Provider:</strong> ' + (data.ai_provider || '-') + '</div>' +
                '<div class="sg-eval-item"><strong>Model:</strong> ' + (data.ai_model || '-') + '</div>' +
                '</div>';
        }

        detailContainer.innerHTML = '<div class="sg-detail-wrapper">' +
            '<div class="left-panel">' +
                filePreview +
                '<h3 class="detail-title">GRN: ' + (data.grn_no || '-') + '</h3>' +
                headerCards +
                '<div class="detail-summary">' +
                    '<div class="detail-row"><strong>Status :</strong> ' + approvalBadge + '</div>' +
                    '<div class="detail-row"><strong>Total:</strong> Rp ' + (data.total_amount ? Ext.util.Format.number(data.total_amount, '0,000.00') : '-') + '</div>' +
                    (data.discrepancy_notes ? '<div class="detail-row discrepancy-note">' + data.discrepancy_notes + '</div>' : '') +
                '</div>' +
                aiEvalHtml +
            '</div>' +
            '<div class="right-panel">' +
                '<h4 class="detail-section">3-Way Match: Item Details</h4>' +
                itemsHtml +
            '</div>' +
        '</div>';

        detailContainer.style.display = 'block';
    }

    // ============================================================
    // 4. Upload Window (Ext.Window + FormPanel)
    // ============================================================
    var uploadWindow = null;
    var uploadForm = null;

    function openUploadModal() {
        if (!uploadWindow) {
            uploadForm = new Ext.form.FormPanel({
                fileUpload: true,
                url: '../php-crud/smart_grnCRD.php',
                labelWidth: 130,
                bodyStyle: 'padding: 15px;',
                items: [
                    {
                        xtype: 'textfield',
                        inputType: 'file',
                        name: 'document',
                        fieldLabel: 'File Surat Jalan',
                        allowBlank: false,
                        anchor: '95%',
                        msgTarget: 'side'
                    },
                    {
                        xtype: 'combo',
                        name: 'po_id',
                        hiddenName: 'po_id',
                        fieldLabel: 'Purchase Order',
                        store: poDs,
                        displayField: 'po_no',
                        valueField: 'id',
                        mode: 'local',
                        triggerAction: 'all',
                        editable: false,
                        allowBlank: true,
                        emptyText: '-- Pilih PO (Opsional) --',
                        anchor: '95%'
                    }
                ]
            });

            uploadWindow = new Ext.Window({
                title: 'Upload Surat Jalan / Dokumen GRN',
                width: 480,
                height: 230,
                modal: true,
                layout: 'fit',
                closeAction: 'hide',
                items: [uploadForm],
                buttons: [
                    { text: 'Batal', handler: function() { uploadWindow.close(); } },
                    { text: 'Proses AI Ekstraksi', handler: function() { processUpload(); } }
                ]
            });
        }
        uploadWindow.show();
    }

    function processUpload() {
        var form = uploadForm.getForm();
        if (!form.isValid()) {
            Ext.Msg.alert('Peringatan', 'Isi semua field yang wajib');
            return;
        }

        Ext.Msg.wait('Mengunggah file...', 'Processing');

        // Step 1: Upload file
        form.submit({
            params: { task: 'upload_file' },
            success: function(form, action) {
                Ext.Msg.hide();
                var res = Ext.util.JSON.decode(action.response.responseText);
                if (res.success) {
                    var filePath = res.path;
                    var poId = form.findField('po_id') ? form.findField('po_id').getValue() : '';

                    // Store file info for preview
                    uploadedFilePath = filePath;
                    uploadedFilePreview = action.response.responseText;

                    // Step 2: Run AI extraction
                    Ext.Msg.wait('Melakukan ekstraksi AI...', 'Processing');
                    runAIExtraction(filePath, poId);
                } else {
                    var res = Ext.util.JSON.decode(action.response.responseText);
                    Ext.Msg.alert('Gagal', res.message || res.error || 'Upload gagal');
                }
            },
            failure: function(form, action) {
                Ext.Msg.hide();

                // ExtJS 3.4.1 iframe upload wraps JSON
                var raw = (action.response && action.response.responseText || '').replace(/<\/?>pre[^>]*>/gi, '').trim();

                try {
                    var res = Ext.util.JSON.decode(raw);
                    if (res && res.success === true) {
                        var filePath = res.path;
                        var poId = form.findField('po_id') ? form.findField('po_id').getValue() : '';
                        Ext.Msg.wait('Melakukan ekstraksi AI...', 'Processing');
                        runAIExtraction(filePath, poId);
                        return;
                    }
                    Ext.Msg.alert('Gagal', res.message || 'Upload gagal');
                } catch (e) {
                    Ext.Msg.alert('Gagal', 'Response tidak valid: ' + raw.substring(0, 100));
                }
            }
        });
    }

    function runAIExtraction(filePath, poId) {
        Ext.Ajax.request({
            url: '../php-crud/smart_grnCRD.php',
            method: 'POST',
            params: {
                task: 'run_extraction',
                file_path: filePath,
                po_id: poId
            },
            success: function(response) {
                var res = Ext.util.JSON.decode(response.responseText);
                if (res.success) {
                    var extractionData = res.data;

                    // Step 3: Save extraction
                    Ext.Msg.wait('Menyimpan hasil ekstraksi...', 'Processing');
                    Ext.Ajax.request({
                        url: '../php-crud/smart_grnCRD.php',
                        method: 'POST',
                        params: {
                            task: 'create',
                            po_id: poId,
                            file_path: filePath,
                            extraction_data: Ext.util.JSON.encode(extractionData),
                            ai_provider: extractionData.ai_provider || 'gemini',
                            ai_model: extractionData.ai_model || 'gemini-1.5-pro'
                        },
                        success: function(resp) {
                            var r = Ext.util.JSON.decode(resp.responseText);
                            if (r.success) {
                                var msg = r.message;
                                if (r.provider && r.model) {
                                    msg += ' (Provider: ' + r.provider + ', Model: ' + r.model + ')';
                                }
                                Ext.Msg.alert('Berhasil', msg);
                                mainDs.reload();
                                uploadWindow.close();
                            } else {
                                Ext.Msg.alert('Gagal', r.message);
                            }
                        },
                        failure: function(response) {
                            var raw = response && response.responseText ? response.responseText.replace(/<\/?>pre[^>]*>/gi, '').trim() : '';
                            var failMsg = 'Gagal menyimpan hasil ekstraksi';
                            try {
                                var r = Ext.util.JSON.decode(raw);
                                if (r && r.message) {
                                    failMsg = r.message;
                                } else if (raw) {
                                    failMsg = raw.substring(0, 150);
                                }
                            } catch (e) {}
                            Ext.Msg.alert('Gagal', failMsg);
                        }
                    });
                } else {
                    Ext.Msg.alert('Gagal', res.message);
                }
            },
            failure: function(response) {
                var raw = response && response.responseText ? response.responseText.replace(/<\/?>pre[^>]*>/gi, '').trim() : '';
                var errorMsg = 'Gagal melakukan ekstraksi AI';
                try {
                    var res = Ext.util.JSON.decode(raw);
                    if (res && res.message) {
                        errorMsg = res.message;
                    } else if (raw) {
                        errorMsg = raw.substring(0, 150);
                    }
                } catch (e) {}
                Ext.Msg.alert('Gagal', errorMsg);
            }
        });
    }

    // ... rest of the file continues with edit, approve, delete functions
});