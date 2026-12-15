# E2E UAT EXECUTION REPORT

- **Waktu Eksekusi:** 2026-12-15 11:52:39
- **Environment:** `proyekGMN_test`
- **Test Run ID:** `UAT261215-6`
- **Ringkasan Hasil:** `25 PASS` | `15 FAIL`

## Detail Hasil Pengujian
- **[FAIL]** `[UAT-01]` Buat proyek baru & verifikasi pencatatan otomatis
- **[PASS]** `[UAT-02]` Tambah material baru di master data
- **[FAIL]** `[UAT-03]` Tambah supplier baru dengan status PKP
- **[FAIL]** `[UAT-04]` Buat SPK subkontraktor baru
- **[FAIL]** `[UAT-05]` Buat WBS/Budget item dengan validasi pagu anggaran
- **[FAIL]** `[UAT-06]` Tambah addendum RAB dengan flag addendum
- **[FAIL]** `[UAT-07]` Validasi batas anggaran aktif
- **[FAIL]** `[UAT-08]` Edit budget item dengan validasi
- **[PASS]** `[UAT-09]` Buat PO dari PR - Release PO
- **[PASS]** `[UAT-10]` Blokir edit PO yang sudah rilis/ber-GRN
- **[FAIL]** `[UAT-11]` Buat SPK subkontraktor baru
- **[FAIL]** `[UAT-12]` Tambah addendum SPK subkon
- **[PASS]** `[UAT-13]` GRN vs PO matching dengan validasi qty
- **[PASS]** `[UAT-14]` Validasi GRN tidak boleh melebihi sisa PO
- **[FAIL]** `[UAT-15]` Goods Issue (GI) ke proyek dengan validasi stok
- **[FAIL]** `[UAT-16]` Mutasi stok antar gudang/proyek
- **[PASS]** `[UAT-17]` Update progress fisik proyek
- **[FAIL]** `[UAT-18]` Buat retensi subkon dengan status Dikirim
- **[FAIL]** `[UAT-19]` Buat termin penagihan klien (AR)
- **[PASS]** `[UAT-20]` Pencairan retensi subkon dengan jurnal seimbang
- **[PASS]** `[UAT-21]` Purchase Invoice 3-way matching (PPN + PPh Supplier)
- **[PASS]** `[UAT-22]` Pembayaran vendor via bank transfer
- **[FAIL]** `[UAT-23]` Gagal verifikasi tabel pembayaran
- **[PASS]** `[UAT-24]` Verifikasi journal debit=credit seimbang
- **[PASS]** `[UAT-25]`  count baris journal ditemukan - sistem jurnal aktif
- **[PASS]** `[UAT-26]` Anti-duplikasi jurnal (idempotency check)
- **[PASS]** `[UAT-27]` Reversal jurnal via reference (ReverseJournalByReference)
- **[PASS]** `[UAT-28]` Validasi endpoint login & sesi pengguna
- **[PASS]** `[UAT-29]` Validasi hak akses (RBAC) untuk role pengguna
- **[FAIL]** `[UAT-30]` Gagal verifikasi audit trigger
- **[PASS]** `[UAT-31]` Validasi proteksi CSRF pada endpoint mutasi
- **[PASS]** `[UAT-32]` Validasi form access melalui user.valid.php
- **[PASS]** `[CHAOS-01]` Input negatif/balkan ditolak oleh validasi database
- **[PASS]** `[CHAOS-02]` Invoice/GRN dari status non-APPROVED ditolak
- **[PASS]** `[CHAOS-03]` Idempotency / duplikasi jurnal tercegah
- **[PASS]** `[CHAOS-04]` Transaksi atomicity diberlakukan (rollback penuh)
- **[PASS]** `[CHAOS-05]` Reversal jurnal bersih, tidak ada double-count
- **[PASS]** `[CHAOS-06]` Transaksi di periode CLOSED ditolak oleh trigger
- **[PASS]** `[CHAOS-07]` Input berbahaya / malformed ditangani aman tanpa crash
- **[PASS]** `[CHAOS-08]` Jurnal timpang (Debit != Kredit) ditolak oleh constraint

