# SOP Pengelolaan Material, Peralatan, dan Alat Berat Pemberi Kerja (Client-Supplied)

> **Dokumen Resmi RAB Engineering System (v2.1.0)**
> Dibuat Tanggal: 25 Desember 2026
> Status: **IMPLEMENTATION / RELEASE READY**

---

## 1. Tujuan & Ruang Lingkup
SOP ini mengatur mekanisme pencatatan, pengendalian, perlakuan akuntansi, serta prosedur pengembalian atau pengalihan kepemilikan untuk material, perkakas (tools), dan alat berat yang disediakan oleh Pemberi Kerja (*Client-Supplied*) secara gratis (*Owner Furnished / Free-issued*) dalam proyek konstruksi di bawah sistem RAB Engineering.

---

## 2. Definisi & Klasifikasi Kepemilikan (`owner_type`)
Setiap barang masuk melalui Gudang Penerimaan (*Warehouse Receiving* / `whrcv`) diklasifikasikan ke dalam dua jenis kepemilikan:
1. **`OWNED` (Milik Sendiri / Kontraktor):**
   - Dibeli menggunakan anggaran proyek atau pengadaan perusahaan.
   - Memiliki harga satuan (*unit_cost > 0*).
   - Memengaruhi nilai persediaan, memicu jurnal Utang Dagang (*Accounts Payable / AP*), dan dicatat sebagai aset/beban persediaan.
2. **`CLIENT_SUPPLIED` (Titipan Pemberi Kerja / Owner Furnished):**
   - Disediakan langsung oleh owner untuk digunakan dalam proyek.
   - **Harga satuan wajib bernilai nol (`unit_cost = 0`).**
   - **Tidak memicu jurnal akuntansi finansial (tidak ada jurnal Utang Dagang/AP maupun pencatatan aset finansial kontraktor)** saat penerimaan barang di `whrcvCRD.php`.
   - Stok dicatat secara kuantitatif di kartu stok fisik untuk keperluan pengendalian operasional dan pertanggungjawaban proyek.

---

## 3. Alur Operasional & Modul Terkait

### A. Penerimaan Barang (`whrcv` & `smart_grn`)
- Pada saat form penerimaan gudang dibuka, operator memilih `owner_type` (`OWNED` atau `CLIENT_SUPPLIED`).
- Jika dipilih `CLIENT_SUPPLIED`:
  - Sistem secara otomatis mengunci dan menset `unit_cost = 0`.
  - Backend `whrcvCRD.php` melewati (*skip*) pembuatan jurnal finansial otomatis (tidak membentuk jurnal AP atau debit persediaan bernilai uang).
  - Data dicatat ke tabel stok gudang dengan flag `owner_type = 'CLIENT_SUPPLIED'`.

### B. Pengelolaan Sisa Material Titipan (`material.leftover`)
Sisa material atau peralatan *Client-Supplied* yang masih berada di gudang pada akhir proyek dikelola melalui modul **Material Leftover** (`material.leftover.js` & `material.leftoverCRD.php`) dengan dua opsi penyelesaian utama:
1. **`return_to_client` (Pengembalian ke Pemberi Kerja):**
   - Digunakan apabila sisa material/alat dikembalikan utuh kepada owner.
   - Sistem melakukan pengurangan stok gudang secara transparan.
   - **Tidak ada jurnal keuangan/GL** yang dibuat karena nilai finansial barang adalah 0.
   - Status dicatat sebagai *Returned to Client*.
2. **`convert_to_purchase` / Contra-Charge (Alih Status / Pembelian / Potongan Termin):**
   - Digunakan apabila sisa material/alat disetujui untuk dibeli atau diperhitungkan sebagai pengurang kewajiban/termin pembayaran.
   - **Perubahan Status:** Mengubah `owner_type` menjadi `OWNED` dan memperbarui nilai satuan (*unit_cost*) sesuai kesepakatan harga pasar/kontrak.
   - **Dampak Akuntansi:** 
     - Sistem memposting jurnal penyesuaian/pembelian internal.
     - Dapat dihubungkan dengan mekanisme **Contra-Charge / Back-Charge** pada tagihan termin proyek (`project.invoiceCRD.php`), di mana nilai material yang dialihkan dicatat sebagai pengurang (*contra_charge_amount*) pada tagihan termin (*Project Invoice*).

---

## 4. Panduan Verifikasi & Migrasi Aman untuk Database LIVE (`proyekGMN`)

> **PERINGATAN KERAS:** Sesuai *Master Policy v2.1.0*, database **LIVE (`proyekGMN`)** bersifat **STRICTLY READ-ONLY** untuk agen dan skrip otomatis. Segala bentuk migrasi skema atau uji coba wajib dilakukan terlebih dahulu di database DEV (`proyekGMN_test`).

### Langkah Migrasi & Penerapan ke LIVE (Manual oleh DBA/Authorized Personnel):
1. **Verifikasi Skema Database DEV:**
   Pastikan kolom-kolom berikut telah tersedia dan teruji di `proyekGMN_test`:
   - `whrcv.owner_type` (VARCHAR / ENUM)
   - `material_leftover.owner_type` (VARCHAR / ENUM)
   - `project_invoice.owner_type` (VARCHAR / ENUM)
   - `project_invoice.contra_charge_amount` (NUMERIC / DECIMAL)
2. **Eksekusi Backup Database LIVE:**
   Sebelum migrasi apa pun ke LIVE, lakukan backup penuh:
   ```bash
   pg_dump -U myadmin proyekGMN > /home/myadmin/backup_proyekGMN_$(date +%Y%m%d_%H%M%S).sql
   ```
3. **Penerapan Skema Minimal ke LIVE:**
   Terapkan alter table secara selektif dan teruji:
   ```sql
   ALTER TABLE whrcv ADD COLUMN IF NOT EXISTS owner_type VARCHAR(32) DEFAULT 'OWNED';
   ALTER TABLE material_leftover ADD COLUMN IF NOT EXISTS owner_type VARCHAR(32) DEFAULT 'OWNED';
   ALTER TABLE project_invoice ADD COLUMN IF NOT EXISTS owner_type VARCHAR(32) DEFAULT 'OWNED';
   ALTER TABLE project_invoice ADD COLUMN IF NOT EXISTS contra_charge_amount NUMERIC(18,2) DEFAULT 0;
   ```
4. **Validasi Pasca Migrasi:**
   Jalankan skrip pengujian integritas keuangan dan rekonsiliasi GL pada lingkungan uji untuk memastikan tidak ada ketidakseimbangan jurnal (*balanced double-entry*).

---

## 5. Verifikasi Visual UI (Playwright E2E)
> *Diverifikasi otomatis pada tanggal 25 Desember 2026 melalui Playwright Headless E2E pada DEV (`proyekGMN_test`).*

- **Halaman `whrcv` (Warehouse Receiving):**
  - Opsi `owner_type` (`OWNED` vs `CLIENT_SUPPLIED`) tampil dengan benar di form editor.
  - Saat `CLIENT_SUPPLIED` dipilih, field `unit_cost` otomatis terkunci ke `0` sesuai aturan bisnis.
  - Badge status kepemilikan ter-render dengan style CSS dari `css/app-theme.css` (`getComputedStyle` terverifikasi akurat).
- **Halaman `material.leftover` (Material Leftover):**
  - Kolom badge kepemilikan (`.badge-client-supplied` / `.badge-owned`) serta tombol aksi "Return to Client" (`.btn-return-client`) dan "Convert to Purchase" (`.btn-convert-purchase`) tampil seragam dan responsif.
  - Eksekusi navigasi dan interaksi modal berjalan tanpa *console error* JS.
- **Halaman `project.invoice` (Project Invoice & Contra-Charge):**
  - Field dan kolom `contra_charge_amount` serta `owner_type` tampil rapi pada grid dan form editor termin.
  - `#editorWdw` menggunakan kelas `.editor-window` dengan styling terpusat, tanpa inline style yang melanggar aturan tema.
  - Eksekusi uji regresi finansial (`php tests/accounting/e2e_financial.php` dan `php tests/chaos/reconcile_gl.php`) lolos tanpa error.
