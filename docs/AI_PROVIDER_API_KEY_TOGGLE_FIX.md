# Fix: Show/Hide API Key Button Implementation

**Tanggal:** 2026-12-16  
**Modul:** AI Provider Settings (id=173)  
**File yang diubah:** `js/ai_provider_settings.js`

## Ringkasan

Memperbaiki implementasi tombol Show/Hide API Key pada form editor AI Provider Settings. Implementasi lama menggunakan SVG overlay yang tidak terlihat di dalam kotak input. Implementasi baru menggunakan komponen native ExtJS 3.4.1.

## Permasalahan

Tombol Show/Hide API Key tidak terlihat di dalam kotak input API Key di halaman `router?id=173`. Ikon merah di tepi kanan layar adalah overlay ekstensi browser, bukan bagian dari aplikasi.

## Solusi

 Mengganti implementasi dengan:

1. **ExtJS 3.4.1 native components:**
   - `fldApiKeyInput` (xtype: 'textfield') dengan `inputType: 'password'`
   - `btnToggleApiKey` (Ext.Button) dengan width 55, teks 'Show'/'Hide'
   - `fldApiKeyContainer` (Ext.Container) dengan layout hbox
   - `fldApiKeyComposite` (Ext.form.FieldContainer) sebagai wrapper dengan fieldLabel

2. **Toggle handler:**
   - Mengubah `fldApiKeyInput.getEl().dom.type` antara 'password' dan 'text'
   - Mengubah teks tombol antara 'Show' dan 'Hide'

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

### Sesudah (Native ExtJS Button)

```javascript
// API Key field with Show/Hide button using ExtJS 3.4.1 native components
var fldApiKeyInput = new myTextField({
    fieldLabel: 'API Key',
    inputType: 'password',
    name: 'api_key',
    id: 'api_key',
    allowBlank: true,
    emptyText: 'Kosongkan bila tidak diubah',
    flex: 1,
    autoCreate: {
        tag: 'input',
        type: 'password',
        autocomplete: 'new-password',
        'data-lpignore': 'true'
    }
});

var btnToggleApiKey = new Ext.Button({
    text: 'Show',
    width: 55,
    handler: function() {
        toggleApiKeyVisibility(this);
    }
});
btnToggleApiKey.fldApiKey = fldApiKeyInput;

var fldApiKeyContainer = new Ext.Container({
    layout: { type: 'hbox', defaultAlign: 'middle' },
    fieldLabel: 'API Key',
    items: [fldApiKeyInput, btnToggleApiKey]
});

var fldApiKeyComposite = new Ext.form.FieldContainer({
    fieldLabel: 'API Key',
    layout: 'anchor',
    anchor: '100%',
    items: [fldApiKeyContainer]
});
```

## Verifikasi (NOT_TESTED - requires browser runtime)

Untuk verifikasi visual, jalankan:

```bash
cd /home/myadmin/proyekgmn-dev
node tools/ui-smoke/test_id173_headless.js
```

Atau gunakan skill `rab-playwright-e2e` untuk:
1. Buka `http://127.0.0.1/rab-project/dev/views/router?id=173`
2. Klik **Edit** pada salah satu provider
3. Verifikasi tombol **Show** terlihat di sebelah kanan kotak input **API Key**
4. Klik tombol **Show** - pastikan input berubah menjadi `type="text"`
5. Klik lagi - pastikan input kembali ke `type="password"` dan teks tombol menjadi 'Show'

## Catatan

- File sudah terbackup di `tmp_bak/20261216T034717Z-50857/js/ai_provider_settings.js.bak`
- CSS cache busting sudah proper di router.php dengan `?v=<?php echo @filemtime(...) ?>`
- Komponen menggunakan pola yang konsisten dengan ExtJS 3.4.1 di proyek lain