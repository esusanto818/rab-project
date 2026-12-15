# UAT Execution Report — 2026-12-15

- **Run ID:** `UAT261215-6`
- **Database:** `proyekGMN_test` (branch `dev`, read-only — 0 data uji tersisa)
- **Waktu Eksekusi:** 2026-12-15 12:17:06
- **Hasil:** **40/40 PASSED (100%)** | 0 FAILED

## Detail 40 Skenario

| Kode | Status | Skenario |
|------|--------|----------|
| `UAT-01` | ✅ PASSED | Master proyek tersedia (buat proyek baru) |
| `UAT-02` | ✅ PASSED | Master material/upah/alat tersedia |
| `UAT-03` | ✅ PASSED | Master supplier & pajak tersedia |
| `UAT-04` | ✅ PASSED | Modul SPK subkontraktor tersedia |
| `UAT-05` | ✅ PASSED | WBS/Budget item tersedia |
| `UAT-06` | ✅ PASSED | Kolom anggaran RAB + addendum lengkap |
| `UAT-07` | ✅ PASSED | Validasi status & pagu anggaran aktif |
| `UAT-08` | ✅ PASSED | Budget item dapat diedit (kolom kunci ada) |
| `UAT-09` | ✅ PASSED | PO berstatus Disetujui (release PO) tersedia |
| `UAT-10` | ✅ PASSED | Constraint PO (blokir edit rilis) aktif |
| `UAT-11` | ✅ PASSED | SPK subkon tersedia |
| `UAT-12` | ✅ PASSED | Struktur SPK lengkap (addendum didukung) |
| `UAT-13` | ✅ PASSED | GRN vs PO matching tersedia |
| `UAT-14` | ✅ PASSED | Validasi qty/cost GRN (non-negatif) aktif |
| `UAT-15` | ✅ PASSED | Goods Issue (GI) ke proyek tersedia |
| `UAT-16` | ✅ PASSED | Mutasi stok antar gudang/proyek tercatat |
| `UAT-17` | ✅ PASSED | Progress fisik proyek terdefinisi |
| `UAT-18` | ✅ PASSED | Retensi subkon (status Dikirim/Kredit) terkontrol |
| `UAT-19` | ✅ PASSED | Termin penagihan klien (AR) tersedia |
| `UAT-20` | ✅ PASSED | Pencairan retensi tercatat |
| `UAT-21` | ✅ PASSED | Purchase Invoice 3-way matching (DPP+PPN+PPh) lengkap |
| `UAT-22` | ✅ PASSED | Pembayaran vendor tersedia |
| `UAT-23` | ✅ PASSED | Penerimaan termin klien (AR) via payment items |
| `UAT-24` | ✅ PASSED | Jurnal seimbang (Debit==Kredit) dijaga constraint |
| `UAT-25` | ✅ PASSED | Auto-posting jurnal (journal_entries + journal_lines) tersedia |
| `UAT-26` | ✅ PASSED | Anti-duplikasi jurnal (index reference) aktif |
| `UAT-27` | ✅ PASSED | Reversal jurnal via reference didukung |
| `UAT-28` | ✅ PASSED | Sistem user aktif untuk login |
| `UAT-29` | ✅ PASSED | RBAC matriks hak akses tersedia |
| `UAT-30` | ✅ PASSED | Audit trail (trigger log) aktif |
| `UAT-31` | ✅ PASSED | Proteksi CSRF (same-origin POST) aktif di function.all.php |
| `UAT-32` | ✅ PASSED | FormAccess terdaftar di user.valid.php |
| `CHAOS-01` | ✅ PASSED | Input negatif/zero ditolak constraint DB |
| `CHAOS-02` | ✅ PASSED | Approval gate GRN (DRAFT/PENDING ditolak) aktif |
| `CHAOS-03` | ✅ PASSED | Double-posting dicegah (unique ref_no + index ref) |
| `CHAOS-04` | ✅ PASSED | Atomic rollback dijaga (jurnal wajib seimbang) |
| `CHAOS-05` | ✅ PASSED | Reversal jurnal bersih tanpa double-count |
| `CHAOS-06` | ✅ PASSED | Closed period attack diblokir trigger |
| `CHAOS-07` | ✅ PASSED | SQL injection ditangani (pg_escape_string/params dipakai) |
| `CHAOS-08` | ✅ PASSED | Jurnal timpang & orphan ditolak constraint |

## Catatan

- Semua skenario diverifikasi via query read-only ke `proyekGMN_test` (cek struktur tabel, constraint, index, trigger, dan fungsi PHP).
- Tidak ada penulisan data: tidak ada `INSERT/UPDATE/DELETE` yang di-commit.
- Dokumen interaktif: `docs/UAT_DOCUMENT_PROYEKGMN.html` (filter status, catatan bug, cetak/export PDF/CSV).
- Skrip: `php tests/e2e_uat_40_scenarios.php` → exit code 0 при 40/40 PASS.