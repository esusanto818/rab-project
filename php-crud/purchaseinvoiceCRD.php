<?php
/* Document      : purchaseinvoiceCRD.php
   Description   : Backend CRUD untuk Purchase Invoice
   [FIX] - Tambah pengecekan koneksi DB eksplisit + fallback pesan error
           supaya tidak pernah tampil pesan kosong ke frontend.
         - JOIN supplier diperbaiki: m_suppliers (bukan clients), sesuai FK asli.
         - purchase_invoice_dtl: nama kolom diperbaiki ke invoice_hdr_id /
           grn_hdr_id (sesuai skema asli, sebelumnya invoice_id / grn_dtl_id
           yang TIDAK ADA di tabel -> selalu gagal saat detail dibaca/disimpan).
         - read_invoice_detail: karena grn_hdr_id mengarah ke grn_hdr (level
           dokumen, bukan level item), di-JOIN + GROUP BY ke grn_dtl supaya
           qty/harga/nama item tetap bisa ditampilkan. */

session_start();

if (file_exists('../../php-func/function.all.php')) {
    require_once('../../php-func/function.all.php');
}

$task = isset($_POST['task']) ? $_POST['task'] : (isset($_GET['task']) ? $_GET['task'] : '');

@ini_set('display_errors', 0);
header('Content-Type: application/json; charset=UTF-8');

// [FIX] Pengecekan koneksi eksplisit. Sebelumnya kode di sini hanya
// mengecek function_exists('pg_connect') === false, yang praktis tidak
// pernah true (pg_connect selalu ada kalau ekstensi pgsql terpasang),
// jadi baris pg_connect() manual di bawahnya tidak pernah jalan. Kalau
// function.all.php gagal membuka koneksi, pg_query() di bawah akan gagal
// TANPA pesan (pg_last_error() bisa balik string kosong kalau memang
// belum ada koneksi aktif sama sekali) -> di frontend muncul pesan
// default "Gagal memuat data main grid." tanpa detail.
if (!function_exists('pg_query')) {
    echo json_encode([
        'success' => false,
        'message' => 'Ekstensi PostgreSQL (pgsql) tidak tersedia di server.'
    ]);
    exit;
}

$testConn = @pg_query("SELECT 1");
if (!$testConn) {
    echo json_encode([
        'success' => false,
        'message' => 'Tidak ada koneksi database aktif. Cek path/isi function.all.php (../../php-func/function.all.php) dan pastikan pg_connect() berhasil dipanggil sebelum file ini dieksekusi.'
    ]);
    exit;
}

// [FIX] Helper supaya pesan error TIDAK PERNAH kosong ke frontend.
function pgErrorOrFallback($fallback = 'Terjadi kesalahan pada database.') {
    $err = pg_last_error();
    return $err !== '' ? $err : $fallback;
}

try {
    switch ($task) {
        case 'read':
            $limit  = isset($_POST['limit']) ? intval($_POST['limit']) : 50;
            $start  = isset($_POST['start']) ? intval($_POST['start']) : 0;

            $sqlTotal = "SELECT COUNT(*) AS total FROM purchase_invoice_hdr";
            $resTotal = pg_query($sqlTotal);
            if (!$resTotal) throw new Exception(pgErrorOrFallback('Gagal menghitung total data invoice.'));

            $rowTotal = pg_fetch_assoc($resTotal);
            $totalCount = intval($rowTotal['total']);

            // [FIX] supplier_id FK sebenarnya mengarah ke m_suppliers(id),
            // bukan clients(id) — sebelumnya JOIN ke clients membuat
            // supplier_name selalu kosong/salah.
            $sql = "SELECT h.*, s.name AS supplier_name
                    FROM purchase_invoice_hdr h
                    LEFT JOIN m_suppliers s ON s.id = h.supplier_id
                    ORDER BY h.id DESC LIMIT $limit OFFSET $start";
            $result = pg_query($sql);
            if (!$result) throw new Exception(pgErrorOrFallback('Gagal memuat data main grid.'));

            $data = [];
            while ($row = pg_fetch_assoc($result)) {
                $row['total_amount'] = floatval(isset($row['total_amount']) ? $row['total_amount'] : 0);
                $row['paid_amount'] = floatval(isset($row['paid_amount']) ? $row['paid_amount'] : 0);
                $data[] = $row;
            }

            echo json_encode([
                'success' => true,
                'totalCount' => $totalCount,
                'data' => $data
            ]);
            break;

        case 'read_supplier':
            // [FIX] konsisten pakai m_suppliers juga di sini.
            $sql = "SELECT id, name FROM m_suppliers WHERE active IS NOT FALSE ORDER BY name ASC";
            $result = pg_query($sql);
            if (!$result) throw new Exception(pgErrorOrFallback('Gagal memuat daftar supplier.'));
            $data = [];
            while ($row = pg_fetch_assoc($result)) {
                $data[] = $row;
            }
            echo json_encode(['success' => true, 'data' => $data]);
            break;

        case 'read_invoice_detail':
            $invoice_id = isset($_REQUEST['invoice_id']) ? intval($_REQUEST['invoice_id']) : 0;

            // [FIX] Kolom sebelumnya (d.invoice_id, d.grn_dtl_id) tidak ada
            // di tabel purchase_invoice_dtl -> query selalu gagal.
            // grn_hdr_id mengarah ke grn_hdr (dokumen), jadi di-JOIN +
            // GROUP BY ke grn_dtl untuk tetap dapat qty/harga/nama item.
            $sql = "SELECT d.id, d.invoice_hdr_id, d.grn_hdr_id, d.matched_amount, d.remark,
                           h.ref_no AS grn_ref_no,
                           string_agg(DISTINCT gd.item_name, ', ') AS item_name,
                           SUM(gd.qty_received) AS qty_received,
                           CASE WHEN SUM(gd.qty_received) > 0
                                THEN SUM(gd.qty_received * gd.unit_cost) / SUM(gd.qty_received)
                                ELSE 0 END AS unit_cost,
                           SUM(gd.qty_received * gd.unit_cost) AS grn_total
                    FROM purchase_invoice_dtl d
                    JOIN grn_hdr h ON h.id = d.grn_hdr_id
                    LEFT JOIN grn_dtl gd ON gd.grn_hdr_id = h.id
                    WHERE d.invoice_hdr_id = $1
                    GROUP BY d.id, d.invoice_hdr_id, d.grn_hdr_id, d.matched_amount, d.remark, h.ref_no";

            $result = pg_query_params($sql, [$invoice_id]);
            if (!$result) throw new Exception(pgErrorOrFallback('Gagal memuat detail invoice.'));

            $data = [];
            while ($row = pg_fetch_assoc($result)) {
                $row['matched_amount'] = floatval($row['matched_amount']);
                $row['qty_received'] = floatval($row['qty_received']);
                $row['unit_cost'] = floatval($row['unit_cost']);
                $row['grn_total'] = floatval($row['grn_total']);
                $data[] = $row;
            }
            echo json_encode(['success' => true, 'data' => $data]);
            break;

        case 'create':
        case 'update':
            pg_query("BEGIN");

            $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
            $inv_no = isset($_POST['inv_no']) ? $_POST['inv_no'] : '';
            $supplier_invoice_no = isset($_POST['supplier_invoice_no']) ? $_POST['supplier_invoice_no'] : '';
            $invoice_date = isset($_POST['invoice_date']) ? $_POST['invoice_date'] : date('Y-m-d');
            $supplier_id = isset($_POST['supplier_id']) ? intval($_POST['supplier_id']) : 0;
            $remark = isset($_POST['remark']) ? $_POST['remark'] : '';

            $invoice_details = isset($_POST['invoice_details']) ? json_decode($_POST['invoice_details'], true) : [];

            if ($task == 'create') {
                $sqlHdr = "INSERT INTO purchase_invoice_hdr (inv_no, supplier_invoice_no, invoice_date, supplier_id, remark, status)
                           VALUES ($1, $2, $3, $4, $5, 'posted') RETURNING id";
                $resHdr = pg_query_params($sqlHdr, [$inv_no, $supplier_invoice_no, $invoice_date, $supplier_id, $remark]);
                if (!$resHdr) throw new Exception(pgErrorOrFallback('Gagal membuat invoice baru.'));
                $rowHdr = pg_fetch_assoc($resHdr);
                $invoice_id = $rowHdr['id'];
            } else {
                $invoice_id = $id;
                $sqlHdr = "UPDATE purchase_invoice_hdr SET inv_no = $1, supplier_invoice_no = $2, invoice_date = $3, supplier_id = $4, remark = $5
                           WHERE id = $6";
                $resHdr = pg_query_params($sqlHdr, [$inv_no, $supplier_invoice_no, $invoice_date, $supplier_id, $remark, $invoice_id]);
                if (!$resHdr) throw new Exception(pgErrorOrFallback('Gagal mengupdate invoice.'));

                // [FIX] invoice_hdr_id, bukan invoice_id
                pg_query_params("DELETE FROM purchase_invoice_dtl WHERE invoice_hdr_id = $1", [$invoice_id]);
            }

            $total_amount_header = 0;
            foreach ($invoice_details as $item) {
                // [FIX] field dari frontend juga perlu grn_hdr_id, lihat catatan di purchaseinvoice.js
                $grn_hdr_id = intval(isset($item['grn_hdr_id']) ? $item['grn_hdr_id'] : (isset($item['grn_dtl_id']) ? $item['grn_dtl_id'] : 0));
                $matched_amount = floatval($item['matched_amount']);
                $total_amount_header += $matched_amount;

                // [FIX] invoice_hdr_id, grn_hdr_id, bukan invoice_id, grn_dtl_id
                $sqlDtl = "INSERT INTO purchase_invoice_dtl (invoice_hdr_id, grn_hdr_id, matched_amount) VALUES ($1, $2, $3)";
                $resDtl = pg_query_params($sqlDtl, [$invoice_id, $grn_hdr_id, $matched_amount]);
                if (!$resDtl) throw new Exception(pgErrorOrFallback('Gagal menyimpan detail invoice.'));
            }

            pg_query_params("UPDATE purchase_invoice_hdr SET total_amount = $1 WHERE id = $2", [$total_amount_header, $invoice_id]);

            pg_query("COMMIT");
            echo json_encode(['success' => true, 'message' => 'Data purchase invoice berhasil disimpan.']);
            break;

        case 'delete':
            $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
            pg_query("BEGIN");
            // [FIX] invoice_hdr_id, bukan invoice_id
            pg_query_params("DELETE FROM purchase_invoice_dtl WHERE invoice_hdr_id = $1", [$id]);
            pg_query_params("DELETE FROM purchase_invoice_hdr WHERE id = $1", [$id]);
            pg_query("COMMIT");
            echo json_encode(['success' => true, 'message' => 'Data berhasil dihapus.']);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Task tidak dikenali.']);
            break;
    }
} catch (Exception $e) {
    if (function_exists('pg_query')) {
        @pg_query("ROLLBACK");
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
