---
description: Perbarui docs/handoff/STATUS.md dan LOG.md sekarang (simpan status untuk estafet)
---
Jalankan bagian "C. SESUDAH tugas selesai" dari skill handoff sekarang:
1. `bash scripts/handoff-stamp.sh` untuk cap waktu/branch/commit.
2. Perbarui docs/handoff/STATUS.md (selesai, berikutnya, keputusan, blokir,
   terverifikasi vs belum) berdasarkan pekerjaan di sesi ini.
3. Tambahkan satu baris di docs/handoff/LOG.md.
4. Tampilkan `git diff --stat docs/handoff/`.
Jangan mengubah file lain. Tulis apa adanya, termasuk yang belum selesai.
