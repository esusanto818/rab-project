# AR/AP Security Audit

## Ringkasan Temuan (Final)

### **Total Finding: 10**
- **Critical**: 2 (SQL Injection)
- **High**: 1 (IDOR)
- **Medium**: 7 (Mass Assignment, Error Handling, Debug Output)

---

## Temuan yang Benar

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

### Finding ID: MASS-001
- **Severity**: Medium
- **File**: `php-crud/project.paymentCRD.php`
- **Baris**: 103
- **Dampak**: Field sensitif `risk_level` dapat diubah via input.
- **Rekomendasi**: Validasi di `user.valid.php`.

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

### CSRF-001
- **Status**: **TERPENUHI**
- **Koreksi**: `app_require_same_origin_post()` sudah ada di `php-func/function.all.php` (baris 47-79).

### BAC-002
- **Status**: **TERPENUHI**
- **Koreksi**: Level-check sudah benar di `project.paymentCRD.php` (baris 179-184).

### XSS-002
- **Status**: **TERPENUHI**
- **Koreksi**: `CellWrap()` dan `json_encode()` aman.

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