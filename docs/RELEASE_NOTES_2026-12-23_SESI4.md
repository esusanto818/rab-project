# Release Notes - ProyekGMN Sesi 4 (23 Desember 2026)

## Ringkasan Perubahan
1. **Subcon Invoice (`router?id=163`):**
   - Fix scope `onContractChange()` & reset `lastQuery` dropdown Prestasi (`SKP-*`).
   - Pindah tombol aksi (`Ajukan`, `Setujui`, `Bayar`, `Edit`, `Batalkan`) ke header panel detail & ubah warna tombol `Bayar` ke Teal.
   - Fix `FOR UPDATE OF inv` di `php-crud/subcon.invoiceCRD.php` dan kalkulasi `unpaid_amount`.
   - Fix binding tombol `Simpan & Posting` pada modal pembayaran & ubah input `Catatan` menjadi `Ext.form.TextArea`.
   - Tambah rule akuntansi `SUBCON_INVOICE`, `SUBCON_INVOICE_PAY`, dan `SUBCON_RETENTION_LIAB` (`sql/2026-12-23.fiscal_config_subcon.sql`).
2. **Alokasi Material Proyek (`router?id=176`):**
   - Tambah kolom `Qty Inv Free Stok` dan `Qty Inv Alokasi` pada grid daftar alokasi.
3. **Warehouse Issuing (`router?id=144`):**
   - Tambah indikator `[Lunas Issue]` / `[Ada Sisa Kuota]` di dropdown No. SPK.
   - Perjelas pesan validasi saat kuota SPK sudah terpenuhi 100%.
   - Tambah tombol & popup `History SPK` untuk cross-check realisasi GI per item SPK.

## Status Deployment Prod
- Backup DB & kode prod tersimpan di `/home/myadmin/backups/`.
- Migrasi SQL (`2026-12-19-create-project-readiness-tables.sql` & `2026-12-23.fiscal_config_subcon.sql`) telah diterapkan ke `proyekGMN`.
- Kode `/home/myadmin/proyekgmn` tersinkronisasi (`config.php` prod dipertahankan) & lulus `php -l`.
