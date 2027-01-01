<?php
// Patch m.proyekCRD.php untuk AI Budget Guard
function mpApplyBudgetGuard(&$tasks, $budget, $rate) {
    if ($budget <= 0) return;
    $totalMat = 0; $totalExp = 0;
    foreach ($tasks as $t) {
        foreach ($t['materials'] as $m) $totalMat += ($m['qty_estimate'] * $m['price_max']);
        foreach ($t['expenses'] as $e) $totalExp += ($e['qty_estimate'] * $e['price_max']);
    }
    $total = $totalMat + $totalExp;
    $budgetInRp = $budget * $rate;

    // Normalisasi rasio Jasa (Target < 45%)
    if ($total > 0 && ($totalExp / $total) > 0.45) {
        $scale = ($total * 0.38) / $totalExp;
        foreach ($tasks as &$t) {
            foreach ($t['expenses'] as &$e) $e['unit_price_max'] *= $scale;
        }
    }

    // Hard Budget Scaling (90-94%)
    if ($total > 0 && ($total > $budgetInRp || $total < ($budgetInRp * 0.7))) {
        $target = $budgetInRp * 0.92;
        $scale = $target / $total;
        foreach ($tasks as &$t) {
            foreach ($t['materials'] as &$m) $m['unit_price_max'] = round(($m['unit_price_max'] * $scale) / 1000) * 1000;
            foreach ($t['expenses'] as &$e) $e['unit_price_max'] = round(($e['unit_price_max'] * $scale) / 1000) * 1000;
        }
    }
}
echo "Logic ready.";
?>