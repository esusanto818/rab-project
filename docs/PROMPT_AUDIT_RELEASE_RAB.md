# RAB-Project: Audit Relasi Antar Modul & Rencana Menuju Public Release

Dasar: branch `dev` commit adf9940. Pemindaian statis, belum dijalankan.

## Prioritas utama: transaksi sampai laporan keuangan (AC-01..10)
Jalankan berurutan di periode kosong. Lulus hanya jika angka tepat sampai rupiah:
dokumen → jurnal → GL → Neraca Saldo → Laba Rugi → Neraca → closing.

Angka akhir: Bank 1.366.656.250, Laba 1.227.000.000, Aset 1.475.920.000 = Kewajiban 148.920.000 + Ekuitas 1.327.000.000.
Asumsi: PPh 31.468.750 dicatat sebagai aset (seperti UAT-24). PPh final konstruksi lazimnya beban; bila begitu, laba 1.195.531.250 dan aset 1.444.451.250. Konfirmasi ke konsultan pajak.

| ID | Severity | Temuan tambahan (indikasi) |
|---|---|---|
| G-08 | High | Laba Rugi, Neraca, TB, GL, Financial Report tak punya filter `project_id`: UAT-30 (laba per proyek) kemungkinan tak bisa dijalankan dari sini |
| G-09 | High | `profitlossCRD.php` mengecualikan `closing_entry`, `financialreportCRD.php` tidak menyebutnya: angka bisa beda setelah year closing |

## 1. Relasi yang harus konsisten
| Alur | Yang wajib cocok |
|---|---|
| RAB/Addendum → PR/PO | pagu, committed cost |
| PO → GRN → WH Rcv | qty diterima, DPP, stok FIFO, jurnal |
| WH Rcv → Purchase Invoice → Payment | 3-way match, AP aging |
| Issue/Transfer/Opname/Retur → GL | nilai persediaan, biaya proyek |
| SPK → Progress Subkon → Invoice → Payment | volume, retensi, buy-back, PPh |
| Progress → Tagihan Klien → Penerimaan | termin ≤100%, retensi, AR |
| Semua → Closing → Laporan & Dashboard | laba proyek = GL |

## 2. Gap (indikasi, harus dibuktikan)
| ID | Severity | Temuan | Skenario |
|---|---|---|---|
| G-01 | Blocker | `CLAUDE.md` §3 masih CSS-FIRST: audit/patch logika dilarang | semua |
| G-02 | High | `grnCRD.php` tanpa `FOR UPDATE`: risiko over-receipt paralel | CH-01, 02 |
| G-03 | High | `stock.transferCRD.php`: tak terlihat cek periode maupun jurnal | CH-13, UAT-17 |
| G-04 | High | Tak ditemukan UNIQUE index anti jurnal ganda di `sql/` (cek `pg_indexes`) | CH-01, 20 |
| G-05 | Medium | `AutoPostJournal` ada di `function.all.php` dan `function.allV001.php` | CH-07 |
| G-06 | Medium | Modul mirip: `poCRD`/`purchase.orderCRD`, `project.progressCRD`/`projectprogressCRD`; pastikan mana yang aktif | CH-12, 19 |
| G-07 | Medium | Dokumen PR (UAT-07/08) belum jelas modulnya | UAT-07, 08 |

Sudah terlihat baik: `AutoPostJournal` menolak periode tertutup; WH Rcv, subkon invoice, retur sisa, dan WIP release membatalkan transaksi bila jurnal gagal.

## 3. Koreksi data uji UAT
- UAT-30: pendapatan termin semestinya bruto Rp 1.250.000.000; retensi adalah piutang, bukan pengurang pendapatan (sesuaikan bila kebijakan akuntansinya lain).
- UAT-17: beton ready mix 500 kg tidak cocok (satuan m³); pakai besi D16 500 kg.
- UAT-21: pelepasan Rp 250 jt butuh tagihan 100% lebih dulu.
- UAT-20: dasar PPN setelah potong retensi perlu dikonfirmasi ke konsultan pajak.

## 4. Rencana penutupan
| Fase | Isi | Selesai bila |
|---|---|---|
| 0 | Nyatakan fase CSS selesai, backup DB test | G-01 tertutup |
| 1 | Audit read-only, buktikan G-02 s/d G-07 | tiap gap VERIFIED atau gugur |
| 2 | Patch High per 3–5 file (lock, idempotensi, periode) | skenario terkait PASS |
| 3 | Jalankan 32 UAT + 20 chaos + 10 akuntansi + rekonsiliasi | selisih 0 |
| 4 | Release check: secrets, error display, backup/restore, rollback, file `.bak`/`.patch`/`.txt` di web root | tanpa Critical/High terbuka |

**Go/No-Go:** semua AC-01–10 dan CH-01–20 PASS, AP/AR/stok = GL, restore backup teruji, UAT ditandatangani.

## 5. Prompt (tempel ke Claude Code)
```
Saya menyatakan fase CSS SELESAI; gate CSS-FIRST dicabut untuk tugas ini.
Mode: AUDIT_ONLY. DEV saja (/home/myadmin/proyekgmn-dev, DB proyekGMN_test). LIVE jangan disentuh.
Baca docs/PROMPT_AUDIT_RELEASE_RAB.md dan docs/UAT_Checklist_v4_chaos.html.

1. Petakan tiap relasi di bagian 1: view → JS → endpoint/task → tabel → jurnal → laporan, termasuk jalur cancel/reversal.
2. Buktikan atau gugurkan G-02 s/d G-07, lalu cari gap baru: status yang bisa dilompati, qty/nilai tanpa batas kumulatif, transaksi tanpa jurnal, jurnal tanpa sumber, cek periode/role hilang.
3. Buat skrip tes CH-01..CH-20 di tests/chaos/ (request paralel pakai curl_multi). Data uji berawalan CHAOS-, dibersihkan setelahnya. Buat juga query rekonsiliasi AP/AR/stok vs GL.
4. Tampilkan rencana tes dan tunggu persetujuan saya sebelum menjalankan yang menulis ke DB.
5. Laporan ke docs/CHAOS_AUDIT.md: ID | Severity | path:line | bukti | usulan patch | status (VERIFIED/NOT_TESTED/OPEN/BLOCKED). Tanpa bukti runtime jangan tulis PASS.
PRIORITAS: kerjakan AC-01..AC-10 lebih dulu. Buat tests/accounting/e2e_financial.php lewat endpoint aplikasi (bukan INSERT langsung). Setelah tiap langkah, tampilkan jurnal (akun, D, K) dan bandingkan saldo dengan angka harapan; berhenti di selisih pertama. Sertakan G-08 dan G-09.
Query wajib bernilai 0: jurnal tidak seimbang; dokumen posted tanpa jurnal; jurnal tanpa dokumen sumber; jurnal ganda per reference; selisih AP/AR/persediaan vs GL.
STOP setelah laporan; patch hanya untuk ID yang saya setujui.
```
