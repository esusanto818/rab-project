# CHAOS & RECONCILIATION AUDIT REPORT (Updated: 2026-12-25)

## 1. Ringkasan Eksekutif
Audit mendalam dilakukan untuk menganalisis selisih akuntansi G-03 (Piutang Usaha / AR) dan G-04 (Persediaan / Inventory) serta perbandingan kondisi antara lingkungan DEV (`proyekGMN_test`) dan LIVE (`proyekGMN`).

---

## 2. Investigasi Mendalam Akar Masalah (DEV: `proyekGMN_test`)

### A. Analisis Selisih AR (G-03) — Selisih: Rp -2.771.430.499,57
- **AR Subledger (`project_invoices`)**: Total Nilai Tagihan Rp 12.123.960.000,01 dikurangi Total Dibayar Rp 3.500.000.000,00 = **Rp 2.619.160.000,01** (setelah memperhitungkan termin released).
- **AR GL (Akun 1200)**: Saldo kumulatif di `journal_lines` = **Rp 5.390.590.499,58**.
- **Rincian GL Berdasarkan `reference_type`**:
  - `project_invoice`: Rp 8.890.590.499,58 (Debit)
  - `project_payment`: -Rp 3.500.000.000,00 (Kredit)
- **Akar Masalah**: Terdapat ketidaksesuaian antara jumlah invoice yang di-posting ke jurnal GL (`project_invoice` total Rp 8,89 M) dengan nilai tagihan aktual di tabel subledger `project_invoices` (total Rp 12,12 M), serta adanya transaksi pembayaran/penerimaan kas yang tidak sepenuhnya terjurnal otomatis dengan benar atau terjadi lompatan pencatatan manual/duplikat sebelum penerapan Unique Index.

### B. Analisis Selisih Persediaan (G-04) — Selisih: Rp 1.000.000,00
- **Inventory Subledger (`stock_movements`)**: **Rp 288.503.000,00**.
- **Inventory GL (Akun 1500)**: **Rp 287.503.000,00** (Rincian per ref: `wh_receiving` Rp 557.850.000,00 + `material_leftover` Rp 553.000,00 - `supplier_return` Rp 32.500.000,00 - `material_out` Rp 238.400.000,00).
- **Akar Masalah**: Terdapat selisih persis sebesar **Rp 1.000.000,00** yang disebabkan oleh penyesuaian/penerimaan material yang dicatat ke movement fisik tetapi jurnal akuntansinya terlewat atau terjadi penyesuaian manual langsung ke GL tanpa melalui alur `stock_movements`.

---

## 3. Perbandingan DEV (`proyekGMN_test`) vs LIVE (`proyekGMN`)

| Parameter / Metrik | Lingkungan DEV (`proyekGMN_test`) | Lingkungan LIVE (`proyekGMN`) | Status / Catatan |
|---|---|---|---|
| **Status Lingkungan** | Read-Write (Testing / Dev) | **Strictly Read-Only** | Sesuai Master Policy |
| **Jumlah Jurnal Ganda (G-02)** | **0** (Sudah dibersihkan + Unique Index) | **16 duplikasi** ditemukan | LIVE memerlukan pembersihan jurnal ganda |
| **AR Subledger vs GL (G-03)** | Sub: 2.619.160.000,01 <br> GL: 5.390.590.499,58 <br> (Diff: -2.771.430.499,57) | Sub: 8.538.960.000,01 <br> GL: 8.306.660.000,01 <br> (Diff: 232.300.000,00) | DEV memiliki selisih lebih besar akibat uji chaos/E2E |
| **Persediaan Sub vs GL (G-04)** | Sub: 288.503.000,00 <br> GL: 287.503.000,00 <br> (Diff: 1.000.000,00) | Sub: 4.368.000,00 <br> GL: 3.368.000,00 <br> (Diff: 1.000.000,00) | **Konsisten selisih Rp 1.000.000,00** di kedua database |

---

## 4. Rekomendasi Tindak Lanjut Pra-Migrasi LIVE
1. **Pembersihan Jurnal Ganda di LIVE**: Jalankan skrip deduplikasi serupa pada database LIVE sebelum migrasi modul keuangan.
2. **Koreksi Selisih Persediaan (Rp 1.000.000,00)**: Buat jurnal penyesuaian (adjustment journal) untuk menyamakan saldo akun 1500 GL dengan total nilai FIFO/subledger gudang.
3. **Rekonsiliasi Piutang (AR)**: Lakukan audit ulang pada transaksi `project_invoices` di LIVE untuk memastikan seluruh termin yang dirilis memiliki jurnal GL yang balance.
