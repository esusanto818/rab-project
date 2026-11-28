#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="/home/myadmin/proyekgmn-dev"
BAK_DIR="$PROJECT_DIR/tmp_bak/cleanup_view_js_crd_$(date +%Y%m%d_%H%M%S)"
mkdir -p "$BAK_DIR"

backup_file() {
    local rel="$1"
    local src="$PROJECT_DIR/$rel"
    if [ -f "$src" ]; then
        mkdir -p "$BAK_DIR/$(dirname "$rel")"
        cp "$src" "$BAK_DIR/$rel"
        echo "[BAK] $rel"
    fi
}

backup_file "views/subcon.progress.php"
backup_file "js/subcon.progress.js"
backup_file "php-crud/subcon.progressCRD.php"

# 1. Rapikan views/subcon.progress.php
cat <<'EOF' > "$PROJECT_DIR/views/subcon.progress.php"
<?php
/*
 * Document     : views/subcon.progress.php
 * Description  : View modul Progress Subkontraktor (selaras dengan pola modul Progress Proyek).
 * Related      : js/subcon.progress.js, php-crud/subcon.progressCRD.php
 */
require_once __DIR__ . '/../php-func/user.valid.php';

$isRouter = (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'router.php');
if (!$isRouter && !defined('MANY_TEMPLATE_ICN_INCLUDED')) {
    define('MANY_TEMPLATE_ICN_INCLUDED', true);
    if (file_exists(__DIR__ . '/../includes/many-template-icn.php')) {
        include_once __DIR__ . '/../includes/many-template-icn.php';
    }
}

$baseUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') . '/' : '../';
$formAccess = intval($_SESSION['FormAccess'] ?? 0);
$linkMenu = $_SESSION['linkMenu'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title id="page-title">PROGRESS SUBKONTRAKTOR</title>
    <link rel="stylesheet" type="text/css" href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>ext-3.4.1/resources/css/ext-all.css" />
    <link rel="stylesheet" type="text/css" href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>css/app-theme.css" />
</head>
<body>
    <div id="divMainGrid"></div>

    <script type="text/javascript">
        window.APP_BASE_URL = <?php echo json_encode($baseUrl); ?>;
        window.formAccess = <?php echo json_encode($formAccess); ?>;
    </script>
    <script type="text/javascript" src="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>js/subcon.progress.js"></script>
    <script type="text/javascript">
        var menuEl = document.getElementById('menu');
        if (menuEl) {
            menuEl.innerHTML = <?php echo json_encode($linkMenu); ?>;
        }
        var hdrEl = document.getElementById('mainHeaderText');
        if (hdrEl) {
            hdrEl.innerHTML = "Progress <em>Subkontraktor</em>";
        }
    </script>
</body>
</html>
EOF
echo "[OK] views/subcon.progress.php"

# 2. Rapikan js/subcon.progress.js
cat <<'EOF' > "$PROJECT_DIR/js/subcon.progress.js"
/*
 * Document     : js/subcon.progress.js
 * Description  : Modul Prestasi & Inspeksi Subkontraktor (pola standar ExtJS selaras project.progress.js).
 * Backend      : php-crud/subcon.progressCRD.php
 */
Ext.onReady(function () {
    Ext.QuickTips.init();

    var hdrEl = document.getElementById("mainHeaderText");
    if (hdrEl) {
        hdrEl.innerHTML = "Progress <em>Subkontraktor</em>";
    }

    var APP_BASE_URL = (typeof window.APP_BASE_URL !== 'undefined' && window.APP_BASE_URL)
        ? String(window.APP_BASE_URL)
        : '../';
    if (APP_BASE_URL.charAt(APP_BASE_URL.length - 1) !== '/') {
        APP_BASE_URL += '/';
    }
    var CRD = APP_BASE_URL + 'php-crud/subcon.progressCRD.php';

    var ACCESS_DRAFT = 2;
    var ACCESS_APPROVE = 3;

    var selectedRecord = null;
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

    if (typeof CellWrap === 'undefined') {
        var CellWrap = function (val) {
            return '<div style="white-space:normal;word-wrap:break-word;">' + enc(val) + '</div>';
        };
    }

    function setBtnDisabled(idOrSel, disabled) {
        var el = null;
        if (typeof idOrSel === 'string') {
            el = (idOrSel.charAt(0) === '#' || idOrSel.charAt(0) === '.')
                ? document.querySelector(idOrSel)
                : document.getElementById(idOrSel);
        } else {
            el = idOrSel;
        }
        if (!el) return;
        el.disabled = !!disabled;
        if (el.classList) {
            if (disabled) el.classList.add('disabled');
            else el.classList.remove('disabled');
        }
    }

    function ajax(params, onOk, onFail, method) {
        Ext.Ajax.request({
            url: CRD,
            method: method || 'POST',
            params: params || {},
            success: function (response) {
                var res;
                try {
                    res = Ext.util.JSON.decode(response.responseText);
                } catch (e) {
                    Ext.Msg.alert('Gagal', 'Respons server tidak valid (cek error_log PHP).');
                    return;
                }
                if (onOk) onOk(res);
            },
            failure: function () {
                if (onFail) onFail();
                else Ext.Msg.alert('Gagal', 'Gagal menghubungi server.');
            }
        });
    }

    // ------------------------------------------------------------
    // 0. Panel detail di bawah grid utama
    // ------------------------------------------------------------
    var gridContainer = document.getElementById('divMainGrid');
    var totalHeight = (gridContainer && typeof maxGridHeight === 'function')
        ? maxGridHeight(gridContainer)
        : 580;
    var mainHeight = Math.max(240, Math.round(totalHeight * 0.5));
    var detailMaxH = Math.max(200, totalHeight - mainHeight - 28);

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
        ajax({ task: 'load_inspection', id: inspectionId }, function (res) {
            if (!res || !res.success) {
                dtlDiv.innerHTML = '<div style="padding:10px">' + enc((res && res.message) || 'Gagal memuat detail inspeksi.') + '</div>';
                dtlDiv.style.display = 'block';
                return;
            }
            currentDetail = res.data || null;
            renderDetailPanel(currentDetail);
        }, function () {
            dtlDiv.innerHTML = '<div style="padding:10px">Gagal menghubungi server.</div>';
            dtlDiv.style.display = 'block';
        }, 'GET');
    }

    function renderDetailPanel(detail) {
        if (!detail || !detail.header) {
            dtlDiv.style.display = 'none';
            return;
        }
        var h = detail.header;
        var items = detail.items || [];
        var isDraft = (h.status === 'DRAFT');
        var canApprove = isDraft && getFormAccess() >= ACCESS_APPROVE;

        var actionBtns = [];
        if (canApprove) {
            actionBtns.push('<button type="button" id="btnScApprove" class="app-btn app-btn-primary">Approve Inspeksi</button>');
            actionBtns.push('<button type="button" id="btnScReject" class="app-btn app-btn-danger">Reject</button>');
            actionBtns.push('<button type="button" id="btnScCancel" class="app-btn app-btn-dark">Cancel</button>');
        }

        var html = ''
            + '<h3 class="detail-title">Detail Inspeksi: ' + enc(h.inspection_no || '-') + ' <span>(' + enc(h.status || '-') + ')</span></h3>'
            + '<hr class="detail-hr" />'
            + '<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; padding:6px 10px; margin-bottom:10px; line-height:1.6;">'
            + '  <div>'
            + '    Kontrak: <b>' + enc(h.contract_no || '-') + '</b> &nbsp;|&nbsp; '
            + '    Subkontraktor: <b>' + enc(h.subcon_name || '-') + '</b> &nbsp;|&nbsp; '
            + '    No. Progress: <b>' + enc(h.progress_no || '-') + '</b> &nbsp;|&nbsp; '
            + '    Tgl Inspeksi: <b>' + enc(h.inspection_date || '-') + '</b>'
            + '  </div>'
            + '  <div>' + actionBtns.join(' ') + '</div>'
            + '</div>'
            + '<table class="detail-table" width="100%" cellSpacing="0" cellPadding="0"><thead><tr class="header-row">'
            + '<th align="left">Kode</th><th align="left">Uraian Pekerjaan</th><th align="left">Satuan</th>'
            + '<th align="right">Qty Kontrak</th><th align="right">Qty Klaim</th><th align="right">Qty Diinspeksi</th>'
            + '<th align="right">Qty Lolos</th><th align="right">Qty Ditolak</th><th align="right">Qty Rework</th>'
            + '<th align="center">Hasil</th><th align="left">Catatan</th></tr></thead><tbody>';

        if (!items.length) {
            html += '<tr><td colspan="11" style="padding:12px; text-align:center;">Tidak ada item inspeksi.</td></tr>';
        } else {
            Ext.each(items, function (it) {
                html += '<tr class="data-row">'
                    + '<td align="left">' + enc(it.work_code || '-') + '</td>'
                    + '<td align="left">' + enc(it.work_description || '-') + '</td>'
                    + '<td align="left">' + enc(it.unit || '-') + '</td>'
                    + '<td align="right">' + fmtNum(it.work_contract_qty) + '</td>'
                    + '<td align="right">' + fmtNum(it.qty_claimed) + '</td>'
                    + '<td align="right">' + fmtNum(it.qty_inspected) + '</td>'
                    + '<td align="right"><b>' + fmtNum(it.qty_passed) + '</b></td>'
                    + '<td align="right">' + fmtNum(it.qty_rejected) + '</td>'
                    + '<td align="right">' + fmtNum(it.qty_rework) + '</td>'
                    + '<td align="center"><b>' + enc(it.result || '-') + '</b></td>'
                    + '<td align="left">' + enc(it.notes || '') + '</td>'
                    + '</tr>';
            });
        }
        html += '</tbody></table>';
        dtlDiv.innerHTML = html;
        dtlDiv.style.display = 'block';

        var btnApprove = document.getElementById('btnScApprove');
        if (btnApprove) {
            btnApprove.onclick = function () { decideInspection(h.id, 'approve'); };
        }
        var btnReject = document.getElementById('btnScReject');
        if (btnReject) {
            btnReject.onclick = function () { decideInspection(h.id, 'reject'); };
        }
        var btnCancel = document.getElementById('btnScCancel');
        if (btnCancel) {
            btnCancel.onclick = function () { decideInspection(h.id, 'cancel'); };
        }
    }

    // ------------------------------------------------------------
    // 1. Store & grid utama
    // ------------------------------------------------------------
    var inspFields = [
        { name: 'id', type: 'int' },
        { name: 'inspection_no' },
        { name: 'inspection_date' },
        { name: 'progress_id', type: 'int' },
        { name: 'progress_no' },
        { name: 'contract_no' },
        { name: 'subcon_name' },
        { name: 'status' }
    ];

    var mainDs = new Ext.data.Store({
        url: CRD,
        baseParams: { task: 'list_inspections' },
        reader: new Ext.data.JsonReader({ root: 'data', totalProperty: 'totalCount' }, inspFields),
        listeners: {
            exception: function (proxy, type, action, options, response) {
                var msg = 'Gagal memuat data inspeksi subkontraktor.';
                try {
                    var r = Ext.util.JSON.decode(response.responseText);
                    if (r && r.message) msg = r.message;
                } catch (e) {}
                Ext.Msg.alert('Gagal', msg);
            }
        }
    });
    mainDs.load();

    new Ext.grid.GridPanel({
        store: mainDs,
        renderTo: 'divMainGrid',
        height: mainHeight,
        autoWidth: true,
        viewConfig: { forceFit: true },
        loadMask: true,
        columns: [
            { header: 'No. Inspeksi', dataIndex: 'inspection_no', width: 140, renderer: CellWrap },
            { header: 'Tanggal', dataIndex: 'inspection_date', width: 95, align: 'center' },
            { header: 'No. Progress', dataIndex: 'progress_no', width: 130, renderer: CellWrap },
            { header: 'No. Kontrak', dataIndex: 'contract_no', width: 140, renderer: CellWrap },
            { header: 'Subkontraktor', dataIndex: 'subcon_name', width: 180, renderer: CellWrap },
            { header: 'Status', dataIndex: 'status', width: 100, align: 'center', renderer: function (v) { return '<b>' + enc(v || '-') + '</b>'; } }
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

    setBtnDisabled('#editData', true);
    setBtnDisabled('#deleteData', true);
    setBtnDisabled('#addData', false);

    function refreshAll(inspectionId) {
        mainDs.load({
            callback: function () {
                if (inspectionId) {
                    var idx = mainDs.findBy(function (r) { return r.get('id') === inspectionId; });
                    if (idx >= 0) {
                        selectedRecord = mainDs.getAt(idx).data;
                        loadInspectionDetail(inspectionId);
                        return;
                    }
                }
                selectedRecord = null;
                dtlDiv.style.display = 'none';
            }
        });
    }

    // ------------------------------------------------------------
    // 2. Form draft inspeksi & keputusan approval
    // ------------------------------------------------------------
    function openDraftWindow() {
        var fProgressId = new Ext.form.NumberField({
            fieldLabel: 'Progress ID',
            allowDecimals: false,
            allowNegative: false,
            allowBlank: false,
            width: 150
        });
        var fDate = new Ext.form.DateField({
            fieldLabel: 'Tanggal Inspeksi',
            format: 'Y-m-d',
            value: new Date(),
            allowBlank: false,
            width: 150
        });
        var fItemsJson = new Ext.form.TextArea({
            fieldLabel: 'Items JSON',
            anchor: '98%',
            height: 120,
            emptyText: '[{"progress_qty_item_id": 1, "qty_inspected": 1, "qty_passed": 1, "qty_rejected": 0, "qty_rework": 0, "result": "PASSED"}]'
        });

        var win = new Ext.Window({
            title: 'Buat Draft Inspeksi Subkontraktor',
            width: 540,
            autoHeight: true,
            modal: true,
            layout: 'fit',
            cls: 'whDarkWin',
            buttonAlign: 'right',
            items: new Ext.form.FormPanel({
                border: false,
                labelWidth: 130,
                bodyStyle: 'padding:12px;',
                items: [fProgressId, fDate, fItemsJson]
            }),
            buttons: [
                {
                    text: 'Simpan Draft',
                    handler: function () {
                        if (!fProgressId.isValid() || !fDate.isValid()) {
                            Ext.Msg.alert('Peringatan', 'Lengkapi Progress ID dan Tanggal Inspeksi.');
                            return;
                        }
                        var rawJson = Ext.util.Format.trim(fItemsJson.getValue() || '');
                        if (!rawJson) {
                            Ext.Msg.alert('Peringatan', 'Items JSON wajib diisi.');
                            return;
                        }
                        try {
                            var parsed = Ext.util.JSON.decode(rawJson);
                            if (!Ext.isArray(parsed) || !parsed.length) {
                                Ext.Msg.alert('Peringatan', 'Items JSON harus berupa array item yang valid.');
                                return;
                            }
                        } catch (e) {
                            Ext.Msg.alert('Peringatan', 'Format Items JSON tidak valid.');
                            return;
                        }

                        ajax({
                            task: 'save_progress_draft',
                            progress_id: fProgressId.getValue(),
                            inspection_date: fDate.getValue().format('Y-m-d'),
                            items: rawJson
                        }, function (res) {
                            Ext.Msg.alert(res.success ? 'Sukses' : 'Gagal', res.message || '');
                            if (res && res.success) {
                                win.close();
                                refreshAll(res.data && res.data.id ? parseInt(res.data.id, 10) : null);
                            }
                        });
                    }
                },
                {
                    text: 'Batal',
                    handler: function () { win.close(); }
                }
            ]
        });
        win.show();
    }

    var addBtn = document.getElementById('addData');
    if (addBtn) {
        addBtn.onclick = function () {
            if (getFormAccess() < ACCESS_DRAFT) {
                Ext.Msg.alert('Akses Ditolak', 'Anda tidak memiliki hak akses untuk membuat draft inspeksi.');
                return;
            }
            openDraftWindow();
        };
    }

    function decideInspection(inspectionId, actionName) {
        if (getFormAccess() < ACCESS_APPROVE) {
            Ext.Msg.alert('Akses Ditolak', 'Anda tidak memiliki hak akses untuk memproses inspeksi ini.');
            return;
        }
        var labelMap = {
            approve: 'Setujui (Approve) inspeksi ini?',
            reject: 'Tolak (Reject) inspeksi ini?',
            cancel: 'Batalkan (Cancel) inspeksi ini?'
        };
        Ext.Msg.confirm('Konfirmasi Inspeksi', labelMap[actionName] || 'Proses inspeksi ini?', function (btn) {
            if (btn !== 'yes') return;
            ajax({
                task: 'approve_inspection',
                id: inspectionId,
                decision: actionName
            }, function (res) {
                Ext.Msg.alert(res.success ? 'Sukses' : 'Gagal', res.message || '');
                if (res && res.success) {
                    refreshAll(inspectionId);
                }
            });
        });
    }

    var popOk = document.getElementById('popOK');
    if (popOk) {
        popOk.onclick = function () {
            var popWdw = document.getElementById('popWdw');
            if (popWdw) popWdw.style.display = 'none';
            var popCancel = document.getElementById('popCancel');
            if (popCancel) popCancel.style.display = 'none';
        };
    }
    var editorWdw = document.getElementById('editorWdw');
    if (editorWdw) {
        editorWdw.style.display = 'none';
    }
});
EOF
echo "[OK] js/subcon.progress.js"

# 3. Rapikan php-crud/subcon.progressCRD.php
cat <<'EOF' > "$PROJECT_DIR/php-crud/subcon.progressCRD.php"
<?php
/*
 * Document     : php-crud/subcon.progressCRD.php
 * Description  : Backend CRUD & Approval inspeksi prestasi subkontraktor.
 */
require_once __DIR__ . '/../php-func/user.valid.php';
require_once __DIR__ . '/../php-func/function.all.php';
require_once __DIR__ . '/../php-class/crudClass.php';

header('Content-Type: application/json; charset=utf-8');

function sc_respond($payload, $httpCode = 200) {
    if ($httpCode !== 200) {
        http_response_code($httpCode);
    }
    echo json_encode($payload);
    exit;
}

if (empty($_SESSION['user_id'])) {
    sc_respond(['success' => false, 'message' => 'Sesi berakhir, silakan login ulang.'], 401);
}

$task = $_REQUEST['task'] ?? '';
$db = new crud();
$userId = (int)$_SESSION['user_id'];
$formAccess = (int)($_SESSION['FormAccess'] ?? 0);

$scRequiredAccess = [
    'list_inspections'      => 1,
    'load_inspection'       => 1,
    'save_progress_draft'   => 2,
    'update_inspection_items' => 3,
    'approve_inspection'    => 3,
];

if (isset($scRequiredAccess[$task]) && $formAccess < $scRequiredAccess[$task]) {
    sc_respond(['success' => false, 'message' => 'Hak akses tidak mencukupi untuk operasi inspeksi ini.'], 403);
}

try {
    switch ($task) {
        case 'list_inspections':
            $spk_id = (int)($_REQUEST['spk_id'] ?? 0);
            $progress_id = (int)($_REQUEST['progress_id'] ?? 0);
            $status = trim((string)($_REQUEST['status'] ?? ''));

            $where = [];
            $params = [];
            if ($spk_id > 0) {
                $where[] = "sc.spk_id = :spk_id";
                $params[':spk_id'] = $spk_id;
            }
            if ($progress_id > 0) {
                $where[] = "si.progress_id = :progress_id";
                $params[':progress_id'] = $progress_id;
            }
            if ($status !== '') {
                $where[] = "si.status = :status";
                $params[':status'] = $status;
            }
            $whereSql = !empty($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

            $st = $db->prepare("
                SELECT si.*, sc.spk_id, sp.ref_no AS progress_no, sp.progress_date,
                       sc.spk_no AS contract_no, s.name AS subcon_name
                FROM subcon_inspections si
                JOIN subcon_progress sp ON sp.id = si.progress_id
                JOIN subcon_contracts sc ON sc.id = sp.contract_id
                JOIN subcontractors s ON s.id = sc.subcontractor_id
                {$whereSql}
                ORDER BY si.inspection_date DESC, si.id DESC
            ");
            $st->execute($params);
            $rows = $st->fetchAll(PDO::FETCH_ASSOC);
            sc_respond(['success' => true, 'data' => $rows, 'totalCount' => count($rows)]);

        case 'load_inspection':
            $inspection_id = (int)($_REQUEST['id'] ?? 0);
            if ($inspection_id <= 0) {
                sc_respond(['success' => false, 'message' => 'ID inspeksi tidak valid.']);
            }

            $stHdr = $db->prepare("
                SELECT si.*, sc.spk_id, sp.ref_no AS progress_no, sp.progress_date,
                       sc.spk_no AS contract_no, sc.contract_value, s.name AS subcon_name
                FROM subcon_inspections si
                JOIN subcon_progress sp ON sp.id = si.progress_id
                JOIN subcon_contracts sc ON sc.id = sp.contract_id
                JOIN subcontractors s ON s.id = sc.subcontractor_id
                WHERE si.id = :id
            ");
            $stHdr->execute([':id' => $inspection_id]);
            $hdr = $stHdr->fetch(PDO::FETCH_ASSOC);

            if (!$hdr) {
                sc_respond(['success' => false, 'message' => 'Data inspeksi tidak ditemukan.']);
            }

            $stDtl = $db->prepare("
                SELECT sii.*,
                       spqi.qty_claimed, spqi.unit_price_snapshot, spqi.amount_claimed,
                       swi.work_code, swi.description AS work_description, swi.unit,
                       swi.contract_qty AS work_contract_qty
                FROM subcon_inspection_items sii
                JOIN subcon_progress_qty_items spqi ON spqi.id = sii.progress_qty_item_id
                JOIN spk_work_items swi ON swi.id = spqi.work_item_id
                WHERE sii.inspection_id = :id
                ORDER BY sii.id ASC
            ");
            $stDtl->execute([':id' => $inspection_id]);
            $dtl = $stDtl->fetchAll(PDO::FETCH_ASSOC);

            sc_respond(['success' => true, 'data' => ['header' => $hdr, 'items' => $dtl]]);

        case 'save_progress_draft':
            $progress_id = (int)($_POST['progress_id'] ?? 0);
            $inspection_date = trim((string)($_POST['inspection_date'] ?? date('Y-m-d')));
            $itemsRaw = $_POST['items'] ?? '[]';
            $items = is_array($itemsRaw) ? $itemsRaw : json_decode((string)$itemsRaw, true);

            if ($progress_id <= 0 || !is_array($items) || empty($items)) {
                sc_respond(['success' => false, 'message' => 'Progress ID dan daftar item wajib diisi.']);
            }

            $db->beginTransaction();
            try {
                foreach ($items as $item) {
                    $pqii = (int)($item['progress_qty_item_id'] ?? 0);
                    $qi = (float)($item['qty_inspected'] ?? 0);
                    if ($pqii <= 0) {
                        continue;
                    }

                    $stCheck = $db->prepare("
                        SELECT swi.contract_qty,
                               (SELECT COALESCE(SUM(sii.qty_passed), 0)
                                FROM subcon_inspection_items sii
                                JOIN subcon_inspections si ON si.id = sii.inspection_id
                                WHERE sii.progress_qty_item_id = :pqii AND si.status = 'APPROVED') AS approved_qty
                        FROM subcon_progress_qty_items spqi
                        JOIN spk_work_items swi ON swi.id = spqi.work_item_id
                        WHERE spqi.id = :pqii
                    ");
                    $stCheck->execute([':pqii' => $pqii]);
                    $res = $stCheck->fetch(PDO::FETCH_ASSOC);

                    if (!$res) {
                        throw new Exception("Data work item tidak ditemukan untuk klaim.");
                    }
                    if (((float)$res['approved_qty'] + $qi) > (float)$res['contract_qty']) {
                        throw new Exception("Klaim melebihi kontrak! Kontrak: {$res['contract_qty']}, Ter-approve: {$res['approved_qty']}, Klaim ini: {$qi}");
                    }
                }

                $inspection_no = 'INS-' . date('Ymd') . '-' . str_pad((string)mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
                $stIns = $db->prepare("
                    INSERT INTO subcon_inspections (inspection_no, progress_id, inspection_date, status, created_by, created_at)
                    VALUES (:inspection_no, :progress_id, :inspection_date, 'DRAFT', :user_id, NOW())
                ");
                $stIns->execute([
                    ':inspection_no' => $inspection_no,
                    ':progress_id' => $progress_id,
                    ':inspection_date' => $inspection_date,
                    ':user_id' => $userId,
                ]);
                $newId = (int)$db->lastInsertId();

                $stItem = $db->prepare("
                    INSERT INTO subcon_inspection_items
                        (inspection_id, progress_qty_item_id, qty_inspected, qty_passed, qty_rejected, qty_rework, result, notes)
                    VALUES
                        (:inspection_id, :pqii, :qty_inspected, :qty_passed, :qty_rejected, :qty_rework, :result, :notes)
                ");
                foreach ($items as $item) {
                    $pqii = (int)($item['progress_qty_item_id'] ?? 0);
                    if ($pqii <= 0) {
                        continue;
                    }
                    $qtyInspected = (float)($item['qty_inspected'] ?? 0);
                    $qtyPassed = isset($item['qty_passed']) ? (float)$item['qty_passed'] : $qtyInspected;
                    $qtyRejected = (float)($item['qty_rejected'] ?? 0);
                    $qtyRework = (float)($item['qty_rework'] ?? 0);
                    $result = trim((string)($item['result'] ?? ($qtyRejected > 0 ? 'PARTIAL' : 'PASSED')));
                    $notes = trim((string)($item['notes'] ?? ''));

                    $stItem->execute([
                        ':inspection_id' => $newId,
                        ':pqii' => $pqii,
                        ':qty_inspected' => $qtyInspected,
                        ':qty_passed' => $qtyPassed,
                        ':qty_rejected' => $qtyRejected,
                        ':qty_rework' => $qtyRework,
                        ':result' => $result,
                        ':notes' => $notes,
                    ]);
                }

                $db->commit();
                sc_respond([
                    'success' => true,
                    'message' => "Draft inspeksi {$inspection_no} berhasil disimpan.",
                    'data' => ['id' => $newId, 'inspection_no' => $inspection_no]
                ]);
            } catch (Exception $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                sc_respond(['success' => false, 'message' => $e->getMessage()]);
            }

        case 'approve_inspection':
            $id = (int)($_POST['id'] ?? 0);
            $decision = strtolower(trim((string)($_POST['decision'] ?? 'approve')));
            $statusMap = [
                'approve' => 'APPROVED',
                'approved' => 'APPROVED',
                'reject' => 'REJECTED',
                'rejected' => 'REJECTED',
                'cancel' => 'CANCELLED',
                'cancelled' => 'CANCELLED',
            ];
            $nextStatus = $statusMap[$decision] ?? '';
            if ($id <= 0 || $nextStatus === '') {
                sc_respond(['success' => false, 'message' => 'Parameter keputusan inspeksi tidak valid.']);
            }

            $stUpd = $db->prepare("
                UPDATE subcon_inspections
                SET status = :status, updated_by = :user_id, updated_at = NOW()
                WHERE id = :id
            ");
            $stUpd->execute([
                ':status' => $nextStatus,
                ':user_id' => $userId,
                ':id' => $id,
            ]);
            sc_respond(['success' => true, 'message' => "Status inspeksi diperbarui menjadi {$nextStatus}."]);

        default:
            sc_respond(['success' => false, 'message' => "Task '{$task}' tidak dikenali."]);
    }
} catch (Throwable $e) {
    if ($db && $db->inTransaction()) {
        $db->rollBack();
    }
    error_log('subcon.progressCRD.php error: ' . $e->getMessage());
    sc_respond(['success' => false, 'message' => 'Terjadi kesalahan pada server.'], 500);
}
EOF
echo "[OK] php-crud/subcon.progressCRD.php"

if command -v php >/dev/null 2>&1; then
    php -l "$PROJECT_DIR/views/subcon.progress.php"
    php -l "$PROJECT_DIR/php-crud/subcon.progressCRD.php"
fi
if command -v node >/dev/null 2>&1; then
    node --check "$PROJECT_DIR/js/subcon.progress.js"
    echo "[OK] node --check lulus"
fi

echo "[DONE] Semua file dirapikan. Backup di: $BAK_DIR"
