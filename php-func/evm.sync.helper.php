<?php
function calcProjectEvmSync(PDO $db, array $r): array {
    $id = (int)$r['id'];
    $stA = $db->prepare("SELECT * FROM public.v_project_actual_cost WHERE project_id = :id");
    $stA->execute([':id' => $id]);
    $acD = $stA->fetch(PDO::FETCH_ASSOC) ?: [];
    $stR = $db->prepare("SELECT COALESCE(SUM(qty_plan * unit_price_plan), 0) FROM public.budget_items WHERE project_id = :id");
    $stR->execute([':id' => $id]);
    $rab = (float)$stR->fetchColumn();
    $pBud = (float)($r['budget'] ?? 0) * (float)(($r['budget_exch_rate'] ?? 0) ?: 1);
    $bac = $pBud > 0 ? $pBud : ($rab > 0 ? $rab : (float)$r['contract_value']);
    $ev  = $bac * ((float)($r['progress'] ?? 0) / 100);
    $ac  = (float)($acD['cost_total'] ?? 0);

    $stT = $db->prepare("SELECT * FROM public.project_tasks WHERE project_id = :id");
    $stT->execute([':id' => $id]);
    $tasks = $stT->fetchAll(PDO::FETCH_ASSOC);
    $today = strtotime(date('Y-m-d')); $planPct = 0.0; $tw = 0.0;
    foreach ($tasks as $t) { $tw += (float)($t['weight'] ?? $t['bobot'] ?? $t['weight_pct'] ?? 0); }
    foreach ($tasks as $t) {
        $w = (float)($t['weight'] ?? $t['bobot'] ?? $t['weight_pct'] ?? 0);
        $sh = $tw > 0 ? ($w / $tw) : (1.0 / max(1, count($tasks)));
        $ts = strtotime($t['start_date'] ?: ($r['start_date'] ?? '')); $te = strtotime($t['end_date'] ?: ($r['end_date'] ?? ''));
        if ($ts && $te) {
            if ($today >= $te) $planPct += $sh;
            elseif ($today >= $ts) $planPct += $sh * min(1.0, max(1, (($today - $ts)/86400)+1) / max(1, (($te - $ts)/86400)+1));
        }
    }
    $pv = $bac * $planPct;
    return ['bac'=>round($bac,2),'pv'=>round($pv,2),'ev'=>round($ev,2),'ac'=>round($ac,2),'spi'=>$pv>0?round($ev/$pv,2):($ev>0?1.0:0.0),'cpi'=>$ac>0?round($ev/$ac,2):($ev>0?1.0:0.0)];
}
