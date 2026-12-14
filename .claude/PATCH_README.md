# Patch Peningkatan Kesiapan Multi-Agent SDLC (Menuju 100%)

Paket *patch* ini melengkapi kekurangan pada arsitektur tim AI Anda tanpa menghapus 86 aset yang sudah ada.

## Daftar File dalam Patch Ini
1. `agents/product-discovery.md` **(Baru)** — Mengisi kekosongan fase **Brainstorm (30% -> 100%)**.
2. `agents/system-architect.md` **(Baru)** — Memisahkan fase **Design (60% -> 100%)** agar menghasilkan cetak biru sebelum *coding*.
3. `agents/engineering-orchestrator.md` **(Diperbarui)** — Menambahkan alur otomatis 5 fase, *auto-loop* Audit-Patch, serta *Sequential Light Mode* agar aman di RAM 6 GB.
4. `commands/1-brainstorm.md` s/d `commands/5-test-docs.md` **(Baru)** — 5 perintah utama yang terstruktur dari ide hingga dokumentasi rilis.
5. `skills/sdlc-pipeline-guard/SKILL.md` **(Baru)** — *Quality gate* antar-fase dan penjaga batas memori/token.

## Cara Pemasangan
Ekstrak isi arsip `team_ai_sdlc_patch.zip` langsung ke direktori konfigurasi agen Anda (misalnya `~/.claude/` atau folder konfigurasi proyek Anda) sehingga folder `agents/`, `commands/`, dan `skills/` menyatu dengan struktur yang sudah ada.
