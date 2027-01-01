<?php
require_once __DIR__ . '/../php-func/function.all.php';
require_once __DIR__ . '/../php-class/crudClass.php';

// Simulasi request ke rabCRD.php untuk project ID 1 (Pembangunan Ruko Grand Blok C)
$_REQUEST['task'] = 'list';
$_SESSION['user_id'] = 1;
$_SESSION['FormAccess'] = 3;

ob_start();
// Mock input atau include langsung controller
// Karena rabCRD.php langsung echo json dan exit pada switch task, kita set parameter pencarian
$_REQUEST['query'] = 'Ruko';
include __DIR__ . '/../php-crud/rabCRD.php';
$output = ob_get_clean();

$res = json_decode($output, true);
print_r($res);
?>