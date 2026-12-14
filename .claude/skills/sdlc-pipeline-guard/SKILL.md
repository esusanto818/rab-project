---
name: sdlc-pipeline-guard
description: Aturan standar gerbang kualitas (Quality Gates) antar fase Brainstorm, Design, Build, Audit, dan Testing agar tidak ada langkah terlewat dan beban memori tetap ringan.
---

# SDLC Quality Gates & Resource Rules

## 1. Gerbang Kualitas Antar Fase (Quality Gates)
- **Gate 1 (Brainstorm -> Design):** Wajib ada kejelasan aktor/RBAC, aturan bisnis inti, dan daftar modul terdampak di `docs/01-brainstorm-*.md`.
- **Gate 2 (Design -> Build):** Wajib ada skema tabel/kolom DB, struktur payload API, dan daftar file yang akan dibuat/diubah di `docs/02-blueprint-*.md`.
- **Gate 3 (Build -> Audit):** Kode wajib lolos pengecekan sintaks dasar (`php -l`), CSS tidak tertanam di file JS, dan menu navigasi sudah diperbarui.
- **Gate 4 (Audit -> Testing):** Nol temuan *Critical/High* pada keamanan RBAC, integritas transaksi database, dan logika bisnis.
- **Gate 5 (Testing -> Done):** Smoke test lolos dan dokumentasi akhir tersimpan di `/home/myadmin/proyekgmn-dev/docs/`.

## 2. Aturan Hemat Memori (Low-RAM Guard)
- Dilarang menjalankan agen audit atau Playwright secara paralel.
- Setiap sesi pengujian browser (Playwright) wajib dibatasi 1 skenario utama per eksekusi dan membersihkan proses *chromium/node* yatim setelah selesai.
- Gunakan `surgical-patching` saat memperbaiki file besar agar konteks token tetap ramping.
