# Fix: Show/Hide API Key Button Implementation

**Tanggal:** 2026-12-16  
**Modul:** AI Provider Settings (id=173)  
**File yang diubah:** `js/ai_provider_settings.js`

## Ringkasan

Memperbaiki implementasi tombol Show/Hide API Key pada form editor AI Provider Settings. Implementasi lama menggunakan SVG overlay yang tidak terlihat di dalam kotak input. Implementasi baru menggunakan komponen native ExtJS 3.4.1 dengan checkbox.

## Permasalahan

Tombol Show/Hide API Key tidak terlihat di dalam kotak input API Key di halaman `router?id=173`. Ikon merah di tepi kanan layar adalah overlay ekstensi browser, bukan bagian dari aplikasi.

## Solusi

 Mengganti implementasi dengan:

1. **ExtJS 3.4.1 native components:**
   - `fldApiKeyInput` (xtype: 'textfield') dengan `inputType: 'password'`
   - `fldToggleApiKey` (Ext.form.Checkbox) dengan `boxLabel: 'Tampilkan API Key'`
   - Container form untuk menata field secara bertururutan

2. **Toggle handler:**
   - Mengubah `fldApiKeyInput.getEl().dom.type` antara 'password' dan 'text'
   - Checkbox state (`checked`) mengontrol visibility

3. **Reset logic yang konsisten:**
   - `#addData` - reset ke password mode
   - `#editData` - reset ke password mode
   - `#saveEdit` - reset ke password mode  
   - `#discardEdit` (popOK) - reset ke password mode

## Perubahan Kode

### Sebelum (SVG overlay di luar form)

```javascript
var fldApiKey = new myTextField({
    fieldLabel: 'API Key', id: 'api_key', name: 'api_key',
    inputType: 'password', allowBlank: true, emptyText: 'Kosongkan bila tidak diubah',
    listeners: {
        afterrender: function(f) { addToggleToPasswordField(f.id); },
        destroy: function(f) { resetPasswordVisibility(f.id); }
    }
});
```

### Sesudah (Native ExtJS Checkbox)

```javascript
// API Key field with Toggle Checkbox using native ExtJS 3.4.1
var fldApiKeyInput = new myTextField({
    fieldLabel: 'API Key',
    inputType: 'password',
    name: 'api_key',
    id: 'api_key',
    allowBlank: true,
    emptyText: 'Kosongkan bila tidak diubah',
    autoCreate: {
        tag: 'input',
        type: 'password',
        autocomplete: 'new-password',
        'data-lpignore': 'true'
    }
});

// Checkbox to show/hide API Key - placed below the field
var fldToggleApiKey = new Ext.form.Checkbox({
    boxLabel: 'Tampilkan API Key',
    id: 'toggle_api_key',
    name: 'toggle_api_key',
    cls: 'fieldCheckClass regular-checkbox',
    checked: false,
    listeners: {
        check: function(cmp, checked) {
            toggleApiKeyVisibility(checked);
        }
    }
});

function toggleApiKeyVisibility(checked) {
    fldApiKeyInput.getEl().dom.type = checked ? 'text' : 'password';
}
```

## E2E Test

File: `tools/ui-smoke/test_api_key_toggle.js`

Test menilai:
1. Edit button terlihat di grid
2. Checkbox "Tampilkan API Key" muncul di modal edit
3. Klik checkbox mengubah input menjadi `type="text"`
4. Klik lagi mengubah kembali ke `type="password"`

Jalankan:
```bash
cd /home/myadmin/proyekgmn-dev/tools/ui-smoke
node test_api_key_toggle.js
```

## Catatan

- File sudah terbackup di `tmp_bak/20261216T054616Z-64710/js/ai_provider_settings.js.bak`
- CSS cache busting sudah proper di router.php dengan `?v=<?php echo @filemtime(...) ?>`
- Menggunakan komponen native ExtJS 3.4.1 yang terbukti stabil