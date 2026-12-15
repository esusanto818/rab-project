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

    // Grid Panel - render to divMainGrid (ExtJS 3.4.1 pattern)
    var gridMain = new Ext.grid.GridPanel({
        store: providerStore,
        renderTo: 'divMainGrid',
        height: maxGridHeight(document.getElementById('divMainGrid')),
        columns: [
            {header: 'Provider', dataIndex: 'provider_name', flex: 1},
            {header: 'Code', dataIndex: 'provider_code', width: 80},
            {header: 'Model', dataIndex: 'default_model', width: 120},
            {header: 'Vision', dataIndex: 'vision_model', width: 120},
            {header: 'Temp', dataIndex: 'temperature', width: 60},
            {header: 'Max Tokens', dataIndex: 'max_tokens', width: 90},
            {header: 'Timeout', dataIndex: 'timeout_sec', width: 80},
            {header: 'Active', dataIndex: 'is_active', width: 70,
             renderer: function(v) { return v ? '<span style="color:green">Y</span>' : '<span style="color:red">N</span>'; }}
        ],
        viewConfig: { forceFit: true },
        loadMask: true
    });

    // Initial load
    loadProviders();
});
