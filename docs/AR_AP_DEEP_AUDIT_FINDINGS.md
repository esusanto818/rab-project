- **Finding ID**: GAP-AR-01
  **Severity**: Medium
  **File**: /home/myadmin/proyekgmn-dev/js/project.invoice.js
  **Line**: 400-560
  **Evidence**: Backend `project.invoiceCRD.php` mendukung rule `PROJECT_RETENTION` dan kolom `retention_pct`/`retention_amount`, namun frontend `project.invoice.js` tidak memiliki input atau display untuk nilai retensi tersebut saat create/edit.
  **Impact**: User tidak dapat mengelola potongan retensi klien secara transparan di modul Invoice Proyek, yang dapat menyebabkan ketidaksesuaian nilai piutang bersih.
  **Recommendation**: Tambahkan field `retention_pct` di Form Editor invoice dan tampilkan `retention_amount` di panel detail.

- **Finding ID**: GAP-AP-01
  **Severity**: High
  **File**: /home/myadmin/proyekgmn-dev/js/supplier.payment.js
  **Line**: 371
  **Evidence**: Frontend mengirim `task: 'read_detail'`, sedangkan backend `supplier.paymentCRD.php` hanya mendefinisikan `case 'read_payment_detail'`.
  **Impact**: Detail alokasi invoice (grid bawah) pada panel detail pembayaran supplier tidak akan pernah muncul (stuck "Memuat detail alokasi...").
  **Recommendation**: Selaraskan nama task menjadi `read_payment_detail` di kedua sisi.

- **Finding ID**: GAP-GEN-01
  **Severity**: Medium
  **File**: /home/myadmin/proyekgmn-dev/php-crud/subcon.invoiceCRD.php, /home/myadmin/proyekgmn-dev/php-crud/project.invoiceCRD.php
  **Line**: 310, 512 (subcon); 517 (project)
  **Evidence**: Penggunaan fungsi legacy `CreateRefNo()` yang tidak menggunakan advisory lock di level database, berbeda dengan `CreateRefNoDb()` yang lebih aman terhadap race condition.
  **Impact**: Potensi nomor dokumen ganda (unique constraint violation) jika dua user menyimpan transaksi di waktu yang bersamaan.
  **Recommendation**: Migrasi ke `CreateRefNoDb($db, ...)` yang menggunakan advisory lock.

- **Finding ID**: GAP-RBAC-01
  **Severity**: Medium
  **File**: /home/myadmin/proyekgmn-dev/php-func/user.valid.php
  **Line**: 138-154
  **Evidence**: Endpoint `subcon.invoiceCRD.php` tidak terdaftar dalam `$endpointAliases`.
  **Impact**: Validasi `FormAccess` bisa meleset jika user mengakses endpoint ini secara direct AJAX tanpa menyertakan `menu_id`, karena fallback akan meminjam akses dari menu terakhir yang dibuka.
  **Recommendation**: Tambahkan pemetaan `'subcon.invoiceCRD.php' => array('subcon.invoice.php')` ke dalam `$endpointAliases`.
