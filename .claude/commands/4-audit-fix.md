---
description: Fase 4 SDLC - Jalankan audit menyeluruh (DB, Security, Logic, UI/CSS) dan tambal temuan secara otomatis.
argument-hint: <nama-fitur atau modul target>
---

Jalankan **`engineering-orchestrator`** dalam **Sequential Light Mode** untuk melakukan **Audit & Auto-Patch** pada: **$ARGUMENTS**

Instruksi eksekusi:
1. Jalankan audit satu per satu secara berurutan:
   - `db-code-auditor` (cek query SQL, transaksi, dan invariants bisnis/akuntansi)
   - `security-auditor-patcher` (cek RBAC, validasi input, SQL injection)
   - `ui-auditor` & `grid-wrap-auditor` (cek tampilan ExtJS, konsistensi tombol, dan pemisahan CSS)
2. Jika ada temuan kritis/mayor, delegasikan perbaikan ke `fullstack-patcher` dan `ui-fixer` menggunakan `surgical-patching`.
3. Lakukan verifikasi ulang pada bagian yang ditambal (maksimal 2 iterasi).
4. Laporkan ringkasan temuan dan perbaikan, lalu arahkan ke `/5-test-docs <slug>`.
