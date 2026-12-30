#!/usr/bin/env bash
# F-07/F-08: antrekan pembuatan GRN (nomor unik + cek qty aman)
source "$(dirname "$(realpath "$0")")/lib.sh"
f=php-crud/grnCRD.php; backup $f
A="            \$ref_no = CreateRefNo('grn_hdr', 'ref_no', 'GRN');" \
B="            PgOrFail(pg_query(\"SELECT pg_advisory_xact_lock(hashtext('grn_create'))\"), 'Gagal mengunci GRN');
            \$ref_no = CreateRefNo('grn_hdr', 'ref_no', 'GRN');" edit $f replace
lint
