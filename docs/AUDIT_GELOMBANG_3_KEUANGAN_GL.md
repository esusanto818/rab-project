# Laporan Audit Gelombang 3A: Keuangan & Progres Proyek

Audit Gelombang 3A mencakup integrasi Progress Proyek (Project Progress) dengan Invoice Termin (Project Invoice) yang melibatkan perhitungan retensi, kontra-charge, dan pencatatan jurnal atomik. Berdasarkan hasil audit *read-only* pada kode backend (`php-crud/project.progressCRD.php`, `php-crud/project.invoiceCRD.php`) dan struktur database yang ada, ditemukan beberapa kesenjangan logika dan potensi risiko.

### Tabel Temuan

| ID | File | Risiko | Gap | Rencana Perbaikan |
| :--- | :--- | :--- | :--- | :--- |
| **G3A-01** | `project.invoiceCRD.php` | Potensi over-billing melampaui sisa kontrak jika invoice draft tidak terkunci totalnya. | Validasi `contract_value` di `save_invoice` hanya membandingkan jumlah DPP invoice tersimpan, belum mempertimbangkan sisa *retention* yang harus ditaati. | Perketat validasi `total_dpp_invoice <= (contract_value - total_retention_all_invoices)`. |
| **G3A-02** | `project.progressCRD.php` | Jurnal kontra-charge subkon mungkin terpicu dobel jika progress klaim di-revisi berkali-kali. | Logika `prog_sync_subcon_progress` mengandalkan status `Disetujui` subkon, tanpa *lock* eksplisit pada referensi kontra-charge invoice. | Tambahkan *atomicity check* dengan `FOR UPDATE` pada tabel `project_invoice` terkait saat sinkronisasi subkon. |
| **G3A-03** | `project.invoiceCRD.php` | Duplikasi jurnal penagihan saat *unrelease* dan *release* ulang. | Fungsi `ReverseJournalByReference` dipanggil sebelum `post_journal` ulang, namun tidak menjamin sinkronisasi status `ti_has_journal`. | Tambah validasi *state machine* pada flag `ti_has_journal` di dalam transaksi `release_invoice`. |

### Analisis Temuan & Dampak Bisnis

1.  **Sinkronisasi Progress Proyek vs Project Invoice**:
    - Saat ini, `project.progressCRD.php` melakukan verifikasi progres yang memicu posting subkon secara otomatis (melalui `prog_sync_subcon_progress`). Di sisi lain, `project.invoiceCRD.php` menangani tagihan klien.
    - **Logic Gap**: Tidak ada validasi *hard-block* yang mencegah tagihan termin klien diterbitkan jika progres subkon belum sesuai/belum diposting, yang berpotensi menyebabkan ketimpangan arus kas (*mismatch* penagihan klien vs pembayaran subkon).

2.  **Jurnal Atomik & Contra-Charge**:
    - Implementasi `contra_charge_amount` pada invoice sudah ada di backend. Namun, jurnal penagihan (posting di `project.invoiceCRD.php`) belum secara spesifik memisahkan akun *Contra-Charge* dari piutang usaha atau pendapatan, melainkan hanya mendebit piutang dan mengkredit pendapatan/PPN.
    - **Dampak Bisnis**: Laporan *Aging Piutang* dan *Jurnal Penagihan* akan menunjukkan nilai piutang yang lebih besar daripada kas yang akan diterima karena `contra_charge_amount` tidak dipotong langsung saat posting jurnal.

### Spesifikasi Teknis Tambalan

-   **Database**: Perlu penambahan `contra_charge_account_id` pada konfigurasi `fiscal_config` untuk memetakan akun kontra-charge.
-   **Validasi Backend**: Modifikasi `ti_post_journal` di `project.invoiceCRD.php` untuk memotong nilai `dpp_amount` dengan `contra_charge_amount` saat posting jurnal piutang.
-   **UI**: Penyesuaian *grid* `project.invoice` untuk menampilkan `net_dpp` setelah dipotong kontra-charge agar transparan bagi akuntan.

### Gelombang 3B (AP, AR, Pembayaran/Aging, & General Ledger/Jurnal)

| ID | File | Severity | Bukti Kode & Dampak Bisnis | Usulan Patch | Status |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **G3B-01** | `journal.entryCRD.php` | High | Fungsi `reverse` tidak memvalidasi apakah jurnal asal terkait dokumen sumber (seperti invoice atau pembayaran) yang sedang dalam status *lock* atau *paid*. Reversal manual berisiko merusak integritas transaksi otomatis (ref_type/ref_id). | Tambahkan validasi `reference_type` pada fungsi `reverse` untuk melarang manual reversal jika jurnal diposting oleh sistem (mis: `project_invoice`, `supplier_payment`). | OPEN |
| **G3B-02** | `ar.agingCRD.php` | Medium | Perhitungan `outstanding` menggunakan `GREATEST(v.paid_amount, COALESCE(a.alloc, 0))`. Jika terjadi *overpayment* atau ketidaksinkronan data alokasi di `project_payment_items`, nilai `outstanding` bisa negatif tanpa peringatan. | Tambahkan *hard-check* pada view atau query untuk memastikan `outstanding` >= 0, atau beri indikator peringatan UI jika `outstanding` < 0 (indikasi *overpayment*). | OPEN |
| **G3B-03** | `project.invoiceCRD.php` | High | `ti_post_journal` memposting jurnal penagihan dan retensi secara terpisah. Tidak ada *mechanism rollback* eksplisit pada level Jurnal jika posting salah satu komponen (mis: PPN) gagal di tengah transaksi, meskipun menggunakan `db->beginTransaction()`. | Pastikan penggunaan `db->inTransaction()` di dalam blok `catch` untuk *atomic rollback* menyeluruh pada semua posting jurnal komponen invoice. | OPEN |

### Ringkasan Eksekutif & Prioritas Patch Gabungan Gelombang 3 (3A + 3B)

| Prioritas | ID | Kategori | Ringkasan |
| :--- | :--- | :--- | :--- |
| **P1 (Critical)** | G3A-01, G3B-03 | Integritas Jurnal/Invoice | Mencegah *over-billing* dan menjamin atomisitas posting jurnal multi-komponen. |
| **P2 (High)** | G3A-02, G3B-01 | Reversal & Sinkronisasi | Mencegah *manual corruption* pada jurnal otomatis dan sinkronisasi subkon. |
| **P3 (Medium)** | G3A-03, G3B-02 | Audit Trail & Monitoring | Memperbaiki validasi status jurnal dan indikator *outstanding* (anti-negative). |

