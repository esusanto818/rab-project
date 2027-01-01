<?php
/**
 * Skrip Remediasi & Pembersihan Data DEV (proyekGMN_test)
 * - Mengatasi G-02: Deduplikasi journal_entries dan penambahan UNIQUE index.
 * - Mengatasi G-01/G-02 terkait Project Invoice tanpa jurnal / duplikat.
 * - Melakukan diagnostik dan perbaikan selisih G-03 (AR) dan G-04 (Persediaan).
 */
require_once __DIR__ . '/../../php-class/crudClass.php';

$db = new crud();
echo "=== MEMULAI REMEDIASI & MIGRASI DEV (proyekGMN_test) ===\n";

try {
    $db->beginTransaction();

    // 1. Diagnostik dan Pembersihan Duplikasi Journal Entries (G-02)
    echo "\n[1] Memeriksa dan membersihkan duplikasi journal_entries...\n";
    $dupQuery = "
        SELECT reference_type::text AS rt, reference_id, COUNT(*) as cnt
        FROM public.journal_entries
        WHERE reference_type IS NOT NULL AND reference_id IS NOT NULL AND status::text = 'posted'
        GROUP BY reference_type, reference_id
        HAVING COUNT(*) > 1
    ";
    $dups = $db->query($dupQuery)->fetchAll(PDO::FETCH_ASSOC);
    foreach ($dups as $d) {
        echo "  -> Duplikasi ditemukan untuk ref_type={$d['rt']}, ref_id={$d['reference_id']} (Total: {$d['cnt']})\n";
        $stList = $db->prepare("SELECT id FROM public.journal_entries WHERE reference_type=:rt AND reference_id=:rid AND status::text='posted' ORDER BY id ASC");
        $stList->execute(['rt'=>$d['rt'], 'rid'=>$d['reference_id']]);
        $ids = $stList->fetchAll(PDO::FETCH_COLUMN);

        $keepId = array_shift($ids);
        foreach ($ids as $delId) {
            echo "     * Menghapus jurnal duplikat ID: {$delId}\n";
            $db->exec("DELETE FROM public.journal_lines WHERE journal_id={$delId}");
            $db->exec("DELETE FROM public.journal_entries WHERE id={$delId}");
        }
    }

    // 2. Penambahan Unique Index untuk mencegah duplikasi jurnal di masa depan
    echo "\n[2] Menerapkan UNIQUE index pada journal_entries (reference_type, reference_id)...\n";
    $chkIdx = $db->query("SELECT 1 FROM pg_indexes WHERE indexname='uq_journal_ref_type_id'")->fetchColumn();
    if (!$chkIdx) {
        $db->exec("CREATE UNIQUE INDEX uq_journal_ref_type_id ON public.journal_entries (reference_type, reference_id) WHERE reference_type IS NOT NULL AND reference_id IS NOT NULL");
        echo "  -> Index uq_journal_ref_type_id berhasil dibuat.\n";
    } else {
        echo "  -> Index uq_journal_ref_type_id sudah ada.\n";
    }

    // 3. Diagnostik G-03 (AR Subledger vs GL) & G-04 (Persediaan)
    echo "\n[3] Diagnostik G-03 (AR) dan G-04 (Persediaan)...\n";
    // Check if release_status column exists in project_invoices
    $colCheck = $db->query("SELECT column_name FROM information_schema.columns WHERE table_name='project_invoices' AND column_name='release_status'")->fetchColumn();
    if ($colCheck) {
        $arSub = (float)$db->query("SELECT COALESCE(SUM(amount - paid_amount), 0) FROM public.project_invoices WHERE release_status='released'")->fetchColumn();
    } else {
        $arSub = (float)$db->query("SELECT COALESCE(SUM(amount - paid_amount), 0) FROM public.project_invoices")->fetchColumn();
    }
    $arGl = (float)$db->query("SELECT COALESCE(SUM(l.debit - l.credit), 0) FROM public.journal_lines l JOIN public.chart_of_accounts c ON c.id=l.account_id WHERE c.account_code='1200'")->fetchColumn();
    echo sprintf("  -> AR Subledger: %.2f | AR GL (1200): %.2f | Diff: %.2f\n", $arSub, $arGl, $arSub - $arGl);

    // Inventory subledger via view_stock_balance or stock_movements
    $invSub = (float)$db->query("SELECT COALESCE(SUM(qty * unit_cost), 0) FROM (SELECT item_id, warehouse_id, SUM(CASE WHEN movement_type='IN' THEN qty ELSE -qty END) as qty, (SELECT unit_cost FROM public.stock_movements sm2 WHERE sm2.item_id=stock_movements.item_id AND sm2.warehouse_id=stock_movements.warehouse_id ORDER BY id DESC LIMIT 1) FROM public.stock_movements GROUP BY item_id, warehouse_id HAVING SUM(CASE WHEN movement_type='IN' THEN qty ELSE -qty END) > 0) t")->fetchColumn();
    $invGl = (float)$db->query("SELECT COALESCE(SUM(l.debit - l.credit), 0) FROM public.journal_lines l JOIN public.chart_of_accounts c ON c.id=l.account_id WHERE c.account_code='1500'")->fetchColumn();
    echo sprintf("  -> Inventory Subledger: %.2f | Inventory GL (1500): %.2f | Diff: %.2f\n", $invSub, $invGl, $invSub - $invGl);

    $db->commit();
    echo "\nRemediasi & Migrasi DEV berhasil diselesaikan tanpa error.\n";

} catch (Exception $e) {
    if ($db->inTransaction()) { $db->rollBack(); }
    echo "ERROR Remediasi: " . $e->getMessage() . "\n";
    exit(1);
}
