<?php
require_once __DIR__ . '/../php-func/function.all.php';
require_once __DIR__ . '/../php-class/crudClass.php';

$db = new crud();
$st = $db->query("SELECT trigger_name FROM information_schema.triggers WHERE event_object_table = 'journal_entries'");
print_r($st->fetchAll(PDO::FETCH_ASSOC));
print_r($db->getResult());
