<?php
$conn = pg_connect("dbname=proyekGMN_test user=postgres");
if (!$conn) {
    echo "Gagal koneksi.\n";
    exit;
}

$query = "SELECT count(*) FROM public.project_invoices WHERE LOWER(COALESCE(release_status,''))='released' AND NOT EXISTS (SELECT 1 FROM public.journal_entries j WHERE j.reference_type::text='project_invoice' AND j.reference_id=public.project_invoices.id)";
$result = pg_query($conn, $query);
$row = pg_fetch_row($result);
echo "Jumlah TI orphan: " . $row[0] . "\n";

$query_list = "SELECT id, inv_no FROM public.project_invoices WHERE LOWER(COALESCE(release_status,''))='released' AND NOT EXISTS (SELECT 1 FROM public.journal_entries j WHERE j.reference_type::text='project_invoice' AND j.reference_id=public.project_invoices.id)";
$result_list = pg_query($conn, $query_list);
while ($row = pg_fetch_assoc($result_list)) {
    print_r($row);
}
?>
