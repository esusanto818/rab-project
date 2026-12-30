<?php
require_once __DIR__ . '/../../php-class/crudClass.php';

define('BASE_URL', 'http://localhost/rab-project/dev');
define('ORIGIN', 'http://127.0.0.1');
define('PERIOD_START', '2027-01-01');
define('PERIOD_END', '2027-01-31');

$db = new crud();
$ctx = ['user_id'=>0,'period_id'=>0,'client_id'=>0,'supplier_id'=>0,'project_id'=>0,'budget_id'=>0,'item_id'=>0,'wh_id'=>0,'po_id'=>0,'grn_id'=>0,'whrcv_id'=>0,'pi_id'=>0,'spay_id'=>0,'issue_id'=>0,'ti_id'=>0,'tpay_id'=>0];

function httpPost(string $path, array $post = [], string $jar = '/tmp/chaos_ac.cookie'): array {
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => BASE_URL . $path, CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($post),
        CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 30,
        CURLOPT_COOKIEFILE => $jar, CURLOPT_COOKIEJAR => $jar,
        CURLOPT_HTTPHEADER => ['Origin: ' . BASE_URL, 'Referer: ' . BASE_URL, 'X-Requested-With: XMLHttpRequest', 'Content-Type: application/x-www-form-urlencoded'], CURLOPT_REFERER => ORIGIN,
    ]);
    $raw = (string)curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    return ['http' => $code, 'raw' => $raw, 'json' => json_decode($raw, true)];
}
function api(string $crud, string $task, array $p = []): array { $p['task'] = $task; return httpPost('/php-crud/' . $crud, $p); }
function acctId(crud $db, string $c): int { $s = $db->prepare("SELECT id FROM public.chart_of_accounts WHERE account_code=:c LIMIT 1"); $s->execute(['c'=>$c]); return (int)$s->fetchColumn(); }
function printStepJournals(crud $db, string $step): void {
    echo "\n=== [{$step}] JURNAL ===\n";
    $s = $db->prepare("SELECT j.ref_no, j.reference_type::text AS rt, j.reference_id, c.account_code, c.account_name, l.debit, l.credit FROM public.journal_entries j JOIN public.journal_lines l ON l.journal_id=j.id JOIN public.chart_of_accounts c ON c.id=l.account_id WHERE j.journal_date BETWEEN :s AND :e AND j.status::text='posted' ORDER BY j.id, l.id");
    $s->execute(['s'=>PERIOD_START,'e'=>PERIOD_END]);
    foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $r) echo sprintf("  %-14s | %-18s | %-5s %-28s | D=%14s | K=%14s\n", $r['ref_no'], $r['rt'].'#'.$r['reference_id'], $r['account_code'], substr($r['account_name'],0,28), number_format((float)$r['debit'],2), number_format((float)$r['credit'],2));
}
function checkBal(crud $db, string $step, string $code, float $exp): void {
    $s = $db->prepare("SELECT COALESCE(SUM(l.debit-l.credit),0) FROM public.journal_lines l JOIN public.journal_entries j ON j.id=l.journal_id JOIN public.chart_of_accounts c ON c.id=l.account_id WHERE c.account_code=:c AND j.journal_date BETWEEN :s AND :e AND j.status::text='posted'");
    $s->execute(['c'=>$code,'s'=>PERIOD_START,'e'=>PERIOD_END]);
    $act = round((float)$s->fetchColumn(), 2); $diff = round($act - $exp, 2);
    echo sprintf("  [SALDO %s] Akun %-5s -> Actual=%14s | Expected=%14s | Diff=%s\n", $step, $code, number_format($act,2), number_format($exp,2), number_format($diff,2));
    if (abs($diff) > 0.01) echo "  [TEMUAN SELISIH] {$step} (Akun {$code}): Actual={$act} vs Expected={$exp} (Diff={$diff})
";
}
function cleanupAc(crud $db, array $c): void {
    $db->exec("DELETE FROM public.journal_lines WHERE journal_id IN (SELECT id FROM public.journal_entries WHERE journal_date BETWEEN '".PERIOD_START."' AND '".PERIOD_END."')");
    $db->exec("DELETE FROM public.journal_entries WHERE journal_date BETWEEN '".PERIOD_START."' AND '".PERIOD_END."'");
    $db->exec("DELETE FROM public.stock_movements WHERE movement_date BETWEEN '".PERIOD_START."' AND '".PERIOD_END."'");
    if ($c['tpay_id']) { $db->exec("DELETE FROM public.project_payment_items WHERE payment_id=".(int)$c['tpay_id']); $db->exec("DELETE FROM public.project_payments WHERE id=".(int)$c['tpay_id']); }
    if ($c['ti_id']) $db->exec("DELETE FROM public.project_invoices WHERE id=".(int)$c['ti_id']);
    if ($c['issue_id']) { $db->exec("DELETE FROM public.material_out_items WHERE material_out_id=".(int)$c['issue_id']); $db->exec("DELETE FROM public.material_out_header WHERE id=".(int)$c['issue_id']); }
    if ($c['spay_id']) { $db->exec("DELETE FROM public.supplier_payment_items WHERE supplier_payment_id=".(int)$c['spay_id']); $db->exec("DELETE FROM public.supplier_payments WHERE id=".(int)$c['spay_id']); }
    if ($c['pi_id']) { $db->exec("DELETE FROM public.purchase_invoice_dtl WHERE invoice_hdr_id=".(int)$c['pi_id']); $db->exec("DELETE FROM public.purchase_invoice_hdr WHERE id=".(int)$c['pi_id']); }
    if ($c['whrcv_id']) { $db->exec("DELETE FROM public.wh_receiving_dtl WHERE wh_receiving_hdr_id=".(int)$c['whrcv_id']); $db->exec("DELETE FROM public.wh_receiving_hdr WHERE id=".(int)$c['whrcv_id']); }
    if ($c['grn_id']) { $db->exec("DELETE FROM public.grn_dtl WHERE grn_hdr_id=".(int)$c['grn_id']); $db->exec("DELETE FROM public.grn_hdr WHERE id=".(int)$c['grn_id']); }
    if ($c['po_id']) { $db->exec("DELETE FROM public.po_items WHERE po_id=".(int)$c['po_id']); $db->exec("DELETE FROM public.purchase_orders WHERE id=".(int)$c['po_id']); }
    if ($c['project_id']) { $db->exec("DELETE FROM public.budget_items WHERE project_id=".(int)$c['project_id']); $db->exec("DELETE FROM public.projects WHERE id=".(int)$c['project_id']); }
    if ($c['client_id']) $db->exec("DELETE FROM public.clients WHERE id=".(int)$c['client_id']);
    if ($c['supplier_id']) $db->exec("DELETE FROM public.m_suppliers WHERE id=".(int)$c['supplier_id']);
    if ($c['period_id']) $db->exec("DELETE FROM public.accounting_periods WHERE id=".(int)$c['period_id']);
    if ($c['user_id']) { $db->exec("DELETE FROM public.m_user_access_menu WHERE user_id=".(int)$c['user_id']); $db->exec("DELETE FROM public.m_user_system WHERE id=".(int)$c['user_id']); }
    @unlink('/tmp/chaos_ac.cookie');
    echo "Cleanup CHAOS-AC selesai.\n";
}
try {
    $uname = 'chaos_ac_' . date('His'); $pass = 'ChaosPass123!';
    $stU = $db->prepare("INSERT INTO public.m_user_system (login_name, password, active) VALUES (:u, :p, true) RETURNING id");
    $stU->execute(['u'=>$uname,'p'=>$pass]); $ctx['user_id'] = (int)$stU->fetchColumn();
    $db->exec("INSERT INTO public.m_user_access_menu (user_id, form_id, access_level) SELECT {$ctx['user_id']}, id, 4 FROM public.m_form_name");
    $db->exec("DELETE FROM public.accounting_periods WHERE period_name='CHAOS-TEST-2027'");
    $stP = $db->prepare("INSERT INTO public.accounting_periods (period_name, start_date, end_date, is_closed) VALUES ('CHAOS-TEST-2027', :s, :e, false) RETURNING id");
    $stP->execute(['s'=>PERIOD_START,'e'=>PERIOD_END]); $ctx['period_id'] = (int)$stP->fetchColumn();

    $login = httpPost('/login.php', ['username'=>$uname,'password'=>$pass]);

    $bankId = acctId($db,'1111') ?: acctId($db,'1101');
    $bankCode = (string)$db->query("SELECT account_code FROM public.chart_of_accounts WHERE id={$bankId}")->fetchColumn();
    $capId = acctId($db,'3100');
    $ctx['wh_id'] = (int)$db->query("SELECT id FROM public.warehouses ORDER BY id ASC LIMIT 1")->fetchColumn();
    $ctx['item_id'] = (int)$db->query("SELECT id FROM public.materials ORDER BY id ASC LIMIT 1")->fetchColumn();
    $idrId = (int)$db->query("SELECT id FROM public.m_currency ORDER BY id ASC LIMIT 1")->fetchColumn() ?: 1;

    $stC = $db->prepare("INSERT INTO public.clients (name) VALUES ('CHAOS-AC Client') RETURNING id"); $stC->execute(); $ctx['client_id'] = (int)$stC->fetchColumn();
    $stS = $db->prepare("INSERT INTO public.m_suppliers (name) VALUES ('CHAOS-AC Supplier') RETURNING id"); $stS->execute(); $ctx['supplier_id'] = (int)$stS->fetchColumn();
    $stPr = $db->prepare("INSERT INTO public.projects (name, client_id, contract_value, status, start_date, end_date) VALUES ('CHAOS-AC Proyek', :c, 1250000000, 'Berjalan', '2027-01-01', '2027-12-31') RETURNING id");
    $stPr->execute(['c'=>$ctx['client_id']]); $ctx['project_id'] = (int)$stPr->fetchColumn();
    $stBi = $db->prepare("INSERT INTO public.budget_items (project_id, material_id, category, item_name, qty_plan, unit_price_plan) VALUES (:p, :m, 'Material', 'CHAOS-AC Material', 100, 575000) RETURNING id");
    $stBi->execute(['p'=>$ctx['project_id'],'m'=>$ctx['item_id']]); $ctx['budget_id'] = (int)$stBi->fetchColumn();
    $db->exec("UPDATE public.budget_items SET qty_plan=100, unit_price_plan=575000 WHERE id={$ctx['budget_id']}");

    $arrLines = [['account_id'=>$bankId,'debit'=>100000000,'credit'=>0,'description'=>'Saldo awal'],['account_id'=>$capId,'debit'=>0,'credit'=>100000000,'description'=>'Modal awal']];
    $payload = [
        'journal_date'=>'2027-01-02',
        'period_id'=>$ctx['period_id'],
        'description'=>'CHAOS-AC-01 Saldo Awal',
        'arrLines'=>json_encode($arrLines)
    ];
    $r1 = api('journal.entryCRD.php', 'create', $payload);
    if (empty($r1['json']['success'])) throw new RuntimeException("AC-01 create: ".$r1['raw']);
    $j1Id = (int)$db->query("SELECT id FROM public.journal_entries WHERE description='CHAOS-AC-01 Saldo Awal' ORDER BY id DESC LIMIT 1")->fetchColumn();
    api('journal.entryCRD.php', 'post', ['id'=>$j1Id]);
    printStepJournals($db, 'AC-01 Saldo Awal'); checkBal($db, 'AC-01', $bankCode, 100000000.00); checkBal($db, 'AC-01', '3100', -100000000.00);

    // AC-02: PO Non-Jurnal
    $rPo = api('poCRD.php', 'save_po', ['project_id'=>$ctx['project_id'],'supplier_id'=>$ctx['supplier_id'],'currency_id'=>$idrId,'exch_rate'=>1,'po_date'=>'2027-01-03','ppn_mode'=>'EXCL','ppn_rate'=>11,'notes'=>'CHAOS-AC-02','items'=>json_encode([['budget_item_id'=>$ctx['budget_id'],'material_id'=>$ctx['item_id'],'qty'=>60,'unit_price'=>575000]])]);
    if (empty($rPo['json']['success'])) throw new RuntimeException("AC-02 PO: ".$rPo['raw']);
    $ctx['po_id'] = (int)$db->query("SELECT id FROM public.purchase_orders WHERE project_id={$ctx['project_id']} ORDER BY id DESC LIMIT 1")->fetchColumn();
    api('poCRD.php', 'change_status', ['id'=>$ctx['po_id'],'to'=>'Diajukan']);
    api('poCRD.php', 'change_status', ['id'=>$ctx['po_id'],'to'=>'Disetujui']);
    checkBal($db, 'AC-02 (PO Non-Jurnal)', '1500', 0.00);

    // AC-03: GRN & WH Receiving
    $poItemId = (int)$db->query("SELECT id FROM public.po_items WHERE po_id={$ctx['po_id']} LIMIT 1")->fetchColumn();
    $rGrn = api('grnCRD.php', 'create', ['po_id'=>$ctx['po_id'],'grn_date'=>'2027-01-05','supplier_do_no'=>'CHAOS-AC-SJ-01','arrItems'=>json_encode([['po_dtl_id'=>$poItemId,'item_id'=>$ctx['item_id'],'item_name'=>'CHAOS-AC Material','qty_received'=>60,'unit_cost'=>575000]])]);
    if (empty($rGrn['json']['success'])) throw new RuntimeException("AC-03 GRN: ".$rGrn['raw']);
    $ctx['grn_id'] = (int)$db->query("SELECT id FROM public.grn_hdr WHERE po_id={$ctx['po_id']} ORDER BY id DESC LIMIT 1")->fetchColumn();
    api('grnCRD.php', 'approve', ['grn_id'=>$ctx['grn_id']]);

    $grnDtlId = (int)$db->query("SELECT id FROM public.grn_dtl WHERE grn_hdr_id={$ctx['grn_id']} LIMIT 1")->fetchColumn();
    $rWh = api('whrcvCRD.php', 'create', ['grn_hdr_id'=>$ctx['grn_id'],'warehouse_id'=>$ctx['wh_id'],'received_date'=>'2027-01-05','remark'=>'CHAOS-AC-03 WH','items'=>json_encode([['grn_dtl_id'=>$grnDtlId,'item_id'=>$ctx['item_id'],'item_name'=>'CHAOS-AC Material','qty_received'=>60,'unit_cost'=>575000]])]);
    if (empty($rWh['json']['success'])) throw new RuntimeException("AC-03 WH: ".$rWh['raw']);
    $ctx['whrcv_id'] = (int)$db->query("SELECT id FROM public.wh_receiving_hdr WHERE grn_hdr_id={$ctx['grn_id']} ORDER BY id DESC LIMIT 1")->fetchColumn();
    printStepJournals($db, 'AC-03 WH Receiving 60 @ 575.000'); checkBal($db, 'AC-03', '1500', 34500000.00);

    // AC-04: Purchase Invoice + PPN
    $rPi = api('purchaseinvoiceCRD.php', 'create', ['inv_no'=>'CHAOS-AC-PI-01','supplier_id'=>$ctx['supplier_id'],'supplier_invoice_no'=>'CHAOS-AC-BILL-01','invoice_date'=>'2027-01-06','remark'=>'CHAOS-AC-04','invoice_details'=>json_encode([['grn_hdr_id'=>$ctx['grn_id'],'matched_amount'=>38295000]])]);
    if (empty($rPi['json']['success'])) throw new RuntimeException("AC-04 PI: ".$rPi['raw']);
    $ctx['pi_id'] = (int)$db->query("SELECT id FROM public.purchase_invoice_hdr WHERE supplier_invoice_no='CHAOS-AC-BILL-01' ORDER BY id DESC LIMIT 1")->fetchColumn();
    printStepJournals($db, 'AC-04 Purchase Invoice + PPN'); checkBal($db, 'AC-04', '2100', -38295000.00);

    // AC-05: Supplier Payment Parsial
    $rSp = api('supplier.paymentCRD.php', 'create', ['supplier_id'=>$ctx['supplier_id'],'account_id'=>$bankId,'payment_date'=>'2027-01-08','payment_method'=>'BANK_TRANSFER','total_amount'=>20000000,'reference_no'=>'CHAOS-AC-PAY-01','arrItems'=>json_encode([['invoice_id'=>$ctx['pi_id'],'amount_paid'=>20000000]])]);
    if (empty($rSp['json']['success'])) throw new RuntimeException("AC-05 Pay: ".$rSp['raw']);
    $ctx['spay_id'] = (int)$db->query("SELECT id FROM public.supplier_payments WHERE reference_no='CHAOS-AC-PAY-01' ORDER BY id DESC LIMIT 1")->fetchColumn();
    printStepJournals($db, 'AC-05 Supplier Payment Parsial'); checkBal($db, 'AC-05', $bankCode, 80000000.00); checkBal($db, 'AC-05', '2100', -18295000.00);

    // AC-06: Issue Material ke Proyek
    $rIssue = api('warehouse.issuingCRD.php', 'save', ['project_id'=>$ctx['project_id'],'warehouse_id'=>$ctx['wh_id'],'issue_date'=>'2027-01-09','received_by_mandor'=>'CHAOS-Mandor','remark'=>'CHAOS-AC-06','details'=>json_encode([['material_id'=>$ctx['item_id'],'qty_out'=>50,'notes'=>'CHAOS-AC-06']])]);
    if (empty($rIssue['json']['success'])) throw new RuntimeException("AC-06 Issue: ".$rIssue['raw']);
    $ctx['issue_id'] = (int)$db->query("SELECT id FROM public.material_out_header WHERE project_id={$ctx['project_id']} ORDER BY id DESC LIMIT 1")->fetchColumn();
    api('warehouse.issuingCRD.php', 'deliver', ['id'=>$ctx['issue_id']]);
    printStepJournals($db, 'AC-06 Material Issue 50 @ 575.000'); checkBal($db, 'AC-06', '1500', 5750000.00); checkBal($db, 'AC-06', '1700', 28750000.00);

    // AC-07: Tagihan Klien + PPN
    $rTi = api('project.invoiceCRD.php', 'save_invoice', ['project_id'=>$ctx['project_id'],'client_id'=>$ctx['client_id'],'termin_name'=>'CHAOS-AC Termin 1','invoice_date'=>'2027-01-10','amount'=>100000000,'ppn_rate'=>11,'remark'=>'CHAOS-AC-07']);
    if (empty($rTi['json']['success'])) throw new RuntimeException("AC-07 Save: ".$rTi['raw']);
    $ctx['ti_id'] = (int)$db->query("SELECT id FROM public.project_invoices WHERE project_id={$ctx['project_id']} ORDER BY id DESC LIMIT 1")->fetchColumn();
    $rTiRel = api('project.invoiceCRD.php', 'release_invoice', ['id'=>$ctx['ti_id']]);
    if (empty($rTiRel['json']['success'])) throw new RuntimeException("AC-07 Release: ".$rTiRel['raw']);
    printStepJournals($db, 'AC-07 Project Invoice + PPN'); checkBal($db, 'AC-07', '1200', 111000000.00); checkBal($db, 'AC-07', '4300', -100000000.00); checkBal($db, 'AC-07', '2300', -11000000.00);

    // AC-08: Pembayaran Klien Parsial
    $rTp = api('project.paymentCRD.php', 'save_payment', ['client_id'=>$ctx['client_id'],'payment_date'=>'2027-01-12','account_id'=>$bankId,'payment_method'=>'BANK_TRANSFER','total_amount'=>50000000,'reference_no'=>'CHAOS-AC-PAY-02','items'=>json_encode([['invoice_id'=>$ctx['ti_id'],'amount_paid'=>50000000]])]);
    if (empty($rTp['json']['success'])) throw new RuntimeException("AC-08 Payment: ".$rTp['raw']);
    $ctx['tpay_id'] = (int)$db->query("SELECT id FROM public.project_payments WHERE reference_no='CHAOS-AC-PAY-02' ORDER BY id DESC LIMIT 1")->fetchColumn();
    printStepJournals($db, 'AC-08 Client Payment Parsial'); checkBal($db, 'AC-08', $bankCode, 130000000.00); checkBal($db, 'AC-08', '1200', 61000000.00);

    // AC-09: Laporan Laba Rugi
    $rReport = api('profitlossCRD.php', 'read_profit_loss', ['period_id'=>$ctx['period_id'],'start_date'=>PERIOD_START,'end_date'=>PERIOD_END]);
    if (empty($rReport['json']['success'])) throw new RuntimeException("AC-09 Report: ".$rReport['raw']);
    echo "AC-09: Laporan Laba Rugi berhasil dihasilkan\n";

    // AC-10: Tutup Periode Akuntansi
    $rClose = api('m.fiscalperiodCRD.php', 'close', ['id'=>$ctx['period_id']]);
    if (empty($rClose['json']['success'])) throw new RuntimeException("AC-10 Close: ".$rClose['raw']);
    echo "AC-10: Periode berhasil ditutup\n";

} catch (Throwable $e) {
    echo "\n[AUDIT BERHENTI] " . $e->getMessage() . "\n";
} finally {
    cleanupAc($db, $ctx);
}
