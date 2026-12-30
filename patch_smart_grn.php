<?php
$file = 'php-crud/smart_grnCRD.php';
$content = file_get_contents($file);

// Add .htaccess generation logic
$old = '    // Generate safe filename
    $datePath = date(\'Y/m\');
    $uploadDir = BASE_PATH . \'/uploads/smart_grn/\' . $datePath;

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $safeFilename = \'grn_\' . $userId . \'_\' . time() . \'_\' . uniqid() . \'.\' . $extension;';

$new = '    // Generate safe filename
    $datePath = date(\'Y/m\');
    $uploadDir = BASE_PATH . \'/uploads/smart_grn/\' . $datePath;

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // [FIX G4B-01] Ensure .htaccess exists for security
    $htaccess = $uploadDir . \'/.htaccess\';
    if (!file_exists($htaccess)) {
        $htaccessContent = "php_flag engine off\nOptions -ExecCGI -Indexes\n<Files *>\n  Order Deny,Allow\n  Deny from all\n</Files>";
        @file_put_contents($htaccess, $htaccessContent);
    }

    $safeFilename = \'grn_\' . $userId . \'_\' . time() . \'_\' . uniqid() . \'.\' . $extension;';

$content = str_replace($old, $new, $content);
file_put_contents($file, $content);
?>
