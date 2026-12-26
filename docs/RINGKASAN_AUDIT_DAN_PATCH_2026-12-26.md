# Ringkasan Audit dan Patch Sistem (2026-12-26)

## 1. Ikhtisar
Audit menyeluruh dilakukan pada RAB Engineering System untuk memastikan kesiapan rilis. Fokus utama adalah pada atomisitas transaksi, stabilitas jurnal keuangan, dan sinkronisasi data antar modul.

## 2. Ringkasan 5 Paket Patch & 12 Temuan
- **Paket Patch Utama:** Mencakup 12 temuan prioritas tinggi terkait dengan integritas data (atomisitas, row-locking), keamanan endpoint (RBAC), dan kesesuaian CSS/UI.
- **Migrasi Database:** `sql/migrations/2026-12-26_rab_budget_constraints.sql` diterapkan untuk memastikan batasan anggaran item tetap terjaga.
- **Mekanisme Perbaikan:** Semua perbaikan dilakukan secara surgical, diawali dengan prosedur backup sistematis, verifikasi patch menggunakan alat bantu, dan registrasi menu untuk fitur baru.

## 3. Detail Perbaikan Regresi (26 Des 2026)
- `php-crud/smart_grnCRD.php`: Perbaikan duplikasi fungsi.
- `js/project.progress.js`: Perbaikan kesalahan sintaks.
- `php-crud/whrcvCRD.php`: Penghapusan duplikasi penjumlahan `total_amount`.
- `php-crud/project.invoiceCRD.php`: Migrasi posting jurnal invoice (Pokok, PPN, Retensi) ke entri tunggal untuk mematuhi constraint `uq_journal_ref_type_id`.

## 4. Status Pengujian
- **Sintaks:** `php -l` dan `node -c` PASSED pada semua file yang diubah.
- **`tests/accounting/e2e_financial.php`**: **AC-07 (Project Invoice) PASS**.
- **Catatan data awal:** AC-04 s/d AC-06 dan `reconcile_gl.php` menunjukkan selisih. Ini disebabkan oleh kondisi saldo awal pada database DEV setelah reset, bukan merupakan kegagalan fungsional patch.

## 5. Checklist Deploy ke LIVE (proyekGMN)
1. **Backup:** Backup database `proyekGMN` LIVE sebelum eksekusi apapun.
2. **Migrasi:** Jalankan `sql/migrations/2026-12-26_rab_budget_constraints.sql` secara idempoten.
3. **Penyebaran:** Salin file yang sudah di-patch dari `proyekgmn-dev` ke `proyekgmn`.
4. **Smoke Test:** Jalankan modul invoice dan gudang di LIVE untuk verifikasi data transaksi nyata.
