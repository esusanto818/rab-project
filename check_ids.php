<?php
require_once __DIR__ . '/php-func/function.all.php';
require_once __DIR__ . '/php-class/crudClass.php';
$db = new crud();
$ids = [145, 148, 150, 122, 121];
foreach ($ids as $id) {
    $sql = "SELECT id, title, php_url FROM m_form_name WHERE id = :id";
    $stmt = $db->prepare($sql);
    $stmt->execute(['id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        echo "ID: {$row['id']}, Title: {$row['title']}, PHP URL: {$row['php_url']}\n";
    } else {
        echo "ID: $id not found\n";
    }
}
