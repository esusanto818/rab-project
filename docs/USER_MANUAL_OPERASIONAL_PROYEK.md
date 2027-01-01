# PANDUAN OPERASIONAL LENGKAP MODUL BARU & TERKONSOLIDASI (`RAB-PROJECT`)
**Versi:** Januari 2027 | **Environment:** `proyekgmn-dev`

---

## Peta Alur Besar Operasional & Akuntansi Proyek

```mermaid
flowchart TD
    A[Data Proyek & Kontrak id=118] --> B[RAB / BOQ + WBS Task]
    B --> C[Perencanaan & Alokasi Material id=176]
    C --> D[PR / PO id=24] --> E{Approval PR & PO id=174}
    E -- Ditolak --> X[Dibatalkan]
    E -- Disetujui --> F[GRN id=142] --> G[W/H Receiving id=143]
    G -->|Stok Masuk + GRN_RCV| H[Warehouse Issuing id=144]
    B --> I[Progress Lapangan & DSR id=146/147]
    I -->|Plafon Material| H
    H -->|Sisa Material| J[Material Leftover WH_LEFTOVER]
    B --> K[Opname Subkon BAPP id=146]
    B --> L[Petty Cash Proyek id=179]
    I & M[Adendum / VO id=183] --> N[Invoice Termin Klien id=156]
    N -->|Opsi A: AR Neto + Retensi| O[Pembayaran Klien id=145]
    N -->|Masa Pemeliharaan Selesai| P[Release Retensi REL- id=183] --> O
    G & H & J & K & L & N & O & P --> Q[(Jurnal / General Ledger)]
    H & J & K & L & I --> R[Monitoring, Kurva-S, EVM & Dashboard id=178-182]
```

---

## 1. Data Proyek & Kontrak — Form Baru, Lampiran Referensi, Impor BOQ & BIM 3D (`router?id=118`)

```mermaid
flowchart LR
    ADD[Add / Edit Proyek id=118] --> KONTRAK[Isi Kontrak, PPN & Retensi]
    KONTRAK --> UPLOAD[Upload Foto, PDF/DWG & Model 3D]
    UPLOAD --> STORE[(project_attachments + uploads/project_refs/)]
    UPLOAD -->|File 3D| BIM[BIM 3D Viewer Interaktif]
    KONTRAK --> CSV[Impor BOQ / RAB CSV]
    CSV --> RAB[(public.budget_items - Pagu RAB Proyek)]
```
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

```mermaid
flowchart LR
    RAB[RAB Proyek] --> PLAN[Perencanaan & Alokasi id=176]
    PLAN -->|Kunci Stok Bebas| ALOC[Alokasi Proyek]
    PLAN -->|Sisa = RAB - PO - Stok Bebas| PO[Buat PR / PO id=24]
    PO --> AP{Approval id=174}
    AP -- Tolak --> REJ[Dibatalkan]
    AP -- Approve --> GRN[GRN id=142] --> WH[W/H Receiving id=143]
```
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

```mermaid
flowchart LR
    SUB[PR / PO Status: Diajukan] --> BOX[Kotak Approval id=174]
    MAT[Matriks Approval Berjenjang] -.->|Cek Batas Nominal| BOX
    BOX --> VAL{Validasi poCRD.php: Supplier, Periode & Kuota RAB}
    VAL -- Gagal / Tolak --> REJ[Status: Dibatalkan]
    VAL -- Lolos & Approve --> APP[Status: Disetujui]
    APP --> NEXT[Siap GRN id=142 & W/H Receiving id=143]
```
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

```mermaid
flowchart LR
    PROG[Progress Fisik Disetujui] -->|Plafon = Budget x Progress x 105%| GI[Warehouse Issuing id=144]
    GI -->|ISSUE_PROJECT: Dr WIP / Cr Stok| AC[(v_project_actual_cost)]
    GI -->|Ada Sisa Lapangan| MLO[Material Leftover]
    MLO -->|WH_LEFTOVER: Dr Stok / Cr WIP| AC
    AC --> WIP[WIP Release Akhir Bulan]
    AC --> MON[Monitoring & EVM id=178 / id=182]
```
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

```mermaid
stateDiagram-v2
    [*] --> Diajukan : Lapangan simpan klaim DSR (id=147) + Foto AI
    Diajukan --> Disetujui : Verifikasi kantor (id=146)
    Diajukan --> Dikembalikan : Perlu revisi foto / volume
    Dikembalikan --> Diajukan : Diperbaiki lapangan
    Diajukan --> Ditolak
    Disetujui --> [*] : Bobot task & proyek naik + Plafon material terbuka
```
* **Cara Entry:**
  1. **Dari HP Lapangan (`router?id=147` / tombol hijau `📱 Buka Mobile Daily Site Report` di `router?id=146`):** Pilih proyek & *task* WBS → geser persentase progres → cek **Auto-Weather GPS** & isi **Jam Terhenti**, jumlah **Tukang/Kenek/Mandor**, serta checklist **K3** → unggah foto → klik **`🔍 Analisa Foto vs Task (AI)`** untuk memastikan foto sesuai pekerjaan → klik **`💾 Simpan Klaim`**.
  2. **Verifikasi Kantor (`router?id=146`):** Buka **Tab 1 (`🏗️ Progress Proyek Utama`)** untuk menyetujui klaim lapangan, atau buka **Tab 2 (`👷 Progress Subkontraktor (Opname BAPP)`)** untuk memantau opname subkon.
* **Efek Entry ke Sistem:**
  - Klaim yang diverifikasi memperbarui `project_tasks.progress` dan bobot kumulatif `projects.progress`, serta membuka plafon kuantitas pengeluaran material di *Warehouse Issuing (`router?id=144`)*.
* **Data yang Diharapkan:**
  - Foto yang tidak relevan ditolak AI sebelum tersimpan; laporan harian dapat dicetak ke **PDF** dari HP; dan nilai **Earned Value (`EV`)** serta grafik **Kurva-S** langsung naik sesuai progres terverifikasi.

---

## 6. Kurva-S, Gantt Chart, Earned Value & Cashflow (`router?id=180` – `182` & `views/dashboard.php`)

```mermaid
flowchart LR
    WBS[Jadwal & Bobot WBS] -->|PV| EVM[Mesin Kalkulasi EVM & Cashflow id=182]
    PROG[Progress Fisik Disetujui] -->|EV| EVM
    COST[(v_project_actual_cost: GI - MLO + Subkon + Petty Cash)] -->|AC| EVM
    TERM[Termin & Pembayaran] -->|Cash In / Out| EVM
    EVM --> KPI[SPI, CPI, EAC, VAC & Net Cashflow]
    KPI --> DASH[Dashboard Terpadu, Kurva-S id=180 & Gantt id=181]
```
* **Cara Entry / Penggunaan:**
  1. Buka **`views/dashboard.php` (Tab Ringkasan Proyek)** untuk melihat KPI agregat lintas proyek dan sub-panel *inline* (**Kurva-S SVG**, **Gantt Chart**, **EVM & Cashflow**, **Adendum/VO**).
  2. Untuk analisis mendalam atau edit jadwal WBS, buka **`KURVA-S PROYEK` (`router?id=180`)**, **`GANTT CHART PROYEK` (`router?id=181`)**, atau **`EARNED VALUE & CASHFLOW` (`router?id=182`)**.
* **Efek Entry ke Sistem:**
  - Edit tanggal mulai/selesai pada Gantt Chart memperbarui jadwal di `project_tasks`. Perhitungan EVM & Cashflow membaca transaksi aktual (`GI`, `MLO`, `Subkon`, `Petty Cash`, `Termin`) secara *read-only*.
* **Data yang Diharapkan:**
  - Indikator **SPI** (`EV / PV`) dan **CPI** (`EV / AC`) sehat bernilai `>= 1.00`, proyeksi biaya akhir (**EAC**), serta **Net Cashflow Proyek** (*Cash In* vs *Cash Out*) tampil akurat tanpa rekap Excel.

---

## 7. Adendum / VO & Retensi Termin (`router?id=183`)

```mermaid
flowchart LR
    VO[Adendum / VO Draft id=183] -->|Approve| KONTRAK[Update Nilai Kontrak & Tgl Selesai]
    PROG[Progress Disetujui] --> INV[Invoice Termin id=156]
    KONTRAK --> INV
    INV -->|Opsi A: Dr AR 106, Dr Retensi 5 / Cr Pendapatan 100, Cr PPN 11| PAY1[Pelunasan Termin id=145]
    INV -->|Masa Pemeliharaan Selesai| REL[Release Retensi REL- id=183]
    REL -->|PPN=0: Dr AR 5 / Cr Piutang Retensi 5| PAY2[Pelunasan Retensi id=145]
```
* **Cara Entry:**
  1. Buka **`ADENDUM / VO & RETENSI` (`router?id=183`)** → pilih proyek di panel kiri.
  2. **Adendum / VO:** Pilih jenis (`TAMBAH` atau `KURANG`), isi deskripsi, selisih nilai (`Rp`), dan selisih hari → klik **Simpan Draft** → klik **Approve**.
  3. **Pelepasan Retensi:** Pada tabel retensi termin di bawahnya, klik tombol **Release** pada termin yang masa pemeliharaannya selesai.
* **Efek Entry ke Sistem:**
  - **Approve VO** otomatis mengubah `projects.contract_value`, `projects.budget`, dan `projects.end_date`.
  - **Release Retensi (`REL-...`)** otomatis menerbitkan dokumen tagihan retensi (`INV-YYMM-NNNNN`) dengan **`PPN = 0`** dan mem-posting jurnal reklasifikasi piutang (**`Debit Piutang Usaha / Kredit Piutang Retensi`**) tanpa mengakui pendapatan atau PPN ganda (standar **Opsi A**).
* **Data yang Diharapkan:**
  - Plafon kontrak & anggaran proyek langsung menyesuaikan nilai VO, tagihan pelepasan retensi muncul di modul **Tagihan Klien (`router?id=156`)** & **Pembayaran Proyek (`router?id=145`)**, dan Buku Besar (*General Ledger*) bertambah seimbang.

---

## 8. Kartu Piutang & Hutang Terpadu + Info Tagihan Subkon (`router?id=165`)

```mermaid
flowchart LR
    AR_SRC[(Invoice Klien Neto Opsi A & Pembayaran)] --> UI[Kartu Piutang & Hutang id=165]
    AP_SRC[(W/H Receiving, Invoice & Bayar Supplier)] --> UI
    SUB_SRC[(Opname BAPP & Tagihan Subkon)] --> UI
    UI --> TAB1[Tab Piutang Klien AR + Aging]
    UI --> TAB2[Tab Hutang Supplier AP + Aging]
    UI --> TAB3[Tab Info Tagihan Subkon Read-Only]
    TAB1 & TAB2 & TAB3 --> CSV[Export Laporan CSV / Excel]
```
* **Cara Entry / Penggunaan:**
  1. Buka **Accounting → `KARTU PIUTANG & HUTANG` (`router?id=165`)**.
  2. Gunakan sakelar atas untuk beralih antara **`📥 Piutang Klien (AR)`**, **`📤 Hutang Supplier (AP)`**, dan **`📋 Info Tagihan Subkon (Read-Only)`**, lalu filter berdasarkan Bulan/Tahun atau rentang tanggal dan klik **Tampilkan** / **Export CSV**.
* **Efek Entry ke Sistem:**
  - Bersifat *read-only* (tidak membuat jurnal maupun pembayaran). Tab **Info Tagihan Subkon** menampilkan daftar tagihan subkontraktor berstatus `INFO` sebagai pemantauan kewajiban menyeluruh.
* **Data yang Diharapkan:**
  - Saldo awal, faktur periode berjalan, pelunasan, sisa saldo, serta rincian umur piutang/hutang (`0-30`, `31-60`, `61-90`, `>90 hari`) tampil akurat dan siap diekspor ke Excel.

---

## 9. Referensi Formula Akuntansi: Retensi Invoice (Opsi A) & Retur Material (`WIP Release`)

### 9.1 Formula Invoice Klien dengan Retensi (Standar Pajak Konstruksi — Opsi A)

```mermaid
flowchart LR
    INV[Invoice Termin DPP 100, Retensi 5%, PPN 11%] --> CHK{Validasi Balance: Total Dr == Total Cr?}
    CHK -- Tidak Seimbang --> RB[ROLLBACK Otomatis]
    CHK -- Seimbang 111 == 111 --> GL1[Jurnal Termin: Dr AR 106, Dr Retensi 5 / Cr Pendapatan 100, Cr PPN 11]
    GL1 --> PAY1[Pelunasan Termin: Dr Bank 106 / Cr AR 106]
    GL1 -->|Masa Pemeliharaan Selesai| REL[Rilis Retensi REL- PPN = 0]
    REL --> GL2[Jurnal Rilis: Dr AR 5 / Cr Piutang Retensi 5]
    GL2 --> PAY2[Pelunasan Retensi: Dr Bank 5 / Cr AR 5]
```
Kebijakan sistem menetapkan **PPN ditagih penuh (100% dari DPP bruto) pada saat invoice termin berjalan diterbitkan**, sedangkan nilai retensi ditahan sebagai **Piutang Retensi** hingga masa pemeliharaan selesai.

* **Variabel:**
  * `DPP` = Nilai bruto progres termin yang ditagihkan
  * `r` = Tarif retensi (contoh: `5%` = `0.05`)
  * `t` = Tarif PPN (contoh: `11%` = `0.11`)
* **Rumus Baris Jurnal:**
  * `Retensi = DPP * r`
  * `PPN Keluaran = DPP * t`
  * `Piutang Usaha (AR) = (DPP - Retensi) + PPN Keluaran`
  * `Pendapatan Proyek = DPP`
* **Guardrail Sistem:** Sebelum transaksi di-`COMMIT`, sistem memvalidasi `ABS(Total Debit - Total Kredit) <= 0.01`. Jika selisih, transaksi otomatis di-`ROLLBACK`.

#### Simulasi Jurnal (`DPP = 100`, `Retensi = 5%`, `PPN = 11%`)

| Tahap Transaksi | Akun Buku Besar | Formula | Debit | Kredit | Keterangan |
| :--- | :--- | :--- | :---: | :---: | :--- |
| **1. Posting Invoice Termin** (`PROJECT_INVOICE`) | Piutang Usaha (AR)<br>Piutang Retensi (`PROJECT_RETENTION`)<br>Pendapatan Proyek<br>PPN Keluaran | `(100 - 5) + 11`<br>`100 * 5%`<br>`DPP`<br>`100 * 11%` | **106,00**<br>**5,00**<br>—<br>— | —<br>—<br>**100,00**<br>**11,00** | Tagihan bersih klien = `106,00`<br>Dana retensi ditahan klien<br>Pendapatan bruto diakui 100%<br>PPN penuh atas DPP bruto |
| **2. Pelunasan Termin** (`project.paymentCRD`) | Kas / Bank<br>Piutang Usaha (AR) | Pelunasan AR | **106,00**<br>— | —<br>**106,00** | Sisa tagihan termin menjadi `0` |
| **3. Rilis Retensi** (`REL-...` / `router?id=183`) | Piutang Usaha (AR)<br>Piutang Retensi (`PROJECT_RETENTION`) | Nilai Rilis Retensi | **5,00**<br>— | —<br>**5,00** | Reklasifikasi ke AR (`PPN = 0`, tanpa pendapatan ulang) |
| **4. Pelunasan Retensi** (`project.paymentCRD`) | Kas / Bank<br>Piutang Usaha (AR) | Pelunasan Retensi | **5,00**<br>— | —<br>**5,00** | Sisa tagihan retensi menjadi `0` |

---

### 9.2 Formula Biaya Proyek Bersih & Pelepasan HPP (`WIP Release`)

```mermaid
flowchart LR
    GI[Material Issue WH_ISSUE: Dr WIP / Cr Stok] --> NET[Hitung Net Material Cost = Issue - Retur Posted]
    MLO[Retur Sisa WH_LEFTOVER: Dr Stok / Cr WIP] --> REV{Status Retur Di-Reverse?}
    REV -- Tidak Posted --> NET
    REV -- Ya Reversed --> SKIP[Abaikan / Tidak Mengurangi Biaya]
    NET --> AC[v_project_actual_cost + Subkon + Petty Cash]
    NET --> AVAIL[Available Net WIP = Net Material - WIP Sudah Dilepas]
    AVAIL --> REL{WIP Release <= Available Net WIP?}
    REL -- Melebihi --> REJ[Tolak Posting HPP]
    REL -- Valid --> HPP[Posting WIP_RELEASE: Dr HPP / Cr WIP Proyek]
```
Untuk mencegah HPP (*Cost of Goods Sold*) lebih catat (*overstated*) ketika ada material sisa proyek yang dikembalikan ke gudang:

1. **Siklus Jurnal Material:**
   - **Pengeluaran Material (`WH_ISSUE`):** `Debit WIP Proyek` / `Kredit Persediaan Gudang`
   - **Retur Sisa Material (`WH_LEFTOVER`):** `Debit Persediaan Gudang` / `Kredit WIP Proyek`
   - **Pembatalan Retur (`Reverse`):** Mengembalikan nilai ke `WIP Proyek` (dokumen retur berstatus `REVERSED` tidak mengurangi biaya proyek).
2. **Formula Biaya Aktual Proyek (`v_project_actual_cost`):**
   * `Net Material Cost = SUM(Material Issue Posted) - SUM(Retur Sisa Material Posted, Non-Reversed)`
   * `Total Actual Cost (AC) = Net Material Cost + Biaya Subkon + Petty Cash Proyek`
3. **Formula Batas Pelepasan WIP ke HPP (`project.wipreleaseCRD.php`):**
   * `Available Net WIP = (SUM(Debit WIP Issue) - SUM(Kredit WIP Retur Sisa)) - SUM(WIP Sudah Dilepas)`
   * Nilai pelepasan HPP pada `WIP Release` wajib memenuhi syarat: `WIP Release <= Available Net WIP`.
