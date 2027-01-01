---
name: handoff
description: WAJIB di awal dan akhir SETIAP tugas di repo ini. Baca docs/handoff/STATUS.md sebelum mulai bekerja, perbarui STATUS.md dan LOG.md setelah tugas selesai, supaya pekerjaan bisa diestafetkan antar sesi dan antar model AI.
---

# Handoff (estafet antar AI)

Repo ini dikerjakan bergantian oleh beberapa sesi dan model AI. Ingatanmu TIDAK
terbawa ke sesi berikutnya. Satu-satunya jembatan adalah dua file:

- `docs/handoff/STATUS.md`  = kondisi TERKINI (singkat, selalu diperbarui)
- `docs/handoff/LOG.md`     = riwayat (hanya ditambah di bawah, tidak pernah dihapus)

## A. SEBELUM mengerjakan tugas (wajib, jangan dilewati)

1. Baca `docs/handoff/STATUS.md` sampai habis, lalu `tail -n 15 docs/handoff/LOG.md`.
   Kalau file belum ada: salin dari `docs/handoff/STATUS.template.md`.
2. Jalankan: `bash scripts/handoff-stamp.sh` dan `git status --short`.
   Bandingkan dengan STATUS.md. Kalau ada file berubah yang tidak tercatat,
   atau STATUS.md bertentangan dengan kode: PERCAYA KODE, lalu catat selisihnya
   di bagian 6 (Blokir & pertanyaan terbuka).
3. Tulis ke pengguna ringkasan 3 baris: (a) tugas aktif terakhir, (b) apa yang
   berikutnya, (c) hal yang perlu hati-hati. Lalu TUNGGU instruksi pengguna. JANGAN memulai
   tugas dari bagian 4 (Berikutnya) atau tugas apa pun tanpa diminta.
4. Klaim tugasmu: isi bagian 2 (Tugas aktif) dengan tugas, waktu mulai, dan
   nama model/sesi. Kalau file yang akan kamu ubah sudah diklaim sesi lain,
   BERHENTI dan tanya pengguna.

## B. SAAT bekerja

- Setiap keputusan penting (pilihan desain, hal yang sengaja tidak dikerjakan)
  langsung tulis di bagian 5. Jangan menunggu akhir tugas.
- Jangan mengubah file di luar lingkup tugas. Kalau terpaksa, catat di bagian 2.

## C. SESUDAH tugas selesai (atau sebelum berhenti/dipotong)

1. Jalankan `bash scripts/handoff-stamp.sh`, pakai hasilnya untuk baris
   "Terakhir diperbarui". JANGAN menebak jam atau hash commit.
2. Perbarui `STATUS.md`:
   - pindahkan tugas dari bagian 2 ke bagian 3 (Selesai), terbaru di atas;
   - isi bagian 4 (Berikutnya) dengan langkah konkret untuk pengganti;
   - catat file yang diubah, dan cara memverifikasinya (bagian 8);
   - bagian 7: tulis TERVERIFIKASI hanya kalau kamu benar-benar
     menjalankannya/melihat kodenya (sertakan file:baris atau perintahnya).
     Selebihnya tulis BELUM TERVERIFIKASI. Jangan menulis "kemungkinan besar"
     sebagai fakta.
   - bagian 3 maksimal 10 entri; yang lebih lama dipindah ke LOG.md.
3. Tambahkan SATU baris ke `LOG.md` HANYA lewat skrip (jam diisi otomatis):
   `bash scripts/handoff-log.sh "<model/sesi>" "<tugas>" "<hasil>" "<file>" "<verifikasi>"`
   DILARANG mengetik tanggal/jam manual, dan DILARANG menulis ulang LOG.md.
4. Kalau tugas terputus di tengah: tetap tulis keadaannya (apa yang sudah,
   apa yang setengah jalan, apa langkah berikutnya). Jangan diam.
5. Tampilkan ke pengguna `git diff --stat docs/handoff/` sebagai bukti
   STATUS.md sudah diperbarui.

## Aturan keras

- Jangan menghapus atau menulis ulang isi milik sesi lain; tambah atau ubah
  hanya yang kamu kerjakan. Koreksi fakta lama boleh, tapi beri tanda
  `(dikoreksi <tanggal>: alasan)`.
- Jangan melaporkan "selesai" tanpa bukti (perintah yang dijalankan atau
  file:baris). Tidak ada bukti = tulis BELUM TERVERIFIKASI.
- Jangan menaruh password, kunci API, atau data pelanggan di STATUS.md/LOG.md.
- Gaya: kalimat pendek, daftar, tanpa basa-basi. STATUS.md maksimal ~80 baris.
