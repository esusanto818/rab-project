import re

def update_rab_js(file_path):
    with open(file_path, 'r') as f:
        content = f.read()

    # 1. Tambahkan pengecekan status RAB 'CLOSED' atau 'LOCKED' di rowclick main grid
    # Mencari rowclick handler
    pattern_rowclick = r"(rowclick: function \(grid, rowIndex\) \{[\s\S]*?)(if \(rec\) \{ dataRecord = rec\.data;)"

    def replacement_rowclick(match):
        prefix = match.group(1)
        original = match.group(2)
        # Menambahkan pengecekan status
        new_logic = f"""
                var status = rec.get('rab_status');
                var isClosed = (status === 'CLOSED' || status === 'LOCKED');
                if (isClosed) {{
                    document.getElementById('editData').disabled = true;
                    // Tampilkan banner
                    var banner = document.getElementById('statusBanner');
                    if (!banner) {{
                        banner = document.createElement('div');
                        banner.id = 'statusBanner';
                        banner.style.cssText = 'padding:10px; background:#f87171; color:#fff; text-align:center; font-weight:bold; margin-bottom:10px;';
                        document.getElementById('divMainGrid').parentNode.insertBefore(banner, document.getElementById('divMainGrid'));
                    }}
                    banner.innerHTML = 'Status RAB: ' + status + ' (Mode Baca Saja)';
                }} else {{
                    if (document.getElementById('statusBanner')) document.getElementById('statusBanner').style.display = 'none';
                    document.getElementById('editData').disabled = false;
                }}
                {original}
        """
        return prefix + new_logic

    content = re.sub(pattern_rowclick, replacement_rowclick, content)

    # 2. Update fungsi saveEdit untuk validasi qty <= 0 dan harga < 0
    pattern_save_edit = r"(document\.getElementById\('saveEdit'\)\.onclick = function \(\) \{[\s\S]*?)(rabItemDs\.each\(function \(r\) \{)"

    def replacement_save_edit(match):
        prefix = match.group(1)
        original = match.group(2)
        validation_logic = """
            var hasInvalidValue = false;
            rabItemDs.each(function (r) {
                var qty = parseFloat(r.get('budget_qty')) || 0;
                var price = parseFloat(r.get('unit_price')) || 0;
                var src = r.get('material_source') || 'COMPANY';
                // Jika bukan Client Supplied, harga harus >= 0. Jika Client Supplied, harga bisa 0.
                if (qty <= 0 || (price < 0 && src !== 'CLIENT_SUPPLIED')) {
                    hasInvalidValue = true;
                }
            });
            if (hasInvalidValue) {
                Ext.Msg.alert('Peringatan', 'QTY harus > 0 dan Harga Satuan tidak boleh negatif (kecuali Client-Supplied).');
                return;
            }
        """
        return prefix + validation_logic + original

    content = re.sub(pattern_save_edit, replacement_save_edit, content)

    # 3. Update myNumberField untuk QTY dan Harga
    # QTY field (baris 340)
    content = content.replace("editor: new myNumberField({ decimalPrecision: 4 })", "editor: new myNumberField({ decimalPrecision: 4, allowNegative: false, minValue: 0 })")
    # Harga field (baris 345)
    content = content.replace("editor: new myNumberField({ decimalPrecision: 2 })", "editor: new myNumberField({ decimalPrecision: 2, allowNegative: false, minValue: 0 })")

    with open(file_path, 'w') as f:
        f.write(content)

update_rab_js('/home/myadmin/proyekgmn-dev/js/rab.js')
