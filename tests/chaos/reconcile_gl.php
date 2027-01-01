<?php
require_once __DIR__ . '/../../php-class/crudClass.php';
$db = new crud();

echo "=== 5 QUERY REKONSILIASI WAJIB BERNILAI 0 (proyekGMN_test) ===\n";

$q1 = (int)$db->query("SELECT COUNT(*) FROM (SELECT journal_id FROM public.journal_lines GROUP BY journal_id HAVING ABS(COALESCE(SUM(debit),0) - COALESCE(SUM(credit),0)) > 0.01) x")->fetchColumn();
echo "1. Jurnal tidak seimbang: {$q1}\n";

$q2_wh = (int)$db->query("SELECT COUNT(*) FROM public.wh_receiving_hdr h WHERE LOWER(COALESCE(h.status,''))='posted' AND NOT EXISTS (SELECT 1 FROM public.journal_entries j WHERE j.reference_type::text='wh_receiving' AND j.reference_id=h.id)")->fetchColumn();
$q2_pi = (int)$db->query("SELECT COUNT(*) FROM public.purchase_invoice_hdr h WHERE LOWER(COALESCE(h.status,'')) NOT IN ('draft','void','cancelled') AND NOT EXISTS (SELECT 1 FROM public.journal_entries j WHERE j.reference_type::text='purchase_invoice' AND j.reference_id=h.id)")->fetchColumn();
$q2_ti = (int)$db->query("SELECT COUNT(*) FROM public.project_invoices h WHERE LOWER(COALESCE(h.release_status,''))='released' AND NOT EXISTS (SELECT 1 FROM public.journal_entries j WHERE j.reference_type::text='project_invoice' AND j.reference_id=h.id)")->fetchColumn();
$q2_lo = (int)$db->query("SELECT COUNT(*) FROM public.material_leftover_header h WHERE LOWER(COALESCE(h.status,''))='posted' AND NOT EXISTS (SELECT 1 FROM public.journal_entries j WHERE j.reference_type::text='material_leftover' AND j.reference_id=h.id)")->fetchColumn();
echo "2. Dokumen posted tanpa jurnal -> WH_RCV={$q2_wh}, PI={$q2_pi}, TI={$q2_ti}, LEFTOVER={$q2_lo}\n";

$q3 = (int)$db->query("SELECT COUNT(*) FROM public.journal_entries j WHERE j.status::text IN ('posted','reversed') AND ((j.reference_type::text='wh_receiving' AND NOT EXISTS (SELECT 1 FROM public.wh_receiving_hdr h WHERE h.id=j.reference_id)) OR (j.reference_type::text='purchase_invoice' AND NOT EXISTS (SELECT 1 FROM public.purchase_invoice_hdr h WHERE h.id=j.reference_id)) OR (j.reference_type::text='project_invoice' AND NOT EXISTS (SELECT 1 FROM public.project_invoices h WHERE h.id=j.reference_id)) OR (j.reference_type::text='project_payment' AND NOT EXISTS (SELECT 1 FROM public.project_payments h WHERE h.id=j.reference_id)) OR (j.reference_type::text='supplier_payment' AND NOT EXISTS (SELECT 1 FROM public.supplier_payments h WHERE h.id=j.reference_id)) OR (j.reference_type::text='material_leftover' AND NOT EXISTS (SELECT 1 FROM public.material_leftover_header h WHERE h.id=j.reference_id)))")->fetchColumn();
echo "3. Jurnal otomatis tanpa dokumen sumber (orphan): {$q3}\n";

$q4 = (int)$db->query("SELECT COUNT(*) FROM (SELECT reference_type::text, reference_id FROM public.journal_entries WHERE reference_id IS NOT NULL AND reference_type::text <> 'manual' AND status::text <> 'reversed' GROUP BY reference_type::text, reference_id HAVING COUNT(*) > 1) x")->fetchColumn();
echo "4. Jurnal ganda per (reference_type, reference_id): {$q4}\n";

$apSub = (float)$db->query("SELECT COALESCE(SUM(total_amount - COALESCE(paid_amount,0)),0) FROM public.purchase_invoice_hdr WHERE LOWER(COALESCE(status,'')) NOT IN ('draft','void','cancelled')")->fetchColumn();
$apGl  = (float)$db->query("SELECT COALESCE(SUM(l.credit - l.debit),0) FROM public.journal_lines l JOIN public.journal_entries j ON j.id=l.journal_id JOIN public.chart_of_accounts c ON c.id=l.account_id WHERE c.account_code LIKE '210%' AND j.status::text IN ('posted','reversed')")->fetchColumn();
echo "5a. Selisih AP Subledger vs GL: Sub=" . number_format($apSub,2) . " | GL=" . number_format($apGl,2) . " | Diff=" . round($apSub - $apGl, 2) . "\n";

$arSub = (float)$db->query("SELECT COALESCE(SUM(amount - COALESCE(paid_amount,0)),0) FROM public.project_invoices WHERE LOWER(COALESCE(release_status,''))='released'")->fetchColumn();
$arGl  = (float)$db->query("SELECT COALESCE(SUM(l.debit - l.credit),0) FROM public.journal_lines l JOIN public.journal_entries j ON j.id=l.journal_id JOIN public.chart_of_accounts c ON c.id=l.account_id WHERE c.account_code LIKE '120%' AND j.status::text IN ('posted','reversed')")->fetchColumn();
echo "5b. Selisih AR Subledger vs GL: Sub=" . number_format($arSub,2) . " | GL=" . number_format($arGl,2) . " | Diff=" . round($arSub - $arGl, 2) . "\n";

$invSub = (float)$db->query("SELECT COALESCE(SUM(CASE WHEN movement_type='IN' THEN qty*unit_cost ELSE -qty*unit_cost END),0) FROM public.stock_movements")->fetchColumn();
$invGl  = (float)$db->query("SELECT COALESCE(SUM(l.debit - l.credit),0) FROM public.journal_lines l JOIN public.journal_entries j ON j.id=l.journal_id JOIN public.chart_of_accounts c ON c.id=l.account_id WHERE c.account_code = '1500' AND j.status::text IN ('posted','reversed')")->fetchColumn();
echo "5c. Selisih Persediaan Subledger vs GL (1500): Sub=" . number_format($invSub,2) . " | GL=" . number_format($invGl,2) . " | Diff=" . round($invSub - $invGl, 2) . "\n";
