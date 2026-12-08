---
description: Terapkan patch minimal hanya pada finding/file/scope yang sudah disetujui pengguna.
argument-hint: "[finding ID dan scope yang disetujui]"
---

## CSS-FIRST PATCH GATE

Sebelum pengguna menyatakan fase CSS selesai, patch hanya boleh
menargetkan CSS/theme/layout dan regresi visual yang termasuk scope.
Jangan patch PHP, JavaScript, CRUD, endpoint, SQL, schema, RBAC,
security, atau business logic sebagai pekerjaan sampingan.
Jika finding CSS ternyata membutuhkan perubahan non-CSS, laporkan
bukti dan minta izin eksplisit; jangan lanjutkan perubahan tersebut.
Konfirmasi CSS selesai harus berasal dari pengguna, bukan asumsi agent.

Patch hanya scope berikut: `$ARGUMENTS`.

1. Pastikan pengguna telah menyetujui finding ID, file, dan perubahan yang akan dilakukan. Jika persetujuan tidak jelas, jangan edit.
2. Baca finding lengkap, bukti, dependency, dan test case. Konfirmasi tidak ada perubahan user yang belum tersimpan.
3. Jalankan DEV preflight. LIVE/production tetap read-only.
4. Buat backup setiap file existing melalui `scripts/backup_file.sh`.
5. Patch satu file per siklus; jalankan `scripts/verify_patch_diff.sh` segera setelah tiap edit.
6. Jalankan syntax/contract/regression test relevan; jangan klaim pass untuk test yang tidak dijalankan.
7. Jika scope melebar, verifikasi gagal, atau test gagal, berhenti dan laporkan.
8. Jangan jalankan DDL/DML/migration, commit, push, deploy, atau copy ke LIVE.
