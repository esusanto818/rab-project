# Handover & Ringkasan ProyekGMN — Sesi 4 (23 Desember 2026)

- **Environment Dev:** `/home/myadmin/proyekgmn-dev` | DB: `proyekGMN_test`
- **Environment Prod:** `/home/myadmin/proyekgmn` | DB: `proyekGMN`
- **Status:** Selesai & Tersinkronisasi ke Production (Smoke-Check HTTP 200 & PHP Lint PASS)

---

## 1. Pencapaian Sesi 4

### A. Subcon Invoice (`router?id=163`)
- **Dropdown Prestasi (`js/subcon.invoice.js`):** Memperbaiki *lexical scope* `onContractChange()` dan reset `lastQuery` agar `SKP-2612-00001` (`Rp 5.755.818,75`) otomatis termuat saat kontrak `SPK-2612-00001` dipilih.
- **UX Panel Detail & Pembayaran (`js/subcon.invoice.js`, `php-crud/subcon.invoiceCRD.php`):**
  - Memindahkan tombol aksi (`Ajukan`, `Setujui`, `Bayar`, `Edit`, `Batalkan`) ke bagian atas panel detail.
  - Mengubah warna tombol `Bayar` menjadi **Teal** agar menonjol.
  - Mengubah field `Catatan` pada modal pembayaran menjadi `Ext.form.TextArea` dan memperbaiki *event binding* tombol `Simpan & Posting`.
  - Memperbaiki query PostgreSQL `FOR UPDATE OF inv` saat proses persetujuan invoice serta kalkulasi `unpaid_amount`.
- **Konfigurasi Akuntansi (`sql/2026-12-23.fiscal_config_subcon.sql`):**
  - Mendaftarkan rule `SUBCON_INVOICE` (`Dr 1700 WIP / Cr 2110 Hutang Subkon`), `SUBCON_INVOICE_PAY` (`Dr 2110 Hutang Subkon / Cr Kas-Bank`), dan `SUBCON_RETENTION_LIAB` (`Dr 1700 WIP / Cr 2120 Hutang Retensi`).
  - Teruji End-to-End: `INVSC-2612-00001` menghasilkan jurnal pengakuan hutang (`JV-2612-00019`) dan pelunasan Bank Mandiri (`JV-2612-00020`).

### B. Alokasi Material Proyek (`router?id=176`)
- Menambahkan kolom **`Qty Inv Free Stok`** (`qty_inv_free`) dan **`Qty Inv Alokasi`** (`qty_inv_alloc`) pada grid daftar alokasi (`php-crud/material_allocationCRD.php`, `js/material_allocation.js`).

### C. Warehouse Issuing (`router?id=144`)
- Menambahkan indikator status `[Lunas Issue]` / `[Ada Sisa Kuota]` di dropdown No. SPK (`IssLookupSpk`).
- Memperjelas pesan validasi saat kuota SPK sudah terpenuhi 100%.
- Menambahkan tombol & popup **`History SPK`** (`IssSpkHistory`) untuk cross-check realisasi GI per item SPK.

### D. Sinkronisasi Dev → Prod
- **Backup Prod:** Tersimpan di `/home/myadmin/backups/proyekGMN_prod_*.dump` dan `/home/myadmin/backups/proyekgmn_code_*.tar.gz`.
- **Database Prod (`proyekGMN`):** Migrasi tabel `project_readiness_checks` dan rule `fiscal_config` subkontraktor berhasil diterapkan.
- **Kode Prod (`/home/myadmin/proyekgmn`):** Tersinkronisasi via `rsync` (tanpa menimpa `config.php` prod) dan lulus *smoke-check*.

---

## 2. Agenda Sesi 5: Uji End-to-End *Material Leftover*
1. Inspeksi modul **Material Leftover / Pengembalian Sisa Material Proyek** di `/home/myadmin/proyekgmn-dev` (`proyekGMN_test`).
2. Uji alur pengembalian sisa material dari hasil *Warehouse Issuing* (`GI-2612-00002` — Proyek *Gedung Wisma A - Surabaya*) kembali ke gudang.
3. Verifikasi dampak pada:
   - Stok fisik gudang & `stock_movements`
   - Kuota `project_material_allocations` (`Qty Inv Free Stok` vs `Qty Inv Alokasi`)
   - Jurnal akuntansi pembalik WIP ke Persediaan (`1700` → `1500`) jika ada.
4. Perbaiki bug/UX jika ditemukan selama pengujian, lalu sinkronkan kembali ke production.
