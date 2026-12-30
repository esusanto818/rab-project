#!/usr/bin/env bash
# Cek lingkungan, tidak mengubah apa pun
source "$(dirname "$(realpath "$0")")/lib.sh"
echo "ROOT=$ROOT"; git log -1 --format='commit %h %s'
git status --short | head -20
command -v php >/dev/null || die "php tidak ada"; php -v | head -1
grep -q "contract_amount FROM projects" php-crud/project.invoiceCRD.php && echo "F-01 belum" || echo "F-01 sudah/beda"
grep -q "'supplier_payment'," php-func/function.all.php && echo "F-02 sudah" || echo "F-02 belum"
