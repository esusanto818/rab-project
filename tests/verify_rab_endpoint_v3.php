<?php
// Mocking session
session_start();
$_SESSION['user_id'] = 1;

require_once __DIR__ . '/../php-func/function.all.php';
require_once __DIR__ . '/../php-class/crudClass.php';

$db = new crud();
$r = $db->query("SELECT id FROM m_form_name WHERE php_url = 'rab.php'")->fetch(PDO::FETCH_ASSOC);
$rabFormId = (int)$r['id'];

$db->query("UPDATE m_user_access_menu SET access_level = 5 WHERE user_id = 1 AND form_id = $rabFormId");

$_REQUEST['task'] = 'list';
$_REQUEST['query'] = 'Ruko';

ob_start();
include __DIR__ . '/../php-crud/rabCRD.php';
$output = ob_get_clean();

$res = json_decode($output, true);
print_r($res);
?>