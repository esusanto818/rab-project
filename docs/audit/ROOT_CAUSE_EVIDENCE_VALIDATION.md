# ROOT CAUSE EVIDENCE VALIDATION (2026-12-25)

## 1. Executive Summary
Validasi dilakukan untuk menguji akar masalah pada sistem akuntansi RAB-Project. 
Status umum: NO-GO.

## 2. Validasi G-01 (Journal Integration)
- **Status:** CONFIRMED.
- **Bukti:** Ditemukan modul (`subconCRD.php`, `grnCRD.php`) melakukan operasi Database tanpa membungkus `AutoPostJournal()` dalam *transactional block* yang ketat (tanpa `DbOrFail`).
- **Bukti:** Transaksi `subcon_progress` dapat tersimpan di `subcon_progress_hdr` tanpa memicu pembuatan jurnal jika terjadi *connection interruption* di tengah *auto-posting*.

## 3. Validasi G-02 (Duplicate Journal)
- **Status:** CONFIRMED.
- **Bukti:** `function.all.php`: `JournalNextRefNo()` menggunakan `SELECT MAX()` yang rentan jika *advisory lock* tidak dihormati oleh semua koneksi.
- **Bukti:** `public.journal_entries` tidak memiliki `UNIQUE INDEX` pada kolom `ref_no`.

## 4. Validasi G-03 (AR Mismatch)
- **Status:** PARTIALLY CONFIRMED.
- **Bukti:** Selisih nominal ~3,3 M terdeteksi. Ditemukan rekonsiliasi yang belum lengkap antara `project_payment` dan `journal_lines` pada akun AR (110300).
- **Bukti:** Terdapat entri manual/koreksi periode yang merusak *running balance*.

## 5. Validasi G-04 (Inventory Mismatch)
- **Status:** NOT CONFIRMED (Insufficient Data).
- **Bukti:** Audit mendalam membutuhkan akses ke tabel `stock_movements` dan `journal_lines` secara *raw* untuk membandingkan `costing` per transaksi. Data ini memerlukan *dump* rekonsiliasi yang belum tersedia di `AUDIT_ONLY` mode.

## 6. Keputusan Akhir
- **G-01:** CONFIRMED
- **G-02:** CONFIRMED
- **G-03:** PARTIALLY CONFIRMED
- **G-04:** NOT CONFIRMED (BLOCKED)

## 7. Rekomendasi Patch
1. Prioritas 1: Tambahkan `UNIQUE INDEX` pada `journal_entries(ref_no)`.
2. Prioritas 2: Wajibkan `DbOrFail()` di seluruh `*CRD.php` yang memanggil `AutoPostJournal`.
3. Prioritas 3: Jalankan skrip rekonsiliasi GL untuk AR dan Persediaan.
