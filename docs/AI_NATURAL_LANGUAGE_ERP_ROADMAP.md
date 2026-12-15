# 🤖 AI-Native / Natural Language & Multimodal Interface — ERP Roadmap
**Proyek:** RAB Engineering System (`proyekgmn-dev`, branch `dev`, DB `proyekGMN_test`)
**Tanggal:** 2026-12-15 | **Mode:** AUDIT_ONLY (read-only; tidak ada perubahan kode)
**Referensi pola UI purwarupa:** `~/integrator/smart-po-pharser` (`smartpo.html`, `grn.html`, `php/wa_bridge.php`, `php/wa_submit_sj.php`) — lihat `docs/SESSION_HANDOFF_LENGKAP_20261212.md`
**Sumber inventaris:** `docs/_inventaris.md`, `docs/_schema_dump.sql`

---

## 1. Ringkasan Eksekutif

Prototipe `smart-po-pharser` sudah membuktikan pola yang layak: **teks bebas / foto Surat Jalan (OCR) / pesan WhatsApp → parser → human-in-the-loop confirm → endpoint backend**. Roadmap ini memetakan modul mana saja di ERP `proyekGMN` yang siap dinaikkan ke pola tersebut, dengan grounding wajib ke PostgreSQL agar tidak ada transaksi yang melanggar invariant (RAB, PO Disetujui, 3-way match, PPh, periode OPEN, jurnal seimbang).

---

## 2. Daftar Modul Kandidat NL + Multimodal (beserta pemetaan presisi)

| # | Modul | Endpoint backend `/php-crud/` (lulus Wave 1–2) | Input NL / Multimodal | Grounding & validasi wajib ke PostgreSQL | Dampak bisnis | Prioritas |
|---|-------|-----------------------------------------------|------------------------|-------------------------------------------|----------------|-----------|
| 1 | **Purchase Order (buat dari chat)** | `poCRD.php` (`save_po`, `change_status`) | Teks: *"butuh semen 40kg 200 sak untuk proyek Merr"* | Cek sisa RAB per `budget_item_id` (poCRD.php:78–84), anti over-budget, advisory lock per proyek (poCRD.php:133) | Tinggi — PO adalah hulu semua modul | **Tinggi** |
| 2 | **PO Release / Merge** | `poCRD.php` (`change_status` → `Disetujui`) | WA: `release_po "PO-..."` (pola wa_bridge) | Status hanya dari `Draft/Diajukan → Disetujui`; blokir bila sudah ada GRN | Tinggi | **Tinggi** |
| 3 | **GRN dari Surat Jalan (foto/OCR/WA)** | `grnCRD.php` (`create`) | Foto SJ + OCR: no. PO, no. SJ, qty, barang | Hanya dari PO `Disetujui` (`GRN_PO_STATUS_LIST`, grnCRD.php:45); qty ≤ sisa PO + toleransi RAB (`GetPoDtlTolerance`); over-delivery → 2 opsi human-in-the-loop (pola pharser) | Tinggi — entry gudang paling sering via WA | **Tinggi** |
| 4 | **WH Receiving / Putaway** | `whrcvCRD.php` | Foto dokumen WHR / teks QC | GRN `APPROVED` saja; `RecalcGrnStatus()`; jurnal `wh_receiving` via `AutoPostJournal` | Sedang | **Tinggi** |
| 5 | **Purchase Invoice (3-Way Match)** | `purchaseinvoiceCRD.php` (`create`) | Foto faktur pajak + struk (OCR: DPP, PPN, PPh, faktur pajak no) | Hanya GRN `APPROVED` (`PiGrnInfo`); matched ≤ sisa GRN − retur − invoice lain; `uq_pinv_supplier_invoice_no`; PPN dari PO; PPh via rule `PPH_SUPPLIER`; jurnal `PUR_INVOICE`/`PURCHASE_INVOICE_PPN`/`PPH_SUPPLIER` seimbang | Tinggi — AP & pajak | **Tinggi** |
| 6 | **Supplier Payment (AP)** | `supplier.paymentCRD.php` (`create`) | Teks: *"bayar faktur SI-xxx sekian"* | Invoice `posted`, nominal ≤ sisa tagihan, saldo deposit non-negatif; jurnal `SUP_PAY_AP`/`SUP_PAY_DEP` | Tinggi | **Sedang** |
| 7 | **Goods Issue ke proyek (GI)** | `warehouse.issuingCRD.php` (`save`) | WA dari mandor: *"keluarkan semen 50 sak ke proyek X"* | Stok gudang > 0 (FIFO), issue ≤ RAB×1.05, plafon progress fisik (`validateMaterialOutAgainstProgress`), jurnal `ISSUE_PROJECT` | Tinggi | **Tinggi** |
| 8 | **Stock Transfer antar gudang** | `stock.transferCRD.php` | Teks bebas | `from_warehouse_id <> to_warehouse_id`, stok cukup; pasangan IN/OUT di `stock_movements` | Sedang | **Sedang** |
| 9 | **Stock Opname** | `stock.opnameCRD.php` | Foto hasil hitung + teks | Selisih vs `view_stock_balance`; jurnal `STOCK_ADJ_GAIN/LOSS` | Sedang | **Sedang** |
| 10 | **Purchase Return / Supplier Return** | `purchase.returnCRD.php`, pola `wa_submit_retur.php` | Foto barang rusak + alasan | Dari WHR/GRN valid; status flow `Diajukan→…→Kredit`; jurnal `PUR_RETURN_*` | Sedang | **Sedang** |
| 11 | **Project Progress (lapangan via WA)** | `projectprogressCRD.php` | Foto progress + persen klaim | `percent_claimed` 0–100, status `Diajukan`; dipakai plafon biaya (`v_project_actual_cost`) | Tinggi | **Tinggi** |
| 12 | **Subcon Progress & Invoice** | `subcon.progressCRD.php`, `subcon.invoiceCRD.php` | Foto BA opname subkon | Harus ada inspection `APPROVED`; retensi; jurnal `SUBCON_WORK`/`SUBCON_INVOICE`/`SUBCON_PPN`/`SUBCON_PPH` | Tinggi | **Sedang** |
| 13 | **Project Invoice (AR/termin klien)** | `project.invoiceCRD.php` | Teks: *"tagih termin 2 proyek X"* | Retensi %, `PROJECT_INVOICE` + `PROJECT_INVOICE_PPN`; periode `OPEN` | Tinggi | **Sedang** |
| 14 | **Project Payment (AR)** | `project.paymentCRD.php` | Foto bukti transfer | Alokasi ≤ sisa invoice; jurnal `PRJ_PAY_AR`/`PRJ_PAY_DEP` | Sedang | **Sedang** |
| 15 | **SPK Subkontraktor** | `spkCRD.php` | Teks: *"buat SPK borongan … untuk subkon Y"* | Validasi `trg_validate_spk_*` (work item, material alloc, budget) | Sedang | **Rendah** |
| 16 | **Material Leftover** | `leftoverCRD.php` / `material.leftoverCRD.php` | Foto sisa material | Approval `PENDING→APPROVED`; jurnal `WH_LEFTOVER` | Rendah | **Rendah** |
| 17 | **Manual Journal Entry** | `journal.entryCRD.php` | Teks: *"jurnal penyesuaian …"* | `chk_debit_credit`, periode `OPEN` (`trg_block_journal_for_closed_period`), `SUM(debit)==SUM(credit)` | Sedang | **Rendah** |
| 18 | **Master data cepat (supplier/material/proyek baru)** | `m.supplierCRD.php`, `m.materialsCRD.php`, `m.proyekCRD.php` | Teks/WA dari admin | Validasi unik & CHECK; RBAC level tinggi | Rendah | **Rendah** |

> Modul dengan endpoint **tanpa** CRD (laporan: `trialbalance`, `generalledger`, `profitloss`, `balancesheet`, `ap.aging`, `ar.aging`, `stock.card`) tetap bisa disajikan via NL sebagai **query read-only** (mis. *"tampilkan aging AP bulan ini"*), tanpa mekanisme tulis.

---

## 3. Cetak Biru Arsitektur Jembatan AI/WA → ERP (patuh Master Policy v2.1.0)

```
[WhatsApp / Web Chat / Foto dokumen]
        │  (WA Gateway / Hermes Agent / Web Desktop upload)
        ▼
┌─────────────────────────────┐
│  AI Gateway (parser/NLU)    │  ← prototipe: smart-po-pharser wa_bridge.php
│  - intent extraction        │     (audit, confirm_po, release_po, merge_po,
│  - OCR dokumen (SJ/faktur)  │      wa_submit_sj.php, wa_submit_retur.php)
│  - entity: PO, barang, qty, │
│    supplier, proyek, nominal │
│  - HUMAN-IN-THE-LOOP confirm│  ← pola over-delivery: simpan draft ke
│    (over-delivery, ambigu)  │    /tmp & minta balasan "1"/"2"
└──────────────┬──────────────┘
               │ POST JSON (task, payload terstruktur)
               ▼
┌─────────────────────────────┐
│  php-func/user.valid.php    │  ← WAJIB: RBAC session + FormAccess +
│  (RBAC gate)                │     app_require_same_origin_post (CSRF),
│                             │     app_require_active_user
└──────────────┬──────────────┘
               ▼
┌─────────────────────────────┐
│  /php-crud/<modul>CRD.php   │  ← endpoint yang sudah ada (Wave 1–2),
│  (satu transaksi PDO/       │     dipakai apa adanya, tanpa bypass
│   pg_query BEGIN..COMMIT)   │     validasi bisnis
│  - grounding & validasi:    │     • sisa RAB / plafon progress
│    AutoPostJournal,          │     • PO Disetujui, GRN APPROVED
│    PiGrnInfo, toleransi PO, │     • 3-way match, uq_pinv_supplier_invoice_no
│    periode OPEN (trigger),  │     • PPh rule PPH_SUPPLIER
│    chk_debit_credit         │     • SUM(debit)==SUM(credit)
└──────────────┬──────────────┘
               ▼
┌─────────────────────────────┐
│  PostgreSQL proyekGMN(_test)│  ← invariant dijaga DB: CHECK, UNIQUE,
│  (constraint & trigger)     │     FK, trigger closed-period, audit log
└─────────────────────────────┘
```

### Aturan kepatuhan (Master Policy v2.1.0)
1. **LIVE read-only** — jembatan hanya menargetkan DEV (`proyekGMN_test`) saat pengembangan; produksi tidak disentuh.
2. **RBAC** — setiap panggilan dari AI/WA tetap melewati `user.valid.php`; bot WA dipetakan ke `m_user_system` khusus (mis. `wa-bot`) dengan `m_user_access_menu` level sesuai tugas (mis. level 2 untuk GRN, bukan 4).
3. **Human-in-the-loop** untuk keputusan berisiko (over-delivery, retur, edit PO rilis) — sama dengan pola pharser.
4. **Atomic & seimbang** — semua tulis lewat transaksi tunggal CRD; auto-posting jurnal via `AutoPostJournal()` dengan `DbOrFail`; `ReverseJournalByReference()` untuk koreksi.
5. **Frozen Dashboard Palette** — jika AI Gateway menampilkan ringkasan, gunakan variabel CSS yang ada di `css/app-theme.css` (`--bg-deep`, `--accent`, dst.), jangan hex baru; light theme tetap utuh.
6. **Audit** — semua aksi bot tercatat via `if_modified_func` + `app.username` (`SetPgAppUser`) sehingga bisa dibedakan dari user manusia.
7. **Tidak mengubah** `views/dashboard.php`, `subconCRD.php`, dan file yang di-freeze saat fase CSS-FIRST.

---

## 4. Prioritas Implementasi (rekomendasi urutan)

1. **Gelombang 1 (Tinggi):** GRN dari foto SJ via WA (#3), PO dari chat (#1–2), GI dari WA mandor (#7), Purchase Invoice dari foto faktur (#5), Progress lapangan (#11).
2. **Gelombang 2 (Sedang):** WH Receiving/QC (#4), Supplier Payment (#6), Stock Transfer/Opname (#8–9), Return (#10), Subcon progress/invoice (#12), Project Invoice/Payment (#13–14).
3. **Gelombang 3 (Rendah):** SPK (#15), Leftover (#16), Manual Journal (#17), Master cepat (#18), dan query NL read-only untuk laporan (#Tabel tanpa CRD).

---

## 5. Catatan Risiko & Mitigasi

| Risiko | Mitigasi |
|--------|----------|
| Salah baca OCR (qty/nomor salah) | Wajib konfirmasi human sebelum POST; tampilkan hasil parse agar user koreksi |
| Bot membuat transaksi tanpa izin | RBAC ketat via `user.valid.php`; bot user hanya punya level secukupnya |
| Jurnal tidak seimbang / periode tutup | Dijaga `chk_debit_credit` + `trg_block_journal_for_closed_period` di DB — gateway tidak bisa menembusnya |
| Duplikasi dari WA retry | Idempotency: unique `ref_no`/`uq_pinv_supplier_invoice_no` + `idx_journal_entries_ref` |
| Kebocoran data via pesan WA | Jangan log isi pesan mentah; simpan hanya payload terstruktur + audit `app.username` |
