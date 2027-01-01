---
description: Jalankan smoke test UI lalu minta ui-auditor menulis laporan anomali (tanpa mengubah kode)
---
1. Jalankan `node tools/ui-smoke/smoke.js` dan tunggu selesai. Kalau gagal karena belum login, berhenti dan beri tahu saya untuk menjalankan `node tools/ui-smoke/smoke.js --login`.
2. Gunakan agent ui-auditor untuk membuat docs/anomaly-report.md dari hasil `tools/ui-smoke/out/report.md` dan pencarian kode.
3. Tampilkan ringkasan temuan (ID, file, dampak). Jangan memperbaiki apa pun.
