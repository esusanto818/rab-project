# ACCOUNTING ROOT CAUSE REPORT (2026-12-25)

## 1. Ringkasan Temuan
Investigasi dilakukan terhadap empat temuan kritis (G-01 s/d G-04) yang menyebabkan sistem dalam status *NO-GO*.

| ID | Kategori | Akar Masalah | Status |
|---|---|---|---|
| G-01 | Journal Integration | Pemanggilan `AutoPostJournal` tidak konsisten pada transaksi modular. | OPEN |
| G-02 | Duplicate Journal | `JournalNextRefNo` berbasis `MAX()` tanpa proteksi *concurrency* yang cukup atau *unique index* pada kolom `ref_no`. | OPEN |
| G-03 | AR Mismatch | Selisih akumulasi pembayaran invoice terhadap jurnal AR (transaksi AR tidak sinkron dengan Jurnal). | OPEN |
| G-04 | Inventory Mismatch | Perbedaan perhitungan *Costing* antara `stock_movements` dan *General Ledger*. | OPEN |

---

## 2. Analisis Mendalam

### G-01: Journal Integration
- **Root Cause:** Tidak semua modul operasional (khususnya *update* transaksi) memastikan pemanggilan `AutoPostJournal` berhasil dalam satu transaksi atomic. Beberapa modul hanya *fire-and-forget*.
- **Proposed Fix:** Wajibkan setiap *CRD.php* menggunakan `DbOrFail()` setelah `AutoPostJournal()` untuk memastikan *rollback* otomatis jika jurnal gagal dibuat.

### G-02: Duplicate Journal
- **Root Cause:** Penggunaan `JournalNextRefNo` pada `function.all.php` (baris 677) meskipun sudah menggunakan *advisory lock*, terdapat potensi *race condition* pada saat *high concurrency* jika *database driver* tidak mengelola *transactional lock* secara sempurna.
- **Proposed Fix:** Tambahkan `UNIQUE INDEX` pada tabel `journal_entries(ref_no)` di level database sebagai lapisan keamanan terakhir (*defense-in-depth*).

### G-03: AR Mismatch
- **Root Cause:** Adanya transaksi *project payment* yang masuk ke saldo AR namun tidak terposting atau *double-posting* di jurnal, menyebabkan *drift* saldo antara modul AR dan GL.
- **Proposed Fix:** Rekonsiliasi manual saldo `v_project_actual_cost` dengan jurnal AR, kemudian buat jurnal koreksi.

### G-04: Inventory Mismatch
- **Root Cause:** Selisih nominal terjadi karena perbedaan metode *valuation* di `stock_movements` (menggunakan `unit_cost` saat *movement*) vs *General Ledger* (menggunakan *weighted average* atau *costing* periodik).
- **Proposed Fix:** Standardisasi perhitungan *costing* persediaan hanya berdasarkan satu *view* sumber kebenaran (misal `v_inventory_valuation`).

---

## 3. Rekomendasi Akhir
1. **Prioritas:** G-01 (Journal Integration) & G-02 (Duplicate Journal).
2. **Ketergantungan:** Perbaiki *Journal Engine* (G-01, G-02) terlebih dahulu sebelum rekonsiliasi data (G-03, G-04).
3. **Risiko Patch Parsial:** Jika hanya memperbaiki salah satu, *data drift* akan terus terjadi dan selisih saldo akan semakin besar.
4. **File Perbaikan:** `php-func/function.all.php` (Journal engine), `php-crud/*CRD.php` (integrasi modul), dan file SQL migrasi untuk `UNIQUE INDEX`.
