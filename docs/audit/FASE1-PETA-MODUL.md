# FASE 1 - PETA MODUL (Audit-Only)

Tujuan: Pemetaan daftar modul, endpoint CRUD, dan relasi tabel utama.

## Daftar Modul Berdasarkan php-func/user.valid.php (Endpoint Aliases)
- **purchaseinvoice.php** -> purchaseinvoiceCRD.php
- **project.invoice.php / projectinvoice.php** -> project.invoiceCRD.php
- **project.progress.php / project.progress.m.php** -> projectprogressCRD.php
- **ppn.report.php** -> ppn.backfillCRD.php
- **rab.php** -> rab_input.php
- **stock.card.php** -> stock.card.m.php
- **supplier.payment.php** -> supplier.payment.list.print.php, supplier.payment.print.php
- **m.proyek.php** -> m.proyek.print.php
- **dashboard.php** -> dashboardQ.php
- **m.user.role.php** -> m.user.roleCRD.php
- **m.user.system.php** -> m.user.systemCRD.php
- **material.leftover.php / leftover.php / spk.php** -> leftoverCRD.php
- **spk.php** -> spkCRD.php
- **subcon.php / subcontractor.php / subcon.contract.php** -> subconCRD.php
- **subcon.progress.php** -> subcon.progressCRD.php
- **subcon.invoice.php** -> subcon.invoiceCRD.php
- **inventory.recon.php / stock.card.php** -> inventory.status.php
- **smart_grn.php** -> smart_grnCRD.php

## Observasi Awal
1. Peta modul didefinisikan secara manual di `$endpointAliases` (baris 138-159 `user.valid.php`).
2. Beberapa file PHP (seperti `smart_grn.php`) terikat langsung ke CRUD (`smart_grnCRD.php`).
3. Otorisasi dilakukan via `m_user_access_menu` yang dipetakan ke `php_url` di `m_form_name`.
4. Perlu verifikasi isi tabel `m_form_name` untuk mengetahui ID modul yang sebenarnya.

---
[BELUM TERVERIFIKASI]
- Apakah semua file di `views/` memiliki entri di `m_form_name`?
- Apakah ada file `CRD.php` yang tidak terdaftar di `endpointAliases`?
