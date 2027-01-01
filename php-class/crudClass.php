<?php
if (basename(dirname(__DIR__)) === 'proyekgmn-dev' && getenv('RAB_DB_NAME') === false) { putenv('RAB_DB_NAME=proyekGMN_test'); }
if (!isset($_SESSION)) {
    session_start();
}
date_default_timezone_set('Asia/Jakarta');

error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);

$wwwdoc = $_SERVER["DOCUMENT_ROOT"];

$functionFile = __DIR__ . '/../php-func/function.all.php';

if (file_exists($functionFile)) {
    require_once $functionFile;
} else {
    error_log('CRUD CLASS: function.all.php tidak ditemukan: ' . $functionFile);
}

if (!class_exists('crud')) {

  class crud extends PDO {
    private $engine;
    private $host;
    private $database;
    private $user;
    private $pass;
    private $result;

    public $status;
    public $success;
    public $message;

    public function __construct() {
      global $dbHost, $dbPort, $dbDatabase, $dbUser, $dbPass;
      $this->engine   = 'pgsql';
      $this->host     = $dbHost ?? (getenv('RAB_DB_HOST') ?: '127.0.0.1');
      $this->database = $dbDatabase ?? (getenv('RAB_DB_NAME') ?: 'proyekGMN_test');
      $this->user     = $dbUser ?? (getenv('RAB_DB_USER') ?: 'postgres');
      $this->pass     = $dbPass ?? (getenv('RAB_DB_PASSWORD') ?: '');
      $port           = $dbPort ?? (getenv('RAB_DB_PORT') ?: '5432');

      $dns = $this->engine . ':dbname=' . $this->database . ";port=" . $port . ";host=" . $this->host;

      try {
          parent::__construct($dns, $this->user, $this->pass);
          $this->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

          // PERBAIKAN WARNING: Gunakan SET (Session level) alih-alih SET LOCAL (Transaction level)
          $appUser = $_SESSION['login_name'] ?? $_SESSION['username'] ?? 'system';
          $this->exec("SET app.username = " . $this->quote($appUser));

// AUDIT O-B: Identitas koneksi database aplikasi
$stmt = $this->query("
    SELECT
        current_database() AS database_name,
        session_user AS login_role,
        current_user AS effective_role,
        current_setting('application_name') AS application_name
");

$auditIdentity = $stmt->fetch(PDO::FETCH_ASSOC);
/*
error_log(
    'AUDIT DATABASE IDENTITY: ' .
    json_encode($auditIdentity)
);
*/
      } catch (PDOException $e) {
          error_log('[DATABASE] PDO connection failed: ' . $e->getMessage());
          http_response_code(500);
          exit('Database connection unavailable.');
      }
    }

    /**
     * Menjalankan kueri SELECT
     *
     * PERBAIKAN: sebelumnya method ini menangkap PDOException sendiri dan
     * hanya `return false`, sehingga kegagalan query (mis. kolom tidak ada,
     * tabel salah nama, dsb) jadi SENYAP kalau pemanggil tidak mengecek
     * return value-nya. Padahal koneksi PDO ini sudah di-set
     * PDO::ERRMODE_EXCEPTION di constructor -- niatnya memang supaya error
     * langsung ketahuan. Sekarang exception dilempar ulang (rethrow) setelah
     * detailnya tetap disimpan ke $this->result/getResult() untuk kompatibilitas
     * kode lama yang membaca itu.
     */
    public function setAppUser($username = null) {
        if (!$username) {
            $username = $_SESSION['login_name'] ?? $_SESSION['username'] ?? 'system';
        }
        // Menggunakan PDO exec / prepare
        $stmt = $this->prepare("SELECT set_config('app.username', :user, true)");
        $stmt->execute(['user' => $username]);
    }
    public function select($table, $rows = "*", $where = null, $order = null, $limit = null, $offset = null, $group = null) {
      try {
        $q = "SELECT " . $rows . " FROM " . $table;

        if ($where != null) { $q .= " WHERE " . $where; }
        if ($group != null) { $q .= " GROUP BY " . $group; }
        if ($order != null) { $q .= " ORDER BY " . $order; }
        if ($limit != null) { $q .= " LIMIT " . intval($limit); }
        if ($offset != null) { $q .= " OFFSET " . intval($offset); }

        $query = $this->prepare($q);
        $query->execute();

        $data = $query->fetchAll(PDO::FETCH_ASSOC);

        $output = array(
            "success"    => "true",
            "status"     => "Success",
            "totalCount" => count($data),
            "data"       => $data
        );

        $this->result = json_encode($output);
        return true;

      } catch (PDOException $e) {
        $errorResult = array(
            "success" => "false",
            "status"  => "Error",
            "message" => "Query Select Gagal: " . $e->getMessage()
        );
        $this->result = json_encode($errorResult);
        throw $e; // <-- rethrow, jangan ditelan
      }
    }

    /**
     * Menjalankan kueri INSERT
     * (lihat catatan PERBAIKAN di select() -- sama: rethrow, bukan return false)
     */
    public function insert($table, $data) {
      try {
        $keys = array_keys($data);
        $fields = implode(", ", $keys);
        $placeholders = ":" . implode(", :", $keys);

        $sql = "INSERT INTO {$table} ({$fields}) VALUES ({$placeholders})";

        $stmt = $this->prepare($sql);
        $stmt->execute($data);

        $result["success"] = "true";
        $result["status"]  = "Success";
        $result["message"] = "Data berhasil ditambahkan.";
        $this->result      = json_encode($result);
        return true;
      } catch (PDOException $e) {
        $errorResult = array(
            "success" => "false",
            "status"  => "Error",
            "message" => "Query Insert Gagal (" . $table . "): " . $e->getMessage()
        );
        $this->result = json_encode($errorResult);
        throw $e; // <-- rethrow, jangan ditelan
      }
    }

    /**
     * Menjalankan kueri UPDATE secara presisi
     * (lihat catatan PERBAIKAN di select() -- sama: rethrow, bukan return false)
     *
     * [SQLI-003] $where kini boleh berupa:
     *   - string  : klausa WHERE lama (mis. "id = 5"); divalidasi ketat oleh
     *               crudWhereSqlSafe() supaya pola injeksi (komentar, OR-tautology,
     *               titik-koma, union, dsb.) ditolak sebelum dieksekusi.
     *   - array   : kondisi terparameterisasi, mis. ['id' => 5] atau
     *               ['id' => 5, 'active' => true] -> "id = :w_id AND active = :w_active"
     *               dengan nilai di-bind sebagai parameter (aman dari injeksi).
     */
    public function update($table, $data, $where) {
      try {
        $fields = "";
        $params = [];

        foreach ($data as $key => $value) {
            $fields .= "{$key} = :{$key}, ";

            // PERBAIKAN BOOLEAN & NULL: Penanganan eksplisit tipe data PDO
            if (is_bool($value)) {
                $params[":{$key}"] = $value ? 'true' : 'false';
            } else {
                $params[":{$key}"] = $value;
            }
        }
        $fields = rtrim($fields, ', ');

        list($whereSql, $whereParams) = $this->crudBuildWhere($where);
        $sql = "UPDATE {$table} SET {$fields} WHERE {$whereSql}";

        $stmt = $this->prepare($sql);
        $stmt->execute(array_merge($params, $whereParams));

        $result["success"] = "true";
        $result["status"]  = "Success";
        $result["message"] = "Data berhasil diperbarui.";
        $this->result      = json_encode($result);
        return true;
      } catch (PDOException $e) {
        $errorResult = array(
            "success" => "false",
            "status"  => "Error",
            "message" => "Query Update Gagal (" . $table . "): " . $e->getMessage()
        );
        $this->result = json_encode($errorResult);
        throw $e; // <-- rethrow, jangan ditelan
      }
    }

    /**
     * [SQLI-003] Bangun klausa WHERE yang aman dari $where (string lama atau array kondisi).
     * Mengembalikan [sql, params]. String divalidasi pola berbahaya; array di-bind sebagai parameter.
     */
    private function crudBuildWhere($where) {
      if (is_array($where)) {
        if (!count($where)) {
          throw new InvalidArgumentException('crud: klausa WHERE array tidak boleh kosong (menolak UPDATE/DELETE tanpa kondisi).');
        }
        $parts = [];
        $params = [];
        foreach ($where as $col => $val) {
          if (!is_string($col) || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*(\.[A-Za-z_][A-Za-z0-9_]*)?$/', $col)) {
            throw new InvalidArgumentException('crud: nama kolom WHERE tidak valid: ' . var_export($col, true));
          }
          $ph = ':w_' . preg_replace('/[^A-Za-z0-9_]/', '_', $col);
          $parts[] = "{$col} = {$ph}";
          $params[$ph] = is_bool($val) ? ($val ? 'true' : 'false') : $val;
        }
        return [implode(' AND ', $parts), $params];
      }
      return [$this->crudWhereSqlSafe((string)$where), []];
    }

    /**
     * [SQLI-003] Validasi ketat klausa WHERE berbentuk string (dipakai apa adanya oleh pemanggil lama).
     * Menolak pola yang lazim dipakai SQL injection: komentar (--, /*), pemisah statement (;),
     * keyword berbahaya di luar konteks kolom (UNION/SELECT/INSERT/UPDATE/DELETE/DROP/ALTER/CREATE/
     * GRANT/EXEC/TRUNCATE/COPY/SET), operator tautology (OR/AND 1=1 dst), dan karakter aneh.
     * Ekspresi sah seperti "id = 5", "id = 5 AND active = true", "tx_id::int = 3 and table_name = 'm_color'"
     * tetap diterima.
     */
    private function crudWhereSqlSafe($where) {
      $w = trim($where);
      if ($w === '') {
        throw new InvalidArgumentException('crud: klausa WHERE kosong ditolak (UPDATE/DELETE tanpa kondisi tidak diizinkan).');
      }
      if (preg_match('/(--|#|\/\*|\*\/|;)/', $w)) {
        throw new InvalidArgumentException('crud: klausa WHERE mengandung pola komentar/pemisah statement yang dilarang.');
      }
      if (preg_match('/\b(union|select|insert|update|delete|drop|alter|create|grant|revoke|exec|execute|truncate|copy|set|call|merge|do)\b/i', $w)) {
        // "set" bisa muncul sebagai bagian nama kolom/table; izinkan hanya bila bukan kata utuh di awal klausa
        throw new InvalidArgumentException('crud: klausa WHERE mengandung keyword SQL yang dilarang.');
      }
      if (preg_match('/\b(or|and)\b\s*(?:\d+\s*=\s*\d+|true|false)\b/i', $w)) {
        throw new InvalidArgumentException('crud: klausa WHERE mengandung pola tautology (OR/AND 1=1) yang dilarang.');
      }
      if (preg_match('/[\'"\\\\]/', $w) && !preg_match("/^[A-Za-z0-9_.:=<>! ]*'[^']*'(?:\s+(?:and|or)\s+[^']*)*\s*$/", $w)) {
        // kutip diperbolehkan pada literal string sederhana (mis. table_name = 'm_color'); pola kompleks ditolak
        if (preg_match('/[\'"\\\\]/', $w) && preg_match('/[\'"\\\\].*[\'"\\\\]/', $w)) {
          throw new InvalidArgumentException('crud: klausa WHERE dengan banyak literal string/karakter escape ditolak.');
        }
      }
      if (!preg_match('/^[A-Za-z0-9_\s.=:<>!()\'"&|+\-*,]+$/', $w)) {
        throw new InvalidArgumentException('crud: klausa WHERE mengandung karakter tidak diizinkan.');
      }
      return $w;
    }

    /**
     * Menjalankan kueri DELETE
     * (lihat catatan PERBAIKAN di select() -- sama: rethrow, bukan return false)
     *
     * [SQLI-003] $where menerima string ter aikontrol (crudWhereSqlSafe) atau array kondisi terparameterisasi.
     */
    public function delete($table, $where) {
      try {
        list($whereSql, $whereParams) = $this->crudBuildWhere($where);
        $sql = "DELETE FROM {$table} WHERE {$whereSql}";

        $stmt = $this->prepare($sql);
        $stmt->execute($whereParams);

        $result["success"] = "true";
        $result["status"]  = "Success";
        $result["message"] = "Data berhasil dihapus.";
        $this->result      = json_encode($result);
        return true;
      } catch (PDOException $e) {
        $errorResult = array(
            "success" => "false",
            "status"  => "Error",
            "message" => "Query Delete Gagal (" . $table . "): " . $e->getMessage()
        );
        $this->result = json_encode($errorResult);
        throw $e; // <-- rethrow, jangan ditelan
      }
    }

    /**
     * Menjalankan perintah SQL bebas (DDL/DML tanpa binding)
     *
     * cmdQ() TIDAK di-rethrow seperti method di atas, karena beberapa
     * pemanggil lama sengaja memakainya untuk perintah yang boleh gagal
     * tanpa menghentikan alur (mis. DROP TABLE IF EXISTS). Kalau Anda mau
     * cmdQ() juga melempar exception saat gagal, ganti baris
     * `return $this->result;` di blok catch supaya jadi `throw $e;`.
     */
    public function cmdQ($sqlString) {
      try {
          $queryResource = $this->exec($sqlString);
          if ($queryResource !== false) {
              $this->status = "Success";
              $this->success = "true";
              $this->message = "Perintah SQL berhasil dieksekusi.";
          } else {
              $this->status = "Error";
              $this->success = "false";
              $this->message = "Query Gagal dieksekusi.";
          }
      } catch (PDOException $e) {
          $this->status = "Error";
          $this->success = "false";
          $this->message = "Exception: " . $e->getMessage();
      }

      $this->result = json_encode(array(
          "success" => $this->success ?? "false",
          "status"  => $this->status ?? "Error",
          "message" => $this->message ?? "Unknown error"
      ));
      return $this->result;
    }

    public function getResult() {
        return $this->result;
    }
  }
}
?>