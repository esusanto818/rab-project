<?php
// Script untuk mencetak kredensial database LIVE
$dbHost = getenv('RAB_DB_HOST') ?: (getenv('DB_HOST') ?: '127.0.0.1');
$dbPort = getenv('RAB_DB_PORT') ?: (getenv('DB_PORT') ?: '5432');
$dbUser = getenv('RAB_DB_USER') ?: (getenv('DB_USER') ?: 'postgres');
$dbDatabase = getenv('RAB_DB_NAME') ?: (getenv('DB_NAME') ?: 'proyekGMN');
$dbPass = getenv('RAB_DB_PASSWORD') ?: (getenv('DB_PASSWORD') ?: '');

echo "HOST=$dbHost\n";
echo "PORT=$dbPort\n";
echo "USER=$dbUser\n";
echo "DB=$dbDatabase\n";
echo "PASS=$dbPass\n";
?>
