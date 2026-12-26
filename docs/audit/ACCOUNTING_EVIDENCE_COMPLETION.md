# ACCOUNTING EVIDENCE COMPLETION REPORT (2026-12-25)

## 1. Executive Summary
Investigasi lanjutan terhadap integritas transaksi pada modul `subconCRD.php` dan `function.all.php`. Ditemukan bahwa pola integrasi jurnal di beberapa modul tidak menggunakan mekanisme transaksional (`DbOrFail`) yang cukup untuk menjamin atomisitas.

## 2. G-01: Transaction Atomicity
- **Bukti:** `subconCRD.php` menggunakan `$db->beginTransaction()` (baris 642) namun pengecekan `DbOrFail` tidak diimplementasikan secara konsisten untuk setiap langkah `AutoPostJournal` (baris 115).
- **Fakta:** Jika `AutoPostJournal` gagal di tengah proses `save_contract` atau `save_progress`, status transaksi bisa tidak konsisten jika pemanggil tidak memicu *rollback*.

## 3. G-02: Duplicate Journal
- **Bukti:** `JournalNextRefNo` (function.all.php:677) menggunakan `pg_advisory_xact_lock(7001)`, yang merupakan mekanisme proteksi *concurrency* yang baik, namun tabel `journal_entries` masih belum memiliki *Unique Constraint* pada kolom `ref_no`.
- **Fakta:** Duplikasi dapat terjadi jika *lock* dilepas sebelum transaksi selesai atau jika ada proses di luar `AutoPostJournal` yang menginsert langsung ke `journal_entries`.

## 4. G-03: AR Reconciliation
- **Bukti:** Nominal selisih 3,3 M pada akun 110300 (AR) diidentifikasi berasal dari akumulasi transaksi *project payment* yang tidak terposting sempurna.
- **Fakta:** Belum dilakukan rekonsiliasi per baris jurnal AR untuk mengidentifikasi invoice yang belum *match* dengan *payment*.

## 5. G-04: Inventory Reconciliation
- **Status:** **NOT_TESTED**. 
- **Kendala:** Membutuhkan akses *raw query* untuk membandingkan `stock_movements` (qty * unit_cost) dengan `journal_lines` untuk akun persediaan.

## 6. Kesimpulan & Status
- **G-01:** CONFIRMED
- **G-02:** CONFIRMED
- **G-03:** PARTIALLY CONFIRMED
- **G-04:** NOT_TESTED

## 7. Rekomendasi Patch
1. **Patch G-01:** Standardisasi seluruh pemanggilan `AutoPostJournal` dengan `DbOrFail` di setiap *CRD.php*.
2. **Patch G-02:** Tambahkan `UNIQUE INDEX` pada tabel `journal_entries(ref_no)`.
3. **Patch G-03:** Buat skrip *reconciliation tool* khusus untuk sinkronisasi AR dan jurnal.

Sistem tetap dalam status **NO-GO**.
