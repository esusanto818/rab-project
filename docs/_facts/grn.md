# FAKTA KODE: grn
_(otomatis; jangan edit. Sumber: php-crud/grnCRD.php, 701 baris)_

## File terkait
- backend: `php-crud/grnCRD.php`
- js: `js/grn.js`
- js: `js/grn.js`
- view: `views/grn.php`

## Action/task yang tersedia
`approve_grn`, `create`, `delete`, `list_po_open`, `read`, `read_edit`, `read_grn_items`, `read_grn_print`, `read_po_items`, `reject_grn`, `unapprove_grn`, `update`

## Tabel DITULIS (verb@baris)
- `grn_hdr`: INSERT@373, UPDATE@435, UPDATE@471, UPDATE@504, UPDATE@554, DELETE@576
- `grn_dtl`: INSERT@670, DELETE@430, DELETE@573

## Tabel DIBACA saja
`budget_items`, `finance_settings`, `m_currency`, `m_employee`, `m_suppliers`, `m_user_system`, `materials`, `po_items`, `projects`, `purchase_invoice_dtl`, `purchase_orders`, `wh_receiving_dtl`, `wh_receiving_hdr`

## Autoposting / stok
- rule_code terlihat: -
- reference_type: -

## Status/literal yang dipakai
`Disetujui`, `open`, `posted`, `reversed`, `void`


## Hubungan lintas modul (terdeteksi)
- include/require: -
- sessionStorage antar-halaman: -
- pindah halaman router?id=: -

## Aturan validasi tertulis di kode (pesan error)
- baris 280: Data tidak ditemukan
- baris 287: GRN tidak valid
- baris 307: GRN tidak ditemukan
- baris 341: PO belum dipilih
- baris 350: Supplier tidak ditemukan dari PO
- baris 351: Minimal 1 item harus diisi qty diterima
- baris 358: PO tidak ditemukan
- baris 360: GRN hanya dapat dibuat dari PO berstatus 
- baris 399: GRN tidak valid
- baris 408: Supplier belum dipilih
- baris 409: Minimal 1 item harus diisi qty diterima
- baris 416: GRN sudah disetujui (APPROVED), tidak dapat diedit. Batalkan approval terlebih dahulu jika perlu perubahan.
- baris 422: GRN tidak ditemukan
- baris 454: GRN tidak valid
- baris 459: GRN tidak ditemukan
- baris 461: GRN sudah disetujui sebelumnya.
- baris 464: GRN sudah ditolak, tidak dapat disetujui.
- baris 487: GRN tidak valid
- baris 492: GRN tidak ditemukan
- baris 494: GRN sudah ditolak sebelumnya.
- baris 497: GRN sudah disetujui, tidak dapat ditolak. Batalkan approval terlebih dahulu jika perlu perubahan.
- baris 518: GRN tidak valid
- baris 523: GRN tidak ditemukan
- baris 525: GRN belum disetujui, tidak perlu dibatalkan approval-nya.
- baris 536: GRN sudah memiliki WH Receiving, tidak dapat membatalkan approval. Reverse WH Receiving terlebih dahulu.
- baris 547: GRN sudah di-match ke Purchase Invoice, tidak dapat membatalkan approval. Hapus invoice terlebih dahulu.
- baris 566: GRN tidak valid
- baris 584: Task tidak dikenali: 
- baris 603: Plat No. Kendaraan wajib diisi.
- baris 604: Nama Driver wajib diisi.
- baris 607: Plat No. Kendaraan maksimal 20 karakter.
- baris 608: Plat No. Kendaraan hanya boleh huruf, angka, spasi, dan strip (-).
- baris 613: Nama Driver maksimal 100 karakter.
- baris 625: No. DO Supplier wajib diisi.
- baris 629: No. DO Supplier maksimal 100 karakter.
- baris 647: Baris PO tidak ditemukan (po_dtl_id=
- baris 654: Harga PO {$it[
- baris 666: Qty GRN untuk {$it[
- baris 683: Tidak ada baris dengan qty > 0
- baris 699: GRN tidak bisa {$actionLabel} -- sudah ada WH Rcv terkait. Reverse WH Rcv-nya dulu.

## Transaksi DB
- BEGIN: 6, COMMIT: 6, ROLLBACK: 1
