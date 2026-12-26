# AUDIT-SUBCON.md

## Ringkasan Audit
Status: **BELUM SIAP**
Alasan: 
1. Logika inspeksi (`subcon.progressCRD.php`) hanya mencatat status `DRAFT` ke `APPROVED` tanpa memproses sertifikat pembayaran.
2. Belum ada koneksi fungsional antara `subcon_inspections` dengan `subcon_payment_certificates`.
3. Tabel-tabel krusial untuk pembayaran (seperti `subcon_payment_certificates` dan `subcon_payment_certificate_items`) kemungkinan besar belum terisi atau terintegrasi di frontend.
4. Perlu verifikasi mendalam apakah DDL `sql/20261115.subcon_inspection_certification.sql` sudah benar-benar diaplikasikan ke `proyekGMN_test`.

## Matriks Temuan (A3)
| ID | Severity | Pasangan | Temuan | Dampak | Saran | Usaha |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| 1 | Important | Inspek<->Bayar | Tidak ada alur otomatis dari inspeksi ke sertifikat | Pembayaran manual rawan human error | Implementasikan alur `Generate Certificate` dari `Approved Inspection` | Medium |
| 2 | Important | Kontrak<->Klaim | Guard kontrak di `subcon.progressCRD.php` hanya cek `contract_qty` | Potensi over-payment jika tidak dikontrol per item | Tambahkan guard total kontrak vs total klaim | Medium |

## Dokumentasi (B1-B4)
- **B1 (Progress):** Progress subkon saat ini dicatat via `subcon_progress` (klaim qty) dan diinspeksi via `subcon_inspections`.
- **B2 (CRD):** `subcon.progressCRD.php` sudah memuat fungsi `list_inspections`, `load_inspection`, `save_progress_draft`, dan `approve_inspection`.
- **B3 (DDL):** DDL untuk inspeksi dan retensi sudah ada, perlu diverifikasi keberadaannya di DB.
- **B4 (Desain):** Usulan: Alur *Opname -> Inspection Certificate -> Payment Certificate -> Invoice* harus diotomatisasi untuk menjaga integritas double-entry.

## Daftar Bacaan
- `php-crud/subcon.progressCRD.php`
- `sql/20261115.subcon_inspection_certification.sql`
- `rab-project.md`
- `php-func/project.analysis.php`

[BELUM TERVERIFIKASI] Integrasi penuh alur pembayaran subkon.
[PERLU DB] Verifikasi isi tabel `subcon_payment_certificates` dan `subcon_payment_certificate_items`.
