# PO/GRN Audit Findings

## 1. PO (Purchase Order) - php-crud/poCRD.php

### Finding ID: PO-01
- **Severity**: High
- **File**: `php-crud/poCRD.php` (Baris 7-9, 128-131, 330)
- **Bukti**: Validasi `qty_to_buy = 0` untuk `material_source='CLIENT_SUPPLIED'` hanya diterapkan di UI (`po_net_need()`, `load_po`).
- **Dampak**: PO dengan `CLIENT_SUPPLIED` tetap mengurangi sisa budget proyek (`po_committed_map` tidak mempertimbangkan `CLIENT_SUPPLIED`).
- **Rekomendasi**: Tambahkan validasi di `po_release_validate()` untuk mengecualikan `CLIENT_SUPPLIED` dari perhitungan komitmen budget.

### Finding ID: PO-02
- **Severity**: Medium
- **File**: `php-crud/poCRD.php` (Baris 22-28, 339-341)
- **Bukti**: PO dapat langsung beralih dari `Draft` ke `Disetujui` tanpa approval intermediate.
- **Dampak**: Risiko PO yang tidak diverifikasi dapat langsung diterima di GRN.
- **Rekomendasi**: Tambahkan validasi approval dari departemen pembelian sebelum `Disetujui` (misal: status `Diajukan` → `Menunggu Approval` → `Disetujui`).

---

## 2. GRN (Goods Receipt Note) - php-crud/grnCRD.php

### Finding ID: GRN-01
- **Severity**: High
- **File**: `php-crud/grnCRD.php` (Baris 661-662, 363-364)
- **Bukti**: Harga beli (`unit_cost`) dipaksa menjadi `0` untuk `material_source='CLIENT_SUPPLIED'` di `InsertGrnItems()`, tetapi qty diterima tetap masuk ke stok dan jurnal.
- **Dampak**: Stok dan jurnal masuk dengan harga `Rp 0` untuk barang titipan klien.
- **Rekomendasi**: Tambahkan validasi di `InsertGrnItems()` untuk menolak GRN dengan `CLIENT_SUPPLIED` bila qty diterima > qty PO.

### Finding ID: GRN-02
- **Severity**: Medium
- **File**: `php-crud/grnCRD.php` (Baris 136-143, 665-667)
- **Bukti**: Validasi toleransi GRN (`+10%` dari qty PO) tidak mempertimbangkan `CLIENT_SUPPLIED`.
- **Dampak**: GRN dengan `CLIENT_SUPPLIED` dapat menerima qty melebihi qty PO.
- **Rekomendasi**: Perbarui `GetPoDtlTolerance()` untuk mengecualikan `CLIENT_SUPPLIED` dari validasi toleransi.

### Finding ID: GRN-03
- **Severity**: Low
- **File**: `php-crud/grnCRD.php` (Baris 366, 384, 425, 444, 467, 477, 500, 510, 550, 560, 568, 579, 587)
- **Bukti**: Semua operasi CRUD GRN menggunakan `BEGIN`/`COMMIT`, tetapi tidak ada `ROLLBACK` yang di-trigger secara otomatis.
- **Dampak**: Jika transaksi gagal, data mungkin tidak konsisten.
- **Rekomendasi**: Tambahkan `ROLLBACK` otomatis di `catch` untuk semua transaksi.

---

## 3. WH Receiving (Penerimaan Fisik Gudang) - php-crud/whrcvCRD.php

### Finding ID: WHRCV-01
- **Severity**: High
- **File**: `php-crud/whrcvCRD.php` (Baris 318-321, 359-361)
- **Bukti**: Jurnal GRN_RCV di-SKIP bila `total_amount = 0` (untuk `CLIENT_SUPPLIED`), tetapi stok fisik tetap masuk.
- **Dampak**: Jurnal tidak tercatat untuk barang titipan klien.
- **Rekomendasi**: Tambahkan jurnal khusus untuk `CLIENT_SUPPLIED` (misal: jurnal "Titipan Klien" dengan deskripsi "Barang Titipan Klien - Tidak Dibeli").

---

## 4. Kontrak Frontend-Backend

### Finding ID: CONTRACT-01
- **Severity**: Low
- **File**: `js/po.js`, `js/grn.js`, `js/whrcv.js` + `php-crud/poCRD.php`, `grnCRD.php`, `whrcvCRD.php`
- **Bukti**: Kontrak task/action antara frontend dan backend cocok, tetapi tidak ada validasi khusus untuk `CLIENT_SUPPLIED` di frontend.
- **Rekomendasi**: Tambahkan validasi di frontend untuk menolak input `CLIENT_SUPPLIED` di GRN bila qty diterima > qty PO.

---

## 5. RBAC (Role-Based Access Control)

### Finding ID: RBAC-01
- **Severity**: Low
- **File**: `php-crud/poCRD.php`, `grnCRD.php`, `whrcvCRD.php`
- **Bukti**: Integrasi `user.valid.php` dan `FormAccess` sudah diterapkan, tetapi tidak ada validasi khusus untuk `CLIENT_SUPPLIED` dalam RBAC.
- **Rekomendasi**: Tambahkan RBAC khusus untuk `CLIENT_SUPPLIED` (misal: hanya user tertentu yang boleh membuat GRN untuk barang titipan klien).