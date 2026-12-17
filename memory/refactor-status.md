---
name: smart-grn-ai-fixes-2026-12-17
description: Perbaikan Smart GRN AI module untuk skema database aktual
metadata:
  type: project
---

# Smart GRN AI Module - Perbaikan 2026-12-17

## Status: COMPLETED ✓

## Tujuan
Memperbaiki keselarasan antara code Smart GRN dengan skema PostgreSQL aktual yang tidak kompatibel dengan dokumentasi/schema dump.

## Temuan Kritis

### 1. JOIN SQL Error (AUD-001)
- **Lokasi:** `get_open_po_items_for_matching()` di `smart_grn_parser.php`, `ai_client.php`, `smart_grnCRD.php`
- **Masalah:** `LEFT JOIN m_unit coa ON coa.id = poi.unit` - tipe data tidak cocok (bigint vs varchar)
- **Penyebab:** `m_unit.code` tidak ada di database aktual, `po_items.uom` tidak ada

### 2. Kolom materials (AUD-002)
- **Masalah:** Kode pakai `m.name`, tapi skema `materials.material_name`
- **Perbaikan:** Ganti ke `m.material_name`

### 3. Kolom m_suppliers (AUD-003)
- **Masalah:** Kode pakai `sup.supplier_name`, tapi skema `m_suppliers.name`
- **Perbaikan:** Ganti ke `sup.name`

### 4. Kolom po_items.uom (AUD-004)
- **Masalah:** `poi.uom` tidak ada, ada `poi.unit`
- **Perbaikan:** Pakai `poi.unit AS uom`

### 5. Kolom budget_items (AUD-005)
- **Masalah:** `budget_items` tidak punya `work_package_id`
- **Perbaikan:** Ganti dengan NULL

## File yang Diperbaiki
1. `php-func/smart_grn_parser.php` - fungsi `get_open_po_items_for_matching()`
2. `php-func/ai_client.php` - fungsi `get_open_po_items_for_matching()`
3. `php-crud/smart_grnCRD.php` - query `get_open_po`

## Backup
- `/home/myadmin/proyekgmn-dev/php-func/smart_grn_parser.php.bak`
- `/home/myadmin/proyekgmn-dev/php-func/ai_client.php.bak`

## Dokumentasi
- `/home/myadmin/proyekgmn-dev/docs/perbaikan_smart_grn_ai.md`

## Pengujian
- Syntax check: SEMUA LULUS (`php -l`)
- Database dry-run: SEMUA BERHASIL (BEGIN...ROLLBACK)
- Menu validasi: TERDAFTAR (ID 175), AKTIF, User admin & nuraini punya akses level 3