/*
  Document      : m.ai_provider_settings.js
  Description   : AI Provider Settings - Grid + Detail View + Editor Form
  Backend       : /php-crud/ai_provider_settingsCRD.php
  Pattern       : Based on m.fiscalconfig.js (r2.1.0)

  IMPLEMENTATION NOTES:
  - [CHANGED] Show/Hide API Key memakai tombol ikon mata (material-icons) di dalam field,
    menggantikan checkbox "Tampilkan API Key"
  - Klik tombol mengubah type input antara 'password' (ikon mata) dan 'text' (ikon mata coret)
  - Helper function resetApiKeyField() ensures consistent reset on all actions
  - All reset points: #addData, #editData, #saveEdit, #discardEdit handlers
*/

Ext.onReady(function () {
    // ==========================================
    // Show/Hide API Key Toggle Handler
    // ==========================================
    // [CHANGED] tombol mata menggantikan checkbox
    var eyeBtn = null;      // elemen <a> tombol mata, dibuat saat field API Key ter-render

    // show = true -> teks terlihat + ikon mata coret; false -> tersembunyi + ikon mata
    function setApiKeyVisible(show) {
        if (!fldApiKeyInput || !fldApiKeyInput.getEl()) { return; }
        fldApiKeyInput.getEl().dom.type = show ? 'text' : 'password';
        if (eyeBtn) {
            eyeBtn.firstChild.innerHTML = show ? 'visibility_off' : 'visibility';
            eyeBtn.title = show ? 'Sembunyikan API Key' : 'Tampilkan API Key';
            eyeBtn.style.color = show ? '#ef4444' : '#f5c518';   // [CHANGED] merah = key terbuka, kuning = tersembunyi
        }
    }

    // [NEW] pasang tombol mata di dalam kolom input API Key (posisi kanan)
    function attachApiKeyEye(f) {
        var dom = f.getEl().dom;
        var wrap = dom.parentNode;                 // div.x-form-element
        wrap.style.position = 'relative';
        dom.style.paddingRight = '44px';           // [CHANGED] ruang lebih lebar agar teks tidak tertutup ikon

        eyeBtn = document.createElement('a');
        eyeBtn.href = 'javascript:void(0);';
        eyeBtn.tabIndex = -1;                      // tidak ikut urutan Tab
        eyeBtn.title = 'Tampilkan API Key';
        eyeBtn.style.cssText = 'position:absolute;right:24px;top:50%;margin-top:-10px;width:20px;height:20px;' +      // [CHANGED] right 8px -> 24px: masuk ke dalam box
                               'line-height:20px;text-align:center;cursor:pointer;color:#f5c518;' +         // [CHANGED] kuning saat tersembunyi
                               'text-decoration:none;z-index:2;';
        eyeBtn.innerHTML = '<i class="material-icons" style="font-size:18px;line-height:20px;">visibility</i>';
        eyeBtn.onclick = function () {
            setApiKeyVisible(dom.type === 'password');
            return false;
        };
        wrap.appendChild(eyeBtn);
    }

    Ext.QuickTips.init();
    // Optimize hover/QuickTips delay for better responsiveness
    Ext.apply(Ext.QuickTips.getQuickTip(), {
        showDelay: 100,
        hideDelay: 100,
        dismissDelay: 3000
    });
    document.getElementById("mainHeaderText").innerHTML = "AI <em>Provider Settings</em>";

    var task = '';
    var dataRecord = null;

    function getFormAccess() {
        return (typeof formAccess !== 'undefined') ? formAccess : (window.formAccess || 0);
    }

    // 0. Container Detail AI Provider (Samakan class dengan PO Detail)
    var gridContainer = document.getElementById('divMainGrid');

    var aiDtlDiv = document.createElement('div');
    aiDtlDiv.id = 'aiDtlContainer';
    aiDtlDiv.className = 'detail-panel-container';
    aiDtlDiv.style.display = 'none';
    // Tambahkan overflow untuk tabel detail yang panjang
    aiDtlDiv.style.overflowY = 'auto';
    aiDtlDiv.style.overflowX = 'hidden';

    if (gridContainer && gridContainer.parentNode) {
        gridContainer.parentNode.insertBefore(aiDtlDiv, gridContainer.nextSibling);
    }

    // ------------------------------------------------------------
    // 1. Field definitions & stores
    // ------------------------------------------------------------
    var configField = [
        { name: 'id' }, { name: 'provider_code' }, { name: 'provider_name' },
        { name: 'base_url' }, { name: 'default_model' }, { name: 'vision_model' },
        { name: 'temperature', type: 'float' }, { name: 'max_tokens', type: 'int' },
        { name: 'timeout_sec', type: 'int' }, { name: 'is_active', type: 'boolean' },
        { name: 'updated_by' }, { name: 'updated_at' }
    ];

    var mainDs = new Ext.data.Store({
        url: '../php-crud/ai_provider_settingsCRD.php',
        idProperty: 'id',
        baseParams: { task: 'read' },
        reader: new Ext.data.JsonReader({ root: 'data', totalProperty: 'totalCount' }, configField)
    });
    mainDs.load();

    // ------------------------------------------------------------
    // 2. Main Grid
    // ------------------------------------------------------------
    var GridDtlHeight = (maxGridHeight(document.getElementById('divMainGrid')));
    // Perbaikan: Grid utama 35% tinggi, detail panel 65% untuk menampilkan semua parameter
    var mainHeight = Math.min(230, Math.round(GridDtlHeight * 0.35));
    var detailHeight = (GridDtlHeight - mainHeight);
    var gridMain = new Ext.grid.GridPanel({
        store: mainDs,
        renderTo: 'divMainGrid',
        height: mainHeight,
        columns: [
            { header: 'Provider', dataIndex: 'provider_name', width: 200, renderer: CellWrap },
            { header: 'Code', dataIndex: 'provider_code', width: 100, renderer: CellWrap },
            { header: 'Base URL', dataIndex: 'base_url', width: 250, renderer: CellWrap },
            { header: 'Default Model', dataIndex: 'default_model', width: 150, renderer: CellWrap },
            { header: 'Vision Model', dataIndex: 'vision_model', width: 150, renderer: CellWrap },
            { header: 'Temp', dataIndex: 'temperature', width: 70, renderer: CellWrap },
            { header: 'Max Tokens', dataIndex: 'max_tokens', width: 100, renderer: CellWrap },
            { header: 'Timeout', dataIndex: 'timeout_sec', width: 90, renderer: CellWrap },
            {
                header: 'Status', dataIndex: 'is_active', width: 80, align: 'center',
                renderer: function (v) { return v ? '<span style="font-weight:bold;color:#10b981">Aktif</span>' : '<span style="font-weight:bold;color:#ef4444">Nonaktif</span>'; }
            }
        ],
        stripeRows: true,
        viewConfig: { forceFit: true },
        loadMask: true,
        tbar: [
            '-',
            { text: 'Test Koneksi AI', handler: function () { testConnection(); } },
            '-',
            { text: 'Refresh', handler: function () { mainDs.load(); } }
        ],
        listeners: {
            rowclick: function (grid, rowIndex) {
                var rec = grid.getStore().getAt(rowIndex);
                if (rec) {
                    dataRecord = rec.data;
                    editDataEnable();
                    mainBtnEnable('#deleteData');
                    document.getElementById('aiDtlContainer').style.display = 'block';
                    loadAIDetail(dataRecord.id, dataRecord.provider_code);
                }
            }
        }
    });
    editDataDisable();
    mainBtnDisable('#deleteData');

    // ------------------------------------------------------------
    // 3. Detail View Renderer
    // ------------------------------------------------------------
    function loadAIDetail(id, providerCode) {
        Ext.Ajax.request({
            url: '../php-crud/ai_provider_settingsCRD.php',
            method: 'POST',
            params: { task: 'read_one', id: id },
            success: function (response) {
                var res = Ext.util.JSON.decode(response.responseText);
                if (!res.success) {
                    aiDtlDiv.innerHTML = '<div >Gagal memuat detail provider.</div>';
                    aiDtlDiv.style.display = 'block';
                    return;
                }
                renderAIDetailView(res.data || {}, providerCode);
            },
            failure: function () {
                aiDtlDiv.innerHTML = '<div >Gagal terhubung ke server.</div>';
                aiDtlDiv.style.display = 'block';
            }
        });
    }

    function renderAIDetailView(data, providerCode) {
        var statusText = data.is_active ? '<span style="font-weight:bold;color:#10b981">Aktif</span>' : '<span style="font-weight:bold;color:#ef4444">Nonaktif</span>';
        var apiKeyDisplay = data.provider_code;
        if (data.api_key_encrypted) {
            apiKeyDisplay = '****' + data.api_key_encrypted.substring(data.api_key_encrypted.length - 4);
        }

        var html = '<h3 class="detail-title">Detail AI Provider: ' + Ext.util.Format.htmlEncode(providerCode || '') + '</h3>' +
                   '<hr class="detail-hr" />' +
                   '<table class="detail-table" width="100%" cellSpacing="0" cellPadding="0">' +
                   '<thead>' +
                   '<tr class="header-row">' +
                   '<th align="left" width="200">Parameter</th>' +
                   '<th align="left">Informasi</th>' +
                   '</tr>' +
                   '</thead>' +
                   '<tbody>' +
                   '<tr class="data-row">' +
                   '<td align="left">Nama Provider</td>' +
                   '<td align="left" style="font-weight:bold">' + Ext.util.Format.htmlEncode(data.provider_name || '-') + '</td>' +
                   '</tr>' +
                   '<tr class="data-row">' +
                   '<td align="left">Base URL</td>' +
                   '<td align="left" style="font-weight:bold;word-break:break-all">' + Ext.util.Format.htmlEncode(data.base_url || '-') + '</td>' +
                   '</tr>' +
                   '<tr class="data-row">' +
                   '<td align="left">Model Default</td>' +
                   '<td align="left" style="font-weight:bold">' + Ext.util.Format.htmlEncode(data.default_model || '-') + '</td>' +
                   '</tr>' +
                   '<tr class="data-row">' +
                   '<td align="left">Model Vision</td>' +
                   '<td align="left" style="font-weight:bold">' + Ext.util.Format.htmlEncode(data.vision_model || '-') + '</td>' +
                   '</tr>' +
                   '<tr class="data-row">' +
                   '<td align="left">Temperature</td>' +
                   '<td align="left" style="font-weight:bold">' + (data.temperature || '-') + '</td>' +
                   '</tr>' +
                   '<tr class="data-row">' +
                   '<td align="left">Max Tokens</td>' +
                   '<td align="left" style="font-weight:bold">' + (data.max_tokens || '-') + '</td>' +
                   '</tr>' +
                   '<tr class="data-row">' +
                   '<td align="left">Timeout (detik)</td>' +
                   '<td align="left" style="font-weight:bold">' + (data.timeout_sec || '-') + '</td>' +
                   '</tr>' +
                   '<tr class="data-row">' +
                   '<td align="left">API Key</td>' +
                   '<td align="left" style="font-weight:bold;color:#6b7280">' + apiKeyDisplay + '</td>' +
                   '</tr>' +
                   '<tr class="data-row">' +
                   '<td align="left">Status Rule</td>' +
                   '<td align="left">' + statusText + '</td>' +
                   '</tr>' +
                   '</tbody>' +
                   '</table>';

        aiDtlDiv.innerHTML = html;
        aiDtlDiv.style.display = 'block';
    }

    // ------------------------------------------------------------
    // 4. Editor Form
    // ------------------------------------------------------------
    var fldId = new Ext.form.Hidden({ name: 'id', id: 'id' });
    var fldCode = new myTextField({
        fieldLabel: 'Provider Code', id: 'provider_code', name: 'provider_code', allowBlank: false,
        autoCreate: { tag: "input", maxlength: 50, type: "text", size: "50", autocomplete: "off" },
        listeners: { change: function (f) { f.setValue(f.getValue().toUpperCase()); } }
    });
    var fldName = new myTextField({ fieldLabel: 'Provider Name', id: 'provider_name', name: 'provider_name', allowBlank: false });
    var fldBaseUrl = new myTextField({ fieldLabel: 'Base URL', id: 'base_url', name: 'base_url', allowBlank: false });

    // API Key field with Toggle Checkbox using native ExtJS 3.4.1
    var fldApiKeyInput = new myTextField({
        fieldLabel: 'API Key',
        inputType: 'password',
        name: 'api_key',
        id: 'api_key',
        allowBlank: true,
        emptyText: 'Kosongkan bila tidak diubah',
        autoCreate: {
            tag: 'input',
            type: 'password',
            autocomplete: 'new-password',
            'data-lpignore': 'true'
        },
        // [CHANGED] checkbox "Tampilkan API Key" dihapus; diganti tombol mata di dalam field
        listeners: {
            afterrender: function (f) { attachApiKeyEye(f); }
        }
    });

    var fldDefaultModel = new myTextField({ fieldLabel: 'Default Model', id: 'default_model', name: 'default_model' });
    var fldVisionModel = new myTextField({ fieldLabel: 'Vision Model', id: 'vision_model', name: 'vision_model' });
    var fldTemp = new myNumberField({ fieldLabel: 'Temperature', id: 'temperature', name: 'temperature', value: 0.3, minValue: 0, maxValue: 1, decimalPrecision: 2 });
    var fldMaxTokens = new myNumberField({ fieldLabel: 'Max Tokens', id: 'max_tokens', name: 'max_tokens', value: 4096, decimalPrecision: 0 });
    var fldTimeout = new myNumberField({ fieldLabel: 'Timeout (sec)', id: 'timeout_sec', name: 'timeout_sec', value: 45, decimalPrecision: 0 });
    var fldActive = new Ext.form.Checkbox({
        fieldLabel: 'Status Aktif', labelSeparator: '&nbsp;&nbsp;-&nbsp;&nbsp;',
        id: 'is_active', name: 'is_active', cls: 'fieldCheckClass regular-checkbox',
        inputValue: 'true', checked: true
    });

    // Container for API Key field and Toggle checkbox (2-column layout)
    var fldApiKeyContainer = new Ext.Container({
        layout: 'column',
        items: [
            { columnWidth: 1, layout: 'form', labelWidth: 130, items: fldApiKeyInput }
        ]
    });

    var frmEditor = new stdForm({
        id: 'frmEditor',
        renderTo: 'editorFormMain',
        labelWidth: 130,
        defaults: { xtype: 'container', layout: 'form', columnWidth: 0.5, baseCls: 'x-plain' },
        items: [
            { columnWidth: 1, items: FieldSpace },
            { items: fldCode },
            { items: fldName },
            { items: fldBaseUrl },
            { items: fldApiKeyContainer },      // [CHANGED] checkbox toggle dihapus dari layout
            { items: fldDefaultModel },
            { items: fldVisionModel },
            { items: fldTemp },
            { items: fldMaxTokens },
            { items: fldTimeout },
            { columnWidth: 0.5, labelAlign: 'right', labelWidth: 130, items: fldActive },
            { items: fldId },
            { columnWidth: 1, items: FieldSpace },
            { columnWidth: 1, items: FieldSpace }
        ]
    });
    frmEditor.on('clientvalidation', function (f, valid) { if (!valid) { saveEditDisable(); } else { saveEditEnable(); } });

    // Helper function to reset API key field to password mode
    // [CHANGED] kembalikan ke mode tersembunyi (type password + ikon mata)
    function resetApiKeyField() {
        setApiKeyVisible(false);
    }

    // ------------------------------------------------------------
    // 5. Toolbar Actions
    // ------------------------------------------------------------
    document.getElementById('addData').onclick = function () {
        task = '';
        frmEditor.getForm().reset();
        // Reset API key field to password mode
        resetApiKeyField();
        if (getFormAccess() == 2 || getFormAccess() == 3 || getFormAccess() == 4) {
            task = 'save';
            fldDefaultModel.setValue('gemini-3.5-flash-lite');
            fldTemp.setValue(0.3);
            fldMaxTokens.setValue(4096);
            fldTimeout.setValue(45);
            fldActive.setValue(true);
            document.getElementById('editorWdw').style.display = 'block';
            document.getElementById('editorFormHeaderText').innerHTML = '&nbsp;&nbsp;Tambah Provider AI';
        } else {
            document.getElementById('popWdwTxt').innerHTML = 'Anda tidak memiliki hak akses ke halaman ini.';
            document.getElementById('popWdw').style.display = 'block';
        }
    };

    document.getElementById('editData').onclick = function () {
        task = '';
        if (!dataRecord) {
            document.getElementById('popWdwTxt').innerHTML = 'Pilih data terlebih dahulu.';
            document.getElementById('popWdw').style.display = 'block';
            return;
        }
        if (getFormAccess() == 3 || getFormAccess() == 4) {
            frmEditor.getForm().reset();
            // Reset API key field to password mode
            resetApiKeyField();
            task = 'save';
            frmEditor.getForm().load({
                url: '../php-crud/ai_provider_settingsCRD.php',
                params: { id: dataRecord.id, task: 'read_one' },
                success: function() {
                    // Ensure checkbox is unchecked after load
                    resetApiKeyField();
                },
                failure: function() {
                    // Reset on load failure too
                    resetApiKeyField();
                }
            });
            document.getElementById('editorWdw').style.display = 'block';
            document.getElementById('editorFormHeaderText').innerHTML = '&nbsp;&nbsp;Edit Provider AI';
        } else {
            document.getElementById('popWdwTxt').innerHTML = 'Anda tidak memiliki hak akses ke halaman ini.';
            document.getElementById('popWdw').style.display = 'block';
        }
    };

    // Delete button handler
    document.getElementById('deleteData').onclick = function () {
        if (!dataRecord) {
            document.getElementById('popWdwTxt').innerHTML = 'Pilih data terlebih dahulu.';
            document.getElementById('popWdw').style.display = 'block';
            return;
        }
        if (getFormAccess() == 4) {
            task = 'delete';
            document.getElementById('popWdw').style.display = 'block';
            document.getElementById('popCancel').style.display = 'block';
            document.getElementById('popWdwTxt').innerHTML = 'Hapus provider \'' + dataRecord.provider_code + '\' ?';
        } else {
            document.getElementById('popWdwTxt').innerHTML = 'Anda tidak memiliki hak akses untuk menghapus data.';
            document.getElementById('popWdw').style.display = 'block';
        }
    };

    // Save handler
    document.getElementById('saveEdit').onclick = function () {
        frmEditor.getForm().submit({
            url: '../php-crud/ai_provider_settingsCRD.php',
            method: 'POST',
            params: { task: task },
            waitTitle: 'Connecting',
            waitMsg: 'Sending data...',
            success: function (form, action) {
                var res = Ext.util.JSON.decode(action.response.responseText);
                document.getElementById('popWdwTxt').innerHTML = res.message;
                document.getElementById('popWdw').style.display = 'block';
                aiDtlDiv.style.display = 'none';
                mainDs.load({ params: { task: 'read' } });
                frmEditor.getForm().reset();
                // Reset API key field to password mode
                resetApiKeyField();
                document.getElementById('editorWdw').style.display = 'none';
            },
            failure: function (form, action) {
                var res = Ext.util.JSON.decode(action.response.responseText);
                document.getElementById('popWdwTxt').innerHTML = res.message;
                document.getElementById('popWdw').style.display = 'block';
            }
        });
    };

    document.getElementById('popOK').onclick = function () {
        if (task == 'delete') {
            var deleteDs = new Ext.data.Store({ url: '../php-crud/ai_provider_settingsCRD.php' });
            deleteDs.load({
                params: { task: 'delete', id: dataRecord.id },
                callback: function () {
                    document.getElementById('popWdw').style.display = 'none';
                    document.getElementById('popCancel').style.display = 'none';
                    task = '';
                    aiDtlDiv.style.display = 'none';
                    mainDs.load();
                }
            });
        } else {
            document.getElementById('popWdw').style.display = 'none';
            document.getElementById('popCancel').style.display = 'none';
            // Reset API key field to password mode when canceling
            resetApiKeyField();
        }
    };

    // Test Connection functionality (grid & modal re-check)
    function runTestConnection(params, labelInfo) {
        var testMsg = Ext.Msg.wait('Menguji koneksi ke ' + labelInfo + ' (maks. 12 detik)...', 'Test Koneksi AI');
        Ext.Ajax.request({
            url: '../php-crud/ai_provider_settingsCRD.php',
            method: 'POST',
            params: params,
            timeout: 18000,
            success: function (response) {
                testMsg.hide();
                try {
                    var res = Ext.util.JSON.decode(response.responseText);
                    if (res.success) {
                        Ext.Msg.alert('Koneksi OK', res.message || ('Koneksi ke ' + labelInfo + ' berhasil.'));
                    } else {
                        Ext.Msg.alert('Error Koneksi', res.error || res.message || 'Gagal terhubung ke AI provider.');
                    }
                } catch (e) {
                    Ext.Msg.alert('Error', 'Respons server tidak valid.');
                }
            },
            failure: function (resp) {
                testMsg.hide();
                var msg = (resp && resp.isTimeout) ? 'Waktu habis (timeout > 18 detik) saat menghubungi ' + labelInfo + '.' : 'Gagal menghubungi server.';
                Ext.Msg.alert('Error', msg);
            }
        });
    }

    function testConnection() {
        if (!dataRecord || !dataRecord.id) {
            Ext.Msg.alert('Peringatan', 'Pilih provider terlebih dahulu.');
            return;
        }
        var labelInfo = (dataRecord.provider_name || dataRecord.provider_code || 'AI') + ' (' + (dataRecord.default_model || '-') + ')';
        runTestConnection({ task: 'test_connection', provider_id: dataRecord.id }, labelInfo);
    }

    function testModalConnection() {
        var vals = frmEditor.getForm().getValues();
        var pid = (dataRecord && dataRecord.id && (task === 'update' || task === 'save')) ? dataRecord.id : 0;
        var pName = vals.provider_name || vals.provider_code || 'Provider AI';
        var model = vals.default_model || '-';
        var params = {
            task: 'test_connection',
            provider_id: pid,
            provider_code: vals.provider_code || '',
            provider_name: pName,
            base_url: vals.base_url || '',
            default_model: vals.default_model || ''
        };
        if (vals.api_key && vals.api_key.trim() !== '') {
            params.api_key = vals.api_key.trim();
        }
        runTestConnection(params, pName + ' (' + model + ')');
    }

    // Sisipkan tombol Test Koneksi di dalam modal Edit/Add (sebelah SAVE / DISCARD)
    (function injectModalTestBtn() {
        var ed = document.getElementById('editorWdw');
        if (!ed || document.getElementById('btnModalTestConn')) return;
        var saveBtn = document.getElementById('saveEdit') || ed.querySelector('#saveEdit, #saveData, button[id*="save" i]');
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.id = 'btnModalTestConn';
        btn.innerHTML = 'TEST KONEKSI';
        btn.style.cssText = 'margin-right:8px;padding:6px 14px;background:#0284c7;color:#fff;border:none;border-radius:4px;font-weight:600;cursor:pointer;';
        btn.onclick = testModalConnection;
        if (saveBtn && saveBtn.parentNode) {
            saveBtn.parentNode.insertBefore(btn, saveBtn);
        }
    })();

    // Hide editors when loaded (must be last)
    if (document.getElementById('editorWdw')) {
        document.getElementById('editorWdw').style.display = 'none';
    }
    if (document.getElementById('aiDtlContainer')) {
        document.getElementById('aiDtlContainer').style.display = 'none';
    }
});