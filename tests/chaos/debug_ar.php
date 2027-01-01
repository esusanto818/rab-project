<?php
require_once __DIR__ . '/../../php-class/crudClass.php';
$db = new crud();

echo "--- AR Ledger Entries (Top 20) ---\n";
$stmt = $db->query("SELECT j.id as jid, j.reference_type, j.reference_id, l.debit, l.credit FROM public.journal_entries j JOIN public.journal_lines l ON j.id=l.journal_id JOIN public.chart_of_accounts c ON c.id=l.account_id WHERE c.account_code LIKE '120%' ORDER BY j.id DESC LIMIT 20");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    print_r($row);
}
?>
