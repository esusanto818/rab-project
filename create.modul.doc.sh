DIR="/home/myadmin/proyekgmn-dev"

find "$DIR" -type f \( -name "*.php" -o -name "*.js" -o -name "*.css" \) \
  -not -path "$DIR/.git/*" \
  -not -path "$DIR/ext-3.4.1/*" \
  -not -path "$DIR/assets/*" \
  -not -path "$DIR/nbproject/*" \
  -not -path "$DIR/scripts/*" \
  -not -path "$DIR/backups/*" \
  -not -path "$DIR/data_upload/*" \
  -not -path "$DIR/dev/*" \
  -not -path "$DIR/live/*" \
  -not -path "$DIR/dos/*" \
  -not -path "$DIR/docs/*" \
  -not -path "$DIR/fonts/*" \
  -not -path "$DIR/memory/*" \
  -not -path "$DIR/img/*" \
  -not -path "$DIR/tmp_bak/*" \
  -not -path "$DIR/rab_project_security_patch_review/*" \
  -not -path "$DIR/sql/*" \
  -not -path "$DIR/tests/*" \
  -not -path "$DIR/uploads/*" \
  -exec sh -c '
    for file; do
      echo ""
      echo "## File: $file"
      echo "----------------------------------------"
      cat "$file"
      echo ""
    done
  ' sh {} + > "$DIR/all.code.md" && ls -lh "$DIR/all.code.md"
