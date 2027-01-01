<?php
require_once "/home/myadmin/proyekgmn-dev/php-class/crudClass.php";
$login = ["username" => "admin", "password" => "admin"];
$ch = curl_init("http://localhost/rab-project/dev/login.php");
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($login));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, "/tmp/debug.cookie");
curl_exec($ch);
curl_close($ch);

$ch = curl_init("http://localhost/rab-project/dev/php-crud/m.fiscalperiodCRD.php");
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(["task" => "set_active_period", "id" => 7]));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEFILE, "/tmp/debug.cookie");
$res = curl_exec($ch);
echo $res;

