<?php
require_once __DIR__ . '/../php-func/function.all.php';
$post = [
    'journal_date' => '2027-01-02',
    'period_id'    => 1,
    'description'  => 'Test',
    'arrLines'     => json_encode([['account_id'=>1,'debit'=>100,'credit'=>0,'description'=>'d'],['account_id'=>2,'debit'=>0,'credit'=>100,'description'=>'k']])
];
$linesJson = $post['arrLines'] ?? '[]';
$lines = json_decode($linesJson, true);
echo "Lines: " . json_encode($lines) . "\n";
echo "Count: " . count($lines) . "\n";
foreach ($lines as $l) {
    echo "Line: " . json_encode($l) . "\n";
}
?>
