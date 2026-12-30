# Laporan Audit Pemetaan Overlap dan Rancangan Penyederhanaan Modul
> Tanggal Audit: 26 Desember 2026
> Status Mode: `AUDIT_ONLY` (Read-Only)
> Target: Inventarisasi dan Analisis Konsolidasi Modul ERP RAB Engineering System

---

## 1. Pendahuluan & Ringkasan Eksekutif
Berdasarkan Keputusan Arsitektur Pengguna, sistem saat ini diarahkan untuk melakukan konsolidasi modul yang tumpang tindih (*overlap*) agar arsitektur menjadi lebih sederhana, mudah dipelihara, dan handal, tanpa menghilangkan jejak audit historis dan integritas jurnal akuntansi.

Fokus utama konsolidasi adalah **Penerimaan Barang**, di mana modul **GRN** (`grnCRD.php` / `js/grn.js`) ditetapkan sebagai modul utama yang di-*tune-up* untuk menyerap fitur-fitur dari **Smart GRN** (OCR Surat Jalan AI, auto-match PO, alokasi proyek) dan **WHRCV** (*Client-Supplied Material*, jurnal GL, dsb.).

---

## 2. Inventarisasi Komponen Modul Terkait (Backend & Frontend)
Berikut adalah daftar backend (`php-crud/`), frontend (`js/`), view (`views/`), dan routing (`php-func/user.valid.php`) yang dianalisis:

1. **Kelompok Penerimaan Barang & Gudang Masuk:**
   - `php-crud/grnCRD.php` | `js/grn.js` | `views/grn.php` (Modul Utama GRN)
   - `php-crud/smart_grnCRD.php` | `js/smart_grn.js` | `views/smart_grn.php` (Smart GRN AI OCR & Auto-match)
   - `php-crud/whrcvCRD.php` | `js/whrcv.js` | `views/warehouse.receiving.php` (Warehouse Receiving / Client-Supplied)

2. **Kelompok Alokasi, Pengeluaran & Sisa Material:**
   - `php-crud/material_allocationCRD.php` | `js/material_allocation.js` | `views/material_allocation.php`
   - `php-crud/warehouse.issuingCRD.php` | `js/warehouse.issuing.js` | `views/warehouse.issuing.php`
   - `php-crud/material.leftoverCRD.php` | `js/material.leftover.js` | `views/material.leftover.php`

3. **Kelompok Pengadaan, Subkontraktor & Contra-Charge:**
   - `php-crud/prCRD.php` | `js/pr.js` | `views/pr.php` (Purchase Requisition)
   - `php-crud/poCRD.php` | `js/po.js` | `views/po.php` (Purchase Order)
   - `php-crud/subconCRD.php` | `js/subcon.js` | `views/subcon.php` (Subcontractor & Opname)
   - Mekanisme Contra-Charge (terintegrasi di subkon/invoice)

4. **Kelompok Progress, Penagihan & Keuangan (AP/AR/GL):**
   - `php-crud/project.progressCRD.php` | `js/project.progress.js` | `views/project.progress.php`
   - `php-crud/project.invoiceCRD.php` | `js/project.invoice.js` | `views/project.invoice.php`
   - `php-crud/journal.entryCRD.php` | `js/journal.entry.js` | `views/journal.entry.php`

---

## 3. Analisis 5 Kelompok Overlap dan Rancangan Penyederhanaan

### Kelompok 1 — Penerimaan Barang (Konsolidasi Utama ke GRN)
- **Overlap:** Terdapat tiga jalur penerimaan material yang berjalan semi-terpisah: `grnCRD.php` (Standar PO & Stok), `smart_grnCRD.php` (Fitur AI OCR Surat Jalan, auto-match PO), dan `whrcvCRD.php` (Warehouse Receiving dengan penanganan khusus *Client-Supplied Material* dan jurnal GL).
- **Rancangan Konsolidasi:**
  1. Jadikan `grnCRD.php` dan `js/grn.js` sebagai single-entry point penerimaan barang.
  2. Suntikkan fungsi OCR AI dan auto-match PO dari `smart_grnCRD.php` langsung ke dalam modal/form tambah GRN di `js/grn.js`.
  3. Lebur logika *Client-Supplied Material* (material pemberi tugas dengan nilai Rp 0) dan penjurnalan GL otomatis dari `whrcvCRD.php` ke dalam engine `grnCRD.php`.
  4. Nonaktifkan menu dan file terpisah (`smart_grnCRD.php`, `whrcvCRD.php`) dengan mengarahkannya (*redirect* / *alias*) ke modul GRN utama, serta pastikan tabel database (`grn`, `grn_detail`) mendukung kolom tambahan yang diperlukan (misal `po_id`, `is_client_supplied`, `allocation_id`).

### Kelompok 2 — Alokasi, Pengeluaran & Sisa Material
- **Overlap:** `material_allocationCRD.php`, `warehouse.issuingCRD.php`, dan `material.leftoverCRD.php` memiliki irisan ketat pada tabel ledger stok gudang (`stock_ledger` / `inventory_stock`).
- **Rancangan Penyederhanaan:**
  1. Pertahankan `warehouse.issuingCRD.php` sebagai transaksi pengeluaran fisik dari gudang ke proyek.
  2. Integrasikan `material_allocationCRD.php` sebagai sub-tab/fitur di dalam modul Issuing atau RAB untuk mengikat alokasi stok sejak awal permintaan.
  3. Pertahankan `material.leftoverCRD.php` untuk sisa material di akhir proyek, namun pastikan pencatatan *buy-back* atau penjualan sisa terhubung langsung ke jurnal GL dan mutasi stok secara atomik.

### Kelompok 3 — Pengadaan, Subkontraktor & Contra-Charge
- **Overlap:** Alur PR (`prCRD.php`) ke PO (`poCRD.php`) sudah terstruktur, namun modul Subkon (`subconCRD.php`) sering kali memiliki duplikasi logika penagihan material pinjaman dan pemotongan contra-charge yang mirip dengan modul invoice dan sisa material.
- **Rancangan Penyederhanaan:**
  1. Pertahankan alur PR -> PO -> GRN -> AP Invoice sebagai jalur pengadaan material murni.
  2. Standarisasi subkontraktor opname dan pemotongan retensi/uang muka agar menggunakan fungsi helper keuangan yang sama dengan penagihan utama.

### Kelompok 4 — Progress, Penagihan, AP/AR & Jurnal GL
- **Overlap:** Perhitungan progress fisik (`project.progressCRD.php`) dan penagihan termin (`project.invoiceCRD.php`) terkadang memicu duplikasi entry jurnal otomatis di `journal.entryCRD.php`.
- **Rancangan Penyederhanaan:**
  1. Pastikan setiap transaksi finansial (Invoice, Payment, GRN Approval, Subcon Opname) menggunakan *single source of truth* melalui fungsi auto-journal terpusat dengan proteksi transaksi atomik (`BEGIN`/`COMMIT`/`ROLLBACK`) dan validasi periode akuntansi (`accounting_periods`).

### Kelompok 5 — Pendukung & Router RBAC
- **Overlap:** Duplikasi hak akses dan menu pada `php-func/user.valid.php` untuk modul-modul lama yang sudah digantikan.
- **Rancangan Penyederhanaan:**
  1. Bersihkan tabel `m_form_name`, `m_role_access_menu`, dan `m_user_access_menu` dari menu yang telah dilebur (misal menu Smart GRN dan Warehouse Receiving lama dialihkan ke menu GRN Utama).

---

## 4. Matriks Rencana Aksi Migrasi & Pengalihan Menu
| Modul Lama / Duplikat | Status Tindakan | Target Konsolidasi | Catatan RBAC / Menu |
| :--- | :--- | :--- | :--- |
| `smart_grnCRD.php` / `views/smart_grn.php` | **Dilebur & Dinonaktifkan** | `php-crud/grnCRD.php` | Fitur AI OCR dipindah ke tab/modal GRN |
| `whrcvCRD.php` / `views/warehouse.receiving.php` | **Dilebur & Dinonaktifkan** | `php-crud/grnCRD.php` | Logika Client-Supplied & GL di-merge ke GRN |
| `material_allocationCRD.php` | **Diintegrasikan** | `warehouse.issuingCRD.php` / RAB | Dijadikan bagian dari manajemen stok proyek |

---
*Dokumen ini disusun sebagai panduan read-only untuk persiapan refaktorisasi arsitektur sistem.*
