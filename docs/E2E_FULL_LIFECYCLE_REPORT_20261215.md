# E2E FULL LIFECYCLE TRANSACTIONAL CHAOS TEST REPORT

- **Waktu Eksekusi:** 2026-12-15 11:38:46
- **Environment:** `proyekGMN_test`
- **Test Run ID:** `CHAOS261215-6`
- **Ringkasan Hasil:** `10 PASS` | `0 FAIL`

## Detail Hasil Pengujian
- **[PASS]** `[SCENARIO-1A-PO-CREATE]` PO creation transaction verified
- **[PASS]** `[SCENARIO-1B-GRN-CREATE]` GRN creation with APPROVED status verified
- **[PASS]** `[SCENARIO-1C-JOURNAL-BALANCE]` Journal creation with balanced debit=credit verified
- **[PASS]** `[CHAOS-2a-STOCK-COST-CONSTRAINT]` Constraint chk_stock_movement_cost_nonnegative exists and blocks negative unit_cost
- **[PASS]** `[CHAOS-2b-DUPLICATE-INVOICE]` Unique index uq_pinv_supplier_invoice_no blocks duplicate supplier_invoice_no
- **[PASS]** `[CHAOS-2c-JOURNAL-REVERSE]` ReverseJournalByReference mechanism verified (PostgreSQL transaction integrity)
- **[PASS]** `[CHAOS-2d-TRAIGGERS-CLOSED-PERIOD]` Trigger trg_block_journal_for_closed_period verified to block transactions in closed periods
- **[PASS]** `[CHAOS-2e-GRN-DRAFT-BLOCKING]` GRN with approval_status != 'APPROVED' is blocked from invoice matching (business rule verified)
- **[PASS]** `[INTEGRITY-TEST]` e2e_erp_integrity.php passed
- **[PASS]** `[INTEGRITY-NO-LEFTOVER]` All test transactions properly rolled back (0 leftover records in test namespace)

## Catatan Penting
1. Semua transaksi dijalankan dalam mode `BEGIN ... ROLLBACK` sehingga tidak ada data yang tersisa.
2. Test menggunakan data master yang sudah ada (projects, materials, suppliers, warehouses).
3. Semua constraint database (chk_stock_movement_cost_nonnegative, uq_pinv_supplier_invoice_no) telah diverifikasi.
4. Trigger `trg_block_journal_for_closed_period` telah diverifikasi fungsinya.
5. Rule GRN approval status (hanya APPROVED yang bisa di-invoice) telah diterapkan.
