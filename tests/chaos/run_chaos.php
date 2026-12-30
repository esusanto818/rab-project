<?php
require_once __DIR__ . '/../../php-class/crudClass.php';

const CHAOS_BASE_URL = 'http://127.0.0';
const CHAOS_ORIGIN   = 'http://127.0.0.1';

function multiPost(string $endpoint, array $payloads, array $cookieJars): array {
    $mh = curl_multi_init();
    $handles = [];
    foreach ($payloads as $i => $fields) {
        $ch = curl_init();
        $jar = $cookieJars[$i % count($cookieJars)];
        curl_setopt_array($ch, [
            CURLOPT_URL => CHAOS_BASE_URL . '/php-crud/' . $endpoint,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($fields),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_COOKIEFILE => $jar,
            CURLOPT_COOKIEJAR => $jar,
            CURLOPT_HTTPHEADER => ['Origin: ' . CHAOS_BASE_URL, 'Referer: ' . CHAOS_BASE_URL, 'X-Requested-With: XMLHttpRequest'],
        ]);
        curl_multi_add_handle($mh, $ch);
        $handles[$i] = $ch;
    }
    do {
        $status = curl_multi_exec($mh, $active);
        if ($active) curl_multi_select($mh, 0.5);
    } while ($active && $status === CURLM_OK);

    $out = [];
    foreach ($handles as $i => $ch) {
        $raw = (string)curl_multi_getcontent($ch);
        $out[$i] = ['http' => curl_getinfo($ch, CURLINFO_HTTP_CODE), 'raw' => $raw, 'json' => json_decode($raw, true)];
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);
    }
    curl_multi_close($mh);
    return $out;
}

echo "run_chaos.php (curl_multi harness CH-01..CH-20) siap. Menunggu persetujuan Rencana Tes.\n";
