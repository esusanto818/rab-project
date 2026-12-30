# Laporan Audit: Celah Business Logic GRN Client-Supplied (INV-01, INV-02)

## Status
- **Tujuan:** Menutup celah integrasi `Client-Supplied Material` pada modul GRN.
- **Celah INV-01 (Stok Fisik):** Memastikan stok titipan klien ditambahkan sebagai stok fisik tanpa memicu jurnal akuntansi (persediaan/hutang).
- **Celah INV-02 (Nilai Akuntansi):** Memastikan nilai/harga pada GRN `Client-Supplied` terkunci pada `Rp 0`.
- **Target UAT:** Memenuhi skenario `UAT-08` agar GRN Client-Supplied dapat berjalan di browser DEV.

## Rencana Patch
1. **Backup:** Menggunakan `scripts/backup_file.sh` sebelum setiap edit.
2. **Backend (php-crud/grnCRD.php):**
   - Validasi sumber saat `INSERT` GRN. Jika `is_client_supplied == true`, set harga menjadi `0` secara paksa (override input).
   - Pastikan logic `Auto-Journal` pada `grnCRD.php` tidak mengeksekusi posting jurnal jika sumber adalah `CLIENT_SUPPLIED`.
3. **Frontend (js/grn.js & views/grn.php):**
   - Penyesuaian form: saat `client_supplied` aktif, ganti lookup PO menjadi lookup Proyek.
   - Tambahkan validasi JS: `Qty Terima <= Sisa Kuota RAB`.
4. **Verifikasi:**
   - Cek sintaks (php -l, node --check).
   - Validasi data di DB setelah `INSERT` (harga 0, flag supplier benar).

## Catatan Tambahan
- Tidak akan menyentuh palet warna frozen di `css/app-theme.css`.
- Akan menerapkan cache-busting `?v=20261229g` pada file yang diubah.
