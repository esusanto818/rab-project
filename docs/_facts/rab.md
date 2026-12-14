# FAKTA KODE: rab
_(otomatis; jangan edit. Sumber: php-crud/rabCRD.php, 750 baris)_

## File terkait
- backend: `php-crud/rabCRD.php`
- js: `js/rab.js`
- js: `js/rab.js`
- view: `views/rab.php`

## Action/task yang tersedia
`get_exchange_rate`, `list_categories`, `list_currencies`, `list_expense_options`, `list_material_sources`, `list_materials`, `list_projects`, `load_rab`, `save_rab`

## Tabel DITULIS (verb@baris)
- `budget_items`: INSERT@628, INSERT@668, UPDATE@665, DELETE@707, DELETE@710, DELETE@719
- `projects`: UPDATE@601

## Tabel DIBACA saja
`clients`, `expense_master`, `expense_usage`, `information_schema`, `m_currency`, `material_out_header`, `material_out_items`, `materials`, `po_items`, `spk_work_items`, `subcon_contracts`, `task_expenses`, `usage`

## Autoposting / stok
- rule_code terlihat: -
- reference_type: -

## Status/literal yang dipakai
`Dibatalkan`, `posted`


## Hubungan lintas modul (terdeteksi)
- include/require: -
- sessionStorage antar-halaman: -
- pindah halaman router?id=: -

## Aturan validasi tertulis di kode (pesan error)
- baris 44: Sumber material tidak valid: 
- baris 59: Kategori RAB tidak valid: 
- baris 555: Harga satuan 
- baris 566: Nilai Kontrak (plafon) proyek belum diisi.
- baris 570: Budget proyek (setara 
- baris 573: Total RAB setara 
- baris 577: Total RAB melebihi Budget proyek. Cadangan baru bisa dipakai setelah proyek Berjalan.
- baris 596: Penambahan RAB yang memakai cadangan wajib diisi alasannya.
- baris 654: Expense ID {$expenseId} tidak ditemukan atau tidak aktif.
- baris 686: Item RAB tidak dapat dihapus karena sudah dipakai transaksi lain: 

## Transaksi DB
- BEGIN: 1, COMMIT: 1, ROLLBACK: 2
