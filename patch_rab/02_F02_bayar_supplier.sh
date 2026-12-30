#!/usr/bin/env bash
# F-02: daftarkan tipe jurnal supplier_payment
source "$(dirname "$(realpath "$0")")/lib.sh"
f=php-func/function.all.php; backup $f
A="'material_leftover', 'subcon_leftover_buyback'," B="'material_leftover', 'subcon_leftover_buyback', 'supplier_payment'," edit $f replace
lint
