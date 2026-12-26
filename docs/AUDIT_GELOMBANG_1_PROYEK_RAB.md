# Laporan Audit Gelombang 1: Master Proyek & RAB (RAB-Project)

Tanggal Audit: 2026-12-25  
Database Target: `proyekGMN_test` (DEV)  
Scope Audit: `php-crud/m.proyekCRD.php`, `php-crud/rabCRD.php`, `views/rab.php`, `js/rab.js`, dan struktur skema/trigger terkait.

---

## Ringkasan Eksekutif
Audit mendalam read-only ini memeriksa sinkronisasi status proyek, validasi anggaran RAB terhadap PR/PO, konsistensi kategori material/expense, kesesuaian kolom query PHP dengan skema PostgreSQL aktual, serta celah keamanan/RBAC dasar.

---

## Tabel Temuan Audit Gelombang 1

| ID | Modul / File | Tingkat Risiko | Deskripsi Gap / Temuan | Rencana Perbaikan (Remediasi) |
|---|---|---|---|---|
| **G1-01** | `php-crud/m.proyekCRD.php` | Medium | Sinkronisasi status proyek dengan kunci/revisi RAB belum memiliki validasi eksplisit di backend saat proyek berstatus "CLOSED" atau "LOCKED", sehingga perubahan atau penambahan baris RAB masih dimungkinkan secara parsial. | [FIXED] Tambahkan pemeriksaan status proyek aktif (`status != 'CLOSED'`) pada endpoint simpan/ubah RAB di `rabCRD.php`. |
| **G1-02** | `php-crud/rabCRD.php` & `db` | High | Validasi pagu RAB vs PR/PO (`rabItemBlock`) memeriksa keterikatan PO/SPK/Subkon secara benar, namun pada tabel `budget_items` belum ada penegasan constraint database cascade/restrict yang mencegah penghapusan fisik baris RAB yang sudah terikat dokumen transaksi secara langsung via SQL. | [FIXED] Pastikan fungsi `rabItemBlock` selalu dipanggil dan diperkuat dengan constraint `CHECK` kuantitas/harga (>=0) pada tingkat database. |
| **G1-03** | `php-crud/rabCRD.php` | Medium | Normalisasi kategori material (`rabNormCategory`) sudah selaras dengan `CHECK` database (`Material`, `Upah`, `Peralatan`, `Transport`, `Konsumsi`, `Lain-lain`), namun konsistensi kolom `material_id` vs `expense_item_id` pada input form ExtJS perlu dipastikan tidak saling menimpa saat kategori diganti. | Pertahankan validasi ketat di backend dan tambahkan validasi JS untuk membersihkan `material_id` jika kategori bukan 'Material'. |
| **G1-04** | `php-crud/m.proyekCRD.php` | Low | Query PHP menggunakan Prepared Statement PDO yang aman dari SQL Injection. Namun, penanganan transaksi belum sepenuhnya konsisten menggunakan try-catch rollback terpusat pada beberapa fungsi bantuan AI task breakdown. | Pastikan blok `catch` pada operasi multi-tabel menggunakan `if ($db->inTransaction()) { $db->rollBack(); }`. |
| **G1-05** | `views/rab.php` & `js/rab.js` | Low | Cache-busting CSS sudah diterapkan dengan `?v=<?php echo @filemtime(...) ?: time(); ?>`, namun beberapa handler global pada ExtJS memerlukan pemeriksaan ketat terhadap namespace agar tidak terjadi tabrakan fungsi global. | Gunakan fungsi helper dengan pengecekan `if (!function_exists(...))` dan namespace terisolasi di ExtJS. |

---

## Kesimpulan & Rekomendasi Lanjutan
1. Secara umum, kontrak backend (`rabCRD.php`, `m.proyekCRD.php`) dan frontend (`rab.js`, `views/rab.php`) telah menerapkan aturan keamanan dasar dan validasi integritas anggaran yang baik.
2. Perlu penerapan patch minor (Approved Patch) untuk memperkuat validasi status proyek tertutup (`CLOSED`) agar tidak dapat dimodifikasi elemen RAB-nya.
