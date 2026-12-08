# Gabungan Laporan Audit Prioritas (AR, AP, Invoice & Jurnal)

## Ringkasan Jumlah Temuan
- **Critical**: 3
- **High**: 2
- **Medium**: 9
- **Other**: 4

---

### [CRITICAL] *(Sumber: AR_AP_SECURITY_AUDIT.md)*
# AR/AP Security Audit

## Ringkasan Temuan (Final)

### **Total Finding: 10**
- **Critical**: 2 (SQL Injection)
- **High**: 1 (IDOR)
- **Medium**: 7 (Mass Assignment, Error Handling, Debug Output)

---

## Temuan yang Benar

### [CRITICAL] *(Sumber: AR_AP_SECURITY_AUDIT.md)*
### Finding ID: SQLI-001
- **Severity**: Critical
- **File**: `php-crud/invoiceCRD.php`
- **Baris**: 263-264
- **Bukti**:
  ```php
  $db->query("DELETE FROM proyekoice_items WHERE proyekoice_id = {$id}");
  $db->query("DELETE FROM proyekoices WHERE id = {$id}");
  ```
- **Dampak**: SQL Injection via `$_POST['id']` (misal: `1 OR 1=1`).
- **Rekomendasi**: Ganti dengan prepared statement.

### [CRITICAL] *(Sumber: AR_AP_SECURITY_AUDIT.md)*
### Finding ID: SQLI-002
- **Severity**: Critical
- **File**: `php-crud/subcon.invoiceCRD.php`
- **Baris**: 307
- **Bukti**:
  ```php
  $invNo = $db->query("SELECT invoice_no FROM subcon_invoices WHERE id = {$id}")->fetchColumn();
  ```
- **Dampak**: SQL Injection via `$_POST['id']`.
- **Rekomendasi**: Gunakan prepared statement.

### [HIGH] *(Sumber: AR_AP_DEEP_AUDIT_FINDINGS.md)*
- **Finding ID**: GAP-AP-01
  **Severity**: High
  **File**: /home/myadmin/proyekgmn-dev/js/supplier.payment.js
  **Line**: 371
  **Evidence**: Frontend mengirim `task: 'read_detail'`, sedangkan backend `supplier.paymentCRD.php` hanya mendefinisikan `case 'read_payment_detail'`.
  **Impact**: Detail alokasi invoice (grid bawah) pada panel detail pembayaran supplier tidak akan pernah muncul (stuck "Memuat detail alokasi...").
  **Recommendation**: Selaraskan nama task menjadi `read_payment_detail` di kedua sisi.

### [HIGH] *(Sumber: AR_AP_SECURITY_AUDIT.md)*
### Finding ID: IDOR-001
- **Severity**: High
- **File**: `php-crud/supplier.paymentCRD.php`
- **Baris**: 717-719
- **Bukti**:
  ```php
  $in = SpInList($ids, 'l', $params);
  $st = $db->prepare("SELECT id FROM purchase_invoice_hdr WHERE id IN ($in) ORDER BY id FOR UPDATE");
  ```
- **Dampak**: User dapat mengunci invoice supplier lain.
- **Rekomendasi**: Tambahkan validasi `supplier_id` di `SpValidateAllocations()`.

### [MEDIUM] *(Sumber: AR_AP_DEEP_AUDIT_FINDINGS.md)*
- **Finding ID**: GAP-AR-01
  **Severity**: Medium
  **File**: /home/myadmin/proyekgmn-dev/js/project.invoice.js
  **Line**: 400-560
  **Evidence**: Backend `project.invoiceCRD.php` mendukung rule `PROJECT_RETENTION` dan kolom `retention_pct`/`retention_amount`, namun frontend `project.invoice.js` tidak memiliki input atau display untuk nilai retensi tersebut saat create/edit.
  **Impact**: User tidak dapat mengelola potongan retensi klien secara transparan di modul Invoice Proyek, yang dapat menyebabkan ketidaksesuaian nilai piutang bersih.
  **Recommendation**: Tambahkan field `retention_pct` di Form Editor invoice dan tampilkan `retention_amount` di panel detail.

### [MEDIUM] *(Sumber: AR_AP_DEEP_AUDIT_FINDINGS.md)*
- **Finding ID**: GAP-GEN-01
  **Severity**: Medium
  **File**: /home/myadmin/proyekgmn-dev/php-crud/subcon.invoiceCRD.php, /home/myadmin/proyekgmn-dev/php-crud/project.invoiceCRD.php
  **Line**: 310, 512 (subcon); 517 (project)
  **Evidence**: Penggunaan fungsi legacy `CreateRefNo()` yang tidak menggunakan advisory lock di level database, berbeda dengan `CreateRefNoDb()` yang lebih aman terhadap race condition.
  **Impact**: Potensi nomor dokumen ganda (unique constraint violation) jika dua user menyimpan transaksi di waktu yang bersamaan.
  **Recommendation**: Migrasi ke `CreateRefNoDb($db, ...)` yang menggunakan advisory lock.

### [MEDIUM] *(Sumber: AR_AP_DEEP_AUDIT_FINDINGS.md)*
- **Finding ID**: GAP-RBAC-01
  **Severity**: Medium
  **File**: /home/myadmin/proyekgmn-dev/php-func/user.valid.php
  **Line**: 138-154
  **Evidence**: Endpoint `subcon.invoiceCRD.php` tidak terdaftar dalam `$endpointAliases`.
  **Impact**: Validasi `FormAccess` bisa meleset jika user mengakses endpoint ini secara direct AJAX tanpa menyertakan `menu_id`, karena fallback akan meminjam akses dari menu terakhir yang dibuka.
  **Recommendation**: Tambahkan pemetaan `'subcon.invoiceCRD.php' => array('subcon.invoice.php')` ke dalam `$endpointAliases`.

### [MEDIUM] *(Sumber: AR_AP_SECURITY_AUDIT.md)*
### Finding ID: SQLI-003
- **Severity**: Medium
- **File**: `php-class/crudClass.php`
- **Baris**: 166-167
- **Bukti**:
  ```php
  $sql = "UPDATE {$table} SET {$fields} WHERE {$where}";
  ```
- **Dampak**: `$where` diinterpolasi langsung ke SQL.
- **Rekomendasi**: Gunakan `prepare()` untuk `$where` jika berasal dari input user.

### [MEDIUM] *(Sumber: AR_AP_SECURITY_AUDIT.md)*
### Finding ID: MASS-001
- **Severity**: Medium
- **File**: `php-crud/project.paymentCRD.php`
- **Baris**: 103
- **Dampak**: Field sensitif `risk_level` dapat diubah via input.
- **Rekomendasi**: Validasi di `user.valid.php`.

### [MEDIUM] *(Sumber: AR_AP_SECURITY_AUDIT.md)*
### Finding ID: MASS-002
- **Severity**: Medium
- **File**: `php-crud/project.paymentCRD.php`
- **Baris**: 627-637
- **Bukti**:
  ```php
  $items = json_decode($_POST['items'] ?? '[]', true);
  ```
- **Dampak**: `$_POST['items']` diterima tanpa validasi struktur.
- **Rekomendasi**: Validasi struktur JSON di `SpNormalizeItems()` dan tambahkan validasi `client_id` vs `invoice_id`.

### [MEDIUM] *(Sumber: AR_AP_SECURITY_AUDIT.md)*
### Finding ID: ERROR-001
- **Severity**: Medium
- **File**: `php-crud/supplier.paymentCRD.php`
- **Baris**: 360, 498, 563
- **Bukti**:
  ```php
  echo json_encode(['success' => false, 'message' => $e->getMessage()]);
  ```
- **Dampak**: Pesan error stack trace bocor ke klien.
- **Rekomendasi**: Gunakan pesan generik.

### [MEDIUM] *(Sumber: AR_AP_SECURITY_AUDIT.md)*
### Finding ID: ERROR-002
- **Severity**: Medium
- **File**: `php-crud/purchaseinvoiceCRD.php`
- **Baris**: 628
- **Bukti**:
  ```php
  echo json_encode(['success' => false, 'message' => $e->getMessage()]);
  ```
- **Dampak**: Pesan error stack trace bocor ke klien.
- **Rekomendasi**: Gunakan pesan generik.

### [MEDIUM] *(Sumber: AR_AP_SECURITY_AUDIT.md)*
### Finding ID: DEBUG-001
- **Severity**: Medium
- **File**: `php-func/function.all.php`
- **Baris**: 4
- **Bukti**:
  ```php
  error_reporting(E_ALL & ~E_NOTICE);
  ```
- **Dampak**: Error stack trace bocor ke klien.
- **Rekomendasi**: Gunakan `error_reporting(0)` di produksi atau log error ke file.

---

## Temuan yang Salah (False-PASS)

### [OTHER] *(Sumber: AR_AP_SECURITY_AUDIT.md)*
### CSRF-001
- **Status**: **TERPENUHI**
- **Koreksi**: `app_require_same_origin_post()` sudah ada di `php-func/function.all.php` (baris 47-79).

### [OTHER] *(Sumber: AR_AP_SECURITY_AUDIT.md)*
### BAC-002
- **Status**: **TERPENUHI**
- **Koreksi**: Level-check sudah benar di `project.paymentCRD.php` (baris 179-184).

### [OTHER] *(Sumber: AR_AP_SECURITY_AUDIT.md)*
### XSS-002
- **Status**: **TERPENUHI**
- **Koreksi**: `CellWrap()` dan `json_encode()` aman.

### [OTHER] *(Sumber: AR_AP_SECURITY_AUDIT.md)*
### ERROR-002
- **Status**: **TERPENUHI**
- **Koreksi**: Pesan error sudah dihandle dengan aman.

---

## Rekomendasi Umum
1. **SQL Injection**: Ganti semua interpolasi `$var` ke prepared statement.
2. **IDOR**: Tambahkan validasi `supplier_id` di `SpValidateAllocations()`.
3. **Mass Assignment**: Validasi struktur `$_POST['items']` dan field sensitif.
4. **Error Handling**: Gunakan pesan generik untuk error di `supplier.paymentCRD.php` dan `purchaseinvoiceCRD.php`.
5. **Debug Output**: Gunakan `error_reporting(0)` di produksi.

---

## Status
- **Audit Selesai**: 10 temuan keamanan yang benar.
- **Prioritas Tinggi**: SQL Injection dan IDOR.

**Catatan**: Audit ini hanya membaca kode, tidak melakukan patch. Rekomendasi harus diterapkan oleh developer.
