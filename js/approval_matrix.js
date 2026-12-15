/**
 * js/approval_matrix.js
 * UI JavaScript untuk Approval Matrix
 * ExtJS 3.4.1 compatible
 */

/* [CSS-UNIFIED] Style sudah dipindah ke css/app-theme.css */

Ext.onReady(function() {
    Ext.QuickTips.init();
    document.getElementById("mainHeaderText").innerHTML = "Matriks Approval <em>Berjenjang</em>";

    var CRD = '../php-crud/approval_matrixCRD.php';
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

    // Store for rules
    var ruleStore = new Ext.data.ArrayStore({
        fields: ['id', 'module_code', 'rule_name', 'condition_type', 'min_value',
                 'max_value', 'approver_level', 'allow_wa', 'allow_desktop', 'is_active'],
        idIndex: 0
    });

    // Store for pending approvals
    var queueStore = new Ext.data.ArrayStore({
        fields: ['id', 'module_code', 'ref_table', 'ref_id', 'current_level',
                 'required_max_level', 'status', 'requested_by', 'created_at'],
        idIndex: 0
    });

    // Tab panel - render to divMainGrid
    var tabPanel = new Ext.tab.Panel({
        activeTab: 0,
        border: false,
        renderTo: 'divMainGrid',
        items: [
            {
                title: 'Aturan Approval',
                items: [
                    new Ext.grid.GridPanel({
                        store: ruleStore,
                        border: false,
                        viewConfig: { forceFit: true },
                        columns: [
                            {header: 'Modul', dataIndex: 'module_code', width: 80},
                            {header: 'Rule', dataIndex: 'rule_name', flex: 1},
                            {header: 'Kondisi', dataIndex: 'condition_type', width: 100},
                            {header: 'Level', dataIndex: 'approver_level', width: 60},
                            {header: 'WA', dataIndex: 'allow_wa', width: 50,
                             renderer: function(v) { return v ? 'Y' : 'N'; }},
                            {header: 'Desktop', dataIndex: 'allow_desktop', width: 80,
                             renderer: function(v) { return v ? 'Y' : 'N'; }},
                            {header: 'Aktif', dataIndex: 'is_active', width: 60,
                             renderer: function(v) { return v ? '<span style="color:green">Y</span>' : '<span style="color:red">N</span>'; }}
                        ],
                        tbar: [
                            {text: 'Tambah Aturan', handler: function() { openRuleModal(); }},
                            '-',
                            {text: 'Refresh', handler: function() { loadRules(); }}
                        ],
                        autoHeight: true
                    })
                ]
            },
            {
                title: 'Queue Approval',
                items: [
                    new Ext.grid.GridPanel({
                        store: queueStore,
                        border: false,
                        viewConfig: { forceFit: true },
                        columns: [
                            {header: 'Modul', dataIndex: 'module_code', width: 80},
                            {header: 'Reference', dataIndex: 'ref_table', width: 120,
                             renderer: function(v, p, r) { return r.data.ref_table + ' #' + r.data.ref_id; }},
                            {header: 'Level', dataIndex: 'current_level', width: 70},
                            {header: 'Status', dataIndex: 'status', width: 80},
                            {header: 'Dibuat', dataIndex: 'created_at', width: 120}
                        ],
                        tbar: [
                            {text: 'Refresh', handler: function() { loadQueue(); }}
                        ],
                        autoHeight: true
                    })
                ]
            }
        ]
    });

    // Load rules
    function loadRules() {
        ajax({task: 'read_rules'}, function(res) {
            if (res.success) {
                ruleStore.loadData(res.data.map(function(row) {
                    return [row.id, row.module_code, row.rule_name, row.condition_type,
                            row.min_value, row.max_value, row.approver_level,
                            row.allow_wa_approval, row.allow_desktop_approval, row.is_active];
                }));
            } else {
                Ext.Msg.alert('Error', res.message || 'Gagal memuat aturan.');
            }
        });
    }

    // Load queue
    function loadQueue() {
        ajax({task: 'read_pending'}, function(res) {
            if (res.success) {
                queueStore.loadData(res.data.map(function(row) {
                    return [row.id, row.module_code, row.ref_table, row.ref_id,
                            row.current_level, row.required_max_level, row.status,
                            row.requested_by, row.created_at];
                }));
            }
        });
    }

    // Modal for rule
    var ruleModal;
    function openRuleModal(rule) {
        if (!ruleModal) {
            var form = new Ext.form.FormPanel({
                labelWidth: 120,
                bodyStyle: 'padding: 10px',
                items: [
                    {xtype: 'hidden', name: 'id', id: 'rule-id'},
                    {
                        xtype: 'textfield',
                        fieldLabel: 'Module Code *',
                        name: 'module_code',
                        allowBlank: false,
                        anchor: '60%'
                    },
                    {
                        xtype: 'textfield',
                        fieldLabel: 'Rule Name *',
                        name: 'rule_name',
                        allowBlank: false,
                        anchor: '60%'
                    },
                    {
                        xtype: 'combobox',
                        fieldLabel: 'Condition Type',
                        name: 'condition_type',
                        store: [['AMOUNT', 'AMOUNT'], ['OVER_DELIVERY_PCT', 'OVER_DELIVERY_PCT'], ['ALL', 'ALL']],
                        displayField: 'text', valueField: 'value',
                        value: 'AMOUNT',
                        anchor: '60%'
                    },
                    {
                        xtype: 'numberfield',
                        fieldLabel: 'Min Value',
                        name: 'min_value',
                        value: 0,
                        anchor: '60%'
                    },
                    {
                        xtype: 'numberfield',
                        fieldLabel: 'Max Value',
                        name: 'max_value',
                        anchor: '60%'
                    },
                    {
                        xtype: 'numberfield',
                        fieldLabel: 'Approver Level',
                        name: 'approver_level',
                        value: 1,
                        minValue: 1,
                        anchor: '60%'
                    },
                    {
                        xtype: 'checkbox',
                        fieldLabel: 'Allow WA',
                        name: 'allow_wa_approval',
                        checked: true
                    },
                    {
                        xtype: 'checkbox',
                        fieldLabel: 'Allow Desktop',
                        name: 'allow_desktop_approval',
                        checked: true
                    },
                    {
                        xtype: 'checkbox',
                        fieldLabel: 'Active',
                        name: 'is_active',
                        checked: true
                    }
                ]
            });

            if (rule) {
                form.loadRecord(new Ext.data.Record(rule, rule.keys));
            }

            ruleModal = new Ext.window.Window({
                title: rule ? 'Edit Aturan' : 'Tambah Aturan',
                width: 450,
                layout: 'fit',
                modal: true,
                items: [form],
                buttons: [
                    {
                        text: 'Simpan',
                        handler: function() {
                            if (form.getForm().isValid()) {
                                var data = form.getForm().getValues();
                                data.task = 'save_rule';
                                ajax(data, function(res) {
                                    if (res.success) {
                                        Ext.Msg.alert('Berhasil', res.message);
                                        loadRules();
                                        ruleModal.close();
                                    } else {
                                        Ext.Msg.alert('Error', res.message);
                                    }
                                });
                            }
                        }
                    },
                    {text: 'BATAL', handler: function() { ruleModal.close(); }}
                ]
            });
        }

        ruleModal.show();
    }

    // Initial load
    loadRules();
    loadQueue();
});
