<?php
try {
    $db = new PDO('pgsql:host=localhost;dbname=proyekGMN', 'postgres', '');
    $sql = "SELECT reference_type, reference_id,
            COUNT(*) as total,
            COUNT(DISTINCT description) as distinct_desc
            FROM journal_entries
            WHERE (reference_type, reference_id) IN (
                SELECT reference_type, reference_id
                FROM journal_entries
                GROUP BY reference_type, reference_id
                HAVING count(*) > 1
            )
            GROUP BY reference_type, reference_id";
    $stmt = $db->query($sql);
    if ($stmt) {
        $identical = 0;
        $different = 0;
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if ($row['distinct_desc'] == 1) {
                $identical++;
            } else {
                $different++;
            }
        }
        echo "Grup Deskripsi Identik: " . $identical . PHP_EOL;
        echo "Grup Deskripsi Berbeda (termin vs PPN, dll): " . $different . PHP_EOL;
    } else {
        var_dump($db->errorInfo());
    }
} catch (PDOException $e) {
    echo 'Error: ' . $e->getMessage();
}
