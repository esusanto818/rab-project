# FAKTA KODE: ppn.backfill
_(otomatis; jangan edit. Sumber: php-crud/ppn.backfillCRD.php, 165 baris)_

## File terkait
- backend: `php-crud/ppn.backfillCRD.php`

## Action/task yang tersedia
`preview`, `run`

## Tabel DITULIS (verb@baris)
- `project_invoices`: UPDATE@135
- `projects`: UPDATE@136

## Tabel DIBACA saja
`journal_entries`

## Autoposting / stok
- rule_code terlihat: `PROJECT_INVOICE`
- reference_type: -
- `AutoPostJournal(` @baris 88
- `AutoPostJournal(` @baris 95
- `ReverseJournalByReference(` @baris 140

## Status/literal yang dipakai
-


## Hubungan lintas modul (terdeteksi)
- include/require: -
- sessionStorage antar-halaman: -
- pindah halaman router?id=: -

## Aturan validasi tertulis di kode (pesan error)
- baris 127: Gunakan metode POST.
- baris 128: Kirim confirm=YA untuk menjalankan. Jalankan task=preview dulu.
- baris 133: Tidak ada tagihan yang perlu diperbaiki.

## Transaksi DB
- BEGIN: 1, COMMIT: 1, ROLLBACK: 1
