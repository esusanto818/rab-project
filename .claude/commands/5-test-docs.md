---
description: Fase 5 SDLC - Jalankan pengujian terfokus (Sintaks, API, E2E ringan) dan tulis dokumentasi lengkap ke folder docs/.
argument-hint: <nama-fitur atau modul target>
---

Jalankan **`engineering-orchestrator`** untuk menyelesaikan **Fase 5 (Testing & Documentation)** pada: **$ARGUMENTS**

Instruksi eksekusi:
1. Jalankan pengecekan sintaks PHP (`php -l`) dan validasi kontrak API melalui `contract-debugger`.
2. Jalankan `qa-test-engineer` untuk *smoke test* E2E terfokus (**wajib single worker, headless, dan tutup proses browser segera setelah selesai** untuk menghemat RAM).
3. Panggil `tech-writer` untuk menyusun dokumentasi teknis & panduan pengguna lengkap di `/home/myadmin/proyekgmn-dev/docs/03-dokumentasi-<slug>.md` serta memperbarui `commands/docs/SESSION_LOG.md`.
4. Sajikan ringkasan status kesiapan rilis kepada pengguna.
