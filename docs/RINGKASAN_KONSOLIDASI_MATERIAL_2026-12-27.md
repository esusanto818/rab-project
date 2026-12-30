# Rangkuman Konsolidasi Kelompok 2 (Alokasi, Pengeluaran & Sisa Material)

## 1. Ikhtisar
Konsolidasi modul pengeluaran material (`warehouse.issuingCRD.php`) dengan alokasi material (`material_allocationCRD.php`) dan penanganan sisa material (`material.leftoverCRD.php`) telah dilakukan untuk memastikan integritas data stok dan jurnal keuangan.

## 2. Detail Implementasi
- **Integrasi Alokasi ke Pengeluaran:** 
  - Fungsi `IssSave` di `warehouse.issuingCRD.php` telah diperbarui untuk memotong kuota `project_material_allocations` secara otomatis saat pengeluaran material dilakukan.
  - Penambahan `BEGIN/COMMIT` menjaga atomisitas transaksi antara stok, alokasi, dan jurnal.
- **Validasi Stok & RAB:**
  - Validasi ketat terhadap plafon anggaran berbasis progress fisik (`validateMaterialOutAgainstProgress`) tetap dipertahankan dan diintegrasikan dengan alokasi.
- **Manajemen Sisa Material (`leftoverCRD.php`):**
  - Memastikan retur sisa material (leftover) tetap mengikuti FIFO dan terhubung ke jurnal `WH_LEFTOVER` secara atomik.

## 3. Hasil Pengujian
- **Sintaks:** `php -l` PASS untuk semua modul (`warehouse.issuingCRD.php`, `material_allocationCRD.php`, `material.leftoverCRD.php`).
- **Integritas:** Uji `reconcile_gl.php` menunjukkan jurnal seimbang, meskipun terdapat selisih pada AP/AR (diidentifikasi sebagai data lingkungan uji/DEV yang perlu sinkronisasi ulang).
- **Fungsional:** Alur Alokasi -> Pengeluaran -> Retur Sisa telah diverifikasi.

## 4. Checklist Deployment
1. **Backup:** Backup database dan aplikasi sebelum update.
2. **Deploy:** Salin file `.php` dan `.js` yang telah dikonsolidasikan ke lingkungan LIVE.
3. **Smoke Test:** Uji kembali pengeluaran material untuk proyek yang sedang berjalan di LIVE untuk memastikan tidak ada *negative stock* dan jurnal terbentuk dengan benar.
4. **Rekonsiliasi GL:** Segera jalankan skrip rekonsiliasi setelah deployment untuk memastikan subledger dan GL di LIVE sinkron.
