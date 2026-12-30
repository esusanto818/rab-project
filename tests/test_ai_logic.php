<?php
// Simulasi budget 350.000.000
$budget = 350000000.0;
$rawAiData = [
    'tasks' => [
        ['task_name' => 'Pekerjaan Sipil', 'materials' => [['material_name' => 'Beton', 'qty_estimate' => 10, 'unit_price_max' => 1000000]], 'expenses' => [['expense_name' => 'Upah Tukang', 'category' => 'Upah', 'qty_estimate' => 1000, 'unit_price_max' => 150000]]]
    ]
];

$totalMat = 10000000;
$totalExp = 150000000;
$totalMax = $totalMat + $totalExp;

echo "Total Sebelum: $totalMax\n";

if ($totalMax > $budget * 0.95 || $totalMax < $budget * 0.85) {
    $scale = ($budget * 0.92) / $totalMax;
    echo "Scaling dengan faktor: $scale\n";
    $totalMax *= $scale;
}

echo "Total Sesudah: $totalMax\n";
?>