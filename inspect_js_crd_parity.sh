#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="/home/myadmin/proyekgmn-dev"

echo "=== 1. Cek file project.progress & subcon.progress ==="
ls -la "$PROJECT_DIR"/js/*progress* "$PROJECT_DIR"/php-crud/*progress* 2>/dev/null || true

echo ""
echo "=== 2. Cuplikan js/project.progress.js (1-120) ==="
sed -n '1,120p' "$PROJECT_DIR/js/project.progress.js" 2>/dev/null || true

echo ""
echo "=== 3. Cuplikan php-crud/project.progressCRD.php (1-120) ==="
sed -n '1,120p' "$PROJECT_DIR/php-crud/project.progressCRD.php" 2>/dev/null || true

echo ""
echo "=== 4. Cuplikan js/subcon.progress.js (1-120) ==="
sed -n '1,120p' "$PROJECT_DIR/js/subcon.progress.js" 2>/dev/null || true

echo ""
echo "=== 5. Cuplikan php-crud/subcon.progressCRD.php (1-120) ==="
sed -n '1,120p' "$PROJECT_DIR/php-crud/subcon.progressCRD.php" 2>/dev/null || true
