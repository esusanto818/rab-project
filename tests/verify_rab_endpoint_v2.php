<?php
// Mocking session manually
session_start();
$_SESSION['user_id'] = 1;
$_SESSION['FormAccess'] = 5; // Admin

require_once __DIR__ . '/../php-func/function.all.php';
require_once __DIR__ . '/../php-class/crudClass.php';

// Mock parameter
$_REQUEST['task'] = 'list';
$_REQUEST['query'] = 'Ruko';

// Panggil rabCRD.php
ob_start();
include __DIR__ . '/../php-crud/rabCRD.php';
$output = ob_get_clean();

$res = json_decode($output, true);
if ($res) {
    print_r($res['data'][0]);
} else {
    echo "Output: $output\n";
}
?>