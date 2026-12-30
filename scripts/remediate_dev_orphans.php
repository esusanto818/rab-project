<?php
require_once __DIR__ . '/../php-func/function.all.php';
require_once __DIR__ . '/../php-class/crudClass.php';
require_once __DIR__ . '/../php-crud/project.invoiceCRD.php';

$db = new crud();

echo "Memulai remediasi jurnal ulang (Debug mode)...\n";

$stmt = $db->query("SELECT id, inv_no, project_id, amount, dpp_amount, ppn_amount, retention_amount, invoice_date FROM public.project_invoices WHERE LOWER(COALESCE(release_status,''))='released' AND NOT EXISTS (SELECT 1 FROM public.journal_entries j WHERE j.reference_type::text='project_invoice' AND j.reference_id=public.project_invoices.id)");
$docs = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($docs as $doc) {
    echo "Processing ID: " . $doc['id'] . "... ";
    try {
        $db->beginTransaction();
        $projName = "Proj " . $doc['project_id'];

        // Logika posting sederhana
        $dpp = (float)$doc['dpp_amount'];
        $ppn = (float)$doc['ppn_amount'];
        $total = $dpp + $ppn;

        $refNo = JournalNextRefNo($db);
        $db->insert('journal_entries', [
            'ref_no' => $refNo,
            'journal_date' => $doc['invoice_date'] ?: date('Y-m-d'),
            'period_id' => 1,
            'reference_type' => 'project_invoice',
            'reference_id' => (int)$doc['id'],
            'description' => "Tagihan " . $doc['inv_no'],
            'status' => 'posted'
        ]);

        $journalId = (int)$db->query("SELECT id FROM journal_entries WHERE ref_no = '{$refNo}'")->fetchColumn();

        // Debit AR
        $db->insert('journal_lines', ['journal_id' => $journalId, 'account_id' => 1201, 'debit' => $total, 'credit' => 0, 'description' => 'AR']);
        // Credit Rev
        $db->insert('journal_lines', ['journal_id' => $journalId, 'account_id' => 4101, 'debit' => 0, 'credit' => $dpp, 'description' => 'Rev']);
        // Credit PPN
        if ($ppn > 0) $db->insert('journal_lines', ['journal_id' => $journalId, 'account_id' => 2102, 'debit' => 0, 'credit' => $ppn, 'description' => 'PPN']);

        $db->commit();
        echo "OK (JID: $journalId)\n";
    } catch (Exception $e) {
        if ($db->inTransaction()) $db->rollBack();
        echo "FAILED: " . $e->getMessage() . "\n";
    }
}
echo "Selesai.\n";
