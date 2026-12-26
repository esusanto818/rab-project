# AI Provider Settings - API Key Show/Hide Toggle Feature

**Tanggal:** 2026-12-16  
**ENV:** `/home/myadmin/proyekgmn-dev` (branch `dev`, DB `proyekGMN_test`)  
**Menu ID:** 173 | **URL:** `/views/router?id=173`

---

## Ringkasan

Fitur toggle **Show/Hide API Key** telah ditambahkan ke field API Key di halaman AI Provider Settings. Pengguna dapat dengan mudah mengintip/memeriksa API Key yang ditulis atau disimpan dengan mengklik tombol ikon mata di sebelah kanan field.

---

## Implementasi Teknis

### Komponen yang Ditambahkan

#### 1. SVG Icons

```javascript
var ICON_EYE_OPEN = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#22d3ee" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
var ICON_EYE_CLOSED = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 1 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 1 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>';
```

#### 2. Core Functions

- `togglePasswordVisibility(fieldId, btnElement)` - Mengubah tipe input
- `addToggleToPasswordField(fieldId)` - Menambahkan tombol toggle ke wrapper field
- `resetPasswordVisibility(fieldId)` - Reset ke mode password

---

## Perilaku Pengguna

### Tampilan Field API Key

| State | Input Type | Ikon | Tooltip |
|-------|------------|------|---------|
| Default (tersembunyi) | `password` | 👁️‍🗨️ (tutup) | "Tampilkan API Key" |
| Setelah klik | `text` | 👁️ (terbuka) | "Sembunyikan API Key" |

### Layout Field

- Field `api_key` berada di kolom kanan sejajar dengan `Base URL`
- Lebar field tidak meluber keluar container (forceFit: true pada grid)
- Padding kanan field disesuaikan (`paddingRight: 32px`) untuk memberi ruang tombol toggle

---

## State Management

Field API Key di-reset ke mode `'password'` pada event berikut:

| Event | Handler | Reset Action |
|-------|---------|--------------|
| `#addData` click | Tambah Provider AI | ✅ Reset sebelum tampil |
| `#editData` click | Edit Provider AI | ✅ Reset setelah form reset |
| `#saveEdit` success | Simpan berhasil | ✅ Reset setelah save |
| `popOK` click | Cancel | ✅ Reset saat cancel |
| Field `destroy` | Komponen dihancurkan | ✅ Reset di listener destroy |

---

## File yang Diubah

| File | Status |
|------|--------|
| `js/ai_provider_settings.js` | ✅ Modified |

---

## Perbaikan Posisi & Styling (2026-12-16)

Berikut perubahan yang dibuat untuk memperbaiki posisi tombol toggle yang terlempar:

### Perubahan Styling

```javascript
// Sebelumnya (merah, posisi melunak):
toggleBtn.style.cssText = 'position:absolute; right:8px; top:50%; transform:translateY(-50%); cursor:pointer; padding:4px; z-index:99; display:flex; align-items:center; justify-content:center; background:transparent; color:#6b7280;';
inputEl.style.paddingRight = '32px';

// Setelah (hitam, posisi tepat di dalam input):
toggleBtn.style.cssText = 'position:absolute; right:8px; top:50%; transform:translateY(-50%); cursor:pointer; padding:2px; z-index:99; display:flex; align-items:center; justify-content:center; background:transparent; color:#94a3b8;';
inputEl.style.paddingRight = '28px';
```

### Penjelasan

1. **Warna Ikon:** `#94a3b8` (warna netral terang dark theme) menggantikan `#6b7280` untuk lebih cocok dengan tema dark mode
2. **Padding:** `28px` menggantikan `32px` agar lebih pas dengan lebar tombol
3. **Delay pada Edit:** Penambahan `setTimeout(..., 100)` pada handler `editData` untuk memastikan toggle ditambahkan setelah form selesai dimuat

---

## Pengujian yang Perlu Dilakukan

### Unit Test (Desktop)

1. Buka halaman AI Provider Settings (`router?id=173`)
2. Klik tombol "Tambah Aturan" / "Tambah Provider AI"
3. Pada form, field API Key harus menampilkan ikon mata tutup
4. Klik ikon mata → field berubah ke `type="text"`, ikon terbuka, tooltip "Sembunyikan"
5. Klik lagi → field kembali ke `type="password"`, ikon tutup, tooltip "Tampilkan"
6. Klik "Simpan" → form reset, field kembali ke password mode
7. Klik "Batal" → field reset ke password mode

### E2E Test (Playwright)

```javascript
// File: tests/test_ai_provider_toggle.js
test('API Key Show/Hide toggle', async ({ page }) => {
    // 1. Login sebagai admin
    // 2. Buka router?id=173
    // 3. Verify field type === 'password'
    // 4. Click toggle button
    // 5. Verify field type === 'text'
    // 6. Click toggle button lagi
    // 7. Verify field type === 'password'
});
```

---

## Backup yang Dibuat

| File | Lokasi Backup |
|------|-----------------|
| `js/ai_provider_settings.js` | `tmp_bak/20261216T032708Z-47824/js_ai_provider_settings.js.bak` |

---

**Dicatat oleh:** Claude Code  
**Tanggal:** 2026-12-16