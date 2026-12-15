/**
 * js/ai_provider_settings.js
 * UI JavaScript untuk AI Provider Settings
 * ExtJS 3.4.1 compatible
 */

/* [CSS-UNIFIED] Style sudah dipindah ke css/app-theme.css */

Ext.onReady(function() {
    Ext.QuickTips.init();
    document.getElementById("mainHeaderText").innerHTML = "AI <em>Provider Settings</em>";

    var CRD = '../php-crud/ai_provider_settingsCRD.php';
    var ACCESS_WRITE = 3;

    function getFormAccess() {
        return (typeof formAccess !== 'undefined') ? formAccess : (window.formAccess || 0);
    }
    var canWrite = getFormAccess() >= ACCESS_WRITE;

    function enc(v) { return Ext.util.Format.htmlEncode(v == null ? '' : v); }

    function ajax(params, onOk) {
        Ext.Ajax.request({
            url: CRD,
            method: 'POST',
            params: params,
            success: function(response) {
                var res;
                try { res = Ext.util.JSON.decode(response.responseText); }
                catch(e) { Ext.Msg.alert('Error', 'Respons server tidak valid.'); return; }
                onOk(res);
            },
            failure: function() { Ext.Msg.alert('Error', 'Gagal menghubungi server.'); },
            timeout: 60000
        });
    }

    // Store for providers
    var providerStore = new Ext.data.ArrayStore({
        fields: ['id', 'provider_code', 'provider_name', 'base_url', 'default_model',
                 'vision_model', 'temperature', 'max_tokens', 'timeout_sec', 'is_active'],
        idIndex: 0
    });

    // Grid Panel
    var grid = new Ext.grid.GridPanel({
        store: providerStore,
        border: false,
        viewConfig: { forceFit: true },
        columns: [
            { header: 'Provider', dataIndex: 'provider_name', flex: 1 },
            { header: 'Code', dataIndex: 'provider_code', width: 80 },
            { header: 'Model', dataIndex: 'default_model', width: 120 },
            { header: 'Vision', dataIndex: 'vision_model', width: 120 },
            { header: 'Temp', dataIndex: 'temperature', width: 60 },
            { header: 'Active', dataIndex: 'is_active', width: 70,
              renderer: function(v) { return v ? '<span class="x-tree-leaf-icon" style="color:green">Y</span>' : '<span class="x-tree-leaf-icon" style="color:red">N</span>'; }
            }
        ],
        tbar: [
            {
                text: 'Tambah',
                iconCls: 'add',
                handler: function() { openModal(); }
            },
            '-',
            {
                text: 'Refresh',
                iconCls: 'refresh',
                handler: function() { loadProviders(); }
            }
        ],
        autoHeight: true
    });

    // Load providers from server
    function loadProviders() {
        ajax({task: 'read'}, function(res) {
            if (res.success) {
                providerStore.loadData(res.data.map(function(row) {
                    return [row.id, row.provider_code, row.provider_name, row.base_url,
                            row.default_model, row.vision_model, row.temperature,
                            row.max_tokens, row.timeout_sec, row.is_active];
                }));
            } else {
                Ext.Msg.alert('Error', res.message || 'Gagal memuat provider.');
            }
        });
    }

    // Modal form
    var modalWin;
    function openModal(provider) {
        if (!modalWin) {
            var form = new Ext.form.FormPanel({
                labelWidth: 120,
                bodyStyle: 'padding: 10px',
                items: [
                    {xtype: 'hidden', name: 'id', id: 'provider-id'},
                    {
                        xtype: 'combobox',
                        fieldLabel: 'Provider Code *',
                        name: 'provider_code',
                        store: [['gemini', 'Google Gemini'], ['openai', 'OpenAI'],
                                ['groq', 'Groq'], ['ollama', 'Ollama']],
                        displayField: 'text', valueField: 'value',
                        allowBlank: false
                    },
                    {
                        xtype: 'textfield',
                        fieldLabel: 'Provider Name *',
                        name: 'provider_name',
                        allowBlank: false
                    },
                    {
                        xtype: 'textfield',
                        fieldLabel: 'Base URL *',
                        name: 'base_url',
                        allowBlank: false
                    },
                    {
                        xtype: 'textfield',
                        fieldLabel: 'API Key *',
                        name: 'api_key',
                        inputType: 'password',
                        allowBlank: false
                    },
                    {
                        xtype: 'textfield',
                        fieldLabel: 'Default Model *',
                        name: 'default_model',
                        value: 'gemini-3.5-flash-lite'
                    },
                    {
                        xtype: 'textfield',
                        fieldLabel: 'Vision Model',
                        name: 'vision_model'
                    },
                    {
                        xtype: 'numberfield',
                        fieldLabel: 'Temperature',
                        name: 'temperature',
                        value: 0.3,
                        minValue: 0, maxValue: 1
                    },
                    {
                        xtype: 'numberfield',
                        fieldLabel: 'Max Tokens',
                        name: 'max_tokens',
                        value: 4096
                    },
                    {
                        xtype: 'numberfield',
                        fieldLabel: 'Timeout (sec)',
                        name: 'timeout_sec',
                        value: 45
                    },
                    {
                        xtype: 'checkbox',
                        fieldLabel: 'Active',
                        name: 'is_active',
                        checked: true
                    }
                ]
            });

            if (provider) {
                form.loadRecord(new Ext.data.Record(provider, provider.keys));
            }

            modalWin = new Ext.window.Window({
                title: provider ? 'Edit Provider' : 'Tambah Provider',
                width: 500,
                layout: 'fit',
                modal: true,
                items: [form],
                buttons: [
                    {
                        text: 'Simpan',
                        handler: function() {
                            if (form.getForm().isValid()) {
                                var data = form.getForm().getValues();
                                data.task = 'save';
                                ajax(data, function(res) {
                                    if (res.success) {
                                        Ext.Msg.alert('Berhasil', res.message);
                                        loadProviders();
                                        modalWin.close();
                                    } else {
                                        Ext.Msg.alert('Error', res.message);
                                    }
                                });
                            }
                        }
                    },
                    {text: 'Batal', handler: function() { modalWin.close(); }}
                ]
            });
        }

        modalWin.show();
    }

    // Test connection
    function testConnection(providerId) {
        ajax({task: 'test_connection', provider_id: providerId}, function(res) {
            if (res.success) {
                Ext.Msg.alert('Koneksi OK', res.message);
            } else {
                Ext.Msg.alert('Error', res.error);
            }
        });
    }

    // Delete provider
    function deleteProvider(providerId) {
        Ext.Msg.confirm('Konfirmasi', 'Yakin ingin menghapus provider ini?', function(btn) {
            if (btn === 'yes') {
                ajax({task: 'delete', id: providerId}, function(res) {
                    if (res.success) {
                        loadProviders();
                        Ext.Msg.alert('Berhasil', res.message);
                    } else {
                        Ext.Msg.alert('Error', res.message);
                    }
                });
            }
        });
    }

    // Initial load
    loadProviders();
});
