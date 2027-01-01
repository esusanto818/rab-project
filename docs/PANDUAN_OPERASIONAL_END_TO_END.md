# PANDUAN OPERASIONAL LENGKAP MODUL BARU & TERKONSOLIDASI (`RAB-PROJECT`)
**Versi:** Januari 2027 | **Environment:** `proyekgmn-dev`

---

## 1. Data Proyek & Kontrak — Form Baru, Lampiran Referensi, Impor BOQ & BIM 3D (`router?id=118`)
* **Cara Entry:**
  1. Buka **Data Proyek (`router?id=118`)** → pilih proyek → klik **Edit** (atau **Add** untuk proyek baru).
  2. Isi data kontrak, tanggal mulai–selesai, PPN, dan persentase retensi.
  3. **Upload Referensi:** Pada panel **Foto Lokasi, Gambar Kerja & Dokumen Referensi**, pilih kategori (`Foto Lokasi`, `Gambar Kerja PDF/DWG`, `Model BIM 3D`, `Dokumen Kontrak`) lalu klik **`+ Upload File`**.
  4. **Impor BOQ CSV:** Klik **`📥 IMPOR BOQ / RAB (CSV)`** dan unggah file CSV dengan kolom: `Nama Material, Satuan, Qty, Harga Satuan`.
  5. **BIM 3D Viewer:** Klik **`🧊 BIM 3D VIEWER`** (atau **Lihat 3D** pada file 3D) untuk memutar dan memperbesar model 3D.
* **Efek Entry ke Sistem:**
  - Lampiran tersimpan di tabel `public.project_attachments` dan folder `uploads/project_refs/`.
  - Impor BOQ menambahkan baris material ke tabel `public.budget_items` (RAB proyek) tanpa mem-posting jurnal akuntansi.
* **Data yang Diharapkan:**
  - Galeri pratinjau foto/dokumen tampil di bawah form proyek, pagu RAB bertambah sesuai item BOQ yang diimpor, dan model 3D tampil interaktif di *browser*.

---

## 2. Perencanaan & Alokasi Material Terpadu (`router?id=176`)
* **Cara Entry:**
  1. Buka **Inventory → `PERENCANAAN & ALOKASI MATERIAL` (`router?id=176`)**.
  2. **Tab 1 (`📦 Alokasi Stok & Smart Alokasi`):** Klik **Smart Alokasi**, ketik kebutuhan (misal: *"proyek merr butuh semen 50 sak"*), lalu klik **Alokasikan Stok** untuk mengunci stok bebas gudang.
  3. **Tab 2 (`🛒 Perencanaan Beli (Purchase Planning) & Cek Stok`):** Klik tab kedua → pilih **Proyek** → klik **`🔍 Cek Inventory & Hitung Kebutuhan`**. Centang item melalui kotak **Select All** lalu klik **`📝 Terbitkan PR / PO Item Terpilih`**.
* **Efek Entry ke Sistem:**
  - Mengunci saldo stok bebas gudang pada tabel `project_material_allocations` (`ACTIVE`) agar tidak diambil proyek lain, dan menghitung kebutuhan beli bersih dengan rumus: `Sisa Kebutuhan = max(0, RAB - Sudah PO - Stok Bebas)` (item **`[Titipan Klien]`** otomatis bernilai beli `0`). Belum membentuk jurnal akuntansi.
* **Data yang Diharapkan:**
  - Jumlah *Free Stock* berkurang sesuai alokasi proyek, *Warehouse Issuing (`router?id=144`)* dapat mengeluarkan barang tersebut, dan daftar item kurang langsung siap dibuatkan PR/PO di `router?id=24`.

---

## 3. Approval PR & PO (`router?id=174`)
* **Cara Entry:**
  1. Buka **Inventory → `APPROVAL PR & PO` (`router?id=174`)**.
  2. Pada **Tab 1 (`📥 Kotak Approval Pengadaan (PR & PO)`)**, tinjau daftar PR dan PO berstatus `Diajukan` / `Submitted`.
  3. Klik tombol **`✔ Approve`** untuk menyetujui atau **`✖ Tolak`** untuk membatalkan dokumen. Gunakan **Tab 2 (`⚙️ Matriks Approval Berjenjang`)** untuk mengatur batas nominal persetujuan.
* **Efek Entry ke Sistem:**
  - Sistem menjalankan validasi masing-masing dokumen di `poCRD.php` (memastikan supplier aktif, periode akuntansi terbuka, dan volume tidak melampaui kuota RAB), lalu mengubah status dokumen pada `purchase_orders` menjadi `Disetujui` atau `Dibatalkan`.
* **Data yang Diharapkan:**
  - Status PR/PO berubah menjadi `Disetujui` sehingga dokumen siap diproses pada tahap penerimaan barang (**GRN** `router?id=142` & **W/H Receiving** `router?id=143`).

---

## 4. Monitoring Proyek Terpadu (`router?id=178`)
* **Cara Entry / Penggunaan:**
  1. Buka **Proyek → `MONITORING PROYEK` (`router?id=178`)** → klik salah satu proyek di panel kiri.
  2. Gunakan **Tab 1 (`✅ Kesiapan Eksekusi & Alokasi`)** untuk memeriksa status kelengkapan material tiap *task* (`SIAP`, `PARSIAL`, `BELUM SAMA SEKALI`).
  3. Klik **Tab 2 (`📊 Pemakaian Material vs Progres`)** untuk memeriksa deviasi antara `% Pemakaian Material` dan `% Progres Fisik`.
* **Efek Entry ke Sistem:**
  - Bersifat *read-only* (tidak mengubah stok maupun jurnal). Membaca realisasi *Warehouse Issuing* (`GI`) dikurangi retur (`MLO`) dibandingkan dengan bobot `projects.progress`.
* **Data yang Diharapkan:**
  - Tampil indikator peringatan dini per proyek dan per item material (`NORMAL` jika selisih `<= 10%`, `WASPADA` jika `> 10%`, dan `KRITIS` jika `> 20%`).

---

## 5. Progress Proyek & Subkon + Mobile Daily Site Report (`router?id=146` & `router?id=147`)
* **Cara Entry:**
  1. **Dari HP Lapangan (`router?id=147` / tombol hijau `📱 Buka Mobile Daily Site Report` di `router?id=146`):** Pilih proyek & *task* WBS → geser persentase progres → cek **Auto-Weather GPS** & isi **Jam Terhenti**, jumlah **Tukang/Kenek/Mandor**, serta checklist **K3** → unggah foto → klik **`🔍 Analisa Foto vs Task (AI)`** untuk memastikan foto sesuai pekerjaan → klik **`💾 Simpan Klaim`**.
  2. **Verifikasi Kantor (`router?id=146`):** Buka **Tab 1 (`🏗️ Progress Proyek Utama`)** untuk menyetujui klaim lapangan, atau buka **Tab 2 (`👷 Progress Subkontraktor (Opname BAPP)`)** untuk memantau opname subkon.
* **Efek Entry ke Sistem:**
  - Klaim yang diverifikasi memperbarui `project_tasks.progress` dan bobot kumulatif `projects.progress`, serta membuka plafon kuantitas pengeluaran material di *Warehouse Issuing (`router?id=144`)*.
* **Data yang Diharapkan:**
  - Foto yang tidak relevan ditolak AI sebelum tersimpan; laporan harian dapat dicetak ke **PDF** dari HP; dan nilai **Earned Value (`EV`)** serta grafik **Kurva-S** langsung naik sesuai progres terverifikasi.

---

## 6. Kurva-S, Gantt Chart, Earned Value & Cashflow (`router?id=180` – `182` & `views/dashboard.php`)
* **Cara Entry / Penggunaan:**
  1. Buka **`views/dashboard.php` (Tab Ringkasan Proyek)** untuk melihat KPI agregat lintas proyek dan sub-panel *inline* (**Kurva-S SVG**, **Gantt Chart**, **EVM & Cashflow**, **Adendum/VO**).
  2. Untuk analisis mendalam atau edit jadwal WBS, buka **`KURVA-S PROYEK` (`router?id=180`)**, **`GANTT CHART PROYEK` (`router?id=181`)**, atau **`EARNED VALUE & CASHFLOW` (`router?id=182`)**.
* **Efek Entry ke Sistem:**
  - Edit tanggal mulai/selesai pada Gantt Chart memperbarui jadwal di `project_tasks`. Perhitungan EVM & Cashflow membaca transaksi aktual (`GI`, `MLO`, `Subkon`, `Petty Cash`, `Termin`) secara *read-only*.
* **Data yang Diharapkan:**
  - Indikator **SPI** (`EV / PV`) dan **CPI** (`EV / AC`) sehat bernilai `>= 1.00`, proyeksi biaya akhir (**EAC**), serta **Net Cashflow Proyek** (*Cash In* vs *Cash Out*) tampil akurat tanpa rekap Excel.

---

## 7. Adendum / VO & Retensi Termin (`router?id=183`)
* **Cara Entry:**
  1. Buka **`ADENDUM / VO & RETENSI` (`router?id=183`)** → pilih proyek di panel kiri.
  2. **Adendum / VO:** Pilih jenis (`TAMBAH` atau `KURANG`), isi deskripsi, selisih nilai (`Rp`), dan selisih hari → klik **Simpan Draft** → klik **Approve**.
  3. **Pelepasan Retensi:** Pada tabel retensi termin di bawahnya, klik tombol **Release** pada termin yang masa pemeliharaannya selesai.
* **Efek Entry ke Sistem:**
  - **Approve VO** otomatis mengubah `projects.contract_value`, `projects.budget`, dan `projects.end_date`.
  - **Release Retensi** otomatis menerbitkan dokumen tagihan baru (`INV-YYMM-NNNNN`) di `project_invoices` dan mem-posting jurnal otomatis rule **`PROJECT_INVOICE`** (`Debit Piutang Usaha / Kredit Pendapatan Proyek`).
* **Data yang Diharapkan:**
  - Plafon kontrak & anggaran proyek langsung menyesuaikan nilai VO, tagihan pelepasan retensi muncul di modul **Tagihan Klien (`router?id=156`)** & **Pembayaran Proyek (`router?id=145`)**, dan Buku Besar (*General Ledger*) bertambah seimbang.

---

## 8. Kartu Piutang & Hutang Terpadu + Info Tagihan Subkon (`router?id=165`)
* **Cara Entry / Penggunaan:**
  1. Buka **Accounting → `KARTU PIUTANG & HUTANG` (`router?id=165`)**.
  2. Gunakan sakelar atas untuk beralih antara **`📥 Piutang Klien (AR)`**, **`📤 Hutang Supplier (AP)`**, dan **`📋 Info Tagihan Subkon (Read-Only)`**, lalu filter berdasarkan Bulan/Tahun atau rentang tanggal dan klik **Tampilkan** / **Export CSV**.
* **Efek Entry ke Sistem:**
  - Bersifat *read-only* (tidak membuat jurnal maupun pembayaran). Tab **Info Tagihan Subkon** menampilkan daftar tagihan subkontraktor berstatus `INFO` sebagai pemantauan kewajiban menyeluruh.
* **Data yang Diharapkan:**
  - Saldo awal, faktur periode berjalan, pelunasan, sisa saldo, serta rincian umur piutang/hutang (`0-30`, `31-60`, `61-90`, `>90 hari`) tampil akurat dan siap diekspor ke Excel.
