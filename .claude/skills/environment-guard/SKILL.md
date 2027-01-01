---
name: environment-guard
description: Wajib sebelum setiap write, mutating test, DB action, migration, atau release task. Verifikasi DEV/LIVE dengan bukti, bukan asumsi.
---
# Environment Guard

- Baca root `CLAUDE.md` evironment hard gate.
- Catat `pwd -P`, Git root/branch/status, target `realpath`, symlink/docroot, DEV URL, dan effective DB source.
- Expected DEV root: `/home/myadmin/proyekgmn-dev`; expected LIVE root: `/home/myadmin/proyekgmn`. Expected branch `dev`; expected test DB `proyekGMN_test`; expected production DB `proyekGMN`. Semua nilai harus diverifikasi dari runtime aktual.
- `php-func/function.all.php` adalah sumber konfigurasi DB yang diketahui; jangan menampilkan credentials.
- A write is allowed only when target realpath is inside verified DEV root and active application/test DB is verified safe.
- Any LIVE/prod/ambiguous path, symlink, branch, URL, or DB means STOP. Never attempt to repair ambiguity by writing a marker or changing config.
- This skill is a preflight checklist, not a guarantee that a shell command is safe.
