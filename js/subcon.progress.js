/*
Document     : js/subcon.progress.js
Description  : Modul Prestasi & Inspeksi Subkontraktor (Production-Ready, selaras project.progress.js?v=20261222c
Backend      : php-crud/subcon.progressCRD.php
*/
(function () {
    function getBase() {
        var b = (typeof window.APP_BASE_URL !== 'undefined' && window.APP_BASE_URL) ? String(window.APP_BASE_URL) : '../';
        return (b.charAt(b.length - 1) === '/') ? b : (b + '/');
    }

    function loadScript(url, cb) {
        var scripts = document.getElementsByTagName('script');
        for (var i = 0; i < scripts.length; i++) {
            if ((scripts[i].getAttribute('src') || '').indexOf(url) !== -1) { if (cb) cb(); return; }
        }
        var el = document.createElement('script');
        el.type = 'text/javascript'; el.src = url;
        el.onload = function () { if (cb) cb(); };
        el.onerror = function () { if (cb) cb(); };
        (document.head || document.body || document.documentElement).appendChild(el);
    }

    function initSubconProgress() {
        Ext.onReady(function () {
            Ext.QuickTips.init();

            // 1. PERBAIKAN CSS DARK MODE (Typo dihapus agar render sempurna)
            var scWinCssId = 'subcon-whdarkwin-fix-style';
            var oldSt = document.getElementById(scWinCssId);
            if (oldSt && oldSt.parentNode) oldSt.parentNode.removeChild(oldSt);

            var stEl = document.createElement('style');
            stEl.id = scWinCssId; stEl.type = 'text/css';
            stEl.innerHTML = [
                '.whDarkWin, .whDarkWin .x-window-bwrap, .whDarkWin .x-window-ml, .whDarkWin .x-window-mr, .whDarkWin .x-window-mc, .whDarkWin .x-panel-bwrap, .whDarkWin .x-panel-body { background-color: #18202a !important; background-image: none !important; color: #f1f5f9 !important; }',
                '.whDarkWin .x-window-tl, .whDarkWin .x-window-tr, .whDarkWin .x-window-tc, .whDarkWin .x-window-bl, .whDarkWin .x-window-br, .whDarkWin .x-window-bc { background-image: none !important; background-color: #11171f !important; }',
                '.whDarkWin .x-form-item { background: transparent !important; margin-bottom: 10px !important; }',
                '.whDarkWin .x-form-item-label { background: transparent !important; color: #f8fafc !important; font-weight: 600 !important; opacity: 1 !important; }',
                '.whDarkWin input.x-form-text, .whDarkWin textarea.x-form-field { background: #ffffff !important; background-image: none !important; color: #0f172a !important; border: 1px solid #94a3b8 !important; border-radius: 3px !important; opacity: 1 !important; }',
                '.whDarkWin .x-form-empty-field { color: #475569 !important; opacity: 1 !important; }',
                '.whDarkWin .x-window-footer, .whDarkWin .x-panel-btns { background-color: #121821 !important; background-image: none !important; border-top: 1px solid #293548 !important; padding-top: 6px !important; }',
                '.whDarkWin table.x-btn { background: transparent !important; background-image: none !important; border: none !important; margin-left: 6px !important; }',
                '.whDarkWin .x-btn-tl, .whDarkWin .x-btn-tr, .whDarkWin .x-btn-tc, .whDarkWin .x-btn-ml, .whDarkWin .x-btn-mr, .whDarkWin .x-btn-mc, .whDarkWin .x-btn-bl, .whDarkWin .x-btn-br, .whDarkWin .x-btn-bc { background: none !important; background-image: none !important; border: none !important; padding: 0 !important; }',
                '.whDarkWin .x-btn-mc { background-color: #2563eb !important; border: 1px solid #3b82f6 !important; border-radius: 4px !important; padding: 4px 12px !important; }',
                '.whDarkWin button.x-btn-text { background: none !important; background-color: transparent !important; color: #ffffff !important; font-weight: 600 !important; font-size: 12px !important; line-height: 16px !important; height: auto !important; padding: 0 !important; margin: 0 !important; border: none !important; }',
                '.detail-table th { background-color: #1e293b !important; color: #f8fafc !important; padding: 8px !important; border-bottom: 2px solid #334155 !important; }',
                '.detail-table td { padding: 6px 8px !important; border-bottom: 1px solid #334155 !important; }'
            ].join('\n');
            (document.head || document.documentElement).appendChild(stEl);

            var hdrEl = document.getElementById("mainHeaderText");
            if (hdrEl) hdrEl.innerHTML = "Progress <em>Subkontraktor</em>";

            var APP_BASE_URL = getBase();
            var CRD = APP_BASE_URL + 'php-crud/subcon.progressCRD.php';
            var ACCESS_DRAFT = 2, ACCESS_APPROVE = 3;
            var selectedRecord = null, currentDetail = null;

            function getFormAccess() {
                if (typeof formAccess !== 'undefined') return parseInt(formAccess, 10) || 0;
                if (typeof window.formAccess !== 'undefined') return parseInt(window.formAccess, 10) || 0;
                return 0;
            }
            function enc(v) { return Ext.util.Format.htmlEncode(v == null ? '' : String(v)); }
            function fmtNum(v) { return Ext.util.Format.number(parseFloat(v || 0), '0,000.00'); }
            function showErr(msg) { Ext.Msg.show({ title: 'Peringatan', msg: msg, buttons: Ext.Msg.OK, icon: Ext.Msg.WARNING }); }

            function ajax(params, onOk, onFail, method) {
                Ext.Ajax.request({
                    url: CRD, method: method || 'POST', params: params || {},
                    success: function (response) {
                        var res;
                        try { res = Ext.util.JSON.decode(response.responseText); } 
                        catch (e) { Ext.Msg.alert('Gagal', 'Respons server tidak valid.'); return; }
                        if (onOk) onOk(res);
                    },
                    failure: function () { if (onFail) onFail(); else Ext.Msg.alert('Gagal', 'Gagal menghubungi server.'); }
                });
            }

            // ------------------------------------------------------------
            // 0. Panel Detail di bawah grid utama
            // ------------------------------------------------------------
            var gridContainer = document.getElementById('divMainGrid');
            var totalHeight = (gridContainer && typeof maxGridHeight === 'function') ? maxGridHeight(gridContainer) : 580;
            var mainHeight = Math.max(240, Math.round(totalHeight * 0.5));
            var detailMaxH = Math.max(200, totalHeight - mainHeight - 28);

            var dtlDiv = document.createElement('div');
            dtlDiv.id = 'subconDtlContainer'; dtlDiv.className = 'detail-panel-container';
            dtlDiv.style.display = 'none'; dtlDiv.style.maxHeight = detailMaxH + 'px'; dtlDiv.style.overflowY = 'auto';
            if (gridContainer && gridContainer.parentNode) gridContainer.parentNode.insertBefore(dtlDiv, gridContainer.nextSibling);

            function loadInspectionDetail(inspectionId) {
                ajax({ task: 'load_inspection', id: inspectionId }, function (res) {
                    if (!res || !res.success) {
                        dtlDiv.innerHTML = '<div style="padding:10px; color:#f87171;">' + enc((res && res.message) || 'Gagal memuat detail.') + '</div>';
                        dtlDiv.style.display = 'block'; return;
                    }
                    currentDetail = res.data || null;
                    renderDetailPanel(currentDetail);
                }, null, 'GET');
            }

            function renderDetailPanel(detail) {
                if (!detail || !detail.header) { dtlDiv.style.display = 'none'; return; }
                var h = detail.header, items = detail.items || [];
                var isDraft = (h.status === 'DRAFT');
                var canApprove = isDraft && getFormAccess() >= ACCESS_APPROVE;
                var actionBtns = [];
                if (canApprove) {
                    actionBtns.push('<button type="button" id="btnScApprove" class="app-btn app-btn-primary" style="margin-left:8px; padding:6px 12px; background:#059669; color:#fff; border:none; border-radius:4px; cursor:pointer; font-weight:bold;">Approve</button>');
                    actionBtns.push('<button type="button" id="btnScReject" class="app-btn app-btn-danger" style="margin-left:8px; padding:6px 12px; background:#dc2626; color:#fff; border:none; border-radius:4px; cursor:pointer; font-weight:bold;">Reject</button>');
                    actionBtns.push('<button type="button" id="btnScCancel" class="app-btn app-btn-dark" style="margin-left:8px; padding:6px 12px; background:#475569; color:#fff; border:none; border-radius:4px; cursor:pointer; font-weight:bold;">Cancel</button>');
                }

                var html = '<h3 class="detail-title" style="color:#f1f5f9; margin:0 0 8px 0;">Detail Inspeksi: ' + enc(h.inspection_no || '-') + ' <span style="color:' + (h.status==='APPROVED'?'#4ade80':(h.status==='REJECTED'?'#f87171':'#fbbf24')) + '; font-weight:bold;">(' + enc(h.status || '-') + ')</span></h3>'
                    + '<hr style="border-color:#334155; margin: 8px 0;" />'
                    + '<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; padding:8px; background:#1e293b; border-radius:6px; margin-bottom:12px;">'
                    + '  <div style="color:#cbd5e1; font-size:13px;">'
                    + '    Kontrak: <b style="color:#f1f5f9;">' + enc(h.contract_no || '-') + '</b> &nbsp;|&nbsp; '
                    + '    Subkon: <b style="color:#f1f5f9;">' + enc(h.subcon_name || '-') + '</b> &nbsp;|&nbsp; '
                    + '    No. Progress: <b style="color:#38bdf8;">' + enc(h.progress_no || '-') + '</b> &nbsp;|&nbsp; '
                    + '    Tgl: <b style="color:#f1f5f9;">' + enc(h.inspection_date || '-') + '</b>'
                    + '  </div>'
                    + '  <div>' + actionBtns.join(' ') + '</div>'
                    + '</div>'
                    + '<table class="detail-table" width="100%" cellSpacing="0" cellPadding="0"><thead><tr>'
                    + '<th align="left">Kode</th><th align="left">Uraian Pekerjaan</th><th align="center">Sat</th>'
                    + '<th align="right">Qty Kontrak</th><th align="right">Qty Klaim</th><th align="right">Qty Inspeksi</th>'
                    + '<th align="right" style="color:#4ade80;">Qty Lolos</th><th align="right" style="color:#f87171;">Qty Ditolak</th><th align="right" style="color:#fbbf24;">Qty Rework</th>'
                    + '<th align="center">Hasil</th><th align="left">Catatan</th></tr></thead><tbody>';

                if (!items.length) {
                    html += '<tr><td colspan="11" style="padding:15px; text-align:center; color:#94a3b8;">Tidak ada item inspeksi.</td></tr>';
                } else {
                    Ext.each(items, function (it) {
                        html += '<tr style="color:#e2e8f0;">'
                            + '<td>' + enc(it.work_code || '-') + '</td>'
                            + '<td><b>' + enc(it.work_description || '-') + '</b></td>'
                            + '<td align="center">' + enc(it.unit || '-') + '</td>'
                            + '<td align="right">' + fmtNum(it.work_contract_qty) + '</td>'
                            + '<td align="right">' + fmtNum(it.qty_claimed) + '</td>'
                            + '<td align="right" style="color:#38bdf8;"><b>' + fmtNum(it.qty_inspected) + '</b></td>'
                            + '<td align="right"><b>' + fmtNum(it.qty_passed) + '</b></td>'
                            + '<td align="right">' + fmtNum(it.qty_rejected) + '</td>'
                            + '<td align="right">' + fmtNum(it.qty_rework) + '</td>'
                            + '<td align="center"><span style="padding:2px 6px; border-radius:3px; background:' + (it.result==='PASSED'?'#064e3b':(it.result==='FAILED'?'#7f1d1d':'#713f12')) + '; color:#fff; font-size:11px; font-weight:bold;">' + enc(it.result || '-') + '</span></td>'
                            + '<td>' + enc(it.notes || '') + '</td>'
                            + '</tr>';
                    });
                }
                html += '</tbody></table>';
                dtlDiv.innerHTML = html;
                dtlDiv.style.display = 'block';

                var bindBtn = function(id, action) {
                    var btn = document.getElementById(id);
                    if (btn) btn.onclick = function () { decideInspection(h.id, action); };
                };
                bindBtn('btnScApprove', 'approve');
                bindBtn('btnScReject', 'reject');
                bindBtn('btnScCancel', 'cancel');
            }

            // ------------------------------------------------------------
            // 1. Store & Grid Utama
            // ------------------------------------------------------------
            var mainDs = new Ext.data.Store({
                url: CRD, baseParams: { task: 'list_inspections' },
                reader: new Ext.data.JsonReader({ root: 'data', totalProperty: 'totalCount' }, [
                    { name: 'id', type: 'int' }, 'inspection_no', 'inspection_date', 'progress_no', 'contract_no', 'subcon_name', 'status'
                ]),
                listeners: {
                    exception: function () { Ext.Msg.alert('Gagal', 'Gagal memuat data inspeksi subkontraktor.'); }
                }
            });
            mainDs.load();

            new Ext.grid.GridPanel({
                store: mainDs, renderTo: 'divMainGrid', height: mainHeight, autoWidth: true,
                viewConfig: { forceFit: true }, loadMask: true,
                columns: [
                    { header: 'No. Inspeksi', dataIndex: 'inspection_no', width: 140 },
                    { header: 'Tanggal', dataIndex: 'inspection_date', width: 95, align: 'center' },
                    { header: 'No. Progress', dataIndex: 'progress_no', width: 130 },
                    { header: 'No. Kontrak', dataIndex: 'contract_no', width: 140 },
                    { header: 'Subkontraktor', dataIndex: 'subcon_name', width: 180 },
                    { header: 'Status', dataIndex: 'status', width: 100, align: 'center', renderer: function (v) { 
                        var c = v==='APPROVED'?'#4ade80':(v==='REJECTED'?'#f87171':(v==='CANCELLED'?'#94a3b8':'#fbbf24'));
                        return '<b style="color:'+c+';">' + enc(v || '-') + '</b>'; 
                    }}
                ],
                listeners: {
                    rowclick: function (grid, rowIndex) {
                        var rec = grid.getStore().getAt(rowIndex);
                        if (!rec) return;
                        selectedRecord = rec.data;
                        loadInspectionDetail(selectedRecord.id);
                    }
                }
            });

            function refreshAll(inspectionId) {
                mainDs.load({ callback: function () {
                    if (inspectionId) {
                        var idx = mainDs.findBy(function (r) { return r.get('id') === inspectionId; });
                        if (idx >= 0) { selectedRecord = mainDs.getAt(idx).data; loadInspectionDetail(inspectionId); return; }
                    }
                    selectedRecord = null; dtlDiv.style.display = 'none';
                }});
            }

            // ------------------------------------------------------------
            // 2. Form Draft Inspeksi (UPGRADE: Menggunakan EditorGrid, BUKAN TextArea JSON)
            // ------------------------------------------------------------
            var itemStore = new Ext.data.Store({
                reader: new Ext.data.JsonReader({ root: 'data' }, [
                    { name: 'progress_qty_item_id', type: 'int' },
                    'work_code', 'work_description', 'unit',
                    { name: 'work_contract_qty', type: 'float' },
                    { name: 'qty_claimed', type: 'float' },
                    { name: 'qty_inspected', type: 'float' },
                    { name: 'qty_passed', type: 'float' },
                    { name: 'qty_rejected', type: 'float' },
                    { name: 'qty_rework', type: 'float' },
                    'result', 'notes'
                ])
            });

            var itemGrid = new Ext.grid.EditorGridPanel({
                store: itemStore, height: 320, enableHdMenu: false, enableColumnMove: false,
                clicksToEdit:1,
                columns: [
                    { header: 'Kode', dataIndex: 'work_code', width: 70 },
                    { header: 'Uraian Pekerjaan', dataIndex: 'work_description', width: 180 },
                    { header: 'Sat', dataIndex: 'unit', width: 40, align: 'center' },
                    { header: 'Qty Kontrak', dataIndex: 'work_contract_qty', width: 80, align: 'right', renderer: fmtNum },
                    { header: 'Qty Klaim', dataIndex: 'qty_claimed', width: 80, align: 'right', renderer: fmtNum },
                    { header: 'Qty Inspeksi', dataIndex: 'qty_inspected', width: 90, align: 'right', 
                      editor: new Ext.form.NumberField({ allowDecimals: true, allowNegative: false, decimalPrecision: 2 }),
                      renderer: function(v) { return '<b style="color:#38bdf8;">' + fmtNum(v) + '</b>'; } },
                    { header: 'Lolos', dataIndex: 'qty_passed', width: 70, align: 'right', 
                      editor: new Ext.form.NumberField({ allowDecimals: true, allowNegative: false, decimalPrecision: 2 }) },
                    { header: 'Ditolak', dataIndex: 'qty_rejected', width: 70, align: 'right', 
                      editor: new Ext.form.NumberField({ allowDecimals: true, allowNegative: false, decimalPrecision: 2 }) },
                    { header: 'Rework', dataIndex: 'qty_rework', width: 70, align: 'right', 
                      editor: new Ext.form.NumberField({ allowDecimals: true, allowNegative: false, decimalPrecision: 2 }) },
                    { header: 'Hasil', dataIndex: 'result', width: 70, align: 'center' },
                    { header: 'Catatan', dataIndex: 'notes', width: 120, editor: new Ext.form.TextField() }
                ],
                listeners: {
                    validateedit: function (e) {
                        if (['qty_inspected', 'qty_passed', 'qty_rejected', 'qty_rework'].indexOf(e.field) !== -1) {
                            var val = parseFloat(e.value) || 0;
                            if (val < 0) { showErr('Nilai tidak boleh negatif.'); e.cancel = true; return; }
                            
                            var rec = e.record;
                            // Jika yang diedit bukan qty_inspected, validasi total tidak melebihi qty_inspected
                            if (e.field !== 'qty_inspected') {
                                var inspected = parseFloat(rec.get('qty_inspected')) || 0;
                                var passed = e.field === 'qty_passed' ? val : (parseFloat(rec.get('qty_passed')) || 0);
                                var rejected = e.field === 'qty_rejected' ? val : (parseFloat(rec.get('qty_rejected')) || 0);
                                var rework = e.field === 'qty_rework' ? val : (parseFloat(rec.get('qty_rework')) || 0);
                                
                                if ((passed + rejected + rework) > inspected) {
                                    showErr('Jumlah (Lolos + Ditolak + Rework) tidak boleh melebihi Qty Inspeksi!');
                                    e.cancel = true; return;
                                }
                            }
                            // Auto-update kolom 'Hasil'
                            var p = parseFloat(rec.get('qty_passed')) || 0;
                            var rj = parseFloat(rec.get('qty_rejected')) || 0;
                            var rw = parseFloat(rec.get('qty_rework')) || 0;
                            if (rj > 0 && p > 0) rec.set('result', 'PARTIAL');
                            else if (rj > 0 || rw > 0) rec.set('result', 'FAILED');
                            else if (p > 0) rec.set('result', 'PASSED');
                            else rec.set('result', '-');
                        }
                    }
                }
            });
            itemGrid.addClass('whDarkWin');

            function openDraftWindow() {
                var fProgressId = new Ext.form.NumberField({
                    fieldLabel: 'ID Progress Prestasi', allowDecimals: false, allowNegative: false, allowBlank: false, width: 150
                });
                var fDate = new Ext.form.DateField({
                    fieldLabel: 'Tanggal Inspeksi', format: 'Y-m-d', value: new Date(), allowBlank: false, width: 150
                });
                
                var formPanel = new Ext.form.FormPanel({
                    border: false, autoScroll: true, labelWidth: 130,
                    labelStyle: 'color:#f8fafc;font-weight:600;', bodyStyle: 'padding:14px;background:#18202a;color:#f1f5f9;',
                    items: [
                        { layout: 'column', border: false, bodyStyle: 'background:transparent;', items: [
                            { columnWidth: 0.5, layout: 'form', border: false, items: [fProgressId] },
                            { columnWidth: 0.5, layout: 'form', border: false, items: [fDate] }
                        ]},
                        { xtype: 'button', text: 'Muat Data Item dari Progress ID', iconCls: 'icon-refresh', handler: function() {
                            var pid = fProgressId.getValue();
                            if (!pid) { showErr('Isi ID Progress terlebih dahulu.'); return; }
                            ajax({ task: 'get_progress_items', progress_id: pid }, function(res) {
                                if (res.success) {
                                    itemStore.loadData(res.data || []);
                                    Ext.Msg.alert('Sukses', 'Data item berhasil dimuat. Silakan isi Qty Inspeksi.');
                                } else {
                                    showErr(res.message || 'Gagal memuat data item.');
                                    itemStore.removeAll();
                                }
                            });
                        }, style: 'margin-bottom:10px;' },
                        itemGrid
                    ]
                });

                var win = new Ext.Window({
                    title: 'Buat Draft Inspeksi Subkontraktor', width: 850, height: 550, modal: true, layout: 'fit',
                    cls: 'whDarkWin', buttonAlign: 'right', items: formPanel,
                    buttons: [
                        { text: 'Simpan Draft', handler: function () {
                            if (!fProgressId.isValid() || !fDate.isValid()) { showErr('Lengkapi ID Progress dan Tanggal Inspeksi.'); return; }
                            if (itemStore.getCount() === 0) { showErr('Tidak ada item untuk disimpan. Muat data terlebih dahulu.'); return; }
                            
                            var itemsToSave = [];
                            itemStore.each(function (rec) {
                                var qi = parseFloat(rec.get('qty_inspected')) || 0;
                                if (qi > 0) { // Hanya simpan item yang diinspeksi
                                    itemsToSave.push({
                                        progress_qty_item_id: rec.get('progress_qty_item_id'),
                                        qty_inspected: qi,
                                        qty_passed: parseFloat(rec.get('qty_passed')) || 0,
                                        qty_rejected: parseFloat(rec.get('qty_rejected')) || 0,
                                        qty_rework: parseFloat(rec.get('qty_rework')) || 0,
                                        result: rec.get('result') || 'PASSED',
                                        notes: rec.get('notes') || ''
                                    });
                                }
                            });

                            if (itemsToSave.length === 0) { showErr('Minimal satu item harus memiliki Qty Inspeksi > 0.'); return; }

                            ajax({
                                task: 'save_progress_draft',
                                progress_id: fProgressId.getValue(),
                                inspection_date: fDate.getValue().format('Y-m-d'),
                                items: Ext.util.JSON.encode(itemsToSave) // Backend sudah mendukung format ini
                            }, function (res) {
                                Ext.Msg.alert(res.success ? 'Sukses' : 'Gagal', res.message || '');
                                if (res && res.success) {
                                    win.close();
                                    refreshAll(res.data && res.data.id ? parseInt(res.data.id, 10) : null);
                                }
                            });
                        }},
                        { text: 'Batal', handler: function () { win.close(); } }
                    ]
                });
                win.show(); win.center();
            }

            var addBtn = document.getElementById('addData');
            if (addBtn) {
                addBtn.onclick = function () {
                    if (getFormAccess() < ACCESS_DRAFT) {
                        Ext.Msg.alert('Akses Ditolak', 'Anda tidak memiliki hak akses untuk membuat draft inspeksi.');
                        return;
                    }
                    itemStore.removeAll();
                    openDraftWindow();
                };
            }

            function decideInspection(inspectionId, actionName) {
                if (getFormAccess() < ACCESS_APPROVE) {
                    Ext.Msg.alert('Akses Ditolak', 'Anda tidak memiliki hak akses untuk memproses inspeksi ini.');
                    return;
                }
                var labelMap = { approve: 'Setujui (Approve)', reject: 'Tolak (Reject)', cancel: 'Batalkan (Cancel)' };
                Ext.Msg.confirm('Konfirmasi Inspeksi', labelMap[actionName] + ' inspeksi ini?', function (btn) {
                    if (btn !== 'yes') return;
                    ajax({ task: 'approve_inspection', id: inspectionId, decision: actionName }, function (res) {
                        Ext.Msg.alert(res.success ? 'Sukses' : 'Gagal', res.message || '');
                        if (res && res.success) refreshAll(inspectionId);
                    });
                });
            }

            // Cleanup modal lama jika ada
            var editorWdw = document.getElementById('editorWdw');
            if (editorWdw) editorWdw.style.display = 'none';
        });
    }

    // Bootstrapping ExtJS
    if (window.Ext && typeof window.Ext.onReady === 'function') {
        initSubconProgress(); return;
    }
    if (window.__subconExtBootstrapping) {
        var waitTimer = setInterval(function () {
            if (window.Ext && typeof window.Ext.onReady === 'function') { clearInterval(waitTimer); initSubconProgress(); }
        }, 50);
        return;
    }
    window.__subconExtBootstrapping = true;
    var base = getBase();
    loadScript(base + 'ext-3.4.1/adapter/ext/ext-base.js', function () {
        loadScript(base + 'ext-3.4.1/ext-all.js', function () {
            var poll = 0;
            var iv = setInterval(function () {
                poll++;
                if (window.Ext && typeof window.Ext.onReady === 'function') { clearInterval(iv); initSubconProgress(); }
                else if (poll > 120) clearInterval(iv);
            }, 50);
        });
    });
})();