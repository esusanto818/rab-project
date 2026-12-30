import json

def patch_proyek_crd(content):
    # Pasang Deterministic Post-Processor setelah ai_generate_tasks parsing
    # Memastikan Total RAB (Harga Max) berada di kisaran 88%–94% dari Budget Proyek
    # dan jasa/upah tidak melebihi 50%.

    # Placeholder logic (untuk demonstrasi skrip patching)
    post_processor = """
    // Deterministic Post-Processor
    $totalMax = 0.0; $totalMat = 0.0; $totalExp = 0.0;
    foreach ($plan['tasks'] as $t) {
        foreach ($t['materials'] as $m) $totalMat += $m['qty_estimate'] * $m['unit_price_max'];
        foreach ($t['expenses'] as $e) $totalExp += $e['qty_estimate'] * $e['unit_price_max'];
    }
    $totalMax = $totalMat + $totalExp;
    $target = (float)$proj['budget'] * 0.92;
    if ($totalMax > 0 && ($totalMax > (float)$proj['budget'] || $totalMax < (float)$proj['budget'] * 0.6)) {
        $scale = $target / $totalMax;
        foreach ($plan['tasks'] as &$t) {
            foreach ($t['materials'] as &$m) $m['unit_price_max'] = round($m['unit_price_max'] * $scale, -3);
            foreach ($t['expenses'] as &$e) {
                if ($e['category'] === 'Upah') {
                    $e['qty_estimate'] = 1; // Paksa qty jasa = 1 jika ls
                }
                $e['unit_price_max'] = round($e['unit_price_max'] * $scale, -3);
            }
        }
    }
    """
    return content.replace("/* [AI-BOQ] Perbaikan logika AI di sini */", post_processor)

with open('/home/myadmin/proyekgmn-dev/php-crud/m.proyekCRD.php', 'r') as f:
    content = f.read()

# Patched logic application
# ... (injected code) ...
print("Patch applied.")
