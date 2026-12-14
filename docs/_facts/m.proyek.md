# FAKTA KODE: m.proyek
_(otomatis; jangan edit. Sumber: php-crud/m.proyekCRD.php, 1773 baris)_

## File terkait
- backend: `php-crud/m.proyekCRD.php`
- js: `js/m.proyek.js`
- view: `views/m.proyek.php`

## Action/task yang tersedia
`ai_generate_tasks`, `auto_invoice`, `create`, `delete`, `load_task_plan`, `read`, `read_clients`, `read_invoices`, `read_locations`, `read_one`, `read_pics`, `read_tasks`, `resolve_plan`, `save_ai_task_plan`, `update`

## Tabel DITULIS (verb@baris)
- `project_invoices`: INSERT@347, UPDATE@369, UPDATE@1595
- `materials`: INSERT@1401, UPDATE@1428
- `expense_master`: INSERT@1404, UPDATE@1429
- `budget_items`: INSERT@1407, UPDATE@1438, UPDATE@1501, DELETE@1606
- `project_tasks`: INSERT@1509, UPDATE@1518, UPDATE@1524, DELETE@1596
- `task_materials`: INSERT@1513, UPDATE@1531, DELETE@1521, DELETE@1532, DELETE@1594
- `projects`: INSERT@1705, UPDATE@1292, UPDATE@1721, DELETE@1762

## Tabel DIBACA saja
`clients`, `information_schema`, `journal_entries`, `m_employee`, `m_location`, `material_out_header`, `material_out_items`, `po_items`, `project_payment_items`, `purchase_orders`, `spk_task_expenses`, `spk_task_materials`, `spk_tasks`, `spk_work_items`, `subcon_contract_tasks`, `subcon_contracts`, `task_expenses`

## Autoposting / stok
- rule_code terlihat: `PROJECT_INVOICE`
- reference_type: -
- `AutoPostJournal(` @baris 143
- `AutoPostJournal(` @baris 149
- `ReverseJournalByReference(` @baris 376

## Status/literal yang dipakai
`Berjalan`, `Selesai`, `paid`, `posted`, `released`


## Hubungan lintas modul (terdeteksi)
- include/require: -
- sessionStorage antar-halaman: -
- pindah halaman router?id=: -

## Aturan validasi tertulis di kode (pesan error)
- baris 134: Gagal terhubung ke Gemini API: {$lastErrorMsg}
- baris 147: Gagal posting jurnal penagihan: 
- baris 153: Gagal posting jurnal PPN Keluaran: 
- baris 203: Proyek tidak ditemukan.
- baris 205: Nilai Kontrak (Plafon) proyek belum diisi, tagihan tidak dapat dihitung.
- baris 212: Breakdown task proyek belum ada. Jalankan ANALISIS & BAGI TASK (AI) terlebih dahulu.
- baris 332: Data tagihan proyek berubah saat diproses, silakan ulangi.
- baris 339: CreateRefNo() tidak tersedia.
- baris 413: Kategori biaya RAB tidak valid: 
- baris 883: Data proyek tidak ditemukan.
- baris 989: ID Proyek tidak valid.
- baris 1011: ID Proyek tidak valid.
- baris 1014: Proyek tidak ditemukan.
- baris 1102: AI gagal menghasilkan rencana Task dan material yang valid.
- baris 1114: Nama Task ke-
- baris 1116: Tanggal Task 
- baris 1159: Proyek tidak valid.
- baris 1161: Proyek tidak ditemukan.
- baris 1235: Data draft tidak valid.
- baris 1237: Proyek tidak ditemukan.
- baris 1267: Data rencana Task tidak lengkap.
- baris 1270: Format rencana Task tidak valid. Minimal satu Task.
- baris 1272: Kolom harga min master (materials.estimated_price_min / expense_master.default_price_min) belum ada. Jalankan migrasi sql/2026-11-06.budget_items_price_range.sq
- baris 1274: Proyek tidak ditemukan.
- baris 1285: Data edit tidak lengkap (daftar task asal kosong). Tutup jendela lalu buka ulang EDIT TASK & MATERIAL.
- baris 1307: Task yang sama muncul dua kali pada draft.
- baris 1340: {$label} pada Task \
- baris 1346: Harga {$label} \
- baris 1372: Hasil AI cocok dengan task yang sudah tersimpan. Hak ubah (level 3) diperlukan agar task lama tidak tertimpa.
- baris 1455: Gagal membuat material baru 
- baris 1470: Gagal membuat biaya baru 
- baris 1483: Gagal memasukkan 
- baris 1494: Total RAB Rp 
- baris 1545: Gagal mendapatkan ID Task baru.
- baris 1670: {$lbl} harus antara 0 - 100%.
- baris 1680: Nama Proyek wajib diisi.
- baris 1682: Status proyek tidak valid.
- baris 1684: Progress harus antara 0-100.
- baris 1692: Set progress manual hanya untuk admin (akses 4). Gunakan modul Project Progress untuk klaim & verifikasi progress.
- baris 1700: Tanggal Selesai tidak boleh sebelum Tanggal Mulai.
- baris 1719: ID proyek tidak valid.
- baris 1749: ID proyek tidak valid.
- baris 1759: Proyek ini tidak bisa dihapus karena sudah punya transaksi terkait.

## Transaksi DB
- BEGIN: 2, COMMIT: 2, ROLLBACK: 2
