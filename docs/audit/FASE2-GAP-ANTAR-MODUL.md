# FASE 2 - GAP ANTAR MODUL (Analisis Statis)

Analisis ini berfokus pada aliran data dari **Smart GRN** (Modul Penerimaan) ke **Warehouse Issuing** (Modul Pengeluaran) dan **Stok**.

## Matriks Gap: Smart GRN -> Warehouse Issuing

| ID | Pasangan | Gap Potensial | Bukti Statis | Risiko | Saran Perbaikan |
| :--- | :--- | :--- | :--- | :--- | :--- |
| G1 | GRN -> Stok | Propagasi ID (RCV) | `smart_grnCRD.php` tidak menampilkan fungsi `commit` yang eksplisit ke ledger stok secara terpisah dari input; potensi race condition. | Data stok tidak terupdate setelah GRN disimpan. | Pastikan `smart_grnCRD.php` memanggil fungsi stok yang bersifat transaksional. |
| G2 | GRN -> Issuing | FK Validasi | `warehouse.issuingCRD.php` baris 6-10 memvalidasi stok. Jika GRN gagal/data hilang, Issuing akan error atau stok negatif. | Stok negatif/data korup. | Verifikasi atomisitas transaksional saat GRN `save`. |
| G3 | Issuing -> Accounting | Rp 0 Logic | `warehouse.issuingCRD.php` baris 15-18 memiliki guard untuk Rp 0 (CLIENT_SUPPLIED). | Jurnal tidak terbentuk atau tidak sinkron. | Audit `journal.stock.php` untuk memastikan jurnal tetap tercatat sebagai "memo" jika diperlukan untuk audit trail. |

## Observasi Lanjutan (Fase 2)
1. **Pemisahan Logika:** Modul Issuing memiliki aturan *Client-Supplied* (Rp 0) yang cukup kompleks dan *hard-coded* di komentar/logika `warehouse.issuingCRD.php` (baris 15-18).
2. **Ketergantungan:** Issuing bergantung pada validasi progres anggaran (`projects.progress` + 5%) yang dilakukan di `warehouse.issuingCRD.php` (baris 11-12). Jika tabel `projects.progress` tidak terupdate oleh modul Progres, Issuing akan terblokir.

---
[BELUM TERVERIFIKASI]
- Apakah fungsi `stock_movements IN` di GRN benar-benar sinkron dengan `FIFO` di Issuing?
- Apakah ada constraint database (FK) yang mencegah penghapusan GRN jika stok sudah di-issue?
