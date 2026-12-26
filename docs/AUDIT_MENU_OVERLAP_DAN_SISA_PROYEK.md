# AUDIT: Menu Overlap & Kandidat Penggabungan Modul

## 1. Ringkasan Audit
Telah dilakukan pemindaian tabel menu (`m_form_name`) dan `grep` pada kode backend (`php-crud/`) untuk mengidentifikasi potensi overlap atau redundansi fungsi pada modul-modul berikut:
- **Material Left Over** (`material.leftover.php`, id: 157)
- **Alokasi Material** (`material_allocation.php`, id: 176)
- **Kesiapan Proyek** (`project_readiness.php`, id: 178)
- **Warehouse Issuing** (`warehouse.issuing.php`, id: 144)
- **Stock Opname** (`stock.opname.php`, id: 159)

## 2. Temuan Redundansi & Overlap

### A. Material Left Over vs Alokasi Material
- **Material Left Over (id 157):** Berfokus pada pengelolaan material sisa (return, buy-back, sell) dari proyek. Menggunakan tabel `spk_material_leftover_lots` & `spk_material_leftover_transactions`.
- **Alokasi Material (id 176):** Berfokus pada alokasi material ke proyek/SPK. Terdapat potensi overlap jika kedua modul ini melakukan penyesuaian stok yang sama pada tabel `stock_movements`.

### B. Warehouse Issuing vs Material Left Over
- **Warehouse Issuing (id 144):** Modul standar pengeluaran barang.
- **Material Left Over:** Seringkali memerlukan fungsi "kembali ke gudang" (RETURN_COMPANY) yang seharusnya dapat disatukan atau menggunakan *interface* yang sama dengan Warehouse Issuing untuk menjaga konsistensi alur stok.

### C. Modul "Kesiapan Proyek" (id 178)
- Modul ini tampaknya beroperasi di level meta-data (perencanaan/status proyek) yang beririsan dengan modul RAB/BOQ.

## 3. Kandidat Penggabungan & Rekomendasi
| Modul | Status | Analisis | Pro | Kontra |
| :--- | :--- | :--- | :--- | :--- |
| **Leftover & Allocation** | *Dapat Digabungkan* | Keduanya mengelola arus material di luar pengadaan rutin. | Konsistensi data stok proyek. | Perubahan logika database besar. |
| **Leftover & Warehouse** | *Sinkronisasi* | Leftover seharusnya menjadi *subset* dari Warehouse (Return). | Alur stok tunggal. | Kompleksitas *transaction type*. |

## 4. Kesimpulan Audit
Sistem memiliki modul yang tersebar. Modul Leftover (`leftoverCRD.php`) sudah memiliki mekanisme `post_transaction` yang berinteraksi langsung dengan inventori. Disarankan untuk memprioritaskan konsolidasi *transaction type* di `stock_movements` dibandingkan menggabungkan UI antar modul secara total.

---
**Status Audit:** READ-ONLY / AUDIT_ONLY. Tidak ada perubahan file kode.
**Verifikasi:** `grep` & Database menu listing.
