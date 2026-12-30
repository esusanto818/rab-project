#!/usr/bin/env bash
# F-06: perbaiki migrasi PPh, lalu (opsional) jalankan di DB test
source "$(dirname "$(realpath "$0")")/lib.sh"
f=sql/2026-11-20.cross_module_patch.sql; backup $f
A="INSERT INTO public.fiscal_config (rule_code, rule_name, debit_account_id, credit_account_id, is_active)" B="COMMIT;" edit $f cut
echo "OK. Backup: $BK"; trap - EXIT
DB=proyekGMN_test
read -r -p "Jalankan migrasi ke database $DB? ketik YA: " j
if [ "$j" = "YA" ]; then psql -h "${PGHOST:-127.0.0.1}" -U "${PGUSER:-postgres}" -d $DB -v ON_ERROR_STOP=1 -f $f; fi
echo "Cek rule jurnal (harus ada PPH_SUPPLIER, PROJECT_INVOICE_PPN, ISSUE_PROJECT):"
psql -h "${PGHOST:-127.0.0.1}" -U "${PGUSER:-postgres}" -d $DB -Atc "select rule_code from fiscal_config where is_active and rule_code in ('PPH_SUPPLIER','PROJECT_INVOICE_PPN','ISSUE_PROJECT')" || echo "cek DB gagal, jalankan manual"
