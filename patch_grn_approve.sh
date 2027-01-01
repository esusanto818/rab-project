#!/bin/bash
set -e

echo "1. Mencari file yang berisi tombol 'Lihat Foto SJ'..."
TARGET_FILE=$(grep -rl --exclude-dir={node_modules,_local_backups,ext-3.4.1,fonts,img,pdf} "Lihat Foto SJ" js php-crud views includes . 2>/dev/null | head -n 1)

if [ -z "$TARGET_FILE" ]; then
    echo "ERROR: Teks 'Lihat Foto SJ' tidak ditemukan di dalam ~/proyekgmn-dev."
    exit 1
fi

echo "   -> Ditemukan di: $TARGET_FILE"
cp "$TARGET_FILE" "${TARGET_FILE}.bak"
echo "   -> Backup disimpan: ${TARGET_FILE}.bak"

echo "2. Membuat endpoint PHP di php-crud/ajax_approve_grn.php..."
mkdir -p php-crud
cat << 'PHP' > php-crud/ajax_approve_grn.php
<?php
header('Content-Type: application/json');
$no_grn = trim($_POST['no_grn'] ?? '');
if ($no_grn === '') {
    echo json_encode(['status' => 'error', 'message' => 'No GRN tidak terbaca']);
    exit;
}

// Muat file koneksi dari folder includes atau php-crud
$root = realpath(__DIR__ . '/..');
foreach (glob("$root/{includes,php-crud,php,database}/*.php", GLOB_BRACE) as $cfg) {
    $txt = @file_get_contents($cfg);
    if ($txt && preg_match('/(mysqli_connect|new\s+mysqli|new\s+PDO|\$db_name|\$dbname)/i', $txt)) {
        @include_once $cfg;
    }
}

// Deteksi variabel koneksi aktif ($conn, $koneksi, $db, $mysqli, $pdo)
$mysqli_conn = null;
foreach (['conn', 'koneksi', 'db', 'mysqli', 'con'] as $v) {
    if (isset($$v) && $$v instanceof mysqli) {
        $mysqli_conn = $$v;
        break;
    }
}

// Fallback baca kredensial dari file PHP jika object koneksi belum terbuka
if (!$mysqli_conn) {
    $host = '127.0.0.1'; $user = 'root'; $pass = ''; $dbname = '';
    foreach (glob("$root/{includes,php-crud,php,database}/*.php", GLOB_BRACE) as $cfg) {
        $txt = @file_get_contents($cfg);
        if (preg_match('/mysqli_connect\s*\(\s*[\'"]([^\'"]+)[\'"]\s*,\s*[\'"]([^\'"]+)[\'"]\s*,\s*[\'"]([^\'"]*)[\'"]\s*,\s*[\'"]([^\'"]+)[\'"]/', $txt, $m)) {
            list(, $host, $user, $pass, $dbname) = $m; break;
        }
    }
    if ($dbname !== '') {
        $mysqli_conn = @new mysqli($host, $user, $pass, $dbname);
    }
}

if (!$mysqli_conn || $mysqli_conn->connect_error) {
    echo json_encode(['status' => 'error', 'message' => 'Koneksi database gagal ditemukan']);
    exit;
}

$safe_grn = $mysqli_conn->real_escape_string($no_grn);
$updated = false;

// Cari otomatis tabel yang memiliki kolom no_grn dan kolom approval
$q = $mysqli_conn->query("
    SELECT c1.TABLE_NAME, c1.COLUMN_NAME AS grn_col, c2.COLUMN_NAME AS app_col
    FROM INFORMATION_SCHEMA.COLUMNS c1
    JOIN INFORMATION_SCHEMA.COLUMNS c2 
      ON c1.TABLE_SCHEMA = c2.TABLE_SCHEMA AND c1.TABLE_NAME = c2.TABLE_NAME
    WHERE c1.TABLE_SCHEMA = DATABASE()
      AND c1.COLUMN_NAME LIKE '%no_grn%'
      AND c2.COLUMN_NAME LIKE '%approv%'
");

if ($q) {
    while ($row = $q->fetch_assoc()) {
        $tbl = $row['TABLE_NAME'];
        $gcol = $row['grn_col'];
        $acol = $row['app_col'];
        $mysqli_conn->query("UPDATE `$tbl` SET `$acol` = 'APPROVED' WHERE `$gcol` = '$safe_grn'");
        if ($mysqli_conn->affected_rows > 0) {
            $updated = true;
            break;
        }
    }
}

echo json_encode([
    'status' => $updated ? 'ok' : 'error',
    'no_grn' => $no_grn,
    'message' => $updated ? 'Berhasil di-approve' : 'Data GRN sudah APPROVED atau tidak ditemukan'
]);
PHP

echo "3. Menyisipkan tombol Approve GRN ke $TARGET_FILE..."
php -r '
$file = $argv[1];
$code = file_get_contents($file);
$is_js = (substr($file, -3) === ".js");

if (strpos($code, "quickApproveGRN") !== false) {
    echo "   -> Tombol Approve GRN sudah terpasang sebelumnya.\n";
    exit(0);
}

$btn_html = "<button type=\"button\" id=\"btn-quick-approve-grn\" onclick=\"window.quickApproveGRN()\" style=\"background:#16a34a;color:#fff;border:none;padding:6px 14px;border-radius:4px;font-weight:600;cursor:pointer;margin-left:8px;\">✓ Approve GRN</button>";

$js_func = "
window.quickApproveGRN = function() {
    var m = document.body.innerText.match(/Detail Item GRN:\s*(GRN-[A-Z0-9-]+)/);
    var noGrn = m ? m[1] : \"\";
    if (!noGrn) { alert(\"Pilih salah satu baris GRN terlebih dahulu!\"); return; }
    if (!confirm(\"Setujui \" + noGrn + \" agar langsung tampil di W/H Rcv?\")) return;
    fetch(\"/rab-project/dev/php-crud/ajax_approve_grn.php\", {
        method: \"POST\",
        headers: {\"Content-Type\": \"application/x-www-form-urlencoded\"},
        body: \"no_grn=\" + encodeURIComponent(noGrn)
    })
    .then(function(r){ return r.json(); })
    .then(function(res){
        alert(res.no_grn + \": \" + res.message);
        if (res.status === \"ok\") { location.reload(); }
    })
    .catch(function(err){ alert(\"Error: \" + err); });
};
";

if ($is_js) {
    // Jika berada di dalam string JS, sesuaikan tanda kutip
    $btn_escaped = addslashes($btn_html);
    $patched = preg_replace("/(Lihat Foto SJ.*?<\/button>)/is", "$1 " . $btn_escaped, $code, 1, $count);
    if ($count === 0) {
        $patched = preg_replace("/(Lihat Foto SJ[^\"'\'']*)/i", "$1</button>" . $btn_escaped, $code, 1, $count);
    }
    $patched .= "\n" . $js_func;
} else {
    $patched = preg_replace("/(Lihat Foto SJ.*?<\/(?:button|a)>)/is", "$1 " . $btn_html . "\n<script>" . $js_func . "</script>", $code, 1, $count);
}

if ($count > 0) {
    file_put_contents($file, $patched);
    echo "   -> SUKSES! Tombol Approve GRN berhasil ditambahkan.\n";
} else {
    echo "   -> GAGAL mencocokkan tag tombol. Cek baris Lihat Foto SJ di $file.\n";
}
' "$TARGET_FILE"
