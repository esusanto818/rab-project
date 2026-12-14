# FAKTA KODE: settings
_(otomatis; jangan edit. Sumber: php-crud/settingsCRD.php, 371 baris)_

## File terkait
- backend: `php-crud/settingsCRD.php`
- js: `js/settings.js`
- js: `js/settings.js`
- view: `views/settings.php`

## Action/task yang tersedia
`delete_logo`, `load_settings`, `logo`, `save_company`, `save_document`, `save_finance`, `upload_logo`

## Tabel DITULIS (verb@baris)
- `company_profile`: INSERT@187, INSERT@216, INSERT@299
- `finance_settings`: INSERT@257

## Tabel DIBACA saja
`logo_app_updated_at`, `logo_document_updated_at`, `m_currency`, `public`

## Autoposting / stok
- rule_code terlihat: -
- reference_type: -

## Status/literal yang dipakai
-


## Hubungan lintas modul (terdeteksi)
- include/require: -
- sessionStorage antar-halaman: -
- pindah halaman router?id=: -

## Aturan validasi tertulis di kode (pesan error)
- baris 180: Format email tidak valid.
- baris 238: Mata uang dasar wajib dipilih.
- baris 239: Mata uang laporan keuangan wajib dipilih.
- baris 240: Jenis kurs tidak valid.
- baris 241: Dasar kurs laba rugi tidak valid.
- baris 242: Bulan awal tahun fiskal harus 1-12.
- baris 243: Jumlah desimal harus 0-4.
- baris 249: Mata uang dasar tidak dapat diubah. 

## Transaksi DB
- BEGIN: 0, COMMIT: 0, ROLLBACK: 0
