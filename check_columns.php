<?php
try {
    $db = new PDO('pgsql:host=localhost;dbname=proyekGMN_test', 'postgres', '');
    $stmt = $db->query("SELECT column_name FROM information_schema.columns WHERE table_name = 'material_out_header'");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo $row['column_name'] . PHP_EOL;
    }
} catch (PDOException $e) {
    echo 'Error: ' . $e->getMessage();
}
