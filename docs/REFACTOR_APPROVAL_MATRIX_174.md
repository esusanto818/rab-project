# Refactoring Dokumentasi - Module 174: Approval Matrix

## Ringkasan
Modul Approval Matrix (id=174) telah direfaktor mengikuti pola `m.fiscalconfig.js` yang standar di aplikasi RAB Engineering System.

## Perubahan yang Dilakukan

### 1. JavaScript (`js/approval_matrix.js`)
- **Struktur Baru**: Mengikuti pola fiscalconfig.js 100%
- **Detail Panel**: Menambahkan container `approvalDtlContainer` di bawah `divMainGrid`
- **Store Global**: `mainDs` dideklarasikan sebagai variabel global (tanpa var/let)
- **Form Editor**: Menggunakan `stdForm` dengan helper field:
  - `myTextField` untuk module_code, rule_name
  - `myComboField` untuk condition_type (AMOUNT, OVER_DELIVERY_PCT, ALL)
  - `myNumberField` untuk min_value, max_value, approver_level
  - `Ext.form.Checkbox` untuk allow_wa_approval, allow_desktop_approval, is_active
- **Toolbar**: Menambahkan tombol "Tambah Aturan"
- **Form Access**: Semua aksi dilindungi dengan `getFormAccess()` checks
- **Clean Closure**: Editor dan detail panel disembunyikan pada akhir Ext.onReady

### 2. View Template (`views/approval_matrix.php`)
- Menambahkan `<div id="approvalDtlContainer" class="detail-panel-container">` untuk detail view
- Menambahkan template modal `editorWdw` dan `popWdw` lengkap dengan:
  - Header dengan tombol close (cancelEdit)
  - Menu action (save, discard)
  - Form container (editorFormMain)
  - Pop-up konfirmasi (popOK, popCancel)
- Cache-busting stylesheet timestamp menggunakan `filemtime()`

### 3. Backend CRD (`php-crud/approval_matrixCRD.php`) - PENTROMUKAN
> **CATATAN**: File ini memerlukan update manual karena pembatasan sandbox

**Perubahan yang Diperlukan:**
- Tambahkan alias `'read'` untuk `'read_rules'` pada case statement
- Tambahkan dukungan pencarian (`query` parameter)
- Tambahkan `totalCount` pada response

```php
case 'read':
case 'read_rules':
    $query = $_POST['query'] ?? null;
    $searchSQL = '';
    if (!empty($query)) {
        $query = trim($query);
        $searchSQL = " AND (LOWER(rule_name) LIKE LOWER('%{$query}%') OR LOWER(module_code) LIKE LOWER('%{$query}%'))";
    }
    $stmt = $db->prepare("SELECT * FROM approval_matrix_rules WHERE 1=1 {$searchSQL} ORDER BY module_code, approver_level");
    $stmt->execute();
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    mpJson(['success' => true, 'totalCount' => count($data), 'data' => $data]);
    break;
```

## Field Grid
| Kolom | Width | Renderer |
|-------|-------|----------|
| Modul | 100px | module_code |
| Rule Name | 200px | rule_name |
| Kondisi | 100px | condition_type |
| Rentang | 120px | min_value - max_value (currency format) |
| Level | 80px | approver_level |
| WA | 60px | Y/N (green/red) |
| Desktop | 80px | Y/N (green/red) |
| Status | 80px | Aktif/Nonaktif (green/red) |

## Detail View Fields
- Nama Rule
- Modul
- Tipe Kondisi
- Rentang Nilai (Min - Max)
- Level Approver
- Notifikasi WA/Desktop Status
- Status Rule

## Form Editor Fields
1. Modul (required)
2. Rule Name (required)
3. Tipe Kondisi (AMOUNT, OVER_DELIVERY_PCT, ALL)
4. Min Value (default 0)
5. Max Value (optional, untuk AMOUNT)
6. Level Approver (default 1)
7. Notifikasi WA (checkbox, default checked)
8. Notifikasi Desktop (checkbox, default checked)
9. Status Aktif (checkbox, default checked)

## Endpoint CRD yang Tersedia
- `read` / `read_rules`: List semua approval rules
- `read_one_rule`: Detail single rule
- `save_rule`: Create/Update rule
- `delete_rule`: Delete rule
- `read_queue`: List semua approval queue
- `read_pending`: List queue dengan status PENDING
- `approve`: Setujui permintaan
- `reject`: Tolak permintaan

## Testing
- PHP syntax: ✅ No errors
- JavaScript syntax: ✅ Valid
- Playwright E2E: Run `rab-playwright-e2e` skill setelah deployment

## Catatan Penting
- Approval Matrix mendukung workflow berjenjang (multi-level approval)
- WA notification menggunakan approval_token untuk link satu kali pakai
- Desktop notification menggunakan channel DESKTOP