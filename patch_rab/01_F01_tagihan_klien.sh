#!/usr/bin/env bash
# F-01: buang cek kontrak rusak (cek yang benar tetap ada)
source "$(dirname "$(realpath "$0")")/lib.sh"
f=php-crud/project.invoiceCRD.php; backup $f
A='// Validate total invoice amount against project contract' B='$ppnAmt = ($ppnRate' edit $f cut
A='if (($totalInvoiced + $total) > $contractAmount)' B='if ($id > 0) {' edit $f cut
lint
