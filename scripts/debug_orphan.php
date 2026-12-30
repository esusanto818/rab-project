<?php
require_once __DIR__ . '/../php-func/function.all.php';
require_once __DIR__ . '/../php-class/crudClass.php';

$db = new crud();
$sql = "SELECT id, inv_no FROM public.project_invoices h
        WHERE LOWER(COALESCE(h.release_status,''))='released'
        AND NOT EXISTS (SELECT 1 FROM public.journal_entries j WHERE j.reference_type::text='project_invoice' AND j.reference_id=h.id)";
$docs = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);

print_r($docs);
