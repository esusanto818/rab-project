---
description: Fase 2 SDLC - Buat cetak biru teknis (ERD/SQL, API JSON, UI/CSS terpisah, checklist menu) sebelum coding.
argument-hint: <nama-fitur atau path dokumen brainstorm>
---

Jalankan agen **`system-architect`** untuk merancang cetak biru teknis dari: **$ARGUMENTS**

Instruksi eksekusi:
1. Baca dokumen `docs/01-brainstorm-*` yang relevan jika tersedia.
2. Petakan skema database PostgreSQL, kontrak endpoint PHP CRUD, pemisahan file JS & CSS, serta file menu yang harus didaftarkan.
3. Simpan cetak biru ke `/home/myadmin/proyekgmn-dev/docs/02-blueprint-<slug>.md` tanpa mengubah kode aplikasi.
4. Minta persetujuan pengguna sebelum lanjut ke `/3-build <slug>`.
