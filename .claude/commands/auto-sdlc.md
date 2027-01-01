---
description: Autopilot SDLC Penuh (Brainstorm -> Design -> Build -> Audit -> Testing & Docs) dalam 1 perintah secara sekuensial ringan.
argument-hint: <deskripsi fitur atau tugas yang ingin dibuat dari awal hingga selesai>
---

Jalankan **`engineering-orchestrator`** dalam mode **FULL AUTOPILOT (Sequential Light Mode)** untuk menyelesaikan permintaan berikut dari hulu ke hilir: **$ARGUMENTS**

Aturan Eksekusi Wajib (Jangan Paralel, Hemat RAM 6 GB):
1. **Fase 1 - Brainstorm (`product-discovery`):**
   - Jika dijalankan via mode otomatis/WhatsApp dan detail belum lengkap, gunakan analisis cerdas berdasarkan aturan proyek (`project-intelligence` & `erp-business-invariants`) tanpa menunggu interaksi panjang.
   - Simpan hasil ke `/home/myadmin/proyekgmn-dev/docs/01-brainstorm-<slug>.md`.
2. **Fase 2 - Design (`system-architect`):**
   - Langsung susun cetak biru teknis (DDL SQL, kontrak API PHP, struktur ExtJS & CSS terpisah, serta file menu yang akan didaftarkan) ke `/home/myadmin/proyekgmn-dev/docs/02-blueprint-<slug>.md`.
3. **Fase 3 - Build (`feature-architect-builder` + `fullstack-patcher`):**
   - Eksekusi penulisan kode sesuai blueprint, pisahkan file CSS dan JS, dan wajib daftarkan modul/halaman baru ke menu navigasi aplikasi.
4. **Fase 4 - Audit & Auto-Patch (`db-code-auditor` -> `security-auditor-patcher` -> `ui-auditor`):**
   - Jalankan audit satu per satu secara berurutan. Jika ada temuan kritis/mayor, langsung perbaiki menggunakan `fullstack-patcher` (maksimal 2 iterasi).
5. **Fase 5 - Testing & Docs (`contract-debugger` -> `qa-test-engineer` -> `tech-writer`):**
   - Jalankan `php -l`, validasi kontrak API, dan 1 sesi Playwright *headless single-worker* (wajib tutup proses browser setelah selesai).
   - Simpan dokumentasi akhir di `/home/myadmin/proyekgmn-dev/docs/03-dokumentasi-<slug>.md` dan perbarui `commands/docs/SESSION_LOG.md`.
6. **Laporan Akhir:**
   - Berikan ringkasan status singkat (File dibuat/diubah, Hasil Audit, Hasil Tes, Lokasi Dokumentasi) yang siap dikirimkan sebagai notifikasi selesai.

