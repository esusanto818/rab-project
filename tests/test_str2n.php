<?php
require_once __DIR__ . '/../php-func/function.all.php';
$lines = [['account_id'=>1, 'debit'=>100, 'credit'=>0], ['account_id'=>2, 'debit'=>0, 'credit'=>100]];
$validLines = [];
foreach ($lines as $l) {
    $debit = Str2N($l['debit']);
    $credit = Str2N($l['credit']);
    if ($debit > 0 || $credit > 0) {
        $validLines[] = $l;
    }
}
echo "Valid lines count: " . count($validLines) . "\n";
?>
