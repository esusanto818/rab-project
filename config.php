<?php
// Membekukan lokasi Root Folder Proyek
define('BASE_PATH', __DIR__);

// Mengatur Auto-Include Path jika diperlukan
define('CLASS_PATH', BASE_PATH . '/php-class');
define('FUNC_PATH', BASE_PATH . '/php-func');
define('INC_PATH', BASE_PATH . '/includes');
if (basename(__DIR__) === "proyekgmn-dev" && getenv("RAB_DB_NAME") === false) { putenv("RAB_DB_NAME=proyekGMN_test"); }
