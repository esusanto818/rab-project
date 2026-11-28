#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="/home/myadmin/proyekgmn-dev"

echo "=== 1. Cek <head> & script di views/router.php ==="
grep -n -E "ext-all|ext-base|app-theme|mainFunction|app\.core" "$PROJECT_DIR/views/router.php" || true

echo ""
echo "=== 2. Cek isi views/subcon.progress.php saat ini ==="
cat "$PROJECT_DIR/views/subcon.progress.php"

echo ""
echo "=== 3. Cek 60 baris pertama js/subcon.progress.js ==="
sed -n '1,60p' "$PROJECT_DIR/js/subcon.progress.js"
