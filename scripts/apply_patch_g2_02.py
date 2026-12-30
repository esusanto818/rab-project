import sys

file_path = 'php-crud/whrcvCRD.php'
with open(file_path, 'r') as f:
    content = f.read()

# Tambahkan fungsi validasi periode (dummy atau call existing)
# Karena fungsi ini biasanya ada di include/function.all.php, kita gunakan pengecekan standar.
# G2-02 Patch: Transaction wrap (sudah ada), ROW LOCKING pada grn_dtl (sudah ada),
# Validasi Sisa (sudah ada), dan pengecekan periode (tambah).

# Kita sisipkan pengecekan periode di awal block create
check_period = """
            // [G2-02] Validasi Periode Akuntansi
            if (function_exists('po_period_open') && !po_period_open($db, $received_date)) {
                throw new Exception('Periode akuntansi untuk tanggal ' . $received_date . ' sudah ditutup.');
            }
"""

# Lokasi penyisipan: sebelum $db->beginTransaction()
insert_pos = content.find('$db->beginTransaction();')
new_content = content[:insert_pos] + check_period + content[insert_pos:]

with open(file_path, 'w') as f:
    f.write(new_content)
