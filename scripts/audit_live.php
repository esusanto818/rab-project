<?php
// Konfigurasi koneksi ke LIVE (Database: proyekGMN)
$dbHost = '127.0.0.1';
$dbPort = '5432';
$dbUser = 'postgres'; // Pastikan user ini memiliki akses read-only
$dbDatabase = 'proyekGMN';
$dbPass = ''; 

$dsn = "pgsql:host=$dbHost;port=$dbPort;dbname=$dbDatabase";
try {
    $db = new PDO($dsn, $dbUser, $dbPass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    
    echo "=== AUDIT READ-ONLY LIVE (proyekGMN) ===\n";
    
    // 1. Cek TI Orphan di LIVE
    $q2_ti = (int)$db->query("SELECT COUNT(*) FROM public.project_invoices h WHERE LOWER(COALESCE(h.release_status,''))='released' AND NOT EXISTS (SELECT 1 FROM public.journal_entries j WHERE j.reference_type::text='project_invoice' AND j.reference_id=h.id)")->fetchColumn();
    echo "TI Orphan di LIVE: {$q2_ti}\n";
    
    // 2. Cek Selisih AR di LIVE
    $arSub = (float)$db->query("SELECT COALESCE(SUM(amount - COALESCE(paid_amount,0)),0) FROM public.project_invoices WHERE LOWER(COALESCE(release_status,''))='released'")->fetchColumn();
    $arGl  = (float)$db->query("SELECT COALESCE(SUM(l.debit - l.credit),0) FROM public.journal_lines l JOIN public.journal_entries j ON j.id=l.journal_id JOIN public.chart_of_accounts c ON c.id=l.account_id WHERE c.account_code LIKE '120%' AND j.status::text IN ('posted','reversed')")->fetchColumn();
    echo "Selisih AR LIVE: " . ($arSub - $arGl) . "\n";
    
    // 3. Cek Jurnal Ganda
    $q4 = (int)$db->query("SELECT COUNT(*) FROM (SELECT reference_type::text, reference_id FROM public.journal_entries WHERE reference_id IS NOT NULL AND reference_type::text <> 'manual' AND status::text <> 'reversed' GROUP BY reference_type::text, reference_id HAVING COUNT(*) > 1) x")->fetchColumn();
    echo "Jurnal Ganda di LIVE: {$q4}\n";

} catch (Exception $e) {
    echo "Error Audit LIVE: " . $e->getMessage() . "\n";
}
