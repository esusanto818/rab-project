---
description: Jalankan tugas pembaruan semalaman (Overnight Batch) secara otomatis mengikuti Master Policy v2.1.0 & skill overnight-master-guard.
argument-hint: <daftar tugas singkat yang ingin dikerjakan malam ini>
---

Aktifkan dan patuhi sepenuhnya skill **`overnight-master-guard`** serta Master Policy `CLAUDE.md` (v2.1.0) untuk mengerjakan daftar tugas berikut di `/home/myadmin/proyekgmn-dev`:

**Daftar Tugas Malam Ini:**
$ARGUMENTS

Instruksi Eksekusi:
1. Lakukan **Pre-Flight Check** (`pwd -P`, `proyekGMN_test`, buat branch `nightly-$(date +%Y%m%d-%H%M)` dari `dev`).
2. Deklarasikan Mode Eksekusi (`AUDIT_ONLY`, `APPROVED_PATCH`, atau `IMPLEMENTATION`) sesuai sifat masing-masing tugas dan hormati gerbang aktif **`CSS-FIRST`**.
3. Kerjakan tugas secara **sekuensial** (satu per satu, hemat RAM 6 GB) dengan wajib menjalankan `scripts/backup_file.sh` sebelum edit dan `scripts/verify_patch_diff.sh` + cek sintaks setelah edit.
4. Untuk tugas UI/CSS, wajib lakukan **Cache Busting** pada tag `<link rel="stylesheet">` dan jalankan verifikasi `getComputedStyle()` via Playwright (`rab-playwright-e2e`, *single worker*, *headless*) sebelum mengklaim `VERIFIED`.
5. Simpan laporan lengkap ke `/home/myadmin/proyekgmn-dev/docs/nightly-report-$(date +%Y%m%d).md`, catat ke `SESSION_LOG.md`, dan tampilkan ringkasan siap kirim WhatsApp di akhir output.
