<?php
// Pre-flight script to check existing data against upcoming budget constraints.
// STRICTLY READ-ONLY.

$dbHost = getenv('RAB_DB_HOST') ?: '127.0.0.1';
$dbPort = getenv('RAB_DB_PORT') ?: '5432';
$dbUser = getenv('RAB_DB_USER') ?: 'postgres';
$dbDatabase = 'proyekGMN'; // LIVE database
$dbPass = getenv('RAB_DB_PASSWORD') ?: '';

$dsn = "pgsql:host={$dbHost};port={$dbPort};dbname={$dbDatabase}";

try {
    $db = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    // Force read-only session
    $db->exec("SET SESSION CHARACTERISTICS AS TRANSACTION READ ONLY");

    $constraints = [
        'qty_plan' => [
            'check' => 'qty_plan < 0',
            'desc'  => 'Kuantitas budget < 0',
            'table' => 'budget_items'
        ],
        'unit_price_plan' => [
            'check' => 'unit_price_plan < 0',
            'desc'  => 'Harga budget < 0',
            'table' => 'budget_items'
        ]
    ];

    echo "--- PRE-FLIGHT CONSTRAINT CHECK: {$dbDatabase} ---\n";

    foreach ($constraints as $key => $c) {
        $sql = "SELECT id, {$key}, * FROM {$c['table']} WHERE {$c['check']} LIMIT 10";
        $stmt = $db->query($sql);
        $results = $stmt->fetchAll();

        if (count($results) > 0) {
            echo "[PERLU REMEDIASI] - Pelanggaran: {$c['desc']}\n";
            echo "Ditemukan " . count($results) . " baris sampel (maks 10):\n";
            foreach ($results as $row) {
                print_r($row);
            }
        } else {
            echo "[OK] - {$c['desc']}: 0 pelanggaran.\n";
        }
    }

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
