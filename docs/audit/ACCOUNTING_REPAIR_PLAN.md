# ACCOUNTING REPAIR PLAN (2026-12-25)

## 1. Executive Summary
Audit perbaikan akuntansi RAB-Project (status: NO-GO) mengidentifikasi celah integritas data pada atomisitas jurnal (G-01), duplikasi referensi (G-02), selisih AR (G-03), dan persediaan (G-04). Rencana ini disusun untuk memperbaiki fondasi akuntansi dengan pendekatan *atomic release* untuk G-01 dan G-02.

## 2. Current Accounting Risk Assessment
- **Status:** NO-GO
- **Risiko:** Ketidakkonsistenan jurnal akibat *fire-and-forget posting* dan duplikasi `ref_no` pada jurnal.

## 3. Root Cause Summary
- **G-01:** Pemanggilan `AutoPostJournal` tidak atomik (tidak terikat `DbOrFail`).
- **G-02:** Tidak ada `UNIQUE INDEX` pada `journal_entries(ref_no)` dan kurangnya *concurrency control* pada `JournalNextRefNo`.
- **G-03:** Sinkronisasi pembayaran tidak sempurna terhadap saldo AR.
- **G-04:** Perbedaan metode *costing* (valuation) antara *stock movement* dan GL.

## 4. G-01 Repair Strategy (Atomicity)
- **Strategi:** Standardisasi `AutoPostJournal` di dalam *transaction block*.
- **Mekanisme:** Menggunakan `DbOrFail()` setelah pemanggilan `AutoPostJournal()` untuk memicu `rollback()` otomatis jika gagal, memastikan sinkronisasi antara modul dan GL.

## 5. G-02 Repair Strategy (Idempotency)
- **Strategi:** Implementasi *Dual-Layer Protection*.
- **Layer 1 (App):** Penambahan *Advisory Lock* yang ketat saat pembuatan `ref_no` dan validasi *request identity* untuk mencegah *double submit*.
- **Layer 2 (DB):** Penambahan `UNIQUE INDEX` pada `journal_entries(ref_no)` sebagai proteksi terakhir.
- **Catatan:** Patch G-01 dan G-02 harus dideploy secara bersamaan sebagai satu kesatuan *atomic release*.

## 6. G-03 Repair Strategy (AR Reconciliation)
- **Strategi:** Rekonsiliasi berbasis transaksi.
- **Langkah:** Identifikasi data *unmatched* invoice vs payment di akun 110300 (AR), buat jurnal penyesuaian untuk sinkronisasi tanpa mengubah riwayat.

## 7. G-04 Evidence Requirements
- **Status:** NOT_TESTED.
- **Langkah:** Membandingkan nilai `stock_movements` (raw cost) vs `journal_lines` (GL cost).

## 8. File Impact Inventory
| File | Function | Temuan | Perubahan |
|---|---|---|---|
| `php-func/function.all.php` | `AutoPostJournal`, `JournalNextRefNo` | G-01, G-02 | Revisi Engine |
| `php-crud/subconCRD.php` | `save_progress`, `save_payment` | G-01 | Transaction Wrapper |
| `php-crud/grnCRD.php` | `approve_grn` | G-01 | Transaction Wrapper |
| `php-crud/poCRD.php` | `save_purchase` | G-01 | Transaction Wrapper |
| `sql/` | `journal_entries` | G-02 | Migration Index |

## 9. Execution Sequence
- **Phase 0:** Technical Design.
- **Phase 1:** Historical duplicate assessment (check existing `ref_no`).
- **Phase 2:** Integrated G-01 + G-02 design (Atomic Patch).
- **Phase 3:** Regression Test (Concurrent posting test).
- **Phase 4:** G-03 Reconciliation.
- **Phase 5:** G-04 Investigation.
- **Phase 6:** Cross-module E2E.

## 10. Regression Test Matrix
- **Unit:** `AutoPostJournal` + failure injection (trigger rollback).
- **Integration:** Concurrent `ref_no` generation (test UNIQUE constraint).

## 11. Rollback Strategy
- Backup DB (pre-patch).
- Skrip *DROP INDEX* jika ditemukan performansi masalah pada `UNIQUE INDEX`.

## 12. Acceptance Criteria
- Tidak ada transaksi parsial yang tersimpan di GL.
- `UNIQUE INDEX` pada DB menolak duplikasi `ref_no` secara konsisten.
- Selisih AR dapat dijelaskan melalui jurnal adjustment yang disetujui.

## 13. Approval Checklist
- [ ] User setuju Phase 0-2 (G-01 + G-02 Patch).
- [ ] User setuju Phase 3 (Regresi).
- [ ] User setuju Phase 4 (G-03).
