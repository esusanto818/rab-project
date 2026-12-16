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

    var poField = [{ name: 'id' }, { name: 'po_number' }, { name: 'item_name' },
                   { name: 'qty' }, { name: 'unit_price' }, { name: 'uom' },
                   { name: 'supplier_name' }, { name: 'remaining_qty' }];

    var poDs = new Ext.data.Store({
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
    // 2. Main Grid (Height ~45% screen)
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
                header: 'Match Status', dataIndex: 'match_status', width: 120, align: 'center',
                renderer: function(v) {
                    var colors = {
                        'MATCHED': '#22c55e',
                        'PARTIAL_MISMATCH': '#f59e0b',
                        'UNMATCHED': '#ef4444',
                        'PENDING': '#6b7280'
                    };
                    return '<span class="sg-status-' + (v === 'MATCHED' ? 'matched' : v === 'PARTIAL_MISMATCH' ? 'qty-diff' : v === 'UNMATCHED' ? 'unknown' : 'unknown') + '">' + (v || '-') + '</span>';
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

        // Build two-column layout: left = preview + summary, right = comparison grid
        var itemsHtml = '';
        if (items.length === 0) {
            itemsHtml = '<div class="empty-msg">Tidak ada item yang diekstrak</div>';
        } else {
            itemsHtml = '<table class="detail-table sg-po-comparison-grid"><thead><tr>' +
                '<th>Item</th><th>PO Qty</th><th>Received</th><th>Match</th><th>Status</th>' +
                '</tr></thead><tbody>';
            Ext.each(items, function (item) {
                var matchClass = item.match_flag === 'MATCH' ? 'sg-status-matched' :
                                item.match_flag === 'QTY_DIFF' ? 'sg-status-qty-diff' :
                                item.match_flag === 'ITEM_UNKNOWN' ? 'sg-status-unknown' : 'sg-status-extra';
                
                // getRowClass for grid rows
                itemsHtml += '<tr class="' + matchClass + '">' +
                    '<td>' + (item.item_name_matched || item.item_name_extracted || '-') + '</td>' +
                    '<td align="right">' + (item.qty_po || 0) + '</td>' +
                    '<td align="right">' + (item.extracted_qty || 0) + '</td>' +
                    '<td>' + (item.po_item_id ? '<span class="sg-status-matched">Matched</span>' : '<span class="sg-status-unknown">Unknown</span>') + '</td>' +
                    '<td>' + (item.confidence_score ? ((item.confidence_score * 100).toFixed(1) + '%') : '-') + '</td>' +
                    '</tr>';
            });
            itemsHtml += '</tbody></table>';
        }

        // Get file path for preview
        var filePath = data.file_path || '';
        var fileUrl = '../' + filePath;
        var filePreview = '';
        if (filePath) {
            filePreview = '<div class="file-preview-section">' +
                '<iframe src="' + fileUrl + '" class="sg-image-preview" sandbox="allow-scripts allow-same-origin"></iframe>' +
                '</div>';
        }

        detailContainer.innerHTML = '<div class="sg-detail-wrapper">' +
            '<div class="left-panel">'+
                '<h3 class="detail-title">GRN: ' + (data.grn_no || '-') + '</h3>'+
                filePreview +
                '<div class="detail-summary">'+
                    '<div class="detail-row"><strong>Supplier:</strong> ' + (data.supplier_name || '-') + '</div>'+
                    '<div class="detail-row"><strong>Delivery Note:</strong> ' + (data.delivery_note_no || '-') + '</div>'+
                    '<div class="detail-row"><strong>PO:</strong> ' + (data.po_no || '-') + '</div>'+
                    '<div class="detail-row"><strong>Match Status:</strong> ' + data.match_status + '</div>'+
                    '<div class="detail-row"><strong>Approval:</strong> ' + approvalBadge + '</div>'+
                    '<div class="detail-row"><strong>AI Provider:</strong> ' + (data.ai_provider || '-') + '</div>'+
                '</div>'+
            '</div>'+
            '<div class="right-panel">'+
                '<h4 class="detail-section">Items Extracted vs PO Match</h4>'+
                itemsHtml +
            '</div>'+
        '</div>';

        detailContainer.style.display = 'block';
    }

    // ============================================================
    // 4. Toolbar for Upload & PO Selection
    // ============================================================
    toolbarUpload = new Ext.Toolbar({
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

    // ============================================================
    // 5. Upload Modal using Ext.Window
    // ============================================================
    var uploadWindow = null;

    function openUploadModal() {
        if (!uploadWindow) {
            uploadWindow = new Ext.Window({
                title: 'Upload Surat Jalan / Dokumen GRN',
                width: 500,
                height: 350,
                layout: 'form',
                bodyStyle: 'background:#1a1f2e;',
                items: [
                    new Ext.form.FileSystemField({
                        name: 'document',
                        fieldLabel: 'File Dokumen',
                        labelStyle: 'color:#ccc;',
                        anchor: '100%',
                        allowBlank: false,
                        msgTarget: 'side',
                        blankText: 'Pilih file dokumen terlebih dahulu',
                        listeners: {
                            change: function(field, newValue) {
                                var file = field.fileInput ? field.fileInput.files[0] : null;
                                if (file && poCombo.getValue()) {
                                    submitUpload(file, poCombo.getValue());
                                }
                            }
                        }
                    }),
                    poCombo = new Ext.form.ComboBox({
                        name: 'po_id',
                        fieldLabel: 'Pilih Purchase Order',
                        labelStyle: 'color:#ccc;',
                        store: poDs,
                        displayField: 'po_number',
                        valueField: 'id',
                        anchor: '100%',
                        allowBlank: false,
                        msgTarget: 'side',
                        mode: 'remote',
                        triggerAction: 'all',
                        emptyText: '-- Pilih PO --',
                        listeners: {
                            load: function(combo) {
                                if (combo.getStore().getCount() > 0) {
                                    combo.setValue(combo.getStore().getAt(0).get('id'));
                                }
                            }
                        }
                    })
                ],
                buttons: [
                    { text: 'Batal', handler: function() { uploadWindow.close(); } },
                    { 
                        text: 'Proses AI Ekstraksi', 
                        handler: function() {
                            var fileField = uploadWindow.items.get(0);
                            var poVal = poCombo.getValue();
                            if (!poVal) {
                                Ext.Msg.alert('Peringatan', 'Pilih Purchase Order');
                                return;
                            }
                            // File already uploaded on change, just trigger processing
                        }
                    }
                ],
                closeAction: 'hide'
            });
        }
        uploadWindow.show();
    }

    function submitUpload(file, poId) {
        // Validate file type
        var allowedTypes = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
        var ext = file.name.split('.').pop().toLowerCase();
        
        Ext.Msg.wait('Mengunggah file...', 'Processing');
        
        var form = new Ext.form.BasicForm({
            url: '../php-crud/smart_grnCRD.php',
            method: 'POST',
            standardSubmit: false,
            isUpload: true,
            timeout: 120000,
            success: function(form, action) {
                Ext.Msg.hide();
                var res = Ext.util.JSON.decode(action.response.responseText);
                if (res.success) {
                    Ext.Msg.alert('Berhasil', res.message || 'File berhasil diunggah');
                    uploadWindow.close();
                    mainDs.load();
                } else {
                    Ext.Msg.alert('Gagal', res.message);
                }
            },
            failure: function(form, action) {
                Ext.Msg.hide();
                Ext.Msg.alert('Gagal', 'Terjadi kesalahan saat mengunggah');
            }
        });

        // Create file field programmatically
        var fileField = new Ext.form.FileUploadField({
            name: 'document',
            fieldLabel: 'File',
            anchor: '100%',
            selectOnFocus: false,
            allowBlank: false
        });

        form.add(fileField);
        
        // Add hidden params
        form.add(new Ext.form.Hidden({ name: 'task', value: 'upload_file' }));
        form.add(new Ext.form.Hidden({ name: 'po_id', value: poId }));

        form.getForm().submit();

        // Use FormData for direct upload
        var fd = new FormData();
        fd.append('task', 'upload_file');
        fd.append('document', file);
        fd.append('po_id', poId);

        Ext.Ajax.request({
            url: '../php-crud/smart_grnCRD.php',
            method: 'POST',
            isUpload: true,
            formData: fd,
            success: function(response) {
                Ext.Msg.hide();
                var res = Ext.util.JSON.decode(response.responseText);
                if (res.success) {
                    Ext.Msg.wait('Melakukan ekstraksi AI...', 'Processing');
                    runAIExtraction(res.path, parseInt(poId));
                } else {
                    Ext.Msg.alert('Gagal', res.message);
                }
            },
            failure: function() {
                Ext.Msg.hide();
                Ext.Msg.alert('Gagal', 'Gagal mengunggah file');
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
                Ext.Msg.hide();
                var res = Ext.util.JSON.decode(response.responseText);
                if (res.success) {
                    // Save extraction
                    var extractionData = res.data;
                    var jsonData = Ext.toJSON(extractionData);
                    
                    Ext.Ajax.request({
                        url: '../php-crud/smart_grnCRD.php',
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
                                if (uploadWindow) uploadWindow.close();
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

    function selectPOModal() {
        // Show PO selection modal (existing implementation)
        if (!document.getElementById('poModal')) {
            var modalHtml = 
                '<div id="poModal" class="sg-modal-overlay" style="display:none;">'+
                '<div class="sg-modal-content">'+
                '<span class="sg-close-btn" onclick="closePOModal()">&times;</span>'+
                '<h3 style="color:#fff;margin-top:0;">Pilih Purchase Order</h3>'+
                '<div id="poGridContainer"></div>'+
                '</div></div>';
            document.body.insertAdjacentHTML('beforeend', modalHtml);
        }
        document.getElementById('poModal').style.display = 'block';
    }

    window.closePOModal = function() {
        document.getElementById('poModal').style.display = 'none';
    };

    window.closeUploadModal = function() {
        if (uploadWindow) uploadWindow.close();
        if (document.getElementById('uploadModal')) {
            document.getElementById('uploadModal').style.display = 'none';
        }
    };

    // ============================================================
    // 6. Panel action buttons
    // ============================================================
    function editExtraction() {
        if (!dataRecord) return;
        
        if (getFormAccess() >= 2) {
            // Edit modal for manual correction - use discrepancy_notes only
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
                            mainDs.load();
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

    // Panel action buttons
    Ext.Toolbar({
        renderTo: 'editorFormGrid',
        items: [
            { 
                text: 'Edit', 
                iconCls: 'btn-edit', 
                handler: function() { editExtraction(); } 
            },
            { 
                text: 'Approve', 
                iconCls: 'btn-check', 
                handler: function() { approveExtraction(); } 
            },
            { 
                text: 'Delete', 
                iconCls: 'btn-delete', 
                handler: function() { 
                    if (dataRecord) {
                        Ext.Msg.confirm('Konfirmasi', 'Hapus data ini?', function(btn) {
                            if (btn === 'yes') {
                                Ext.Ajax.request({
                                    url: '../php-crud/smart_grnCRD.php',
                                    method: 'POST',
                                    params: { task: 'delete', id: dataRecord.id },
                                    success: function(resp) {
                                        var res = Ext.util.JSON.decode(resp.responseText);
                                        Ext.Msg.alert('Berhasil', res.message);
                                        mainDs.load();
                                    },
                                    failure: function() {
                                        Ext.Msg.alert('Gagal', 'Gagal menghapus data');
                                    }
                                });
                            }
                        });
                    }
                } 
            }
        ],
        style: 'margin-top: 10px;'
    });

    // ============================================================
    // 7. Document Preview Task
    // ============================================================
    function previewFile(filePath) {
        if (!filePath) {
            Ext.Msg.alert('Error', 'File path tidak tersedia');
            return;
        }
        
        // Security check
        if (filePath.indexOf('..') !== -1 || filePath.indexOf('//') !== -1) {
            Ext.Msg.alert('Error', 'Path tidak valid');
            return;
        }
        
        window.open('../' + filePath, '_blank');
    }

    // ============================================================
    // Close modals when clicking outside
    // ============================================================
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
// End of Smart GRN Multimodal Controller
// ============================================================
