#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="/home/myadmin/proyekgmn-dev"
BAK_DIR="$PROJECT_DIR/tmp_bak/fix_stdgrid_layout_$(date +%Y%m%d_%H%M%S)"
mkdir -p "$BAK_DIR"

cp "$PROJECT_DIR/js/subcon.progress.js" "$BAK_DIR/subcon.progress.js"
echo "[BAK] js/subcon.progress.js"

python3 - "$PROJECT_DIR/js/subcon.progress.js" <<'PYEOF'
import sys

path = sys.argv[1]
with open(path, "r", encoding="utf-8") as f:
    src = f.read()

# Pastikan stdGridPaging selalu tersedia sebelum dipakai membuat grid
std_def = """    var GridBaseClass = (typeof stdGridPaging !== 'undefined')
        ? stdGridPaging
        : ((window && window.stdGridPaging)
            ? window.stdGridPaging
            : Ext.extend(Ext.grid.GridPanel, {
                stripeRows: true,
                width: '100%',
                loadMask: { msg: 'Loading Data ...' },
                viewConfig: { forceFit: true, autoFill: false, scrollOffset: 10 },
                initComponent: function () {
                    this.sm = new Ext.grid.RowSelectionModel({
                        singleSelect: false,
                        listeners: {
                            rowselect: {
                                fn: function (sm, index, record) {
                                    dataRecord = record.data;
                                }
                            }
                        }
                    });
                    this.colModel = new Ext.grid.ColumnModel({
                        columnLines: true,
                        defaults: { menuDisabled: true, resizable: false, sortable: false },
                        columns: this.columns
                    });
                    Ext.grid.GridPanel.superclass.initComponent.call(this);
                }
            }));
    if (typeof window !== 'undefined' && !window.stdGridPaging) {
        window.stdGridPaging = GridBaseClass;
    }
"""

if "var GridBaseClass =" not in src and "Ext.onReady(function () {" in src:
    src = src.replace("Ext.onReady(function () {", "Ext.onReady(function () {\n" + std_def, 1)

# Ganti pemanggilan new stdGridPaging( menjadi new GridBaseClass(
src = src.replace("new stdGridPaging(", "new GridBaseClass(")

# Pastikan lebar grid penuh dan tidak terpotong
src = src.replace("autoWidth: true,", "width: '100%',\n        autoWidth: true,")

with open(path, "w", encoding="utf-8") as f:
    f.write(src)
PYEOF

if command -v node >/dev/null 2>&1; then
    node --check "$PROJECT_DIR/js/subcon.progress.js"
    echo "[OK] node --check lulus"
fi

echo "[DONE] Backup di: $BAK_DIR"
