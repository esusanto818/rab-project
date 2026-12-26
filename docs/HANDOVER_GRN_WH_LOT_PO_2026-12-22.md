# Handover & Rangkuman Progres ProyekGMN — 22 Desember 2026

## 1. Ringkasan Perubahan yang Selesai Diterapkan (`dev` & `prod`)

### A. Penyederhanaan Alur GRN (`router?id=137` — `js/grn.js` & `php-crud/grnCRD.php`)
* **Tanpa Approval Gate:** GRN diposisikan murni sebagai dokumen pemberitahuan kedatangan barang (**Baca SJ → Cek → Simpan**).
* Seluruh tombol/toolbar `Approve GRN`, `Reject GRN`, dan `Batalkan Approval` dihapus dari UI dan backend (`case 'approve_grn'`, `reject_grn`, `unapprove_grn` dihapus).
* Saat GRN disimpan (`create`), backend otomatis mengisi `approval_status = 'APPROVED'` agar GRN langsung terbaca di modul **W/H Receiving** tanpa langkah persetujuan tambahan.
* Kolom `Status` dan `Approval` pada tabel utama GRN disembunyikan menggunakan `hidden: true` (struktur store & grid tetap utuh).

### B. Desain & Implementasi Lot Number Otomatis (`grn_dtl` → `wh_receiving_dtl`)
* **Skema Database (`proyekGMN_test` & `proyekGMN`):**
  * Menambahkan kolom `lot_no VARCHAR(50)` dan `expiry_date DATE` pada tabel `public.grn_dtl` (beserta indeks `idx_grn_dtl_lot_no`).
  * Menambahkan kolom `expiry_date DATE` pada tabel `public.wh_receiving_dtl` (melengkapi kolom `lot_no` yang sudah ada) beserta indeks `idx_wh_receiving_dtl_lot_no`.
* **Aturan Bisnis (`1 Baris Item GRN = 1 Lot No`):**
  * **GRN (`js/grn.js` & `php-crud/grnCRD.php`):** Kolom `Lot No.` tampil *read-only* berlabel `Auto by System`. Saat GRN disimpan, server otomatis menerbitkan kode lot berurutan per baris item dengan format **`LOT-YYMMDD-001`**, **`LOT-YYMMDD-002`**, dst. Kolom `Exp. Date` opsional bila material memiliki tanggal kedaluwarsa.
  * **W/H Rcv (`js/whrcv.js` & `php-crud/whrcvCRD.php`):** Saat nomor GRN dipilih, `lot_no` dan `expiry_date` otomatis ditarik dari `grn_dtl` dan dikunci (*read-only*). Jika petugas melakukan **Split Bin** (membagi item ke beberapa rak/bin), seluruh baris pecahan mewarisi `lot_no` dan `expiry_date` yang sama dari `grn_dtl` induknya.

### C. Peningkatan UI & Monitoring di GRN dan W/H Rcv
* **W/H Rcv (`router?id=134`):** Tinggi grid item editor diperbesar menjadi `360px` dan lebar grid disinkronkan otomatis (`MutationObserver` + `forceFit: true`) agar rata kiri-kanan dengan form header.
* **GRN (`router?id=137`):**
  * Menambahkan kolom **`UM`** (*Unit of Measure*) pada grid editor GRN, tabel **Detail Item GRN**, dan tabel **Hasil Audit 3-Way Matching** (diambil langsung dari `po_items.unit` / `materials.unit`).
  * Menambahkan **4 Kartu Ringkasan Header** (*No. Purchase Order*, *No. Surat Jalan*, *Proyek & Vendor*, *Tanggal Terima*) di atas tabel Hasil Audit 3-Way Matching.
  * Menambahkan kolom **`Qty PO`** dan **`Kurang / Lebih PO`** pada panel **Detail Item GRN** untuk memantau pengiriman parsial vs total pesanan PO.
  * Merapikan perataan vertikal header grid `#editorWdw` dan jarak garis pemisah judul modal `#editorTitle`.

### D. Badge Kolom `Posisi PO` pada Daftar Purchase Order (`router?id=24` — `poCRD.php` & `po.js`)
* Menambahkan kolom **`Posisi PO`** di tabel utama PO yang menghitung status progres transaksi hilir secara real-time (berurutan dari hilir ke hulu):
  1. **`START ISSUE TO PROYEK`** *(Ungu)* — Sudah ada pengeluaran barang ke proyek (`stock_movements` tipe `OUT`).
  2. **`ALOKASI`** *(Biru)* — Sudah dialokasikan di `project_material_allocations`.
  3. **`W/H COMPLETED`** *(Hijau Tua)* — Seluruh qty PO sudah masuk gudang (`wh_receiving_hdr.status = 'posted'`).
  4. **`COMPLETED`** *(Hijau Terang)* — Seluruh qty PO sudah diterima di GRN, menunggu put-away penuh ke W/H Rcv.
  5. **`PARTIAL RCV`** *(Kuning)* — Baru sebagian qty PO diterima di GRN (contoh: pengiriman parsial 7%).
  6. **`OPEN (BELUM RCV)`** *(Biru Muda)* — PO disetujui namun belum ada penerimaan GRN.

---

## 2. Status Data Uji Coba Saat Ini
* `GRN-2612-00001` (dari ACUN / `PO-2612-00001`) sempat dihapus untuk reset uji coba, lalu dibuat ulang menggunakan Surat Jalan parsial (`SJ-20261221-001` / 7%) dan sudah berhasil men-generate `LOT-261222-001` s/d `LOT-261222-021`.

---

## 3. Rencana Kerja Selanjutnya (Next Steps)
1. **Verifikasi Visual & Uji End-to-End W/H Rcv:**
   * Pastikan patch kolom `Posisi PO` di `poCRD.php` & `po.js` sudah ter-apply dan tampil (`PARTIAL RCV` pada `PO-2612-00001`).
   * Buka **W/H Rcv** (`router?id=134`) → pilih GRN terbaru → uji **Split Bin** pada salah satu item → simpan (`SAVE`) dan verifikasi `lot_no` serta `bin_location_id` masuk ke `wh_receiving_dtl` & `stock_movements`.
2. **Lanjut Prioritas Proyek Sebelumnya:**
   * **Guard Alokasi Material (`material_allocationCRD.php`):** Memotong `qty_plan` alokasi dengan material dari kontrak subkon aktif yang bertipe `material_supply = 'INCLUDE'`.
   * **Uji Alur Subkon → SPK (`router?id=161` & `router?id=153`) → Warehouse Issuing → Prestasi Subkon.**
