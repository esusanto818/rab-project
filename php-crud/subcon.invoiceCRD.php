<?php
require_once __DIR__ . '/../php-func/user.valid.php';
/**
 * subcon.invoiceCRD.php
 * Pencatatan INVOICE MASUK dari subkontraktor, sebagai informasi persiapan pembayaran.
 * Alur: Draft -> Diajukan -> Disetujui (siap dibayar) -> Dibatalkan.
 * Modul ini TIDAK menjurnal dan TIDAK membayar: hutang diakui saat prestasi disetujui,
 * pembayaran dilakukan di modul Subkontraktor. Status bayar di sini hanya dibaca.
 * cancel_payment dipertahankan untuk membatalkan pembayaran lama yang terlanjur dibuat di modul ini.
 */
ini_set('display_errors', '0');
ob_start();
require_once __DIR__ . '/../php-func/function.all.php';
require_once __DIR__ . '/../php-class/crudClass.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json');
$db = new crud();

const SC_INV_EPS = 0.01;
const SC_INV_REF = 'subcon_invoice';
const SC_INV_PAY_REF = 'subcon_invoice_pay';

class ScInvError extends Exception {}

function sc_inv_send($success, $data = [], $message = '', $extra = []) {
    $resp = array_merge(['success' => $success, 'message' => $message], $extra);
    if ($success) {
        $resp['data'] = $data;
        if (!isset($resp['totalCount'])) $resp['totalCount'] = is_array($data) ? count($data) : 0;
    }
    if (ob_get_length()) { ob_clean(); }
    echo json_encode($resp, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function sc_inv_f($v): float { return round((float)$v, 2); }
function sc_inv_uid() { return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null; }

function sc_inv_has_journal($db, string $ref, int $id): bool {
    $st = $db->prepare("SELECT 1 FROM journal_entries WHERE reference_type::text = :t AND reference_id = :id LIMIT 1");
    $st->execute([':t' => $ref, ':id' => $id]);
    return (bool)$st->fetchColumn();
}

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    sc_inv_send(false, [], 'Sesi berakhir, silakan login ulang.');
}


$task = $_REQUEST['task'] ?? '';
// Otorisasi aksi: 1 baca, 2 tambah, 3 perubahan/persetujuan, 4 pembatalan transaksi.
$scInvAccess = (int)($_SESSION['FormAccess'] ?? 0);
$scInvRequired = 1;
if ($task === 'save_invoice') {
    $scInvRequired = 2;
} elseif (in_array($task, ['update_invoice_status', 'approve_invoice'], true)) {
    $scInvRequired = 3;
} elseif (in_array($task, ['cancel_invoice', 'cancel_payment'], true)) {
    $scInvRequired = 4;
}
// save_invoice melayani create dan update; update invoice Draft wajib level 3.
if ($task === 'save_invoice' && (int)($_POST['id'] ?? 0) > 0) {
    $scInvRequired = 3;
}
if ($scInvAccess < $scInvRequired) {
    http_response_code(403);
    sc_inv_send(false, [], 'Hak akses tidak mencukupi untuk operasi invoice subkontraktor ini.');
}
if (in_array($task, ['save_invoice', 'update_invoice_status', 'approve_invoice', 'cancel_invoice', 'cancel_payment'], true)
    && ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    sc_inv_send(false, [], 'Metode harus POST untuk transaksi invoice subkontraktor.');
}

try {
    switch ($task) {
        /* ------------------------------------------------------------------
         * MASTER: List kontrak subkon untuk combo
         * ------------------------------------------------------------------ */
        case 'list_contracts':
            $rows = $db->query("SELECT c.id, c.spk_no, s.name AS subcontractor_name, c.contract_value, c.status
                FROM subcon_contracts c
                JOIN subcontractors s ON s.id = c.subcontractor_id
                WHERE c.status = 'Disetujui'
                ORDER BY c.spk_no ASC")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as &$r) {
                $r['id'] = (int)$r['id'];
                $r['contract_value'] = (float)$r['contract_value'];
            }
            sc_inv_send(true, $rows);
            break;

        /* ------------------------------------------------------------------
         * STEP 1: LIST INVOICES (Grid utama invoice subkon)
         * ------------------------------------------------------------------ */
        case 'list_invoices':
            $start = (int)($_REQUEST['start'] ?? 0);
            $limit = (int)($_REQUEST['limit'] ?? 250);
            $contractId = (int)($_REQUEST['contract_id'] ?? 0);
            
            $where = '';
            $params = [];
            if ($contractId > 0) {
                $where = "WHERE inv.contract_id = :cid";
                $params[':cid'] = $contractId;
            }
            
            $sql = "SELECT inv.id, inv.invoice_no, inv.contract_id, c.spk_no, s.name AS subcontractor_name,
                inv.progress_id, p.ref_no AS progress_ref_no,
                inv.invoice_date, inv.due_date, inv.total_amount, (COALESCE((SELECT SUM(x.amount) FROM subcon_payments x WHERE x.progress_id = inv.progress_id AND x.pay_type = 'PROGRESS' AND x.status = 'Posted'), 0)
                 + COALESCE((SELECT SUM(y.amount) FROM subcon_invoice_payments y JOIN subcon_invoices yi ON yi.id = y.invoice_id WHERE yi.id = inv.id AND y.status = 'Posted'), 0)) AS paid_amount,
                CASE WHEN inv.status = 'Dibatalkan' THEN 0 ELSE GREATEST(inv.total_amount - (COALESCE((SELECT SUM(x.amount) FROM subcon_payments x WHERE x.progress_id = inv.progress_id AND x.pay_type = 'PROGRESS' AND x.status = 'Posted'), 0)
                 + COALESCE((SELECT SUM(y.amount) FROM subcon_invoice_payments y JOIN subcon_invoices yi ON yi.id = y.invoice_id WHERE yi.id = inv.id AND y.status = 'Posted'), 0)), 0) END AS unpaid_amount,
                inv.status, inv.reference_no, inv.notes,
                inv.created_by, cu.login_name AS created_by_name,
                inv.approved_by, au.login_name AS approved_by_name
                FROM subcon_invoices inv
                JOIN subcon_contracts c ON c.id = inv.contract_id
                JOIN subcontractors s ON s.id = c.subcontractor_id
                LEFT JOIN subcon_progress p ON p.id = inv.progress_id
                LEFT JOIN m_user_system cu ON cu.id = inv.created_by
                LEFT JOIN m_user_system au ON au.id = inv.approved_by
                {$where}
                ORDER BY inv.invoice_date DESC, inv.id DESC
                LIMIT :limit OFFSET :start";
            
            $stmt = $db->prepare($sql);
            foreach ($params as $k => $v) $stmt->bindValue($k, $v);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':start', $start, PDO::PARAM_INT);
            $stmt->execute();
            
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as &$r) {
                $r['id'] = (int)$r['id'];
                $r['contract_id'] = (int)$r['contract_id'];
                $r['progress_id'] = $r['progress_id'] !== null ? (int)$r['progress_id'] : null;
                $r['total_amount'] = (float)$r['total_amount'];
                $r['paid_amount'] = (float)$r['paid_amount'];
                $r['unpaid_amount'] = (float)$r['unpaid_amount'];
                $r['created_by'] = (int)$r['created_by'];
                $r['approved_by'] = $r['approved_by'] !== null ? (int)$r['approved_by'] : null;
            }
            unset($r);
            
            sc_inv_send(true, $rows, '', ['totalCount' => count($rows)]);
            break;

        /* ------------------------------------------------------------------
         * STEP 1: LOAD INVOICE (untuk edit/detail)
         * ------------------------------------------------------------------ */
        case 'load_invoice':
            $id = (int)($_REQUEST['id'] ?? 0);
            $stmt = $db->prepare("SELECT inv.*, c.spk_no, s.name AS subcontractor_name, s.npwp_no,
                p.ref_no AS progress_ref_no, p.gross_amount, p.ppn_amount, p.pph_amount,
                p.retention_amount, p.dp_recovery, p.net_payable,
                cu.login_name AS created_by_name, au.login_name AS approved_by_name
                FROM subcon_invoices inv
                JOIN subcon_contracts c ON c.id = inv.contract_id
                JOIN subcontractors s ON s.id = c.subcontractor_id
                LEFT JOIN subcon_progress p ON p.id = inv.progress_id
                LEFT JOIN m_user_system cu ON cu.id = inv.created_by
                LEFT JOIN m_user_system au ON au.id = inv.approved_by
                WHERE inv.id = :id");
            $stmt->execute([':id' => $id]);
            $inv = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$inv) sc_inv_send(false, [], 'Invoice tidak ditemukan.');
            
            $inv['id'] = (int)$inv['id'];
            $inv['contract_id'] = (int)$inv['contract_id'];
            $inv['progress_id'] = $inv['progress_id'] !== null ? (int)$inv['progress_id'] : null;
            $inv['total_amount'] = (float)$inv['total_amount'];
            
            $inv['gross_amount'] = (float)($inv['gross_amount'] ?? 0);
            $inv['ppn_amount'] = (float)($inv['ppn_amount'] ?? 0);
            $inv['pph_amount'] = (float)($inv['pph_amount'] ?? 0);
            $inv['retention_amount'] = (float)($inv['retention_amount'] ?? 0);
            $inv['dp_recovery'] = (float)($inv['dp_recovery'] ?? 0);
            $inv['net_payable'] = (float)($inv['net_payable'] ?? 0);
            
            // Riwayat pembayaran: dari modul Subkontraktor + pembayaran lama di modul ini
            $stmtPay = $db->prepare("SELECT pay.id, pay.payment_no, pay.payment_date, pay.amount, pay.status,
                a.account_code, a.account_name, pay.source, pay.created_by
                FROM (
                    SELECT id, payment_no, payment_date, amount, status, account_id, created_by, 'subkon' AS source
                    FROM subcon_payments WHERE progress_id = :pid AND pay_type = 'PROGRESS' AND status = 'Posted'
                    UNION ALL
                    SELECT id, payment_no, payment_date, amount, status, account_id, created_by, 'invoice' AS source
                    FROM subcon_invoice_payments WHERE invoice_id = :id AND status = 'Posted'
                ) pay
                JOIN chart_of_accounts a ON a.id = pay.account_id
                ORDER BY pay.payment_date DESC");
            $stmtPay->execute([':id' => $id, ':pid' => $inv['progress_id']]);
            $payments = $stmtPay->fetchAll(PDO::FETCH_ASSOC);
            foreach ($payments as &$p) {
                $p['id'] = (int)$p['id'];
                $p['amount'] = (float)$p['amount'];
                $p['created_by'] = (int)$p['created_by'];
            }
            
            unset($p);
            $inv['paid_amount'] = round(array_sum(array_column($payments, 'amount')), 2);
            $inv['unpaid_amount'] = $inv['status'] === 'Dibatalkan' ? 0 : max(0, round($inv['total_amount'] - $inv['paid_amount'], 2));

            sc_inv_send(true, ['invoice' => $inv, 'payments' => $payments]);
            break;

        /* ------------------------------------------------------------------
         * STEP 1: LIST PROGRESS (untuk pilih prestasi saat buat invoice)
         * ------------------------------------------------------------------ */
        case 'list_progress':
            $contractId = (int)($_REQUEST['contract_id'] ?? 0);
            if ($contractId <= 0) sc_inv_send(true, []);
            
            $stmt = $db->prepare("SELECT p.id, p.ref_no, p.progress_date, p.gross_amount, p.ppn_amount,
                p.pph_amount, p.retention_amount, p.dp_recovery, p.net_payable, p.cum_pct, p.status,
                (COALESCE((SELECT SUM(x.amount) FROM subcon_payments x WHERE x.progress_id = p.id AND x.pay_type = 'PROGRESS' AND x.status = 'Posted'), 0)
                 + COALESCE((SELECT SUM(y.amount) FROM subcon_invoice_payments y JOIN subcon_invoices yi ON yi.id = y.invoice_id WHERE yi.progress_id = p.id AND y.status = 'Posted'), 0)) AS paid_amount
                FROM subcon_progress p
                WHERE p.contract_id = :cid AND p.status = 'Disetujui'
                ORDER BY p.progress_date DESC");
            $stmt->execute([':cid' => $contractId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as &$r) {
                $r['id'] = (int)$r['id'];
                $r['gross_amount'] = (float)$r['gross_amount'];
                $r['ppn_amount'] = (float)$r['ppn_amount'];
                $r['pph_amount'] = (float)$r['pph_amount'];
                $r['retention_amount'] = (float)$r['retention_amount'];
                $r['dp_recovery'] = (float)$r['dp_recovery'];
                $r['net_payable'] = (float)$r['net_payable'];
                $r['cum_pct'] = (float)$r['cum_pct'];
                $r['paid_amount'] = (float)$r['paid_amount'];
                $r['unpaid_amount'] = round($r['net_payable'] - $r['paid_amount'], 2);
            }
            sc_inv_send(true, $rows);
            break;

        /* ------------------------------------------------------------------
         * STEP 1: SAVE INVOICE (Create/Update)
         * ------------------------------------------------------------------ */
        case 'save_invoice':
            // SQLI-002 fix: validasi $id sebagai integer positif sebelum dipakai di query.
            $id = (int)($_POST['id'] ?? 0);
            if ($id < 0) {
                throw new ScInvError('ID invoice tidak valid.');
            }
            $contractId = (int)($_POST['contract_id'] ?? 0);
            $progressId = (int)($_POST['progress_id'] ?? 0) ?: null;
            $invoiceDate = (string)($_POST['invoice_date'] ?? '');
            $dueDate = (string)($_POST['due_date'] ?? '') ?: null;
            $totalAmount = sc_inv_f($_POST['total_amount'] ?? 0);
            $referenceNo = trim((string)($_POST['reference_no'] ?? '')) ?: null;
            $notes = trim((string)($_POST['notes'] ?? '')) ?: null;
            
            if ($contractId <= 0) throw new ScInvError('Kontrak subkon wajib dipilih.');
            if ($invoiceDate === '') throw new ScInvError('Tanggal invoice wajib diisi.');
            if ($totalAmount <= 0) throw new ScInvError('Total invoice harus lebih dari 0.');
            
            $db->beginTransaction();
            try {
                $stmt = $db->prepare("SELECT status FROM subcon_contracts WHERE id = :id");
                $stmt->execute([':id' => $contractId]);
                $contract = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$contract || $contract['status'] !== 'Disetujui') {
                    throw new ScInvError('Kontrak subkon tidak ditemukan atau tidak berstatus Disetujui.');
                }
                
                if ($progressId) {
                    $stmt = $db->prepare("SELECT net_payable, status FROM subcon_progress WHERE id = :id");
                    $stmt->execute([':id' => $progressId]);
                    $progress = $stmt->fetch(PDO::FETCH_ASSOC);
                    if (!$progress || $progress['status'] !== 'Disetujui') {
                        throw new ScInvError('Prestasi tidak ditemukan atau belum disetujui.');
                    }
                    $stmt = $db->prepare("SELECT 1 FROM subcon_invoices WHERE progress_id = :pid AND id <> :id AND status <> 'Dibatalkan'");
                    $stmt->execute([':pid' => $progressId, ':id' => $id]);
                    if ($stmt->fetchColumn()) {
                        throw new ScInvError('Prestasi ini sudah di-invoice.');
                    }
                }
                
                if ($id > 0) {
                    $stmt = $db->prepare("SELECT status FROM subcon_invoices WHERE id = :id FOR UPDATE");
                    $stmt->execute([':id' => $id]);
                    $cur = $stmt->fetch(PDO::FETCH_ASSOC);
                    if (!$cur) throw new ScInvError('Invoice tidak ditemukan.');
                    if ($cur['status'] !== 'Draft') throw new ScInvError('Hanya invoice Draft yang bisa diubah.');
                    
                    $db->prepare("UPDATE subcon_invoices SET contract_id = :cid, progress_id = :pid,
                        invoice_date = CAST(:idate AS date), due_date = CAST(:ddate AS date),
                        total_amount = :amt, reference_no = :ref, notes = :notes, updated_at = NOW()
                        WHERE id = :id")
                        ->execute([':cid' => $contractId, ':pid' => $progressId, ':idate' => $invoiceDate,
                        ':ddate' => $dueDate, ':amt' => $totalAmount, ':ref' => $referenceNo,
                        ':notes' => $notes, ':id' => $id]);
                    
                    // SQLI-002 fix: parameterized query (sebelumnya interpolasi langsung $id).
                    $stmtNo = $db->prepare("SELECT invoice_no FROM subcon_invoices WHERE id = :id");
                    $stmtNo->execute([':id' => $id]);
                    $invNo = $stmtNo->fetchColumn();
                } else {
                    // [GAP-GEN-01] nomor invoice via CreateRefNoDb (advisory xact lock + pola seri valid)
                    // di dalam transaksi yang sudah dibuka -> tidak bisa nomor ganda saat insert bersamaan.
                    if (!function_exists('CreateRefNoDb')) throw new Exception('CreateRefNoDb() tidak tersedia.');
                    $invNo = CreateRefNoDb($db, 'subcon_invoices', 'invoice_no', 'INV-SC');
                    
                    $stmt = $db->prepare("INSERT INTO subcon_invoices (invoice_no, contract_id, progress_id, invoice_date, due_date,
                        total_amount, paid_amount, status, reference_no, notes, created_by)
                        VALUES (:no, :cid, :pid, CAST(:idate AS date), CAST(:ddate AS date), :amt, 0, 'Draft', :ref, :notes, :uid)
                        RETURNING id");
                    $stmt->execute([':no' => $invNo, ':cid' => $contractId, ':pid' => $progressId,
                        ':idate' => $invoiceDate, ':ddate' => $dueDate, ':amt' => $totalAmount,
                        ':ref' => $referenceNo, ':notes' => $notes, ':uid' => sc_inv_uid()]);
                    $id = (int)$stmt->fetchColumn();
                }
                
                $db->commit();
                sc_inv_send(true, ['id' => $id, 'invoice_no' => $invNo], 'Invoice berhasil disimpan.');
            } catch (Throwable $e) {
                if ($db->inTransaction()) $db->rollBack();
                throw $e;
            }
            break;

        /* ------------------------------------------------------------------
         * STEP 1: SUBMIT INVOICE (Draft -> Diajukan)
         * ------------------------------------------------------------------ */
        case 'update_invoice_status':
            $id = (int)($_POST['id'] ?? 0);
            $to = (string)($_POST['to'] ?? '');
            
            $db->beginTransaction();
            try {
                $stmt = $db->prepare("SELECT * FROM subcon_invoices WHERE id = :id FOR UPDATE");
                $stmt->execute([':id' => $id]);
                $inv = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$inv) throw new ScInvError('Invoice tidak ditemukan.');
                
                $allowed = ['Draft' => ['Diajukan', 'Dibatalkan'], 'Diajukan' => ['Disetujui', 'Draft', 'Dibatalkan']];
                if (!in_array($to, $allowed[$inv['status']] ?? [])) {
                    throw new ScInvError("Status {$inv['status']} tidak dapat diubah ke {$to}.");
                }
                
                $set = "status = :s, updated_at = NOW()";
                $p = [':s' => $to, ':id' => $id];
                
                if ($to === 'Disetujui') {
                    $set .= ", approved_by = :uid, approved_at = NOW()";
                    $p[':uid'] = sc_inv_uid();
                }
                
                $db->prepare("UPDATE subcon_invoices SET {$set} WHERE id = :id")->execute($p);
                $db->commit();
                sc_inv_send(true, [], "Invoice sekarang berstatus {$to}.");
            } catch (Throwable $e) {
                if ($db->inTransaction()) $db->rollBack();
                throw $e;
            }
            break;

        /* ------------------------------------------------------------------
         * APPROVE INVOICE (tanpa jurnal)
         * ------------------------------------------------------------------ */
        case 'approve_invoice':
            $id = (int)($_POST['id'] ?? 0);

            $db->beginTransaction();
            try {
                $stmt = $db->prepare("SELECT status FROM subcon_invoices WHERE id = :id FOR UPDATE");
                $stmt->execute([':id' => $id]);
                $inv = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$inv) throw new ScInvError('Invoice tidak ditemukan.');
                if ($inv['status'] !== 'Diajukan') throw new ScInvError('Hanya invoice Diajukan yang bisa disetujui.');

                $db->prepare("UPDATE subcon_invoices SET status = 'Disetujui', approved_by = :uid, approved_at = NOW()
                    WHERE id = :id")->execute([':uid' => sc_inv_uid(), ':id' => $id]);

                $db->commit();
                sc_inv_send(true, [], 'Invoice disetujui dan siap diproses pembayarannya.');
            } catch (Throwable $e) {
                if ($db->inTransaction()) $db->rollBack();
                throw $e;
            }
            break;

        /* ------------------------------------------------------------------
         * STEP 1: CANCEL INVOICE
         * ------------------------------------------------------------------ */
        case 'cancel_invoice':
            $id = (int)($_POST['id'] ?? 0);
            $reason = trim((string)($_POST['reason'] ?? ''));
            if (strlen($reason) < 5) throw new ScInvError('Alasan pembatalan minimal 5 karakter.');
            
            $db->beginTransaction();
            try {
                $stmt = $db->prepare("SELECT * FROM subcon_invoices WHERE id = :id FOR UPDATE");
                $stmt->execute([':id' => $id]);
                $inv = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$inv) throw new ScInvError('Invoice tidak ditemukan.');
                if ($inv['status'] === 'Dibatalkan') throw new ScInvError('Invoice sudah dibatalkan.');
                
                $stmt = $db->prepare("SELECT COALESCE(SUM(amount), 0) FROM subcon_invoice_payments WHERE invoice_id = :id AND status = 'Posted'");
                $stmt->execute([':id' => $id]);
                // Check for active payments
                $paymentCheck = $db->prepare("SELECT COUNT(*) AS payment_count
                                FROM subcon_invoice_payments
                                WHERE invoice_id = :id AND status = 'Posted'
                                AND (amount > 0 OR payment_date IS NOT NULL)");
                $paymentCheck->execute([':id' => $id]);
                $paymentCount = $paymentCheck->fetchColumn();

                if ($paymentCount > 0) {
                    throw new ScInvError('Invoice tidak dapat dibatalkan: sudah memiliki pembayaran aktif');
                }

                $paid = (float)$stmt->fetchColumn();
                if ($paid > 0) throw new ScInvError('Invoice sudah ada pembayaran. Batalkan pembayaran dulu.');
                
                if ($inv['status'] === 'Disetujui' && sc_inv_has_journal($db, SC_INV_REF, $id)) {
                    ReverseJournalByReference($db, SC_INV_REF, $id);
                }
                
                $db->prepare("UPDATE subcon_invoices SET status = 'Dibatalkan', cancelled_by = :uid, 
                    cancelled_at = NOW(), cancel_reason = :reason WHERE id = :id")
                    ->execute([':uid' => sc_inv_uid(), ':reason' => $reason, ':id' => $id]);
                
                $db->commit();
                sc_inv_send(true, [], 'Invoice dibatalkan.');
            } catch (Throwable $e) {
                if ($db->inTransaction()) $db->rollBack();
                throw $e;
            }
            break;

        /* ------------------------------------------------------------------
         * STEP 2: CANCEL PAYMENT
         * ------------------------------------------------------------------ */
        case 'cancel_payment':
            $id = (int)($_POST['id'] ?? 0);
            $reason = trim((string)($_POST['reason'] ?? ''));
            if (strlen($reason) < 5) throw new ScInvError('Alasan pembatalan minimal 5 karakter.');
            
            $db->beginTransaction();
            try {
                $stmt = $db->prepare("SELECT * FROM subcon_invoice_payments WHERE id = :id FOR UPDATE");
                $stmt->execute([':id' => $id]);
                $pay = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$pay) throw new ScInvError('Pembayaran tidak ditemukan.');
                if ($pay['status'] !== 'Posted') throw new ScInvError('Pembayaran sudah dibatalkan.');
                
                if (sc_inv_has_journal($db, SC_INV_PAY_REF, $id)) {
                    ReverseJournalByReference($db, SC_INV_PAY_REF, $id);
                }
                
                $db->prepare("UPDATE subcon_invoice_payments SET status = 'Dibatalkan', cancelled_by = :uid,
                    cancelled_at = NOW(), cancel_reason = :reason WHERE id = :id")
                    ->execute([':uid' => sc_inv_uid(), ':reason' => $reason, ':id' => $id]);
                
                $stmt = $db->prepare("SELECT COALESCE(SUM(amount), 0) FROM subcon_invoice_payments 
                    WHERE invoice_id = :iid AND status = 'Posted'");
                $stmt->execute([':iid' => $pay['invoice_id']]);
                $newPaid = (float)$stmt->fetchColumn();
                $db->prepare("UPDATE subcon_invoices SET paid_amount = :paid WHERE id = :id")
                    ->execute([':paid' => $newPaid, ':id' => $pay['invoice_id']]);
                
                $db->commit();
                sc_inv_send(true, [], 'Pembayaran dibatalkan.');
            } catch (Throwable $e) {
                if ($db->inTransaction()) $db->rollBack();
                throw $e;
            }
            break;

        default:
            sc_inv_send(false, [], 'Task tidak dikenali.');
            break;
    }
} catch (ScInvError $e) {
    sc_inv_send(false, [], $e->getMessage());
} catch (PDOException $e) {
    error_log('[subcon.invoiceCRD] PDO: ' . $e->getMessage());
    sc_inv_send(false, [], 'Database Error: ' . $e->getMessage());
} catch (Throwable $e) {
    error_log('[subcon.invoiceCRD] ' . $e->getMessage());
    sc_inv_send(false, [], 'System Error: ' . $e->getMessage());
}
