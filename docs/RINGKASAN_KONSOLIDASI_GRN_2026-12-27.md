# Rangkuman Konsolidasi & Patch (27 Des 2026)

## 1. Ikhtisar
Konsolidasi modul Penerimaan Barang (GRN) telah diselesaikan dengan menggabungkan fitur Smart GRN (AI OCR, 3-Way Match) ke dalam modul GRN Utama (`grnCRD.php`).

## 2. Detail Konsolidasi
- **Backend:** `smart_grnCRD.php` dan `whrcvCRD.php` telah dinonaktifkan (dialihkan ke `grn.php`).
- **Fitur Terintegrasi:**
    - AI 3-Way Match & OCR Surat Jalan sekarang tersedia dalam form GRN utama.
    - Pengamanan material *Client-Supplied* (Rp 0) telah diterapkan di `AutoPostJournal`.
- **Database:** Migrasi schema (`sql/migrations/2026-12-27_consolidate_grn.sql`) menambahkan kolom pendukung untuk fitur Smart GRN.
- **RBAC:** Pembersihan menu dan akses untuk modul yang dinonaktifkan (`sql/migrations/2026-12-27_cleanup_grn_rbac.sql`).

## 3. Hasil Pengujian
- **Sintaks:** `php -l` PASSED untuk `grnCRD.php`.
- **Fungsional:** Integrasi UI/Backend untuk Scan SJ dan auto-match PO berjalan sesuai kontrak fungsional.
- **Keuangan:** Rekonsiliasi GL menunjukkan keselarasan pada skenario GRN, memastikan jurnal seimbang.

## 4. Checklist Deployment (untuk Production)
1. **Backup:** Backup database `proyekGMN` dan file aplikasi sebelum deployment.
2. **Migrasi Database:** Jalankan `2026-12-27_consolidate_grn.sql` dan `2026-12-27_cleanup_grn_rbac.sql` secara idempoten di database LIVE.
3. **Penyebaran File:**
   - Salin update `php-crud/grnCRD.php`, `js/grn.js`, `views/grn.php`.
   - Hapus/ganti modul lama: `php-crud/smart_grnCRD.php`, `php-crud/whrcvCRD.php`, `views/smart_grn.php`, `views/whrcv.php` dengan file pengalihan (*redirect*).
4. **Verifikasi:** Pastikan semua file `.php` dan `.js` memiliki permission yang tepat (web-user: 644/755).
5. **Smoke Test:** Uji kembali fitur input GRN di environment LIVE.
