/*
  Document      : smart_grn.js
  Description   : Smart GRN Multimodal - ExtJS 3.4.1 Frontend Controller
  Backend       : php-crud/smart_grnCRD.php
  Features      : AI Vision extraction, PO matching, auto-approval, file upload
*/

Ext.onReady(function () {
    Ext.QuickTips.init();
    document.getElementById("mainHeaderText").innerHTML = "Smart GRN Multimodal";

    var task = '';
    var dataRecord = null;
    var uploadedFilePath = '';

    function getFormAccess() {
        return (typeof formAccess !== 'undefined') ? formAccess : (window.formAccess || 0);
    }

    // ============================================================
    // 0. Container Setup - Grid and Detail Panel
    // ============================================================
    var gridContainer = document.getElementById('divMainGrid');

    // Detail panel for comparison view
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

    var poField = [{ name: 'id' }, { name: 'po_number' }, { name: 'item_name' },
                   { name: 'qty' }, { name: 'unit_price' }, { name: 'uom' },
                   { name: 'supplier_name' }, { name: 'remaining_qty' }];

    var poDs = new Ext.data.Store({
        url: '../dev/php-crud/smart_grnCRD.php',
        baseParams: { task: 'get_open_po' },
        reader: new Ext.data.JsonReader({ root: 'data', totalProperty: 'totalCount' }, poField)
    });
    poDs.load();

    var mainDs = new Ext.data.Store({
        url: '../dev/php-crud/smart_grnCRD.php',
        idProperty: 'id',
        baseParams: { task: 'read' },
        reader: new Ext.data.JsonReader({ root: 'data', totalProperty: 'totalCount' }, grnField)
    });
    mainDs.load();

    // ============================================================
    // 2. Main Grid (Height ~45% screen)
    // ============================================================
    var screenHeight = window.innerHeight || document.documentElement.clientHeight;
    var gridHeight = Math.round(screenHeight * 0.45);

    var gridMain = new stdGrid({
        store: mainDs,
        renderTo: 'divMainGrid',
        height: gridHeight,
        columns: [
            { header: 'GRN No', dataIndex: 'grn_no', width: 120, renderer: CellWrap },
            { header: 'PO No', dataIndex: 'po_no', width: 110, renderer: CellWrap },
            { header: 'Supplier', dataIndex: 'supplier_name', width: 170, renderer: CellWrap },
            { header: 'Delivery Note', dataIndex: 'delivery_note_no', width: 130, renderer: function(v) { return CellWrap(v || '-'); } },
            {
                header: 'Match Status', dataIndex: 'match_status', width: 120, align: 'center',
                renderer: function(v) {
                    var colors = {
                        'MATCHED': '#2e9e4f',
                        'PARTIAL_MISMATCH': '#e08e0b',
                        'UNMATCHED': '#c0392b',
                        'PENDING': '#6b7280'
                    };
                    return '<span style="color:' + (colors[v] || colors['PENDING']) + ';font-weight:bold">' + (v || '-') + '</span>';
                }
            },
            {
                header: 'Approval', dataIndex: 'approval_status', width: 120, align: 'center',
                renderer: function(v) {
                    if (v === 'AUTO_APPROVED') return '<span style="color:#2e9e4f;font-weight:bold">AUTO_APPROVED</span>';
                    if (v === 'APPROVED') return '<span style="color:#10b981;font-weight:bold">APPROVED</span>';
                    if (v === 'REJECTED') return '<span style="color:#ef4444;font-weight:bold">REJECTED</span>';
                    return '<span style="color:#f59e0b;font-weight:bold">PENDING</span>';
                }
            },
            { header: 'Total', dataIndex: 'total_amount', width: 120, align: 'right',
              renderer: function(v) { return v ? ('Rp ' + Ext.util.Format.number(v, '0,000.00')) : '-'; } },
            { header: 'Tanggal', dataIndex: 'created_at', width: 100, renderer: Ext.util.Format.dateRenderer('Y-m-d H:i') }
        ],
        viewConfig: { forceFit: true },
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
    // 3. Detail Panel (Height ~52% screen) - Two Column Layout
    // ============================================================
    function loadDetailContent(extractionId) {
        Ext.Ajax.request({
            url: '../dev/php-crud/smart_grnCRD.php',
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

        var items = data.items ? Ext.decode(data.items || '[]') : [];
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

        var itemsHtml = '';
        if (items.length === 0) {
            itemsHtml = '<div class="empty-msg">Tidak ada item yang diekstrak</div>';
        } else {
            itemsHtml = '<table class="detail-table"><thead><tr>' +
                '<th>Item</th><th>PO Qty</th><th>Received</th><th>Match</th><th>Status</th>' +
                '</tr></thead><tbody>';
            Ext.each(items, function (item) {
                var matchClass = item.match_flag === 'MATCH' ? 'status-match' :
                                item.match_flag === 'QTY_DIFF' ? 'status-warning' : 'status-error';
                itemsHtml += '<tr class="' + matchClass + '">' +
                    '<td>' + (item.item_name_matched || item.item_name_extracted || '-') + '</td>' +
                    '<td align="right">' + (item.qty_po || 0) + '</td>' +
                    '<td align="right">' + (item.qty_extracted || 0) + '</td>' +
                    '<td>' + (item.po_item_id ? '<span class="status-match">Matched</span>' : '<span class="status-error">Unknown</span>') + '</td>' +
                    '<td>' + (item.confidence_score ? (item.confidence_score * 100).toFixed(1) + '%' : '-') + '</td>' +
                    '</tr>';
            });
            itemsHtml += '</tbody></table>';
        }

        detailContainer.innerHTML = 
            '<h3 class="detail-title">GRN: ' + (data.grn_no || '-') + '</h3>' +
            '<div class="detail-summary">' +
            '<div class="detail-row"><strong>Supplier:</strong> ' + (data.supplier_name || '-') + '</div>' +
            '<div class="detail-row"><strong>Delivery Note:</strong> ' + (data.delivery_note_no || '-') + '</div>' +
            '<div class="detail-row"><strong>PO:</strong> ' + (data.po_no || '-') + '</div>' +
            '<div class="detail-row"><strong>Match Status:</strong> ' + data.match_status + '</div>' +
            '<div class="detail-row"><strong>Approval:</strong> ' + approvalBadge + '</div>' +
            '<div class="detail-row"><strong>AI Provider:</strong> ' + (data.ai_provider || '-') + '</div>' +
            '</div>' +
            '<div class="detail-section">' +
            '<h4>Items Extracted vs PO Match</h4>' + itemsHtml +
            '</div>';

        detailContainer.style.display = 'block';
    }

    // ============================================================
    // 4. Toolbar & Modal Editor for Upload
    // ============================================================
    var toolbarUpload = new Ext.Toolbar({
        renderTo: 'editorFormGrid',
        style: 'margin-top:10px; padding:5px',
        items: [
            { 
                text: 'Upload File', 
                iconCls: 'btn-upload', 
                handler: function() { openUploadModal(); } 
            },
            { 
                text: 'Select PO', 
                iconCls: 'btn-refresh', 
                handler: function() { 
                    selectPOModal(); 
                } 
            }
        ]
    });

    function openUploadModal() {
        // Create modal if not exists
        if (!document.getElementById('uploadModal')) {
            var modalHtml = 
                '<div id="uploadModal" class="modal-overlay" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:1000;">' +
                '<div class="modal-content" style="background:#1a1f2e;max-width:500px;margin:10% auto;padding:20px;border-radius:8px;position:relative;">' +
                '<span class="close-btn" onclick="closeUploadModal()" style="position:absolute;top:10px;right:10px;cursor:pointer;font-size:20px;">&times;</span>' +
                '<h3 style="color:#fff;margin-top:0;">Upload Surat Jalan / Dokumen GRN</h3>' +
                '<form id="uploadForm">' +
                '<div style="margin-bottom:15px;">' +
                '<label style="display:block;color:#ccc;margin-bottom:5px;">Pilih File (JPG, PNG, WEBP, PDF - maks 10MB):</label>' +
                '<input type="file" id="documentFile" name="document" accept=".jpg,.jpeg,.png,.webp,.pdf" style="width:100%;">' +
                '</div>' +
                '<div style="margin-bottom:15px;">' +
                '<label style="display:block;color:#ccc;margin-bottom:5px;">Pilih Purchase Order:</label>' +
                '<select id="poSelect" name="po_id" style="width:100%;">' +
                '<option value="">-- Pilih PO --</option>' +
                '</select>' +
                '</div>' +
                '<div style="text-align:right;">' +
                '<button type="button" class="btn-cancel" onclick="closeUploadModal()" style="margin-right:10px;">Batal</button>' +
                '<button type="submit" class="btn-primary">Proses AI Ekstraksi</button>' +
                '</div>' +
                '</form>' +
                '</div></div>';
            
            document.body.insertAdjacentHTML('beforeend', modalHtml);
            
            // Populate PO dropdown
            populatePODropdown();
        }
        
        document.getElementById('uploadModal').style.display = 'block';
    }

    window.closeUploadModal = function() {
        document.getElementById('uploadModal').style.display = 'none';
    };

    function populatePODropdown() {
        if (!poDs || !poDs.getCount()) return;
        
        var select = document.getElementById('poSelect');
        select.innerHTML = '<option value="">-- Pilih PO --</option>';
        
        poDs.each(function(rec) {
            var opt = document.createElement('option');
            opt.value = rec.get('id');
            opt.text = rec.get('po_number') + ' - ' + (rec.get('item_name') || rec.get('supplier_name') || '');
            select.appendChild(opt);
        });
    }

    function selectPOModal() {
        // Show PO selection modal
        if (!document.getElementById('poModal')) {
            var modalHtml = 
                '<div id="poModal" class="modal-overlay" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:1000;">' +
                '<div class="modal-content" style="background:#1a1f2ea;max-width:800px;margin:5% auto;padding:20px;border-radius:8px;position:relative;">' +
                '<span class="close-btn" onclick="closePOModal()" style="position:absolute;top:10px;right:10px;cursor:pointer;font-size:20px;">&times;</span>' +
                '<h3 style="color:#fff;margin-top:0;">Pilih Purchase Order</h3>' +
                '<div id="poGridContainer"></div>' +
                '</div></div>';
            document.body.insertAdjacentHTML('beforeend', modalHtml);
        }
        document.getElementById('poModal').style.display = 'block';
    }

    window.closePOModal = function() {
        document.getElementById('poModal').style.display = 'none';
    };

    // Handle upload form submit
    document.getElementById('uploadForm').onsubmit = function(e) {
        e.preventDefault();
        
        var fileInput = document.getElementById('documentFile');
        var poSelect = document.getElementById('poSelect');
        
        if (!fileInput.files || fileInput.files.length === 0) {
            Ext.Msg.alert('Peringatan', 'Pilih file dokumen terlebih dahulu');
            return;
        }
        
        var poId = poSelect.value;
        if (!poId) {
            Ext.Msg.alert('Peringatan', 'Pilih Purchase Order');
            return;
        }

        var form = new Ext.form.BasicForm({
            url: '../dev/php-crud/smart_grnCRD.php',
            method: 'POST',
            standardSubmit: false,
            waitMsg: 'Mengunggah file...',
            success: function(form, action) {
                var resp = Ext.util.JSON.decode(action.response.responseText);
                if (resp.success) {
                    Ext.Msg.alert('Berhasil', resp.message || 'File berhasil diunggah');
                    document.getElementById('uploadModal').style.display = 'none';
                    fileInput.value = '';
                    mainDs.load();
                } else {
                    Ext.Msg.alert('Gagal', resp.message || 'Gagal mengunggah file');
                }
            },
            failure: function(form, action) {
                Ext.Msg.alert('Gagal', 'Terjadi kesalahan saat mengunggah');
            }
        });

        form.getForm().add(new Ext.form.FileUploadField({
            name: 'document',
            fieldLabel: 'File',
            anchor: '100%',
            selectOnFocus: false,
            allowBlank: false,
            msgTarget: 'side'
        }));

        form.getForm().submit();

        // Manual upload via AJAX
        var file = fileInput.files[0];
        var formData = new FormData();
        formData.append('task', 'upload_file');
        formData.append('document', file);
        formData.append('po_id', poId);

        Ext.Ajax.request({
            url: '../dev/php-crud/smart_grnCRD.php',
            method: 'POST',
            isUpload: true,
            form: form,
            params: { task: 'upload_file', po_id: poId },
            success: function(response) {
                var res = Ext.util.JSON.decode(response.responseText);
                if (res.success) {
                    // Run AI extraction
                    Ext.Msg.wait('Melakukan ekstraksi AI...', 'Processing');
                    runAIExtraction(res.path, parseInt(poId));
                } else {
                    Ext.Msg.alert('Gagal', res.message);
                }
            },
            failure: function() {
                Ext.Msg.alert('Gagal', 'Gagal mengunggah file');
            }
        });
    };

    function runAIExtraction(filePath, poId) {
        Ext.Ajax.request({
            url: '../dev/php-crud/smart_grnCRD.php',
            method: 'POST',
            params: { 
                task: 'run_extraction', 
                file_path: filePath,
                po_id: poId
            },
            success: function(response) {
                Ext.Msg.hide();
                var res = Ext.util.JSON.decode(response.responseText);
                if (res.success) {
                    // Save extraction
                    var extractionData = res.data;
                    var jsonData = Ext.toJSON(extractionData);
                    
                    Ext.Ajax.request({
                        url: '../dev/php-crud/smart_grnCRD.php',
                        method: 'POST',
                        params: {
                            task: 'create',
                            po_id: poId,
                            extraction_data: jsonData,
                            file_path: filePath,
                            ai_provider: extractionData.ai_provider || 'gemini',
                            ai_model: extractionData.ai_model || 'gemini-1.5-pro'
                        },
                        success: function(resp) {
                            var r = Ext.util.JSON.decode(resp.responseText);
                            if (r.success) {
                                Ext.Msg.alert('Berhasil', r.message);
                                mainDs.load();
                                document.getElementById('uploadModal').style.display = 'none';
                            } else {
                                Ext.Msg.alert('Gagal', r.message);
                            }
                        },
                        failure: function() {
                            Ext.Msg.alert('Gagal', 'Gagal menyimpan hasil ekstraksi');
                        }
                    });
                } else {
                    Ext.Msg.alert('Gagal', res.message);
                }
            },
            failure: function() {
                Ext.Msg.hide();
                Ext.Msg.alert('Gagal', 'Gagal melakukan ekstraksi AI');
            }
        });
    }

    // Panel action buttons
    function editExtraction() {
        if (!dataRecord) return;
        
        if (getFormAccess() >= 2) {
            // Edit modal for manual correction
            Ext.Msg.prompt('Edit GRN AI', 'Masukkan keterangan tambahan:', function(btn, text) {
                if (btn === 'ok') {
                    Ext.Ajax.request({
                        url: '../dev/php-crud/smart_grnCRD.php',
                        method: 'POST',
                        params: { 
                            task: 'update', 
                            id: dataRecord.id,
                            remark: text,
                            approval_status: dataRecord.approval_status
                        },
                        success: function(resp) {
                            var res = Ext.util.JSON.decode(resp.responseText);
                            Ext.Msg.alert('Berhasil', res.message);
                            mainDs.load();
                        },
                        failure: function() {
                            Ext.Msg.alert('Gagal', 'Gagal mengupdate data');
                        }
                    });
                }
            });
        }
    }

    function approveExtraction() {
        if (!dataRecord) return;
        
        if (dataRecord.approval_status === 'AUTO_APPROVED') {
            Ext.Msg.alert('Info', 'GRN ini sudah otomatis disetujui.');
            return;
        }

        Ext.Msg.confirm('Konfirmasi', 'Setujui ekstraksi GRN ini?', function(btn) {
            if (btn === 'yes') {
                Ext.Ajax.request({
                    url: '../dev/php-crud/smart_grnCRD.php',
                    method: 'POST',
                    params: { 
                        task: 'update', 
                        id: dataRecord.id,
                        approval_status: 'APPROVED'
                    },
                    success: function(resp) {
                        var res = Ext.util.JSON.decode(resp.responseText);
                        Ext.Msg.alert('Berhasil', res.message);
                        mainDs.load();
                    },
                    failure: function() {
                        Ext.Msg.alert('Gagal', 'Gagal menyetujui data');
                    }
                });
            }
        });
    }

    // ============================================================
    // 5. Editor Form (Hidden by default)
    // ============================================================
    document.getElementById('editorWdw').style.display = 'none';

    // Close modals when clicking outside
    window.onclick = function(e) {
        var uploadModal = document.getElementById('uploadModal');
        var poModal = document.getElementById('poModal');
        if (uploadModal && e.target === uploadModal) {
            uploadModal.style.display = 'none';
        }
        if (poModal && e.target === poModal) {
            poModal.style.display = 'none';
        }
    };
});

// ============================================================
// CSS Styles (should be in app-theme.css for production)
// ============================================================
<style>
    .detail-panel-container {
        margin-top: 20px;
    }
    .detail-summary {
        background: rgba(255,255,255,0.05);
        padding: 15px;
        border-radius: 8px;
        margin-bottom: 20px;
    }
    .detail-row {
        margin-bottom: 8px;
    }
    .detail-section h4 {
        color: #6ee7b7;
        margin-bottom: 10px;
    }
    .detail-table {
        width: 100%;
        border-collapse: collapse;
    }
    .detail-table th, .detail-table td {
        padding: 8px 12px;
        border-bottom: 1px solid rgba(255,255,255,0.1);
    }
    .detail-table th {
        background: rgba(255,255,255,0.1);
        color: #fff;
    }
    .status-match { color: #22c55e; }
    .status-warning { color: #f59e0b; }
    .status-error { color: #ef4444; }
    .badge-success { background: #22c55e; color: #fff; padding: 4px 10px; border-radius: 12px; font-size: 12px; }
    .badge-warning { background: #f59e0b; color: #fff; padding: 4px 10px; border-radius: 12px; font-size: 12px; }
    .badge-error { background: #ef4444; color: #fff; padding: 4px 10px; border-radius: 12px; font-size: 12px; }
</style>
