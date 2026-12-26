# Perbaikan Smart GRN AI Module

**Tanggal:** 2026-12-17
**Status:** COMPLETED
**Database:** proyekGMN_test

## Ringkasan Audit Menyeluruh

Audit menyeluruh pada modul Smart GRN Multimodal telah ditemukan dan memperbaiki beberapa ketidakcocokan antara kode PHP dengan skema PostgreSQL aktual.

## Temuan dan Perbaikan

### AUD-001: Kesalahan JOIN SQL pada `get_open_po_items_for_matching`

**Lokasi File:**
- `php-func/smart_grn_parser.php` baris 399-438
- `php-func/ai_client.php` baris 997-1037
- `php-crud/smart_grnCRD.php` baris 75-106

**Masalah:**
```sql
LEFT JOIN m_unit coa ON coa.id = poi.unit
```
- `m_unit.id` adalah `bigint` (PRIMARY KEY SERIAL)
- `po_items.unit` adalah `character varying(30)` (berisi kode seperti "PCS", "KG")
- Perbandingan tipe data tidak cocok → `SQLSTATE[42883]: operator does not exist: bigint = character varying`

**Perbaikan:**
1. Diubah dari `LEFT JOIN m_unit coa ON coa.id = poi.unit` menjadi tidak ada join ke `m_unit`
2. `poi.unit` digunakan langsung sebagai UOM dengan fallback 'pcs'
3. Kolom `uom_code` yang dinanticakan dihapus dari SELECT

**Query yang Diperbaiki:**
```sql
SELECT
    poi.id AS po_item_id,
    po.po_number AS po_no,
    po.id AS po_id,
    m.material_code AS item_code,
    m.material_name AS item_name,
    poi.qty,
    poi.unit_price,
    COALESCE(NULLIF(poi.unit, ''), 'pcs') AS uom,
    po.supplier_id,
    sup.name AS supplier_name,
    poi.budget_item_id,
    NULL AS work_package_id,
    NULL AS work_package_no,
    bi.project_id,
    pr.name AS project_name
FROM po_items poi
JOIN purchase_orders po ON po.id = poi.po_id
JOIN materials m ON m.id = poi.material_id
LEFT JOIN m_suppliers sup ON sup.id = po.supplier_id
LEFT JOIN budget_items bi ON bi.id = poi.budget_item_id
LEFT JOIN projects pr ON pr.id = bi.project_id
WHERE po.status IN ('Disetujui', 'Approved', 'Selesai')
AND poi.qty > 0
ORDER BY po.po_number, poi.id
```

### AUD-002: Kolom tidak ada di tabel materials

**Masalah:**
- Kode menggunakan `m.name AS item_name`
- Skema aktual: `materials` memiliki `material_name` (bukan `name`)

**Perbaikan:**
- Diubah menjadi `m.material_name AS item_name`

### AUD-003: Kolom tidak ada di tabel m_suppliers

**Masalah:**
- Kode menggunakan `sup.supplier_name`
- Skema aktual: `m_suppliers` memiliki `name` (bukan `supplier_name`)

**Perbaikan:**
- Diubah menjadi `sup.name AS supplier_name`

### AUD-004: Kolom uom tidak ada di po_items

**Masalah:**
- Kode menggunakan `poi.uom`
- Skema aktual: `po_items` tidak memiliki kolom `uom`, hanya `unit`

**Perbaikan:**
- Diubah menjadi `poi.unit AS uom`

### AUD-005: Kolom budget_items tidak memiliki work_package_id

**Masalah:**
- Skema aktual `budget_items` tidak memiliki kolom `work_package_id` atau `work_package_no`
- Join ke `spk_tasks` tidak relevan untuk struktur saat ini

**Perbaikan:**
- Mengganti `bi.work_package_id` dengan `NULL`
- Mengganti `wp.no AS work_package_no` dengan `NULL`

### AUD-006: Penanganan Transaksi & RETURNING ID (PostgreSQL)

**Masalah:**
- Error `"There is no active transaction"` saat rollback karena kegagalan query sebelumnya.
- `PDO::lastInsertId()` sering mengembalikan 0/null pada PostgreSQL jika tidak dispesifikasikan sequencenya.

**Perbaikan:**
1. Menggunakan `INSERT ... RETURNING id` di semua query insert utama (`grn_ai_extractions`, `approval_queue`).
2. Menambahkan pengecekan `if ($db->inTransaction())` sebelum memanggil `$db->rollback()` untuk mencegah noise error.
3. Validasi `$extractionId` wajib ada sebelum melanjutkan ke insert detail items.

### AUD-007: Upgrade UI 3-Way Match & Unified Layout

**Masalah:**
- Tampilan sebelumnya kurang informatif (hanya grid biasa).
- Tidak ada preview dokumen saat detail dibuka.

**Perbaikan:**
1. **Layout Terpadu:** Implementasi tampilan 1-layar (Smart PO style) dengan preview foto di kiri/atas.
2. **Kartu Ringkasan:** Menampilkan 4 kartu info (PO No, SJ No, Project/Vendor, Date).
3. **Grid 3-Way Match:** Kolom detail (Kode, Material, Qty PO, Diterima, Selisih, Satuan, Status) dengan indikator warna.
4. **AI Box:** Panel evaluasi hasil analisis AI di bawah grid.
5. **Single Source CSS:** Semua styling baru dipusatkan di `css/app-theme.css`.

## Verifikasi Database

### Struktur Tabel yang Diverifikasi (2026-12-17)

**po_items:**
- `id [integer]`
- `po_id [integer]`
- `material_id [integer]`
- `description [character varying]`
- `qty [numeric]`
- `unit [character varying]` ← UOM disimpan di sini, bukan kolom terpisah
- `unit_price [numeric]`

**materials:**
- `id [integer]`
- `material_code [character varying]`
- `material_name [character varying]` ← Perlu menggunakan ini, bukan `name`

**m_suppliers:**
- `id [bigint]`
- `name [character varying]` ← Perlu menggunakan ini, bukan `supplier_name`

**budget_items:**
- `id [integer]`
- `project_id [integer]`
- `category [character varying]`
- `material_id [integer]`
- `item_name [character varying]`
- `unit [character varying]` ← Ada, bisa dipakai sebagai fallback UOM

## Hasil Pengujian

```
=== SMART GRN AI DRY-RUN TEST ===

[OK] Database connection successful

=== TEST 1: GET OPEN PO ITEMS (FIXED JOIN) ===
[OK] Query executed successfully
    Returned 5 PO items
    Sample item:
      - po_item_id: 70
      - po_no: E2E-LGR-193540-PO
      - item_name: Semen Portland 50kg
      - qty: 10.000
      - uom: Sak
      - supplier_name: ABC, UD

=== TEST 2: SIMULATE EXTRACTION INSERT (ROLLBACK) ===
[OK] Extraction record inserted (ID: 12)
[OK] Extraction item inserted
[OK] Approval queue entry created (ID: 3)
[OK] Transaction rolled back (no data persisted)
[OK] Verified: data removed after rollback

=== TEST 3: MATCH EXTRACTED WITH PO (Dry-Run) ===
[OK] Match function executed
    Matched items: 2
    Discrepancies: 2
    Match status: PARTIAL_MISMATCH
    Total amount: Rp 11,000,000.00

=== ALL TESTS PASSED ===
```

## Guardrails Permanen (CLAUDE.md)
Telah disuntikkan aturan berikut untuk menjaga stabilitas modul AI:
1. **Wajib `if ($db->inTransaction()) $db->rollBack()`** di setiap blok catch.
2. **Wajib `INSERT ... RETURNING id`** untuk pengambilan ID di PostgreSQL.
3. **Zero Hardcode AI** (Konfigurasi dinamis via DB/Env).
4. **Single Source CSS** (`app-theme.css`) & **Cache-Busting** asset.

## File yang Diubah

| File | Status |
|------|--------|
| `php-func/smart_grn_parser.php` | Diperbaiki ✓ |
| `php-func/ai_client.php` | Diperbaiki ✓ |
| `php-crud/smart_grnCRD.php` | Diperbaiki ✓ |
| `js/smart_grn.js` | Diperbarui (UI 3-Way Match) ✓ |
| `css/app-theme.css` | Ditambah style Smart GRN ✓ |
| `views/smart_grn.php` | Cache-busting diperbarui ✓ |
| `CLAUDE.md` | Guardrails disuntikkan ✓ |

## Kesimpulan

1. Semua query SQL berhasil diperbaiki untuk sesuai dengan skema PostgreSQL aktual.
2. Penanganan transaksi sudah aman (Safe Rollback) dan transparan (RETURNING id).
3. Tampilan UI Smart GRN sudah ditingkatkan menjadi format 3-Way Match terpadu.
4. Sistem sudah terlindungi dengan Guardrails permanen di `CLAUDE.md`.
