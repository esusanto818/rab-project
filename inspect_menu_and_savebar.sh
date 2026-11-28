#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="/home/myadmin/proyekgmn-dev"

echo "=== 1. views/project.progress.php ==="
sed -n '1,80p' "$PROJECT_DIR/views/project.progress.php" 2>/dev/null || true

echo ""
echo "=== 2. Cari SAVE / DISCARD / unsaved ==="
grep -rn -i -E "discard|unsaved|save.*bar|btn.*save|btn.*discard" \
    "$PROJECT_DIR/includes/" \
    "$PROJECT_DIR/js/" \
    "$PROJECT_DIR/js-func/" 2>/dev/null | head -n 40 || true

echo ""
echo "=== 3. views/router.php (baris 65-120) ==="
sed -n '65,120p' "$PROJECT_DIR/views/router.php" 2>/dev/null || true
