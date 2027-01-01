<?php
require_once __DIR__ . '/php-func/function.all.php';
global $conn;
$res = pg_query($conn, "SELECT group_id FROM m_form_name WHERE php_url = 'material_allocation.php' LIMIT 1");
if ($row = pg_fetch_assoc($res)) {
    echo "GROUP_ID: " . $row['group_id'];
} else {
    echo "Not found";
}
