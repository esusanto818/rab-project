#!/usr/bin/env bash
# F-04: laba rugi di Financial Report abaikan jurnal penutup
source "$(dirname "$(realpath "$0")")/lib.sh"
f=php-crud/financialreportCRD.php; backup $f
A='AND j.journal_date BETWEEN :ytd_start AND :cum_end' \
B="AND j.journal_date BETWEEN :ytd_start AND :cum_end
                AND j.reference_type::text <> 'closing_entry'" edit $f replace
lint
