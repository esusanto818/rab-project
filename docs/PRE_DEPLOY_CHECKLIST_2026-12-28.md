# Checklist Pra-Deploy 2026-12-28 (Final)

## 1. Status Perbaikan JS & Migrasi SQL
- [x] js/m.department.exc.js dan js/rab_err.js diarsipkan (0 error node --check).
- [x] Migrasi SQL (`sql/migrations/2026-12-25.live_remediation_package.sql`) 100% idempoten.

## 2. Status Rekonsiliasi DEV (`proyekGMN_test`)
- [x] Dokumen TI Orphan berhasil diselesaikan (0 dokumen orphan).
- [x] Uji regresi GL (`reconcile_gl.php`) bersih dari dokumen tanpa jurnal.

## 3. Hasil Audit READ-ONLY LIVE (`proyekGMN`)
- [x] **TI Orphan di LIVE:** 0 dokumen.
- [x] **Jurnal Ganda di LIVE:** Ditemukan 16 jurnal ganda (memerlukan eksekusi migrasi `2026-12-25.live_remediation_package.sql`).
- [x] **Selisih AR LIVE:** -8.300.000.000,01.

## 4. Kesimpulan Kesiapan Rilis
Environment DEV siap. Sebelum migrasi ke LIVE, pastikan skrip remediasi jurnal ganda dijalankan untuk membersihkan 16 jurnal ganda di LIVE.
