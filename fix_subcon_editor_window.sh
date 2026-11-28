#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="/home/myadmin/proyekgmn-dev"
BAK_DIR="$PROJECT_DIR/tmp_bak/fix_editor_win_$(date +%Y%m%d_%H%M%S)"
mkdir -p "$BAK_DIR"

cp "$PROJECT_DIR/js/subcon.progress.js" "$BAK_DIR/subcon.progress.js"
echo "[BAK] js/subcon.progress.js"

python3 - "$PROJECT_DIR/js/subcon.progress.js" <<'PYEOF'
import re, sys

path = sys.argv[1]
with open(path, "r", encoding="utf-8") as f:
    src = f.read()

start_marker = "    function openDraftWindow() {"
end_marker = "    var addBtn = document.getElementById('addData');"

s_idx = src.find(start_marker)
e_idx = src.find(end_marker)

if s_idx == -1 or e_idx == -1:
    print("[ERR] Blok openDraftWindow tidak ditemukan.")
    sys.exit(1)

new_fn = """    function openDraftWindow() {
        var fProgressId = new Ext.form.NumberField({
            fieldLabel: 'Progress ID',
            allowDecimals: false,
            allowNegative: false,
            allowBlank: false,
            width: 160
        });
        var fDate = new Ext.form.DateField({
            fieldLabel: 'Tanggal Inspeksi',
            format: 'Y-m-d',
            value: new Date(),
            allowBlank: false,
            width: 160
        });
        var fItemsJson = new Ext.form.TextArea({
            fieldLabel: 'Items JSON',
            anchor: '98%',
            height: 140,
            emptyText: '[{"progress_qty_item_id": 1, "qty_inspected": 1, "qty_passed": 1, "qty_rejected": 0, "qty_rework": 0, "result": "PASSED"}]'
        });

        var formPanel = new Ext.form.FormPanel({
            border: false,
            autoScroll: true,
            labelWidth: 135,
            labelStyle: 'color:#e2e8f0;font-weight:500;',
            bodyStyle: 'padding:14px;background:#1e242b;color:#f1f5f9;',
            items: [fProgressId, fDate, fItemsJson]
        });

        var win = new Ext.Window({
            title: 'Buat Draft Inspeksi Subkontraktor',
            width: 560,
            height: 430,
            minWidth: 480,
            minHeight: 400,
            modal: true,
            layout: 'fit',
            cls: 'whDarkWin',
            buttonAlign: 'right',
            items: formPanel,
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
        win.center();
    }

"""

updated = src[:s_idx] + new_fn + src[e_idx:]
with open(path, "w", encoding="utf-8") as f:
    f.write(updated)
PYEOF

if command -v node >/dev/null 2>&1; then
    node --check "$PROJECT_DIR/js/subcon.progress.js"
    echo "[OK] node --check lulus"
fi

echo "[DONE] Backup di: $BAK_DIR"
