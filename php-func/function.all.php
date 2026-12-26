<?php
// [CLEAN] Versi bersih function.all.php: satu salinan tiap fungsi, fragmen SQL yatim dihapus,
//         RecalcGrnStatus() & SetPgAppUser() diperbaiki. Tidak ada closing tag di akhir file.
// [DEBUG-01 PATCH] Error tetap dicatat penuh ke log server, tetapi tidak pernah
// ditampilkan ke output HTTP (mencegah kebocoran detail teknis/DB ke klien).
error_reporting(E_ALL & ~E_NOTICE);
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
if (!isset($_SESSION)) { session_start(); }

// Database credentials wajib disediakan melalui environment server, bukan source repository.
$dbHost = getenv('RAB_DB_HOST') ?: (getenv('DB_HOST') ?: '127.0.0.1');
$dbPort = getenv('RAB_DB_PORT') ?: (getenv('DB_PORT') ?: '5432');
$dbUser = getenv('RAB_DB_USER') ?: (getenv('DB_USER') ?: 'postgres');
$dbDatabase = getenv('RAB_DB_NAME') ?: (getenv('DB_NAME') ?: 'proyekGMN');
$dbPass = getenv('RAB_DB_PASSWORD');
if ($dbPass === false) {
    $dbPass = getenv('DB_PASSWORD');
}
if ($dbPass === false) {
    $dbPass = '';
}

// Quote setiap nilai conninfo agar karakter khusus pada password/username tidak mengubah parameter koneksi.
if (!function_exists('app_pg_conninfo_value')) {
    function app_pg_conninfo_value($value): string {
        return "'" . str_replace(array("\\", "'"), array("\\\\", "\\'"), (string)$value) . "'";
    }
}

// Inisialisasi koneksi DB; jangan tampilkan detail koneksi ke browser.
$dbConnInfo = 'host=' . app_pg_conninfo_value($dbHost)
    . ' port=' . app_pg_conninfo_value($dbPort)
    . ' dbname=' . app_pg_conninfo_value($dbDatabase)
    . ' user=' . app_pg_conninfo_value($dbUser)
    . ' password=' . app_pg_conninfo_value($dbPass);
$dbconn = @pg_connect($dbConnInfo);
if (!$dbconn) {
    error_log('[DATABASE] PostgreSQL connection failed: ' . pg_last_error());
    http_response_code(500);
    die('Database connection unavailable.');
}

// Alias $conn dari $dbconn agar kompatibel di seluruh sistem
$conn = $dbconn;

/**
 * Defense-in-depth CSRF check for browser POST requests.
 * Mutating endpoints must be same-origin; GET mutations are separately blocked.
 */
if (!function_exists('app_require_same_origin_post')) {
    function app_require_same_origin_post(): void {
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return;
        }
        $expectedHostHeader = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
        $source = trim((string)($_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? ''));
        if ($expectedHostHeader === '' || $source === '') {
            http_response_code(403);
            error_log('[SECURITY] Blocked POST without Origin/Referer header.');
            exit('Permintaan ditolak: sumber request tidak dapat diverifikasi.');
        }
        $expectedScheme = strtolower(trim((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')));
        if (!in_array($expectedScheme, array('http', 'https'), true)) {
            $expectedScheme = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') ? 'https' : 'http';
        }
        $expectedParts = parse_url($expectedScheme . '://' . $expectedHostHeader);
        $sourceParts = parse_url($source);
        $expectedHost = strtolower((string)($expectedParts['host'] ?? ''));
        $sourceHost = strtolower((string)($sourceParts['host'] ?? ''));
        $sourceScheme = strtolower((string)($sourceParts['scheme'] ?? ''));
        $expectedPort = $expectedParts['port'] ?? ($expectedScheme === 'https' ? 443 : 80);
        $sourcePort = $sourceParts['port'] ?? ($sourceScheme === 'https' ? 443 : 80);
        if ($expectedHost === '' || $sourceHost === '' || $expectedHost !== $sourceHost
            || !in_array($sourceScheme, array('http', 'https'), true)
            || $sourceScheme !== $expectedScheme
            || $expectedPort !== $sourcePort
            || strtolower((string)($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '')) === 'cross-site') {
            http_response_code(403);
            error_log('[SECURITY] Blocked cross-origin POST request.');
            exit('Permintaan ditolak: request harus berasal dari origin aplikasi.');
        }
    }
}

if (!function_exists('app_require_active_user')) {
    function app_require_active_user(): void {
        global $conn;
        $userId = (int)($_SESSION['user_id'] ?? 0);
        if ($userId <= 0) {
            http_response_code(401);
            exit('Sesi berakhir. Silakan login kembali.');
        }
        $result = @pg_query_params(
            $conn,
            "SELECT 1 FROM m_user_system WHERE id = $1 AND active IS TRUE LIMIT 1",
            array($userId)
        );
        if (!$result) {
            error_log('[SECURITY] Could not verify active user session: user_id=' . $userId . '; ' . pg_last_error($conn));
            http_response_code(503);
            exit('Status akun tidak dapat diverifikasi. Silakan coba kembali.');
        }
        if (pg_num_rows($result) < 1) {
            error_log('[SECURITY] Blocked inactive or missing user session: user_id=' . $userId);
            $_SESSION = array();
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_regenerate_id(true);
            }
            http_response_code(401);
            $isJson = (!empty($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
                || (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');
            if ($isJson) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(array('success' => false, 'message' => 'Akun tidak aktif atau sesi tidak berlaku. Silakan login kembali.'));
            } else {
                echo 'Akun tidak aktif atau sesi tidak berlaku. Silakan login kembali.';
            }
            exit;
        }
    }
}

// Set application username
//$sqlSetUsername = "SET app.username='" . pg_escape_string($conn, $_SESSION["username"] ?? '') . "'";
//$outputSetUsername = pg_query($conn, $sqlSetUsername) or die('Connection failed: ' . pg_last_error($conn));

$days = array('Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday');

function searchData($findThis, $findInFields, $limit = null) {
    global $conn;
    // Keep the caller's pagination limit; searching must not silently load all rows.
    $limit = ($limit === null || (int)$limit <= 0) ? 250 : (int)$limit;
    $searchField = null;
    if (isset($findThis) && $findThis !== '' && $findThis !== null) {
        $searchDtl = explode("|", (string)$findThis);
        $conditions = array();
        foreach ($searchDtl as $term) {
            $fields = array();
            // Field expressions are supplied by trusted application call sites; only values are escaped.
            $pattern = pg_escape_literal($conn, '%' . strtolower($term) . '%');
            foreach ($findInFields as $field) {
                $fields[] = "lower(" . $field . ") ~~ " . $pattern;
            }
            if ($fields) {
                $conditions[] = "(" . implode(" OR ", $fields) . ")";
            }
        }
        if ($conditions) {
            $searchField = " AND " . implode(" AND ", $conditions);
        }
    }
    return array("limit" => $limit, "searchSQL" => $searchField);
}

function srcDataGrid($fields, $find) {
    global $conn;
    $conditions = array();
    foreach (explode("%", (string)$find) as $term) {
        $pattern = pg_escape_literal($conn, '%' . strtolower($term) . '%');
        foreach ($fields as $field) {
            $conditions[] = "lower(" . $field . ") LIKE " . $pattern;
        }
    }
    return $conditions ? "( " . implode(" OR ", $conditions) . " )" : "( 1=1 )";
}

function insertQ($table, $rows) {
    global $conn;
    $command = "INSERT INTO " . $table;
    $row = "";
    $value = "";
    foreach ($rows as $key => $values) {
        $row .= "," . $key;
        $valStr = $values ?? '';
        if (!empty($values) && is_string($valStr) && substr($valStr, 0, 8) === "currval(") {
            $value .= "," . $valStr;
        }
        else if ($values === '0' || $values === 0) {
            $value .= ",'" . $values . "'";
        }
        else if (!empty($values)) {
            $escapedVal = pg_escape_string($conn, (string)$valStr);
            $value .= ",'" . $escapedVal . "'";
        }
        else {
            $value .= ",NULL";
        }
    }
    $command .= "(" . substr($row, 1) . ")";
    $command .= " VALUES (" . substr($value, 1) . ") RETURNING id";
    return $command;
}

function updateQ($table, $data, $where = null) {
    global $conn;
    $command = "UPDATE " . $table . " SET ";
    $set = "";
    foreach ($data as $key => $values) {
        $valStr = $values ?? '';
        if ($values === '0' || $values === 0) {
            $set .= "," . $key . "='" . $values . "'";
        }
        else if (!empty($values)) {
            $escapedVal = pg_escape_string($conn, (string)$valStr);
            $set .= "," . $key . "='" . $escapedVal . "'";
        }
        else {
            $set .= "," . $key . "=NULL";
        }
    }
    $command .= substr(trim($set), 1);
    if ($where != null) {
        $command .= " WHERE " . $where;
    }
    return $command;
}

function CreateRefNo($tableName, $FieldCount, $RefInit) {
    global $conn;
    $sql = "
(
select CASE (count(".$FieldCount.")) WHEN 0
THEN '".$RefInit."-".date('ym')."-00001'
ELSE '".$RefInit."-".date('ym')."-'
||(select (substring('00000'||cast(CAST(max(substring(".$FieldCount." from '.....$'))AS int)+1 as varchar) from '.....$'))
from ".$tableName."
where substring(".$FieldCount.",length(".$FieldCount.")-9,2)='".date('y')."' and substring(".$FieldCount.",length(".$FieldCount.")-7,2)='".date('m')."')
END  AS ref_no
from ".$tableName." where substring(".$FieldCount.",length(".$FieldCount.")-9,2)='".date('y')."' and substring(".$FieldCount.",length(".$FieldCount.")-7,2)='".date('m')."'
)
";
    $output = pg_query($conn, $sql) or die('Connection failed: ' . pg_last_error($conn));
    $AddRefNo = '';
    if (pg_num_rows($output) > 0) {
        while ($objid = pg_fetch_array($output, null, PGSQL_ASSOC)) {
            $AddRefNo = $objid["ref_no"];
        }
    }
    return $AddRefNo;
}

function CreateWHRefNo($tableName, $FieldCount, $RefInit) {
    global $conn;
    $sql = "
(
select CASE (count(".$FieldCount.")) WHEN 0
THEN '".$RefInit."-".date('ym')."-00001'
ELSE '".$RefInit."-".date('ym')."-'
||(select (substring('00000'||cast(CAST(max(substring(".$FieldCount." from '.....$'))AS int)+1 as varchar) from '.....$'))
from ".$tableName."
where substring(".$FieldCount.",0,position('-' in ".$FieldCount."))='".$RefInit."' and substring(".$FieldCount.",length(ref_no)-9,2)='".date('y')."' and substring(".$FieldCount.",length(ref_no)-7,2)='".date('m')."')
END  AS ref_no
from ".$tableName." where substring(".$FieldCount.",0,position('-' in ".$FieldCount."))='".$RefInit."' and substring(".$FieldCount.",length(ref_no)-9,2)='".date('y')."' and substring(".$FieldCount.",length(ref_no)-7,2)='".date('m')."'
)
";
    $output = pg_query($conn, $sql) or die('Connection failed: ' . pg_last_error($conn));
    $AddRefNo = '';
    if (pg_num_rows($output) > 0) {
        while ($objid = pg_fetch_array($output, null, PGSQL_ASSOC)) {
            $AddRefNo = $objid["ref_no"];
        }
    }
    return $AddRefNo;
}

function CreateNikNo($unit, $status, $fromdate) {
    global $conn;
    $year = date('y', strtotime((string)$fromdate));
    $sql = <<<'SQL'
SELECT (
nikunitinit(
(SELECT init FROM m_location WHERE id IN
(SELECT location_id FROM m_department WHERE id = $1)),
(SELECT name FROM m_employee_status WHERE id = $2)
)
|| $3
|| (substring(
'0000' || cast(
(coalesce(cast(max(substring(nik::varchar(8) from '[0-9]{4}$')) AS int), 0) + 1)
AS varchar
)
from '[0-9]{4}$'
))
)::varchar(8) AS ref_no
FROM m_employee
WHERE substring(nik::varchar(8), 3, 2) = $3
SQL;
    $output = pg_query_params($conn, $sql, array((int)$unit, (int)$status, $year));
    if ($output === false) {
        error_log('[CreateNikNo] ' . pg_last_error($conn));
        throw new Exception('Gagal membuat nomor induk karyawan.');
    }
    $row = pg_fetch_assoc($output);
    return $row ? (string)$row['ref_no'] : '';
}

/**
 * Menetapkan variabel sesi PostgreSQL (app.username) untuk audit log / trigger.
 * Gunakan ini tepat setelah pg_query('BEGIN') pada koneksi yang sama.
 * [FIX] Parameter diganti nama menjadi $connOverride agar tidak bentrok dengan
 *       `global $conn` (sebelumnya parameter $conn selalu tertimpa global,
 *       sehingga koneksi yang dikirim pemanggil diabaikan).
 */
function SetPgAppUser($connOverride = null) {
    global $conn;
    $c = $connOverride ?: $conn;
    $u = $_SESSION['username'] ?? $_SESSION['login_name'] ?? $_SESSION['user_name'] ?? 'system';
    $res = pg_query_params($c, "SELECT set_config('app.username', $1, true)", [$u]);
    if ($res === false) throw new Exception('[SetPgAppUser] ' . pg_last_error($c));
}

function json2Array($jsonData) {
    global $conn;
    $jArray = json_decode(stripslashes((string)($jsonData ?? '')), true);
    if (is_array($jArray) && count($jArray) > 0) {
        $escapedItems = array();
        foreach ($jArray as $item) {
            $itemStr = (string)($item ?? '');
            $escapedItems[] = "'" . pg_escape_string($conn, $itemStr) . "'";
        }
        return implode(",", $escapedItems);
    }
    return "";
}

function String_to_float($string_obj) {
    $s = trim((string)$string_obj);
    $neg = (strpos($s, '-') === 0);
    $s = str_replace(['-', ','], '', $s);
    $v = (float)$s;
    return $neg ? -$v : $v;
}

function EncodeData($MyData) { return base64_encode($MyData); }
function DecodeData($MyData) { return base64_decode($MyData); }
function rNum($number, $round) { return floor($number / $round) * $round; }

function rAmountReport($number, $round) {
    if ($number > 0) return number_format(floor($number / $round) * $round, 0, '.', ',');
    if ($number < 0) return number_format(floor(($number * -1) / $round) * $round * -1, 0, '.', ',');
    return '-';
}

function GetFormId($formURl) {
    global $conn;
    $formName = explode("/", $formURl);
    $getFormName = end($formName);
    $sql = "select * from m_form_name where php_url='" . pg_escape_string($conn, $getFormName) . "'";
    $output = pg_query($conn, $sql) or die('Connection failed: ' . pg_last_error($conn));
    $formId = null;
    if (pg_num_rows($output) > 0) {
        while ($objid = pg_fetch_array($output, null, PGSQL_ASSOC)) {
            $formId = $objid["id"];
        }
    }
    return $formId;
}

function CheckCRUD($task, $userId, $formId) {
    global $conn;
    $st = pg_query_params(
        $conn,
        "SELECT access_level FROM m_user_access_menu WHERE user_id = $1 AND form_id = $2",
        [$userId, $formId]
    );
    if ($st === false) {
        throw new Exception('[CheckCRUD] ' . pg_last_error($conn));
    }
    $lv = pg_num_rows($st) ? (int)pg_fetch_result($st, 0, 0) : 0;
    // Skala lama: 1 = baca saja, 2 = boleh create/update, 3 = boleh delete
    $need = ['read' => 1, 'create' => 2, 'update' => 2, 'delete' => 3][$task] ?? 1;
    return $lv >= $need ? $task : 'xxx';
}

function Str2N($StrData) {
    return floatval(preg_replace("/[^-0-9\.]/", "", $StrData));
}

function checksinglequote($txt) {
    global $conn;
    if ($txt === null || is_bool($txt)) {
        return '';
    }
    $quotes = array("'", '"');
    return str_replace($quotes, '', pg_escape_string($conn, (string)$txt));
}

function deleteQ($table, $where = null) {
    global $conn;
    $command = "DELETE FROM " . $table;
    if ($where != null && $where !== '') {
        $command .= " WHERE " . $where;
    }
    return $command;
}

/*
Fungsi   : DbOrFail()
Kenapa   : crud::insert() / crud::update() / crud::delete() (di
           crudClass.php) MENANGKAP PDOException sendiri dan hanya
           `return false` -- pesan errornya tersimpan di $db->getResult(),
           TIDAK pernah dilempar ulang sebagai exception. Akibatnya kalau
           kode pemanggil tidak mengecek return value-nya secara eksplisit,
           kegagalan insert/update jadi senyap: transaksi Postgres sudah
           aborted, tapi PHP tetap lanjut ke statement berikutnya sampai
           akhirnya meledak sebagai "25P02: current transaction is aborted"
           di query lain yang sebenarnya tidak bersalah.
Cara pakai: bungkus SETIAP panggilan $db->insert()/update()/delete() yang
           ada di dalam try/beginTransaction() dengan fungsi ini, supaya kegagalan
           langsung ketahuan & transaksi langsung rollback dengan pesan asli dari
           Postgres -- bukan pesan 25P02 yang membingungkan.
           DbOrFail($db, $db->insert('journal_entries', [...]), 'insert journal_entries');
Throws Exception dengan pesan asli dari $db->getResult() jika $ok === false.
*/
function DbOrFail($db, $ok, $context = '') {
    if ($ok === false) {
        $raw = $db->getResult();
        $decoded = json_decode($raw, true);
        $msg = $decoded['message'] ?? $raw ?? 'Operasi database gagal (tanpa pesan detail).';
        throw new Exception(($context ? "[{$context}] " : '') . $msg);
    }
    return $ok;
}

/*
Daftar reference_type jurnal yang dikenal aplikasi.
[PATCH 2026-11-15 F-3.1] journal_entries.reference_type bertipe VARCHAR (bukan enum), sehingga tanpa
daftar ini nilai bebas bisa tersimpan. Tambah 'material_leftover' (retur sisa material proyek,
material.leftoverCRD.php) dan 'subcon_leftover_buyback' (buy-back sisa subkontraktor, rancangan
audit hulu-hilir §9.1) yang sebelumnya belum terdaftar -> posting jurnalnya ditolak/senyap.
*/
if (!defined('JRN_VALID_REF_TYPES')) {
    define('JRN_VALID_REF_TYPES', implode('|', [
        'sales_univoice', 'payment_entry', 'manual_entry', 'closing_entry', 'adjustment',
        'wh_receiving', 'purchase_grn', 'purchase_invoice', 'purchase_return',
        'project_invoice', 'project_payment', 'material_out', 'supplier_return',
        'wip_release', 'stock_transfer', 'sales_proyekoice',
        'material_leftover', 'subcon_leftover_buyback', 'supplier_payment',
        'subcon_progress', 'subcon_payment', 'subcon_invoice', 'subcon_invoice_pay', 'project_petty_cash',
        'project_invoice_pokok', 'project_invoice_ppn', 'project_invoice_retention',
    ]));
}

/** Benarkah $refType termasuk reference_type jurnal yang terdaftar (validasi in_array, case-sensitive). */
function AutoPostRefKnown(string $refType): bool {
    return in_array($refType, explode('|', JRN_VALID_REF_TYPES), true);
}

/*
Fungsi      : AutoPostJournal()
Lokasi      : function.all.php (shared, dipakai lintas modul)
Tujuan      : Generate jurnal otomatis dari modul transaksi (Sales Invoice,
              Purchase GRN, Customer Payment, dll) berdasarkan rule yang
              sudah didefinisikan di tabel fiscal_config.
Cara pakai dari modul lain (contoh setelah simpan Sales Invoice baru):
    require_once __DIR__ . '/../php-func/function.all.php';
    $result = AutoPostJournal($db, [
        'rule_code'      => 'SLSCASH',           // cocokkan ke fiscal_config.rule_code
        'reference_type' => 'sales_univoice',    // harus salah satu nilai enum reference_type
        'reference_id'   => $newInvoiceId,       // id record di tabel sumber (sales_univoices dkk)
        'journal_date'   => $univoiceDate,       // tanggal transaksi
        'amount'         => $totalAmount,        // nominal transaksi
        'description'    => 'Invoice ' . $univoiceNo
    ]);
    if (!$result['success']) {
        // tangani error -- misal rule tidak ditemukan, atau periode closed.
        // Modul pemanggil TETAP bisa lanjut simpan transaksinya (jurnal
        // gagal dibuat bukan berarti transaksi sumber harus dibatalkan --
        // itu keputusan bisnis, sesuaikan sesuai kebutuhan Anda).
    }
--------------------------------------------------------------------------
UPGRADE: Override akun per transaksi (mis. Payment Entry dengan combo
pilihan Kas/Bank dinamis dari user, bukan akun tetap dari fiscal_config).
rule_code TETAP WAJIB diisi dan tetap divalidasi ke fiscal_config -- rule
dipakai untuk kontrol/audit bahwa hanya kombinasi posting yang sudah
didaftarkan yang boleh jalan, dan sebagai fallback account bila override
tidak dikirim. Tambahkan parameter opsional:
    'debit_account_id'  => int   // override akun debit rule utk transaksi ini
    'credit_account_id' => int   // override akun kredit rule utk transaksi ini
Contoh Payment Entry (Kas/Bank dipilih user, kredit ikut rule AR/Uang Muka):
    AutoPostJournal($db, [
        'rule_code'         => 'PAY_AR',
        'reference_type'    => 'payment_entry',
        'reference_id'      => $paymentId,
        'journal_date'      => $payDate,
        'amount'            => $allocatedTotal,
        'description'       => 'Pelunasan Invoice ' . $paymentNo,
        'debit_account_id'  => $accountId,   // akun Kas/Bank pilihan user
    ]);
Return: ['success' => bool, 'message' => string, 'journal_id' => int|null]
*/
function AutoPostJournal($db, $params) {
    $ruleCode      = $params['rule_code'] ?? '';
    $referenceType = $params['reference_type'] ?? '';
    $referenceId   = intval($params['reference_id'] ?? 0);
    $journalDate   = $params['journal_date'] ?? date('Y-m-d');
    $amount        = Str2N($params['amount'] ?? 0);
    $description   = $params['description'] ?? '';

    // Override opsional -- kalau diisi, dipakai menggantikan akun dari rule.
    $debitAccountIdOverride  = intval($params['debit_account_id']  ?? 0);
    $creditAccountIdOverride = intval($params['credit_account_id'] ?? 0);

    if (empty($ruleCode) || empty($referenceType) || $amount <= 0) {
        return ['success' => false, 'message' => 'Parameter AutoPostJournal tidak lengkap (rule_code/reference_type/amount).', 'journal_id' => null];
    }

    // [PATCH 2026-11-15 F-3.1] reference_type wajib terdaftar di JRN_VALID_REF_TYPES (validasi in_array)
    // agar nilai typo/tak dikenal (mis. 'material_leftover' sebelum patch ini) tidak lolak ke journal_entries.
    if (!AutoPostRefKnown($referenceType)) {
        return ['success' => false, 'message' => "reference_type '{$referenceType}' tidak terdaftar. Daftar valid: " . JRN_VALID_REF_TYPES . '.', 'journal_id' => null];
    }

    // 1. Cari rule di fiscal_config (tetap wajib ada & aktif, sebagai kontrol
    //    posting resmi -- walau akunnya nanti bisa di-override per transaksi)
    $stmtRule = $db->prepare("SELECT debit_account_id, credit_account_id, rule_name FROM fiscal_config WHERE rule_code = :code AND is_active = true");
    $stmtRule->execute(['code' => $ruleCode]);
    $rule = $stmtRule->fetch(PDO::FETCH_ASSOC);
    if (!$rule) {
        return ['success' => false, 'message' => "Rule posting '{$ruleCode}' tidak ditemukan atau tidak aktif di fiscal_config.", 'journal_id' => null];
    }

    $debitAccountId  = $debitAccountIdOverride  > 0 ? $debitAccountIdOverride  : intval($rule['debit_account_id']);
    $creditAccountId = $creditAccountIdOverride > 0 ? $creditAccountIdOverride : intval($rule['credit_account_id']);
    if ($debitAccountId <= 0 || $creditAccountId <= 0) {
        return ['success' => false, 'message' => "Akun debit/kredit untuk rule '{$ruleCode}' tidak valid (cek fiscal_config atau override yang dikirim).", 'journal_id' => null];
    }

    // 2. Cari periode akuntansi berdasarkan tanggal transaksi
    $stmtPeriod = $db->prepare("
SELECT id, is_closed FROM accounting_periods
WHERE :jdate BETWEEN start_date AND end_date
LIMIT 1
");
    $stmtPeriod->execute(['jdate' => $journalDate]);
    $period = $stmtPeriod->fetch(PDO::FETCH_ASSOC);
    if (!$period) {
        return ['success' => false, 'message' => "Tidak ada periode akuntansi yang mencakup tanggal {$journalDate}. Buat periode-nya dulu di menu Fiscal Period.", 'journal_id' => null];
    }
    if ($period['is_closed']) {
        return ['success' => false, 'message' => "Periode akuntansi untuk tanggal {$journalDate} sudah ditutup. Jurnal otomatis tidak bisa dibuat.", 'journal_id' => null];
    }

    // 3. Buat header jurnal -- langsung status 'posted' (bukan draft), karena
    //    ini auto-generate dari transaksi yang sudah tervalidasi di modul asal.
    // [FIX-REFNO] CreateRefNo() memakai koneksi pg terpisah ($conn) sehingga TIDAK melihat jurnal yang baru di-insert
    //             lewat PDO ($db) dan belum di-commit -> posting >1 jurnal dalam satu transaksi menghasilkan ref_no kembar
    //             (unique violation journal_entries_journal_no_key). Nomor jurnal sekarang dibuat lewat $db (koneksi/transaksi yang sama).
    $refNo = JournalNextRefNo($db); // JV = Journal Voucher (auto)

    try {
        DbOrFail($db, $db->insert('journal_entries', [
            'ref_no'         => $refNo,
            'journal_date'   => $journalDate,
            'period_id'      => $period['id'],
            'reference_type' => $referenceType,
            'reference_id'   => $referenceId,
            'description'    => $description ?: $rule['rule_name'],
            'status'         => 'posted',
            'posted_by'      => $_SESSION['user_id'] ?? null,
            'posted_at'      => date('Y-m-d H:i:s')
        ]), 'insert journal_entries');

        $stmtNewId = $db->prepare("SELECT id FROM journal_entries WHERE ref_no = :no");
        $stmtNewId->execute(['no' => $refNo]);
        $journalId = $stmtNewId->fetch(PDO::FETCH_ASSOC)['id'] ?? null;
        if (!$journalId) {
            return ['success' => false, 'message' => 'Gagal membuat header jurnal.', 'journal_id' => null];
        }

        // 4. Insert 2 baris (debit & kredit) -- pakai akun hasil override jika ada
        DbOrFail($db, $db->insert('journal_lines', [
            'journal_id'  => $journalId,
            'account_id'  => $debitAccountId,
            'debit'       => $amount,
            'credit'      => 0,
            'description' => $description
        ]), 'insert journal_lines (debit)');

        DbOrFail($db, $db->insert('journal_lines', [
            'journal_id'  => $journalId,
            'account_id'  => $creditAccountId,
            'debit'       => 0,
            'credit'      => $amount,
            'description' => $description
        ]), 'insert journal_lines (credit)');
    } catch (Exception $e) {
        // Pesan asli dari Postgres (mis. constraint reference_type/status,
        // FK period_id/account_id tidak valid, dsb) dikembalikan ke pemanggil
        // -- bukan dibiarkan jadi 25P02 senyap di query lain.
        return ['success' => false, 'message' => $e->getMessage(), 'journal_id' => null];
    }

    return ['success' => true, 'message' => "Jurnal otomatis {$refNo} berhasil dibuat.", 'journal_id' => $journalId];
}

/*
Fungsi   : ensure_period_open()
Tujuan   : Memeriksa apakah suatu tanggal transaksi jatuh pada periode akuntansi
           yang sudah ditutup (is_closed = true). Mengembalikan array [success => bool, message => string]
           atau melempar exception/menghentikan eksekusi bila ditutup.
*/
function ensure_period_open($db, $transactionDate) {
    if (empty($transactionDate)) {
        return ['success' => false, 'message' => 'Tanggal transaksi tidak boleh kosong untuk validasi periode.'];
    }
    try {
        $stmt = $db->prepare("
            SELECT id, period_name, is_closed
            FROM accounting_periods
            WHERE :tdate BETWEEN start_date AND end_date
            LIMIT 1
        ");
        $stmt->execute(['tdate' => $transactionDate]);
        $period = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$period) {
            return ['success' => false, 'message' => "Tidak ada periode akuntansi yang mencakup tanggal {$transactionDate}. Buat periode-nya terlebih dahulu di menu Fiscal Period."];
        }

        if ($period['is_closed'] === true || $period['is_closed'] === 't' || $period['is_closed'] === 1 || $period['is_closed'] === '1') {
            return ['success' => false, 'message' => "Periode akuntansi '{$period['period_name']}' untuk tanggal {$transactionDate} sudah ditutup (Closed). Transaksi penambahan, perubahan, atau penghapusan diblokir."];
        }

        return ['success' => true, 'period_id' => $period['id']];
    } catch (Throwable $e) {
        return ['success' => false, 'message' => 'Gagal memvalidasi periode akuntansi: ' . $e->getMessage()];
    }
}

/*
Fungsi   : ReverseJournalByReference()
Tujuan   : Hapus semua jurnal (header + lines) yang tercatat untuk sebuah
           reference_type + reference_id tertentu. Dipakai saat modul
           sumber (Payment Entry, Sales Invoice, dll) di-update atau
           dihapus, sebelum AutoPostJournal() dipanggil ulang.
Catatan  : Satu reference_type+reference_id bisa punya LEBIH DARI SATU
           journal_entries (mis. Payment Entry dengan alokasi Piutang +
           Uang Muka = 2 kali panggil AutoPostJournal = 2 journal_entries).
           Fungsi ini menghapus semuanya sekaligus.
Return: int  -> jumlah journal_entries yang dihapus
*/
function ReverseJournalByReference($db, $referenceType, $referenceId) {
    $referenceId = intval($referenceId);
    if (empty($referenceType) || $referenceId <= 0) {
        return 0;
    }
    $stmtFind = $db->prepare("SELECT id FROM journal_entries WHERE reference_type = :rtype AND reference_id = :rid");
    $stmtFind->execute(['rtype' => $referenceType, 'rid' => $referenceId]);
    $journalIds = $stmtFind->fetchAll(PDO::FETCH_COLUMN);
    if (!$journalIds) {
        return 0;
    }
    // [F-03] jurnal di periode tertutup tidak boleh dihapus
    $stmtClosed = $db->prepare("SELECT 1 FROM journal_entries j JOIN accounting_periods p ON j.journal_date BETWEEN p.start_date AND p.end_date
                                WHERE j.reference_type = :rtype AND j.reference_id = :rid AND p.is_closed LIMIT 1");
    $stmtClosed->execute(['rtype' => $referenceType, 'rid' => $referenceId]);
    if ($stmtClosed->fetchColumn()) {
        throw new Exception("Periode akuntansi jurnal ini sudah ditutup. Buka periode atau buat jurnal koreksi di periode berjalan.");
    }
    $stmtDelLines  = $db->prepare("DELETE FROM journal_lines WHERE journal_id = :jid");
    $stmtDelHeader = $db->prepare("DELETE FROM journal_entries WHERE id = :jid");
    foreach ($journalIds as $jid) {
        $stmtDelLines->execute(['jid' => $jid]);
        $stmtDelHeader->execute(['jid' => $jid]);
    }
    return count($journalIds);
}

/*
Fungsi   : JournalNextRefNo()   [FIX-REFNO]
Tujuan   : Nomor jurnal berikutnya format JV-YYMM-NNNNN (sama dengan CreateRefNo) tetapi dibaca lewat PDO $db,
           jadi ikut melihat baris yang belum di-commit pada transaksi yang sama.
           Advisory lock transaksi mencegah dua proses mengambil nomor yang sama bersamaan.
*/
function JournalNextRefNo($db) {
    $prefix = 'JV-' . date('ym') . '-';
    $db->query("SELECT pg_advisory_xact_lock(7001)");   // lock dilepas otomatis saat COMMIT/ROLLBACK
    $st = $db->prepare("SELECT COALESCE(MAX(CAST(RIGHT(ref_no, 5) AS int)), 0) + 1
FROM journal_entries
WHERE ref_no ~ :pat");
    $st->execute(['pat' => '^' . $prefix . '[0-9]{5}$']);
    return $prefix . str_pad((string)intval($st->fetchColumn()), 5, '0', STR_PAD_LEFT);
}

/*
Fungsi   : PostStockMovement()
Tujuan   : Catat 1 baris pergerakan stok (IN atau OUT) ke ledger
           stock_movements. Dipakai oleh GRN (IN), Sales Delivery (OUT),
           Stock Transfer (IN+OUT sepasang), Purchase/Sales Return, dll.
$params = [
    'movement_date'  => 'YYYY-MM-DD',  (required)
    'item_id'        => int,            (required)
    'grade_id'       => int|null,
    'warehouse_id'   => int,            (required)
    'movement_type'  => 'IN'|'OUT',     (required)
    'qty'            => float,          (required, > 0)
    'unit_cost'      => float,          (optional, default 0)
    'reference_type' => string,         (required)
    'reference_id'   => int,            (required)
    'reference_no'   => string,         (optional, buat tampilan cepat)
    'remark'         => string,
]
Return: int  -> id baris stock_movements yang baru diinsert
Throws Exception kalau parameter wajib kosong / movement_type tidak valid.
*/
function PostStockMovement($db, $params) {
    $movementDate  = $params['movement_date'] ?? null;
    $itemId        = intval($params['item_id'] ?? 0);
    $gradeId       = isset($params['grade_id']) && $params['grade_id'] !== '' ? intval($params['grade_id']) : null;
    $warehouseId   = intval($params['warehouse_id'] ?? 0);
    $binLocationId = isset($params['bin_location_id']) && (int)$params['bin_location_id'] > 0 ? (int)$params['bin_location_id'] : null;
    $movementType  = strtoupper($params['movement_type'] ?? '');
    $qty           = round(floatval($params['qty'] ?? 0), 4);
    $unitCost      = round(floatval($params['unit_cost'] ?? 0), 4);
    $referenceType = $params['reference_type'] ?? '';
    $referenceId   = intval($params['reference_id'] ?? 0);
    $referenceNo   = $params['reference_no'] ?? null;
    $remark        = $params['remark'] ?? null;

    if (empty($movementDate) || $itemId <= 0 || $warehouseId <= 0 || $qty <= 0) {
        throw new Exception("Parameter PostStockMovement tidak lengkap (movement_date/item_id/warehouse_id/qty wajib diisi & valid).");
    }
    if (!in_array($movementType, ['IN', 'OUT'], true)) {
        throw new Exception("movement_type harus 'IN' atau 'OUT', diterima: '{$movementType}'.");
    }
    if (empty($referenceType) || $referenceId <= 0) {
        throw new Exception("Parameter PostStockMovement tidak lengkap (reference_type/reference_id wajib diisi).");
    }

    $ok = $db->insert('stock_movements', [
        'movement_date'  => $movementDate,
        'item_id'        => $itemId,
        'grade_id'       => $gradeId,
        'warehouse_id'    => $warehouseId,
        'bin_location_id' => $binLocationId,
        'movement_type'  => $movementType,
        'qty'            => $qty,
        'unit_cost'      => $unitCost,
        'reference_type' => $referenceType,
        'reference_id'   => $referenceId,
        'reference_no'   => $referenceNo,
        'remark'         => $remark,
        'created_by'     => $_SESSION['user_id'] ?? null
    ]);
    if ($ok === false) {
        throw new Exception("Gagal insert stock_movements: " . $db->getResult());
    }
    return $db->lastInsertId();
}

/*
Fungsi   : ReverseStockMovementByReference()
Tujuan   : Hapus semua baris stock_movements untuk reference_type +
           reference_id tertentu. Dipakai saat modul sumber (GRN, Sales
           Delivery, dll) di-update atau dihapus, sebelum
           PostStockMovement() dipanggil ulang.
Return: int -> jumlah baris yang dihapus
*/
function ReverseStockMovementByReference($db, $referenceType, $referenceId) {
    $referenceId = intval($referenceId);
    if (empty($referenceType) || $referenceId <= 0) {
        return 0;
    }
    $stmtCount = $db->prepare("SELECT COUNT(*) FROM stock_movements WHERE reference_type = :rtype AND reference_id = :rid");
    $stmtCount->execute(['rtype' => $referenceType, 'rid' => $referenceId]);
    $count = intval($stmtCount->fetchColumn());
    if ($count > 0) {
        $stmtDel = $db->prepare("DELETE FROM stock_movements WHERE reference_type = :rtype AND reference_id = :rid");
        $stmtDel->execute(['rtype' => $referenceType, 'rid' => $referenceId]);
    }
    return $count;
}

/*
Fungsi   : GetStockBalance()
Tujuan   : Ambil saldo stok saat ini untuk 1 item (+grade opsional) di
           1 gudang tertentu, langsung dari view_stock_balance.

           [CLIENT-SUPPLIED 2026-11-15 F-4.1] view_stock_balance TIDAK diubah (view tanpa
           material_source dipakai modul lain, mengganti definition-nya berisiko untuk
           instalasi lama). Saldo dihitung langsung dari stock_movements di sini, sehingga
           aman dan tidak bergantung pada kolom view.
*/
function GetStockBalance($db, $itemId, $gradeId, $warehouseId) {
    $sql = "SELECT COALESCE(SUM(CASE WHEN movement_type = 'IN' THEN qty ELSE -qty END), 0) AS balance_qty
              FROM stock_movements
             WHERE item_id = :item_id AND warehouse_id = :warehouse_id " . ($gradeId ? "AND grade_id = :grade_id" : "AND grade_id IS NULL");
    $stmt = $db->prepare($sql);
    $params = ['item_id' => $itemId, 'warehouse_id' => $warehouseId];
    if ($gradeId) { $params['grade_id'] = $gradeId; }
    $stmt->execute($params);
    $balance = $stmt->fetchColumn();
    return $balance !== false ? round(floatval($balance), 4) : 0.0;
}

/*
Fungsi   : GetProjectStockMap()
Tujuan   : Ambil saldo stok per material yang DAPAT DIPAKAI oleh suatu
           proyek, untuk pengecekan inventory di Purchase Planning / PO.
           "Dapat dipakai" = stok tersimpan di gudang milik proyek itu
           sendiri (warehouses.project_id) ATAU gudang bersama yang tidak
           dibind ke proyek mana pun (warehouses.project_id IS NULL, mis.
           Gudang Pusat). Stok di gudang milik PROYEK LAIN tidak dihitung
           (catatan: material tsb bukan milik proyek ini).
           Item diidentifikasi lewat stock_movements.item_id = materials.id.
$params  : $db (PDO crud), $projectId (int)
Return   : array [material_id => qty_tersedia(float)]
*/
function GetProjectStockMap($db, $projectId) {
    $projectId = (int)$projectId;
    if ($projectId <= 0) return [];
    $st = $db->prepare("
        SELECT sm.item_id AS material_id,
               SUM(CASE WHEN sm.movement_type = 'IN' THEN sm.qty ELSE -sm.qty END) AS balance_qty
          FROM public.stock_movements sm
          JOIN public.warehouses w ON w.id = sm.warehouse_id
         WHERE w.project_id = :pid OR w.project_id IS NULL
         GROUP BY sm.item_id
    ");
    $st->execute([':pid' => $projectId]);
    $map = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $mid = (int)$r['material_id'];
        $qty = round(floatval($r['balance_qty']), 4);
        $map[$mid] = $qty > 0 ? $qty : 0.0;
    }
    return $map;
}

/*
Fungsi   : RecalcGrnStatus()
Tujuan   : Hitung ulang status GRN (open/partial/closed) berdasarkan
           qty_received di grn_dtl vs total qty yang sudah di-posting
           lewat wh_receiving (status 'posted').
[FIX]    : Semua query memakai koneksi global $conn -- pg_query_params()
           wajib menerima koneksi sebagai argumen pertama. DbOrFail()
           tidak dipakai di sini karena itu untuk wrapper PDO ($db),
           bukan resource hasil pg_query_params().
*/
function RecalcGrnStatus($grn_hdr_id, $db = null) {
    $grn_hdr_id = (int)$grn_hdr_id;
    $sql = "SELECT
COUNT(*) AS total_items,
SUM(CASE WHEN (gd.qty_received - COALESCE(wd.qty_wh_sum,0)) <= 0 THEN 1 ELSE 0 END) AS fully_received,
SUM(CASE WHEN COALESCE(wd.qty_wh_sum,0) > 0
AND (gd.qty_received - COALESCE(wd.qty_wh_sum,0)) > 0 THEN 1 ELSE 0 END) AS partially_received
FROM grn_dtl gd
LEFT JOIN (
SELECT d.grn_dtl_id, SUM(d.qty_received) AS qty_wh_sum
FROM wh_receiving_dtl d
JOIN wh_receiving_hdr h ON h.id = d.wh_receiving_hdr_id AND h.status = 'posted'
GROUP BY d.grn_dtl_id
) wd ON wd.grn_dtl_id = gd.id
WHERE gd.grn_hdr_id = " . ($db !== null ? ':id' : '$1');
    if ($db !== null) {
        $st = $db->prepare($sql); $st->execute([':id' => $grn_hdr_id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
    } else {
        global $conn;
        $res = pg_query_params($conn, $sql, [$grn_hdr_id]);
        if ($res === false) throw new Exception('[RecalcGrnStatus] ' . pg_last_error($conn));
        $row = pg_fetch_assoc($res);
    }
    if ((int)$row['total_items'] === 0) $status = 'open';
    elseif ((int)$row['fully_received'] === (int)$row['total_items']) $status = 'closed';
    elseif ((int)$row['fully_received'] > 0 || (int)$row['partially_received'] > 0) $status = 'partial';
    else $status = 'open';
    if ($db !== null) {
        $st = $db->prepare("UPDATE grn_hdr SET status = :s WHERE id = :id");
        $st->execute([':s' => $status, ':id' => $grn_hdr_id]);
    } else {
        global $conn;
        $res = pg_query_params($conn, "UPDATE grn_hdr SET status = $1 WHERE id = $2", [$status, $grn_hdr_id]);
        if ($res === false) throw new Exception('[RecalcGrnStatus update] ' . pg_last_error($conn));
    }
    return $status;
}

// Include AI client for vision extraction support
require_once __DIR__ . '/ai_client.php';

function mpCallChatGPT($prompt, $timeout = 30) {
    // [REFACTOR 2026-12-15] Dialihkan ke ai_client.php untuk konfigurasi dinamis
    // File ini hanya wrapper untuk kompatibilitas backward
    $db = $GLOBALS['conn'] ?? null;
    if (!$db) {
        $dbHost = getenv('RAB_DB_HOST') ?: '127.0.0.1';
        $dbPort = getenv('RAB_DB_PORT') ?: '5432';
        $dbUser = getenv('RAB_DB_USER') ?: 'postgres';
        $dbDatabase = getenv('RAB_DB_NAME') ?: 'proyekGMN_test';
        $dbPass = getenv('DB_PASSWORD') ?: '';
        $dsn = "pgsql:host={$dbHost};port={$dbPort};dbname={$dbDatabase}";
        try {
            $db = new PDO($dsn, $dbUser, $dbPass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        } catch (Exception $e) {
            throw new Exception('OPENAI_API_KEY tidak tersedia: tidak ada database connection');
        }
    }

    $result = ai_request($db, 'FUNCTION_CHATGPT', (string)$prompt, ['provider' => 'openai', 'timeout' => $timeout], $_SESSION['user_id'] ?? 0);

    if (!$result['success']) {
        throw new Exception($result['error']);
    }
    return $result['response'];
}

function CreateRefNoDb($db, $table, $column, $prefix) {
    // [GAP-GEN-01] tambah tabel invoice & pembayaran: subcon_invoices, subcon_invoice_payments,
    // project_invoices. Kolom & prefix divalidasi tetap (allowlist) supaya tidak bisa dipakai
    // sebagai vektor injeksi nama tabel/kolom.
    $allowed = ['wh_receiving_hdr'=>'ref_no', 'supplier_payments'=>'payment_no',
                'purchase_orders'=>'po_number',
        'project_material_allocations' => 'allocation_no', 'grn_hdr'=>'ref_no', 'purchase_invoice_hdr'=>'inv_no',
                'subcon_invoices'=>'invoice_no', 'subcon_invoice_payments'=>'payment_no',
                'project_invoices'=>'inv_no'];
    if (!isset($allowed[$table]) || $allowed[$table] !== $column) throw new Exception('CreateRefNoDb: tabel/kolom tidak diizinkan.');
    $prefix = preg_replace('/[^A-Z0-9]/', '', strtoupper((string)$prefix));
    if ($prefix === '') throw new Exception('CreateRefNoDb: prefix tidak valid.');
    $db->query("SELECT pg_advisory_xact_lock(" . (int)crc32($table . '.' . $column) . ")");
    $p = $prefix . '-' . date('ym') . '-';
    $st = $db->prepare("SELECT COALESCE(MAX(CAST(RIGHT($column, 5) AS int)), 0) + 1 FROM $table WHERE $column ~ :pat");
    $st->execute([':pat' => '^' . $p . '[0-9]{5}$']);
    return $p . str_pad((string)intval($st->fetchColumn()), 5, '0', STR_PAD_LEFT);
}

// ============================================================
// [F-1.2 2026-11-16] SATU RUMUS "realisasi biaya proyek" (HPP).
// Sumber kebenaran tunggal: view public.v_project_actual_cost
// (migration sql/2026-11-16.project_actual_cost_view.sql).
// Dipakai oleh: project.analysis.php (dash_project_context), project.progressCRD.php (prog_metrics),
//               project.wipreleaseCRD.php (wr_calc). JANGAN hitung ulang dengan rumus sendiri.
// ============================================================
if (!function_exists('ProjectActualCost')) {
    /**
     * Kembalikan baris v_project_actual_cost untuk satu proyek (null bila view/proyek tidak ada).
     * @param PDO   $db             Koneksi PDO (dalam transaksi apa pun).
     * @param int   $pid            ID proyek.
     * @param float|null $progressOverride Bila diisi, earned value dihitung seolah progress sebesar ini
     *                             (dipakai saat verifikasi klaim). cost_* TIDAK ikut berubah.
     * @return array|null          [project_id, progress, budget_base, rab_budget, cost_material, cost_expense,
     *                              cost_subcon, cost_total, hpp_released, wip_remaining, earned_value, cpi]
     */
    function ProjectActualCost($db, int $pid, ?float $progressOverride = null): ?array {
        try {
            $st = $db->prepare("SELECT project_id, project_name, project_status, progress,
                                       budget_base_raw, rab_budget,
                                       cost_material, cost_expense, cost_subcon, cost_total,
                                       hpp_released, wip_remaining
                                  FROM public.v_project_actual_cost
                                 WHERE project_id = :p");
            $st->execute([':p' => $pid]);
            $r = $st->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log('[function.all] ProjectActualCost: view tidak tersedia / gagal: ' . $e->getMessage()
                . ' -- jalankan migration sql/2026-11-16.project_actual_cost_view.sql');
            return null;
        }
        if (!$r) return null;
        $progress = $progressOverride !== null ? (float)$progressOverride : (float)$r['progress'];
        $budgetBase = (float)$r['budget_base_raw'] > 0 ? (float)$r['budget_base_raw'] : (float)$r['rab_budget'];
        $cm = (float)$r['cost_material'];
        $ce = (float)$r['cost_expense'];
        $cs = (float)$r['cost_subcon'];
        $total = (float)$r['cost_total'];
        if ($total <= 0.000001) $total = $cm + $ce + $cs;   // jaga konsistensi bila kolom view berubah
        $ev = $budgetBase * $progress / 100.0;
        $cpi = $total > 0 ? round($ev / $total, 4) : null;
        return [
            'project_id'    => (int)$r['project_id'],
            'project_name'  => (string)$r['project_name'],
            'project_status'=> (string)$r['project_status'],
            'progress'      => (int)round($progress),
            'budget_base'   => round($budgetBase, 2),
            'rab_budget'    => round((float)$r['rab_budget'], 2),
            'cost_material' => round($cm, 2),
            'cost_expense'  => round($ce, 2),
            'cost_subcon'   => round($cs, 2),
            'cost_total'    => round($total, 2),
            'hpp_released'  => round((float)$r['hpp_released'], 2),
            'wip_remaining' => round((float)$r['wip_remaining'], 2),
            'earned_value'  => round($ev, 2),
            'cpi'           => $cpi,
        ];
    }
}

// Global Active Period Validation Helper (High - Titik 7)
if (!function_exists('validate_active_period')) {
    function validate_active_period($db, string $date): void {
        if (trim($date) === '') return;
        $st = $db->prepare("SELECT is_closed FROM public.accounting_periods WHERE :d BETWEEN start_date AND end_date LIMIT 1");
        $st->execute([':d' => $date]);
        $isClosed = $st->fetchColumn();
        if ($isClosed === true || $isClosed === 't' || $isClosed === '1') {
            throw new Exception("Transaksi ditolak: Tanggal {$date} berada pada Periode Akuntansi yang sudah ditutup (Closed Period).");
        }
    }
}
