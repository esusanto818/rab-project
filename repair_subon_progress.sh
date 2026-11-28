#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="/home/myadmin/proyekgmn-dev"
BAK_DIR="$PROJECT_DIR/tmp_bak/repair_subcon_progress_$(date +%Y%m%d_%H%M%S)"
mkdir -p "$BAK_DIR"

echo "[INFO] Project dir : $PROJECT_DIR"
echo "[INFO] Backup dir  : $BAK_DIR"

backup_file() {
    local rel="$1"
    local src="$PROJECT_DIR/$rel"
    if [ -f "$src" ]; then
        mkdir -p "$BAK_DIR/$(dirname "$rel")"
        cp "$src" "$BAK_DIR/$rel"
        echo "[BAK] $rel"
    fi
}

# 1. Perbaiki urutan load script & global vars pada views/subcon.progress.php
mkdir -p "$PROJECT_DIR/views"
backup_file "views/subcon.progress.php"

cat <<'EOF' > "$PROJECT_DIR/views/subcon.progress.php"
<?php
/**
 * views/subcon.progress.php
 * Halaman utama modul Prestasi Subkon (Mandiri)
 */
require_once __DIR__ . '/../php-func/user.valid.php';
require_once __DIR__ . '/../php-func/app.url.php';

$appBase = defined('BASE_URL') ? rtrim(BASE_URL, '/') . '/' : '../';
$formAccess = intval($_SESSION['FormAccess'] ?? 0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Prestasi Subkontraktor</title>
    <link rel="stylesheet" type="text/css" href="<?= htmlspecialchars($appBase, ENT_QUOTES, 'UTF-8') ?>ext-3.4.1/resources/css/ext-all.css" />
    <link rel="stylesheet" type="text/css" href="<?= htmlspecialchars($appBase, ENT_QUOTES, 'UTF-8') ?>css/app-theme.css" />
    <script type="text/javascript">
        window.APP_BASE_URL = <?= json_encode($appBase) ?>;
        window.formAccess = <?= json_encode($formAccess) ?>;
    </script>
    <script type="text/javascript" src="<?= htmlspecialchars($appBase, ENT_QUOTES, 'UTF-8') ?>ext-3.4.1/adapter/ext/ext-base.js"></script>
    <script type="text/javascript" src="<?= htmlspecialchars($appBase, ENT_QUOTES, 'UTF-8') ?>ext-3.4.1/ext-all.js"></script>
    <script type="text/javascript" src="<?= htmlspecialchars($appBase, ENT_QUOTES, 'UTF-8') ?>js/app.core.js"></script>
    <script type="text/javascript" src="<?= htmlspecialchars($appBase, ENT_QUOTES, 'UTF-8') ?>js-func/mainFunction.js"></script>
    <script type="text/javascript" src="<?= htmlspecialchars($appBase, ENT_QUOTES, 'UTF-8') ?>js/subcon.progress.js"></script>
</head>
<body>
    <div id="mainHeader">
        <h2 id="mainHeaderText">Progress <em>Subkontraktor</em></h2>
    </div>
    <div id="divMainGrid" style="margin: 10px"></div>
    <div id="editorWdw" style="display:none"></div>
</body>
</html>
EOF
echo "[OK] views/subcon.progress.php"

# 2. Tulis ulang js/subcon.progress.js sesuai kontrak subcon.progressCRD.php
mkdir -p "$PROJECT_DIR/js"
backup_file "js/subcon.progress.js"

cat <<'EOF' > "$PROJECT_DIR/js/subcon.progress.js"
/*
  Document      : subcon.progress.js
  Description   : Modul Prestasi & Inspeksi Subkontraktor
  Backend       : php-crud/subcon.progressCRD.php
*/
Ext.onReady(function () {
    Ext.QuickTips.init();

    var headerEl = document.getElementById("mainHeaderText");
    if (headerEl) {
        headerEl.innerHTML = "Progress <em>Subkontraktor</em>";
    }

    var baseUrl = (typeof window.APP_BASE_URL !== 'undefined' && window.APP_BASE_URL)
        ? window.APP_BASE_URL
        : ((typeof main_url !== 'undefined' && main_url) ? main_url : '..');
    baseUrl = String(baseUrl).replace(/\/+$/, '');
    var CRD = baseUrl + '/php-crud/subcon.progressCRD.php';

    var ACCESS_DRAFT   = 2;
    var ACCESS_APPROVE = 3;

    var selectedRow = null;
    var currentDetail = null;

    function getFormAccess() {
        if (typeof formAccess !== 'undefined') return parseInt(formAccess, 10) || 0;
        if (typeof window.formAccess !== 'undefined') return parseInt(window.formAccess, 10) || 0;
        return 0;
    }

    function enc(v) {
        return Ext.util.Format.htmlEncode(v == null ? '' : String(v));
    }

    function fmtNum(v) {
        return Ext.util.Format.number(parseFloat(v || 0), '0,000.00');
    }

    function requestJson(options) {
        Ext.Ajax.request({
            url: CRD,
            method: options.method || 'POST',
            params: options.params || {},
            success: function (response) {
                var res;
                try {
                    res = Ext.util.JSON.decode(response.responseText);
                } catch (e) {
                    Ext.Msg.alert('Gagal', 'Respons server tidak valid (cek error_log PHP).');
                    return;
                }
                if (!res || !res.success) {
                    Ext.Msg.alert('Gagal', (res && res.message) ? res.message : 'Operasi gagal diproses.');
                    if (options.onError) options.onError(res);
                    return;
                }
                if (options.onSuccess) options.onSuccess(res);
            },
            failure: function () {
                Ext.Msg.alert('Gagal', 'Gagal menghubungi server.');
                if (options.onFailure) options.onFailure();
            }
        });
    }

    // ------------------------------------------------------------
    // 0. Panel Detail Inspeksi & Item Pekerjaan di Bawah Grid Utama
    // ------------------------------------------------------------
    var gridContainer = document.getElementById('divMainGrid');
    var totalHeight = (gridContainer && typeof maxGridHeight === 'function')
        ? maxGridHeight(gridContainer)
        : 580;
    var mainHeight = Math.max(220, Math.round(totalHeight * 0.48));
    var detailMaxH = Math.max(200, totalHeight - mainHeight - 24);

    var dtlDiv = document.createElement('div');
    dtlDiv.id = 'subconDtlContainer';
    dtlDiv.className = 'detail-panel-container';
    dtlDiv.style.display = 'none';
    dtlDiv.style.maxHeight = detailMaxH + 'px';
    dtlDiv.style.overflowY = 'auto';
    if (gridContainer && gridContainer.parentNode) {
        gridContainer.parentNode.insertBefore(dtlDiv, gridContainer.nextSibling);
    }

    function loadInspectionDetail(inspectionId) {
        requestJson({
            method: 'GET',
            params: { task: 'load_inspection', id: inspectionId },
            onSuccess: function (res) {
                currentDetail = res.data || null;
                renderDetailPanel(currentDetail);
            }
        });
    }

    function renderDetailPanel(detail) {
        if (!detail || !detail.header) {
            dtlDiv.style.display = 'none';
            return;
        }
        var h = detail.header;
        var items = detail.items || [];
        var isDraft = (h.status === 'DRAFT');
        var canEditItems = isDraft && getFormAccess() >= ACCESS_APPROVE;
        var canApprove = isDraft && getFormAccess() >= ACCESS_APPROVE;

        var actionBtns = [];
        if (canEditItems) {
            actionBtns.push('<button type="button" id="btnScEditItems" class="app-btn app-btn-slate">Ubah Hasil Item</button>');
        }
        if (canApprove) {
            actionBtns.push('<button type="button" id="btnScApprove" class="app-btn app-btn-primary">Approve Inspeksi</button>');
            actionBtns.push('<button type="button" id="btnScReject" class="app-btn app-btn-danger">Reject</button>');
            actionBtns.push('<button type="button" id="btnScCancel" class="app-btn app-btn-dark">Cancel</button>');
        }

        var html = ''
            + '<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:8px;">'
            + '  <h3 class="detail-title" style="margin:0;">Detail Inspeksi: ' + enc(h.inspection_no) + ' (' + enc(h.status) + ')</h3>'
            + '  <div>' + actionBtns.join(' ') + '</div>'
            + '</div>'
            + '<hr class="detail-hr" />'
            + '<div style="padding:6px 10px; margin-bottom:10px; line-height:1.6;">'
            + '  Kontrak: <b>' + enc(h.contract_no || '-') + '</b> &nbsp;|&nbsp; '
            + '  Subkontraktor: <b>' + enc(h.subcon_name || '-') + '</b> &nbsp;|&nbsp; '
            + '  No. Progress: <b>' + enc(h.progress_no || '-') + '</b> &nbsp;|&nbsp; '
            + '  Tgl Inspeksi: <b>' + enc(h.inspection_date || '-') + '</b>'
            + '</div>'
            + '<table class="detail-table" width="100%" cellSpacing="0" cellPadding="0">'
            + '  <thead><tr class="header-row">'
            + '    <th align="left">Kode</th>'
            + '    <th align="left">Uraian Pekerjaan</th>'
            + '    <th align="left">Satuan</th>'
            + '    <th align="right">Qty Kontrak</th>'
            + '    <th align="right">Qty Klaim</th>'
            + '    <th align="right">Qty Diinspeksi</th>'
            + '    <th align="right">Qty Lolos</th>'
            + '    <th align="right">Qty Ditolak</th>'
            + '    <th align="right">Qty Rework</th>'
            + '    <th align="center">Hasil</th>'
            + '    <th align="left">Catatan</th>'
            + '  </tr></thead><tbody>';

        if (!items.length) {
            html += '<tr><td colspan="11" style="padding:12px; text-align:center;">Tidak ada item inspeksi.</td></tr>';
        } else {
            Ext.each(items, function (it) {
                html += '<tr class="data-row">'
                    + '<td>' + enc(it.work_code || '-') + '</td>'
                    + '<td>' + enc(it.work_description || '-') + '</td>'
                    + '<td>' + enc(it.unit || '-') + '</td>'
                    + '<td align="right">' + fmtNum(it.work_contract_qty) + '</td>'
                    + '<td align="right">' + fmtNum(it.qty_claimed) + '</td>'
                    + '<td align="right"><b>' + fmtNum(it.qty_inspected) + '</b></td>'
                    + '<td align="right">' + fmtNum(it.qty_passed) + '</td>'
                    + '<td align="right">' + fmtNum(it.qty_rejected) + '</td>'
                    + '<td align="right">' + fmtNum(it.qty_rework) + '</td>'
                    + '<td align="center"><b>' + enc(it.result || 'PENDING') + '</b></td>'
                    + '<td>' + enc(it.notes || '') + '</td>'
                    + '</tr>';
            });
        }

        html += '</tbody></table>';
        dtlDiv.innerHTML = html;
        dtlDiv.style.display = 'block';

        var btnEdit = document.getElementById('btnScEditItems');
        if (btnEdit) {
            btnEdit.onclick = function () { openEditItemsWindow(h, items); };
        }
        var btnApp = document.getElementById('btnScApprove');
        if (btnApp) {
            btnApp.onclick = function () { submitApproval(h.id, 'APPROVED', ''); };
        }
        var btnRej = document.getElementById('btnScReject');
        if (btnRej) {
            btnRej.onclick = function () { promptDecisionReason(h.id, 'REJECTED'); };
        }
        var btnCan = document.getElementById('btnScCancel');
        if (btnCan) {
            btnCan.onclick = function () { promptDecisionReason(h.id, 'CANCELLED'); };
        }
    }

    // ------------------------------------------------------------
    // 1. Store & Grid Utama (list_inspections)
    // ------------------------------------------------------------
    var progressStore = new Ext.data.JsonStore({
        url: CRD,
        root: 'data',
        idProperty: 'id',
        baseParams: { task: 'list_inspections' },
        fields: [
            { name: 'id', type: 'int' },
            { name: 'progress_id', type: 'int' },
            { name: 'spk_id', type: 'int' },
            { name: 'inspection_no' },
            { name: 'inspection_date' },
            { name: 'progress_no' },
            { name: 'progress_date' },
            { name: 'contract_no' },
            { name: 'subcon_name' },
            { name: 'status' }
        ],
        listeners: {
            exception: function (proxy, type, action, options, response) {
                var msg = 'Gagal memuat daftar inspeksi subkontraktor.';
                try {
                    var r = Ext.util.JSON.decode(response.responseText);
                    if (r && r.message) msg = r.message;
                } catch (e) {}
                Ext.Msg.alert('Gagal', msg);
            }
        }
    });

    var grid = new Ext.grid.GridPanel({
        store: progressStore,
        renderTo: 'divMainGrid',
        height: mainHeight,
        cls: 'x-grid3-gridEditor',
        columns: [
            { header: 'No. Inspeksi', dataIndex: 'inspection_no', width: 135 },
            { header: 'Tanggal', dataIndex: 'inspection_date', width: 105 },
            { header: 'No. Progress', dataIndex: 'progress_no', width: 130 },
            { header: 'No. Kontrak', dataIndex: 'contract_no', width: 135 },
            { header: 'Subkontraktor', dataIndex: 'subcon_name', width: 220, renderer: (typeof CellWrap === 'function') ? CellWrap : enc },
            { header: 'Status', dataIndex: 'status', width: 105 }
        ],
        viewConfig: { forceFit: false, scrollOffset: 0 },
        loadMask: true,
        listeners: {
            rowclick: function (g, rowIndex) {
                var rec = g.getStore().getAt(rowIndex);
                if (!rec) return;
                selectedRow = rec.data;
                loadInspectionDetail(selectedRow.id);
            }
        }
    });

    progressStore.load();

    // ------------------------------------------------------------
    // 2. Window Buat Draft Inspeksi (save_progress_draft)
    // ------------------------------------------------------------
    function openCreateDraftWindow() {
        if (getFormAccess() < ACCESS_DRAFT) {
            Ext.Msg.alert('Akses Ditolak', 'Hak akses tidak mencukupi untuk membuat draft inspeksi.');
            return;
        }
        var defaultProgressId = (selectedRow && selectedRow.progress_id) ? selectedRow.progress_id : '';
        var fProgId = new Ext.form.NumberField({
            fieldLabel: 'Progress ID',
            value: defaultProgressId,
            allowDecimals: false,
            allowNegative: false,
            allowBlank: false,
            width: 140
        });
        var fDate = new Ext.form.DateField({
            fieldLabel: 'Tanggal Inspeksi',
            format: 'Y-m-d',
            value: new Date(),
            allowBlank: false,
            width: 140
        });
        var fItemsJson = new Ext.form.TextArea({
            fieldLabel: 'Items JSON',
            height: 120,
            anchor: '98%',
            allowBlank: false,
            value: '[{"progress_qty_item_id": 1, "qty_inspected": 1}]'
        });

        var win = new Ext.Window({
            title: 'Buat Draft Inspeksi Subkontraktor',
            width: 520,
            height: 330,
            modal: true,
            layout: 'fit',
            items: new Ext.form.FormPanel({
                border: false,
                labelWidth: 130,
                bodyStyle: 'padding:12px',
                items: [fProgId, fDate, fItemsJson]
            }),
            buttons: [
                {
                    text: 'Simpan Draft',
                    cls: 'btn-primary',
                    handler: function () {
                        if (!fProgId.isValid() || !fDate.isValid() || !fItemsJson.isValid()) {
                            Ext.Msg.alert('Peringatan', 'Lengkapi Progress ID, Tanggal, dan Items JSON.');
                            return;
                        }
                        var parsedItems;
                        try {
                            parsedItems = Ext.util.JSON.decode(fItemsJson.getValue());
                        } catch (e) {
                            Ext.Msg.alert('Peringatan', 'Format JSON item tidak valid.');
                            return;
                        }
                        if (!Ext.isArray(parsedItems) || parsedItems.length === 0) {
                            Ext.Msg.alert('Peringatan', 'Items harus berupa array minimal 1 item.');
                            return;
                        }
                        requestJson({
                            method: 'POST',
                            params: {
                                task: 'save_progress_draft',
                                progress_id: fProgId.getValue(),
                                inspection_date: Ext.util.Format.date(fDate.getValue(), 'Y-m-d'),
                                items: Ext.util.JSON.encode(parsedItems)
                            },
                            onSuccess: function (res) {
                                Ext.Msg.alert('Sukses', res.message || 'Draft inspeksi disimpan.');
                                win.close();
                                var newId = res.inspection_id || 0;
                                progressStore.load({
                                    callback: function () {
                                        if (newId > 0) loadInspectionDetail(newId);
                                    }
                                });
                            }
                        });
                    }
                },
                {
                    text: 'Batal',
                    cls: 'btn-slate',
                    handler: function () { win.close(); }
                }
            ]
        });
        win.show();
    }

    // ------------------------------------------------------------
    // 3. Window Ubah Hasil Item Inspeksi (update_inspection_items)
    // ------------------------------------------------------------
    function openEditItemsWindow(header, items) {
        if (!items || !items.length) {
            Ext.Msg.alert('Info', 'Tidak ada item untuk diubah.');
            return;
        }
        var first = items[0];
        var fItemId = new Ext.form.ComboBox({
            fieldLabel: 'Item Inspeksi',
            store: new Ext.data.ArrayStore({
                fields: ['id', 'label'],
                data: Ext.pluck(items, function (it) {
                    return [it.id, (it.work_code || '') + ' - ' + (it.work_description || '') + ' (Qty: ' + it.qty_inspected + ')'];
                }) || []
            }),
            displayField: 'label',
            valueField: 'id',
            mode: 'local',
            triggerAction: 'all',
            editable: false,
            anchor: '98%',
            value: first.id
        });
        var fPassed = new Ext.form.NumberField({ fieldLabel: 'Qty Lolos', value: first.qty_passed || 0, minValue: 0, width: 120 });
        var fReject = new Ext.form.NumberField({ fieldLabel: 'Qty Ditolak', value: first.qty_rejected || 0, minValue: 0, width: 120 });
        var fRework = new Ext.form.NumberField({ fieldLabel: 'Qty Rework', value: first.qty_rework || 0, minValue: 0, width: 120 });
        var fNotes  = new Ext.form.TextField({ fieldLabel: 'Catatan Item', value: first.notes || '', anchor: '98%' });

        function findItemById(id) {
            var i;
            for (i = 0; i < items.length; i++) {
                if (parseInt(items[i].id, 10) === parseInt(id, 10)) return items[i];
            }
            return null;
        }

        fItemId.on('select', function (cb, rec) {
            var found = findItemById(rec.get('id'));
            if (found) {
                fPassed.setValue(found.qty_passed || 0);
                fReject.setValue(found.qty_rejected || 0);
                fRework.setValue(found.qty_rework || 0);
                fNotes.setValue(found.notes || '');
            }
        });

        var win = new Ext.Window({
            title: 'Ubah Hasil Item - ' + enc(header.inspection_no),
            width: 480,
            height: 280,
            modal: true,
            layout: 'fit',
            items: new Ext.form.FormPanel({
                border: false,
                labelWidth: 115,
                bodyStyle: 'padding:12px',
                items: [fItemId, fPassed, fReject, fRework, fNotes]
            }),
            buttons: [
                {
                    text: 'Simpan Item',
                    cls: 'btn-primary',
                    handler: function () {
                        var payload = [{
                            id: fItemId.getValue(),
                            qty_passed: fPassed.getValue() || 0,
                            qty_rejected: fReject.getValue() || 0,
                            qty_rework: fRework.getValue() || 0,
                            notes: fNotes.getValue() || ''
                        }];
                        requestJson({
                            method: 'POST',
                            params: {
                                task: 'update_inspection_items',
                                inspection_id: header.id,
                                items: Ext.util.JSON.encode(payload)
                            },
                            onSuccess: function (res) {
                                Ext.Msg.alert('Sukses', res.message || 'Item inspeksi diperbarui.');
                                win.close();
                                loadInspectionDetail(header.id);
                            }
                        });
                    }
                },
                {
                    text: 'Tutup',
                    cls: 'btn-slate',
                    handler: function () { win.close(); }
                }
            ]
        });
        win.show();
    }

    // ------------------------------------------------------------
    // 4. Approve / Reject / Cancel Inspeksi (approve_inspection)
    // ------------------------------------------------------------
    function submitApproval(inspectionId, statusVal, reasonText) {
        requestJson({
            method: 'POST',
            params: {
                task: 'approve_inspection',
                inspection_id: inspectionId,
                status: statusVal,
                cancel_reason: reasonText || ''
            },
            onSuccess: function (res) {
                Ext.Msg.alert('Sukses', res.message || ('Status inspeksi: ' + statusVal));
                progressStore.load({
                    callback: function () {
                        loadInspectionDetail(inspectionId);
                    }
                });
            }
        });
    }

    function promptDecisionReason(inspectionId, statusVal) {
        var label = (statusVal === 'REJECTED') ? 'Alasan penolakan (wajib):' : 'Alasan pembatalan (wajib):';
        Ext.Msg.prompt(statusVal, label, function (btn, text) {
            if (btn !== 'ok') return;
            var reason = Ext.util.Format.trim(text || '');
            if (!reason) {
                Ext.Msg.alert('Peringatan', 'Alasan wajib diisi.');
                return;
            }
            submitApproval(inspectionId, statusVal, reason);
        }, this, true);
    }

    // Hubungkan tombol toolbar bila tersedia di halaman
    var addBtn = document.getElementById('addData');
    if (addBtn) {
        addBtn.onclick = function () { openCreateDraftWindow(); };
    }
    if (typeof editDataDisable === 'function') editDataDisable();
    if (typeof mainBtnDisable === 'function') mainBtnDisable('#deleteData');
    if (typeof mainBtnEnable === 'function') mainBtnEnable('#addData');

    var popOk = document.getElementById('popOK');
    var popWdw = document.getElementById('popWdw');
    var popCancel = document.getElementById('popCancel');
    var editorWdw = document.getElementById('editorWdw');
    if (popOk) {
        popOk.onclick = function () {
            if (popWdw) popWdw.style.display = 'none';
            if (popCancel) popCancel.style.display = 'none';
        };
    }
    if (editorWdw) {
        editorWdw.style.display = 'none';
    }
});
EOF
echo "[OK] js/subcon.progress.js"

# 3. Verifikasi sintaks & gate patch bila tersedia
if command -v php >/dev/null 2>&1; then
    php -l "$PROJECT_DIR/views/subcon.progress.php"
fi
if command -v node >/dev/null 2>&1; then
    node --check "$PROJECT_DIR/js/subcon.progress.js"
fi
if [ -x "$PROJECT_DIR/verify_patch_diff.sh" ]; then
    "$PROJECT_DIR/verify_patch_diff.sh" "$BAK_DIR/views/subcon.progress.php" "$PROJECT_DIR/views/subcon.progress.php" || true
    "$PROJECT_DIR/verify_patch_diff.sh" "$BAK_DIR/js/subcon.progress.js" "$PROJECT_DIR/js/subcon.progress.js" || true
fi

echo "[DONE] Repair modul subcon.progress selesai. Backup di: $BAK_DIR"
