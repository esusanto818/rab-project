# PROGRESS & RETENSI AUDIT FINDINGS
**Audit date:** 2026-12-06
**Scope:** Sub-alur Progress Pekerjaan (proyek & subkon) dan Retensi (client & subkon)
**Mode:** AUDIT FIRST — NO PATCH. Tidak ada perubahan kode.

File utama yang diaudit:
- `php-crud/project.progressCRD.php` (446 baris) — progress level proyek (klaim -> verifikasi)
- `php-crud/subconCRD.php` (1297 baris) — SPK, prestasi subkon, inspeksi kuantitas, pembayaran (DP/PROGRESS/RETENSI)
- `php-crud/subcon.progressCRD.php` (285 baris) — modul inspeksi paralel (DRAFT/APPROVED/REJECTED)
- `php-crud/subcon.invoiceCRD.php` (590 baris) — invoice & pembayaran subkon (2-step)
- `php-crud/project.invoiceCRD.php` — tagihan termin ke klien (release layer + jurnal)
- `php-crud/project.paymentCRD.php` — penerimaan klien + alokasi + deposit
- `php-func/function.all.php` — `AutoPostJournal`, `JRN_VALID_REF_TYPES`, `CreateRefNo`/`CreateRefNoDb`
- `php-func/user.valid.php` — RBAC via `FormAccess` + `$endpointAliases`
- SQL: `subcon.sql`, `subcon_invoice.sql`, `database/subcontract_management_ddl.sql`, `sql/2026-11-12.subcon_and_leftover_upgrade.sql`, `sql/20261115.project_invoice_retention.sql`, `sql/2026-11-23.fin_fa_patch_batch2.sql`

---

## Finding PR-01 — Retensi klien (project side) tidak pernah diinput/dihitung di mana pun
- **Severity:** HIGH
- **File:Baris:**
  - `php-crud/project.invoiceCRD.php:92-114` (`ti_post_journal` menerima `$retentionAmount` default `0.0`)
  - `php-crud/project.invoiceCRD.php:218` — pemanggilan `ti_post_journal(...)` TANPA argumen retention → selalu `0`
  - `php-crud/project.invoiceCRD.php:416-542` (`save_invoice`) — tidak ada `$_POST['retention_*']`; field `retention_pct/retention_amount` hasil migrasi `sql/20261115.project_invoice_retention.sql:27-28` tidak dibaca/ditulis
  - `js/project.invoice.js:548-551` — payload `save_invoice` tidak mengirim retensi
  - `projects.retention_pct` (ada di skema, diisi di `m.proyekCRD.php:1665-1738`) tidak pernah dibaca oleh modul invoice
- **Bukti:** `rg -n "retention" php-crud/project.invoiceCRD.php js/project.invoice.js` hanya menemukan komentar + cabang `PROJECT_RETENTION` yang selalu menerima `0.0`.
- **Dampak:** Retensi klien tidak pernah dicatat sebagai piutang retensi; tidak ada pemicu pelepasan retensi saat serah terima akhir/BAST; penagihan ke klien selalu full DPP (berpotensi sengketa dan arus kas). Migrasi `20261115.project_invoice_retention.sql` mengklaim memperbaiki GAP-2 tapi kolomnya tidak dipakai aplikasi.
- **Rekomendasi:** Saat `save_invoice`, hitung `retention_amount = round(dpp * projects.retention_pct / 100, 2)` (atau input manual), simpan ke `project_invoices.retention_amount`, kirim ke `ti_post_journal` saat release, dan sediakan task `release_retention` (mis. saat proyek `Selesai`/BAST) yang memposting pembalikan piutang retensi.

## Finding PR-02 — Dua jalur inspeksi aktif yang tidak setara (subcon.progressCRD vs subconCRD) → approve di jalur lama tidak menghitung ulang nilai prestasi
- **Severity:** HIGH
- **File:Baris:**
  - `php-crud/subcon.progressCRD.php:212-238` (`approve_inspection`) hanya `UPDATE subcon_inspections SET status=...` — tidak memanggil `sc_recompute_progress`
  - `php-crud/subconCRD.php:1157-1180` (`approve_inspection` versi lengkap) memanggil `sc_recompute_progress($db,$c,$pid,true)` sehingga nilai prestasi (gross) dihitung dari qty LOLOS
  - `js/subcon.progress.js:56` memakai `php-crud/subcon.progressCRD.php`; `js/subcon.js:248` memakai `subconCRD.php` — keduanya menampilkan tabel inspeksi yang sama
- **Bukti:** `rg -n "sc_recompute_progress" php-crud/subcon.progressCRD.php` → tidak ada hasil.
- **Dampak:** Jika inspeksi disetujui lewat modul `subcon.progress`, `subcon_progress.gross_amount/net_payable/retention_amount` tetap berdasarkan qty KLAIM, bukan qty lolos → potensi over-tagih dan retensi berlebih; inkonsisten dengan `sc_accepted_map` (`subconCRD.php:192-203`) yang hanya menghitung inspeksi `APPROVED`.
- **Rekomendasi:** Jadikan satu endpoint saja untuk approve inspeksi, atau panggil `sc_recompute_progress` juga di `subcon.progressCRD.approve_inspection`; idealnya `subcon.progressCRD` hanya untuk baca/daftar.

## Finding PR-03 — `subcon.progressCRD.approve_inspection` mengizinkan REJECTED/CANCELLED tapi tidak memulihkan nilai prestasi; juga tidak memvalidasi pecahan qty (passed+rejected+rework ≤ inspected)
- **Severity:** MEDIUM
- **File:Baris:** `php-crud/subcon.progressCRD.php:212-238` (status map REJECTED/CANCELLED tanpa recompute), `:128-154` (validasi hanya `approved_qty + qty_inspected > contract_qty`, tidak ada cek `passed+rejected+rework <= inspected` seperti di `subconCRD.php:1122-1126`).
- **Dampak:** Inspeksi yang di-REJECT lewat modul ini tetap terhitung di `sc_accepted_map`? (Tidak — hanya APPROVED yang dihitung, jadi aman untuk nilai, tapi status REJECTED tidak memicu recompute ke dasar klaim seperti `cancel_inspection` di `subconCRD.php:1201`). Qty bisa tidak seimbang (passed > inspected) tanpa error.
- **Rekomendasi:** Samakan validasi pecahan qty dengan `subconCRD.save_inspection`; saat REJECT/CANCEL, jalankan `sc_recompute_progress(..., false)`.

## Finding PR-04 — Penomoran inspeksi di `subcon.progressCRD` memakai `mt_rand` (tabrakan & tidak urut), bukan `CreateRefNoDb`
- **Severity:** MEDIUM
- **File:Baris:** `php-crud/subcon.progressCRD.php:156` — `'INS-' . date('Ymd') . '-' . str_pad(mt_rand(1,9999),...)`. Bandingkan `subconCRD.php:1143` yang memakai `CreateRefNo('subcon_inspections','inspection_no','INS')` dan `function.all.php:923` `CreateRefNoDb` (lewat koneksi PDO yang sama, menghindari race).
- **Dampak:** Potensi duplikat `inspection_no` (kolom `UNIQUE` di DDL `database/subcontract_management_ddl.sql:248`) → insert gagal saat dua user bersamaan; nomor tidak berurutan per tanggal.
- **Rekomendasi:** Ganti dengan `CreateRefNoDb($db, 'subcon_inspections', 'inspection_no', 'INS')` dalam transaksi yang sama.

## Finding PR-05 — Modul invoice subkon (`subcon.invoiceCRD.php`) adalah jalur paralel yang memotong alur prestasi (subconCRD)
- **Severity:** HIGH
- **File:Baris:**
  - `subcon.invoiceCRD.php:285-289` — hanya cek 1 invoice per `progress_id` (bagus), tapi `save_invoice` mengizinkan `total_amount` bebas dari user (`js/subcon.invoice.js:302,334,355`), tidak dibandingkan dengan `net_payable` prestasi
  - `subcon.invoiceCRD.php:374-402` (`approve_invoice`) — jurnal `SUBCON_INVOICE` diposting dengan `netAmt = total_amount - retention` di mana `retention_amount` diambil dari JOIN `subcon_progress` (bukan dari invoice), dan `subcon_invoices` tidak punya kolom `retention_amount` (`subcon_invoice.sql:7-29` tidak memuatnya; `retention_amount` di `sql/2026-11-12...:60` itu milik tabel certificates)
  - `subconCRD.php` juga punya alur `save_payment` (DP/PROGRESS/RETENSI) sendiri → dua sistem pembayaran subkon yang bisa double-count
- **Bukti:** `rg -n "retention_amount" subcon_invoice.sql` → tidak ada; `list_progress` mengembalikan `unpaid_amount = net_payable - paid` (dari `subcon_invoice_payments`), sementara `subconCRD` menghitung `paid_amount` dari `subcon_payments` — dua tabel pembayaran berbeda (`subcon_payments` vs `subcon_invoice_payments`).
- **Dampak:** Double-counting pembayaran/retensi sangat mungkin: satu prestasi bisa dibayar lewat `subconCRD.save_payment` (PROGRESS/RETENSI) DAN lewat `subcon.invoiceCRD.save_payment`; retensi bisa dilepas dua kali (sekali via `pay_type='RETENSI'` di subconCRD, sekali via invoice); tidak ada cek silang antar dua tabel.
- **Rekomendasi:** Nonaktifkan salah satu jalur (disarankan: pakai `subconCRD` saja karena sudah terintegrasi SPK→prestasi→jurnal→retensi dengan `sc_totals`), atau tambahkan validasi silang: `save_payment` di invoiceCRD wajib cek tidak ada `subcon_payments` aktif untuk progress yang sama, dan sebaliknya.

## Finding PR-06 — Rule jurnal `SUBCON_INVOICE`, `SUBCON_INVOICE_PAY`, `SUBCON_RETENTION_LIAB` tidak terdaftar di fiscal_config (seed SQL)
- **Severity:** MEDIUM
- **File:Baris:** `subcon.sql:142-149` hanya mendaftarkan `SUBCON_WORK/PPN/PPH/RETENTION/DP_RECOVERY/PAY_DP/PAY/PAY_RET`; `sql/2026-11-23.fin_fa_patch_batch2.sql:15-26` mendaftarkan `PROJECT_RETENTION` & `SUBCON_RETENTION_LIAB` dengan akun `LIKE '1%'`/`'2%' LIMIT 1` (akun pertama yang ketemu — bisa salah akun); tidak ada seed untuk `SUBCON_INVOICE` & `SUBCON_INVOICE_PAY` yang dipakai `subcon.invoiceCRD.php:398,528`.
- **Dampak:** `AutoPostJournal` akan gagal ("Rule posting tidak ditemukan") bila rule belum ada → `approve_invoice`/`save_payment` di modul invoice subkon gagal total; bila `SUBCON_RETENTION_LIAB` terdaftar dengan akun generik `2xxx` pertama, posting retensi bisa salah akun (harusnya 2120 Hutang Retensi).
- **Rekomendasi:** Daftarkan rule eksplisit mengarah ke COA yang benar (2120 untuk retensi subkon; hutang subkon 2110 untuk invoice), jangan `LIKE ... LIMIT 1`.

## Finding PR-07 — `project.invoiceCRD.save_invoice` ada blok validasi kontrak yang mati (variabel `$projectId` tidak terdefinisi) + double-check yang bisa membingungkan
- **Severity:** MEDIUM
- **File:Baris:** `php-crud/project.invoiceCRD.php:484-499` — memakai `$projectId` (tidak pernah di-set; yang ada `$prj`), sehingga query `WHERE project_id = :project_id` dengan `bind` implisit `null`/error, dan blok `if (($totalInvoiced + $total) > $contractAmount)` berpotensi melempar exception generik. Validasi resmi sebenarnya sudah ada di baris 473-480 (berdasarkan `dpp_amount`).
- **Dampak:** Kode mati/mati-suri; bila tidak error (mis. `$projectId` null → query mengembalikan semua invoice?), bisa salah blok. Duplikasi logika validasi menimbulkan inkonsistensi.
- **Rekomendasi:** Hapus blok 483-499 atau perbaiki variabelnya; cukup satu validasi (baris 473-480).

## Finding PR-08 — RBAC: `subcon.invoiceCRD.php` tidak terdaftar di `$endpointAliases` user.valid.php
- **Severity:** MEDIUM
- **File:Baris:** `php-func/user.valid.php:138-154` — alias hanya untuk `subconCRD.php` dan `subcon.progressCRD.php`; tidak ada `subcon.invoiceCRD.php`. Endpoint ini jatuh ke fallback nama file (`subcon.invoiceCRD.php` → clean `subcon.invoice.php`) yang mungkin tidak ada di `m_form_name` → user sah bisa mendapat 403 meski punya akses menu subkon.
- **Dampak:** Kontrak RBAC tidak konsisten; bisa juga sebaliknya bila `subcon.invoice.php` kebetulan terdaftar sebagai form lain.
- **Rekomendasi:** Tambahkan `'subcon.invoiceCRD.php' => array('subcon.invoice.php', 'subcon.php')` dan pastikan `m_form_name` memuat `subcon.invoice.php`.

## Finding PR-09 — Progress proyek: klaim tidak bisa turun tanpa klaim baru, tapi tidak ada mekanisme koreksi/approval untuk menurunkan progress (revisi)
- **Severity:** LOW (by design, tapi perlu dicatat)
- **File:Baris:** `php-crud/project.progressCRD.php:292-294` (klaim harus > progress berjalan), `:369-371` (verifikasi juga cek > progress berjalan). Tidak ada task untuk menurunkan `projects.progress` mis. saat ada koreksi BAST/opname.
- **Dampak:** Bila progress terverifikasi salah (mis. 100% padahal belum), tidak bisa dikoreksi tanpa manipulasi DB; memengaruhi `release_status` invoice (baris 398) dan CPI.
- **Rekomendasi:** Tambahkan task `correct_progress` level tinggi (4) dengan alasan wajib, yang menurunkan `projects.progress` dan me-reverse jurnal/termin terkait bila ada.

## Finding PR-10 — SPK `Selesai` mengharuskan gross = contract_value, tapi retensi dilepas via `pay_type='RETENSI'` tanpa dokumen BAST/serah terima
- **Severity:** MEDIUM
- **File:Baris:** `php-crud/subconCRD.php:770-776` (`change_status` ke `Selesai` cek gross 100% & dp_balance 0), `:1245-1248` (`save_payment` type RETENSI hanya cek `c.status === 'Selesai'` dan `retention_balance` — tidak ada referensi dokumen BAST/serah terima, tidak ada field tersendiri, hanya `reference_no`/`notes` bebas).
- **Dampak:** Pelepasan retensi subkon tidak terikat pada bukti serah terima akhir yang bisa diaudit (tidak ada tabel BAST); berpotensi pelepasan dini.
- **Rekomendasi:** Tambah entitas BAST/serah-terima (mis. `subcon_handover`) yang menjadi prasyarat `Selesai`, dan `save_payment` RETENSI wajib mengacu `handover_id`.

## Finding PR-11 — DDL tidak konsisten antar file migrasi untuk `subcon_inspections` (kolom & FK berbeda)
- **Severity:** MEDIUM
- **File:Baris:**
  - `sql/2026-11-12.subcon_and_leftover_upgrade.sql:27-48` — tabel lama: `spk_id`, `progress_id ... ON DELETE SET NULL`, `status CHECK ('DRAFT','PASSED','PARTIAL','REJECTED')`, `subcon_inspection_items` pakai `spk_work_item_id`, `CHECK (qty_passed + qty_rejected <= qty_claimed + 0.001)`
  - `database/subcontract_management_ddl.sql:246-253, 267-` — tabel baru: `inspection_no UNIQUE`, `progress_id ... ON DELETE RESTRICT`, `status CHECK ('DRAFT','APPROVED','REJECTED','CANCELLED')`, items pakai `progress_qty_item_id`
  - `subcon.progressCRD.php` mengasumsikan skema baru (kolom `inspection_no`, `result`, `qty_rework`); bila DB masih skema lama (migrasi 2026-11-12 yang jalan duluan karena `CREATE TABLE IF NOT EXISTS`), query akan error.
- **Dampak:** Tergantung urutan migrasi, modul bisa rusak (kolom tidak ada) — komentar di `sql/2026-11-12...:121` mengakui `idx_subcon_inspections_spk` dihapus karena tabel hasil clone tidak punya `spk_id`.
- **Rekomendasi:** Satu sumber kebenaran DDL; migrasi harus `ALTER TABLE` menambah kolom yang kurang, bukan `CREATE IF NOT EXISTS` yang diam bila tabel lama sudah ada.

## Finding PR-12 — Progress proyek tidak mengunci/validasi total invoice terhadap progress terverifikasi
- **Severity:** MEDIUM
- **File:Baris:** `php-crud/project.progressCRD.php:397-399` saat verifikasi hanya `UPDATE project_invoices SET release_status='released' ... WHERE release_status='draft'` (semua draft jadi released — ini yang dicatat GAP-07 di WIP, tapi arahnya terbalik: pelepasan massal semua draft, bukan pelepasan sesuai progres). `project.invoiceCRD.save_invoice` (baris 473-480) hanya cek total DPP ≤ contract_value, tidak cek terhadap `projects.progress` terverifikasi.
- **Dampak:** Termin bisa ditagih 100% walau progress baru 40% (over-billing ke klien); sebaliknya pelepasan draft saat verifikasi bisa menerbitkan tagihan yang belum saatnya.
- **Rekomendasi:** Validasi `SUM(dpp released) <= contract_value * progress/100` (atau mapping termin eksplisit ke milestone), dan ubah perilaku `verify` agar tidak auto-release semua draft.

## Finding PR-13 — Transaksi & integritas: sebagian besar endpoint sudah benar pakai `beginTransaction/FOR UPDATE/commit/rollBack`, tapi `subcon.progressCRD.approve_inspection` tidak dalam transaksi
- **Severity:** LOW
- **File:Baris:** `php-crud/subcon.progressCRD.php:212-238` — `UPDATE subcon_inspections` tanpa `beginTransaction` (bandingkan `save_progress_draft` baris 126-210 yang pakai transaksi). Karena tidak ada recompute/jurnal di situ, risiko rendah, tapi tetap tidak konsisten.
- **Rekomendasi:** Bungkus dalam transaksi seperti task lain.

## Finding PR-14 — `paid_amount` prestasi subkon tidak di-persist, hanya dihitung on-the-fly
- **Severity:** LOW (informational)
- **File:Baris:** `php-crud/subconCRD.php:516` — `paid_amount` = subquery SUM dari `subcon_payments`; tidak ada kolom `paid_amount` di `subcon_progress` (DDL `subcon.sql:69-88` tidak memuatnya) dan tidak ada `UPDATE ... SET paid_amount`. Ini aman dari double-count, tapi saat `cancel_progress` (baris 1033-1038) cek pembayaran mencegah cancel — konsisten.
- **Catatan positif:** `cancel_progress` hanya mengizinkan membatalkan prestasi Disetujui TERAKHIR (`MAX(id)`) — bagus untuk integritas kumulatif.

---

## Ringkasan Positif (yang sudah benar)
- Progress proyek: klaim harus naik & > berjalan (0-100 divalidasi), satu klaim pending per proyek, self-verify diblok, bukti wajib, hard-block klaim 100% tanpa material, snapshot CPI saat verifikasi, `projects.progress` hanya diubah di `verify`.
- Subkon: `cum_pct` tidak boleh turun (`subconCRD.php:906`) & tidak >100 (`:905`); qty klaim ≤ sisa kontrak (`:890-892`); inspeksi lengkap (semua baris klaim harus diisi, pecahan qty seimbang `:1122-1130`); approve prestasi cek progres sebelumnya tidak berubah (`:1000`); DP recovery full saat cum 100% (`sc_calc` baris 165); retensi subkon dihitung otomatis `gross * retention_pct` dan dijurnal saat `approve_progress` (`SUBCON_RETENTION`, Dr 2110/Cr 2120); pelepasan retensi hanya saat SPK `Selesai` dan ≤ `retention_balance`.
- Jurnal: `AutoPostJournal` cek rule aktif, periode akuntansi terbuka, `reference_type` terdaftar, dan modul memanggilnya dalam transaksi yang sama (gagal posting = rollback).
- RBAC: semua CRD yang diaudit memanggil `user.valid.php` dan cek `FormAccess` per task (level 1-4).

## Prioritas Perbaikan
1. **PR-01** — Retensi klien belum jalan sama sekali (tagihan & jurnal & pelepasan).
2. **PR-05** — Dua jalur pembayaran subkon berpotensi double-count (subconCRD vs subcon.invoiceCRD).
3. **PR-02** — Dua jalur approve inspeksi tidak setara (subcon.progressCRD tidak recompute nilai prestasi).
4. **PR-06** — Rule jurnal invoice subkon tidak terdaftar/diisi dengan benar.
5. **PR-12** — Tidak ada kontrol tagihan vs progress terverifikasi (over-billing klien).
6. **PR-10/PR-11/PR-08/PR-04/PR-07/PR-03/PR-13/PR-09** — hardening & konsistensi.
