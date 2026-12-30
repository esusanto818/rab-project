# HANDOFF ESTAFET — RAB-PROJECT (`proyekgmn-dev`)
**Tanggal Dibuat:** 28 Desember 2026 (23:00 WIB)  
**Target Sesi Berikutnya:** 29 Desember 2026  
**Workspace DEV:** `/home/myadmin/proyekgmn-dev` (DB: `proyekGMN_test`)  
**Workspace LIVE:** `/home/myadmin/proyekgmn` (DB: `proyekGMN` — *STRICTLY READ-ONLY / UNTOUCHED*)

---

## 1. Ringkasan Pencapaian Terakhir (28 Desember 2026)

1. **Deployment Awal LIVE (Sequence 3) Berhasil & Aman:**
   - Full backup LIVE tersimpan di `/home/myadmin/backups/pre_deploy_20261228_174443/`:
     - `proyekGMN_pre_deploy.dump` (213 MB)
     - `proyekgmn_files_pre_deploy.tar.gz` (551 MB)
   - Migrasi idempoten `sql/migrations/2026-12-25.live_remediation_package.sql` telah membersihkan **16 jurnal ganda** di `proyekGMN` dan memasang unique index `uq_journal_ref_type_id` (GL LIVE seimbang `0.00`).
   - Log & skrip rollback terdokumentasi di `docs/DEPLOYMENT_LOG_2026-12-28.md`.

2. **Audit Lanjutan, Penambalan Gap & Hardening 6 Pilar Inti di DEV (0 Blocker, 0 High saat audit; Purchase Planning & Alokasi perlu diverifikasi ulang, lihat Langkah 0):**
   - **Pilar 1 — Manajemen Proyek & RAB:** Pengecualian *Client-Supplied Material* (`owner_type = CLIENT_SUPPLIED`) agar tidak memakan plafon pagu anggaran internal RAB; penguncian status RAB `CLOSED` serta constraint qty/harga `>= 0`.
   - **Pilar 2 — Material & Pengadaan:** PR ke PO langsung `Released` tanpa approval berjenjang; GRN & Smart GRN terkonsolidasi penuh dalam modul GRN utama (`php-crud/grnCRD.php` & `js/grn.js`) lengkap dengan AI 3-way match/OCR serta penerimaan *Client-Supplied Material & Tools* (`Rp 0`).
   - **Pilar 3 — Inventory & Jual-Beli Leftover:** *Warehouse Issuing* otomatis memotong alokasi proyek; modul `material.leftover` mendukung pemakaian ulang antar-proyek, *Sell / Buy-back*, dan *Return to Client* yang terhubung otomatis ke jurnal persediaan (`1500`).
   - **Pilar 4 — Subkontraktor:** Validasi progress kumulatif subkon terkunci maksimal **100%** berbasis transaksi (`php-crud/subcon.progressCRD.php`), lengkap dengan potongan *Contra-Charge* pada penagihan.
   - **Pilar 5 — Payment & Reusable Deposit:** *Row-level locking* (`FOR UPDATE`) pada endpoint pembayaran mencegah *double payment* dan mencegah pemakaian ulang deposit/retensi melebihi sisa saldo aktif.
   - **Pilar 6 — Laporan Keuangan End-to-End & Konsistensi UI/UX:**
     - Seluruh transaksi otomatis memposting jurnal seimbang (`Debit = Kredit`), dilindungi anti-duplikasi (`uq_journal_ref_type_id`), serta *drill-down* langsung dari Neraca & Laba Rugi ke General Ledger (`router?id=125`).
     - Proteksi akun kontrol `1200` (AR) dan `1500` (Persediaan) pada entri jurnal manual.
     - Varian file dashboard lama telah diarsipkan (`views/dashboard.php` tetap *Single Source of Truth*), dan pengaturan visual dipusatkan di `css/app-theme.css` tanpa mengubah palet warna hex dashboard yang dikunci.

3. **Dokumen Verifikasi & UAT yang Telah Dibuat di `docs/`:**
   - `docs/AUDIT_WAVE_3B_4_DAN_PENGGABUNGAN_MODUL.md`
   - `docs/FINAL_REAUDIT_6_PILAR_2026-12-28.md`
   - `docs/DEV_ZERO_GAP_VERIFICATION_2026-12-28.md`
   - `docs/UI_UX_POLISH_VERIFICATION_2026-12-28.md`
   - `docs/UAT_INTERAKTIF_6_PILAR.html` *(catatan: pastikan terisi versi lengkap 30 skenario rinci sebelum mulai UAT)*

---

## 2. Daftar Tugas Sesi Berikutnya (29 Desember 2026)

### Langkah 0: Perbaiki Purchase Planning & Alokasi (WAJIB sebelum UAT)
- Rumus kebutuhan beli:
  - `Sisa = max(0, RAB - sudah issue - A_stok - PO Terbuka - PR/PO Draft)`
  - `PR = max(0, Sisa - stok bebas)`
- `A_po` dan `A_kosong` tidak dikurangkan lagi.
- Cek Inventory: tampilkan qty dari stok vs qty yang harus dibeli; stok tidak boleh dikurangi dua kali.
- Planning memanggil mesin alokasi yang sama dengan Smart Alokasi.
- Tambah Select All di detail Purchase Planning.
- Cek nama field material titipan klien (`owner_type` vs `budget_items.material_source`).
- Tambah skenario UAT:
  - `UAT-25`: stok cukup -> alokasi saja, tanpa PO
  - `UAT-26`: stok sebagian -> alokasi + PO
  - `UAT-27`: PO belum datang -> tidak muncul PR dobel
  - `UAT-28`: GRN tanpa W/H Receiving -> tetap PO Terbuka
  - `UAT-29`: PO dibatalkan -> `A_po` kembali jadi `A_kosong`
  - `UAT-30`: issue atas future qty -> ditolak

#### Aturan Ketat Pengamanan Alokasi (`A_stok`, `A_po`, `A_kosong`)
1. **Patokan W/H Receiving (`whrcv`), bukan GRN:** `PO Terbuka = Qty PO Released - Qty W/H Receiving`. Barang belum diterima gudang tetap berada di `PO Terbuka` & `A_po` sehingga tidak terbaca hilang atau dibeli dobel.
2. **Konversi Otomatis `A_po` -> `A_stok` Saat W/H Receiving:** Saat W/H Receiving diposting sebesar `qty_rcv`, `A_po` proyek berkurang dan otomatis berpindah menjadi `A_stok` proyek sebesar `min(qty_rcv, A_po)` dalam transaksi atomik yang sama (tidak pernah singgah sebagai stok bebas yang bisa diambil proyek lain).
3. **Batas Atas & Reversal `A_po`:** `A_po <= PO Terbuka`. Jika PO dibatalkan, dikurangi qty-nya, atau ditutup sebagian (*short-close*), kelebihan `A_po` otomatis kembali menjadi `A_kosong`.
4. **Hard-Lock Warehouse Issuing pada `A_stok`:** Future qty (`A_po`) tidak bisa di-issue. Tombol & backend Warehouse Issuing hanya mengizinkan pengeluaran dari `A_stok`.
5. **Peringatan ETA PO vs Tanggal Butuh:** Jika tanggal kedatangan (ETA) PO melewati tanggal butuh di RAB/Task, sistem memberi peringatan visual tanpa menambah kuota `A_kosong` / PR baru.
6. **Stok Bebas Anti Double-Allocation:** Jika material yang sama muncul di dua baris RAB (dalam satu atau beda proyek), stok bebas gudang dihitung real-time dikurangi total `A_stok` seluruh baris dengan row-level locking (`FOR UPDATE`) sehingga hanya bisa dipakai sekali.

### Langkah 1: Pastikan Halaman UAT Interaktif Terisi Lengkap (30 Skenario)
- Buka `/home/myadmin/proyekgmn-dev/docs/UAT_INTERAKTIF_6_PILAR.html` di browser.
- Jika tampilannya masih versi ringkas 6 baris, minta Claude Code menulis ulang file tersebut menggunakan `python3 -c` agar memuat **30 skenario lengkap** (`UAT-01` s/d `UAT-30`, termasuk skenario *Chaos/Negatif*, kotak hijau *Contoh Data Uji*, *Ekspektasi Hasil*, *Filter Status*, *Auto-Save localStorage*, dan *3 Kolom Pengesahan*).

### Langkah 2: Eksekusi Pengujian UAT Manual di Browser DEV
- Jalankan pengujian berurutan dari **Pilar 1 (`UAT-01`) sampai Pilar 6 (`UAT-24`)**, lalu skenario alokasi `UAT-25` s/d `UAT-30` pada environment DEV (`proyekgmn-dev` / `proyekGMN_test`).
- Pastikan seluruh skenario negatif/chaos (RAB `CLOSED`, over-budget RAB, over-qty GRN, progress subkon > 100%, over-deposit, *double payment*, jurnal manual akun kontrol `1200`/`1500`, dan periode akuntansi `Closed`) berhasil ditolak oleh sistem.
- Catat setiap nomor dokumen uji dan temuan bug (jika ada) langsung pada kolom **Catatan Penguji** di `UAT_INTERAKTIF_6_PILAR.html`.

### Langkah 3: Perbaikan Temuan UAT (Jika Ada) -> Sinkronisasi Final ke LIVE
- Jika ada skenario berstatus `FAIL`, perbaiki di DEV, jalankan `php -l` / `node --check` serta `tests/chaos/reconcile_gl.php`, lalu uji ulang hingga **30/30 PASS**.
- Setelah UAT DEV dinyatakan **100% PASS**, lakukan sinkronisasi patch final dari `/home/myadmin/proyekgmn-dev` ke `/home/myadmin/proyekgmn` (wajib backup penuh terlebih dahulu dan dilarang menimpa konfigurasi DB LIVE atau menyalin data transaksi `proyekGMN_test`).
- **(Wajib sebelum serah terima)** Jelaskan penyebab dan setujui cara koreksi, baru jalankan rekonsiliasi terkontrol untuk selisih historis AR lama (`-8.300.000.000,01`) pada database LIVE `proyekGMN`.

---

## 3. Aturan Wajib Selama Pengerjaan
1. **Isolasi LIVE:** Jangan menyentuh `/home/myadmin/proyekgmn` atau database `proyekGMN` sebelum UAT DEV selesai 100% dan disetujui pengguna.
2. **Sesi Claude Code:** Selalu awali sesi baru dengan `/clear`, backup file sebelum diedit menggunakan `scripts/backup_file.sh`, dan gunakan header wajib pada prompt implementasi:
   - `MODE: IMPLEMENTATION`
   - `APPROVAL: Fase CSS-FIRST dinyatakan selesai/di-bypass secara eksplisit oleh pengguna.`
3. **Standar UI & CSS:** Gunakan `css/app-theme.css` sebagai *Single Source of Truth* untuk tampilan modul, dan jangan pernah mengubah `views/dashboard.php` maupun palet warna hex dashboard yang sudah dikunci.

---

## 4. Tambahan Pengembangan Besok (Setelah UAT 30 Skenario Lulus)
- **Modul Baru: Kurva-S (S-Curve) & Gantt Chart Terpadu**
  - **Lokasi Menu:** Di bawah kelompok Manajemen Proyek & RAB (wajib didaftarkan otomatis ke `m_menu` + hak akses RBAC).
  - **Sumber Data:** Mengambil bobot rencana otomatis dari item/task RAB (`Nilai Task / Total RAB`) vs realisasi dari `Project Progress` & `Subkon Progress` tanpa mengubah jurnal akuntansi GL.
  - **Fitur Utama:** Grafik Kurva-S kumulatif (Rencana vs Realisasi + selisih deviasi jadwal), timeline Gantt Chart per task proyek, dan filter per proyek aktif (CSS terpusat di `css/app-theme.css`).

## 8. Rekap Urutan Next Step Lengkap (Setelah UAT 24/24 PASS)
1. **Penggabungan Modul Purchase Planning + Smart Alokasi** (1 layar terpadu dengan 6 aturan pengaman `A_stok`, `A_po` via W/H Receiving, dan `A_kosong`).
2. **Modul Kurva-S & Gantt Chart Terpadu** (bobot rencana RAB vs realisasi fisik proyek/subkon, read-only GL).
3. **Modul Mobile Input Progress & Daily Site Report** (auto-weather, cek foto AI, stepper tenaga kerja/K3, arsip PDF).
4. **Remediasi & Rekonsiliasi Data Historis LIVE (`proyekGMN`)** (16 jurnal duplikat lama & selisih historis AR `-8,3 M`).
5. **Uji Hak Akses Peran User (RBAC) & Finalisasi SOP Handover**.
6. **Backup Penuh & Deployment Final DEV -> LIVE (`proyekgmn`)**.
