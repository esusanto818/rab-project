# STATUS TERAKHIR (estafet antar AI)
> Baca SEBELUM bekerja. Perbarui SESUDAH tiap tugas. Maks ~80 baris; riwayat ke LOG.md.

- Terakhir diperbarui: 2026-12-18 13:13 WIB (dikoreksi manual) oleh claude-code (sesi ini)
- Branch/commit: dev @ 7bdc682 | File belum commit: 61

## 1. Tujuan besar
- Handover RAB-Project ke klien: audit gap antar modul (stok, jurnal, AR/AP, subcon), dokumentasi, dan tes sampai akuntansi.

## 2. Tugas aktif (sedang dikerjakan)
- (kosong)

## 3. Selesai (terbaru di atas, maks 10)
- (kosong)

## 4. Berikutnya (urut prioritas, konkret)
1. Lanjutkan audit subcon: cari siapa yang mengisi subcon_payment_certificates (trigger SQL atau kode?), cek hutang/jurnal subkon.

## 5. Keputusan yang sudah diambil (jangan dibantah tanpa alasan)
- Audit bersifat READ-ONLY; laporan hanya di docs/audit/.

## 6. Blokir & pertanyaan terbuka
- Akses DB: psql lewat socket ditolak (peer authentication); siapkan user baca-saja (audit_ro, TCP 127.0.0.1).

## 7. Fakta: TERVERIFIKASI vs BELUM TERVERIFIKASI
- TERVERIFIKASI: php-func/project.analysis.php (baris ~92-136) membaca subcon_payment_certificates APPROVED sebagai biaya subcon.
- BELUM TERVERIFIKASI: siapa yang menulis (INSERT) ke subcon_payment_certificates.

## 8. Cara verifikasi cepat
- grep -rn "subcon_payment_certificate" --include=*.php --include=*.js . | grep -v "^./sql"

## 9. Larangan / hati-hati
- Jangan menjalankan tests/run_e2e_*.php sebelum memastikan koneksinya ke database TEST (ada DELETE).
