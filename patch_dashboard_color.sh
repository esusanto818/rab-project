#!/usr/bin/env bash
set -euo pipefail

if [ -f "views/dashboard.php" ]; then
    PROJECT_DIR="$(pwd)"
elif [ -f "/var/www/html/rab-project/dev/views/dashboard.php" ]; then
    PROJECT_DIR="/var/www/html/rab-project/dev"
else
    echo "[ERROR] views/dashboard.php tidak ditemukan. Jalankan dari root project."
    exit 1
fi

TARGET_FILE="$PROJECT_DIR/views/dashboard.php"
TIMESTAMP="$(date +%Y%m%d_%H%M%S)"
BACKUP_DIR="$PROJECT_DIR/tmp_bak/dashboard_color_$TIMESTAMP"
mkdir -p "$BACKUP_DIR"
cp -p "$TARGET_FILE" "$BACKUP_DIR/dashboard.php.bak"

cat << RESTORE_EOF > "$BACKUP_DIR/restore.sh"
#!/usr/bin/env bash
set -e
cp -p "$BACKUP_DIR/dashboard.php.bak" "$TARGET_FILE"
echo "[OK] views/dashboard.php berhasil di-restore ($TIMESTAMP)."
RESTORE_EOF
chmod +x "$BACKUP_DIR/restore.sh"

echo "[OK] Backup & rollback siap di: $BACKUP_DIR"
