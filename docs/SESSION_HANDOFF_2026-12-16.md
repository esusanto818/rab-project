# Session Handoff — Proyek GMN ERP (AI Foundation & Approval Matrix)
**Tanggal:** 16 Desember 2026  
**Branch Aktif:** `dev` (`/home/myadmin/proyekgmn-dev`)  
**Database Development:** `proyekGMN_test` (terisolasi aman dari `proyekGMN` produksi)  
**Environment:** Ubuntu (AMD A8, RAM 6 GB) — Wajib *Sequential Mode* (1 worker per tahap)

---

## 1. Ringkasan Progres yang Sudah Selesai
1. **Produksi & Roadmap:**
   - Branch `main` (`proyekGMN`) aman dan terverifikasi (`52fefca`).
   - Roadmap 18 modul AI & Multimodal tersimpan di `docs/AI_NATURAL_LANGUAGE_ERP_ROADMAP.md` (`adf9940`).
2. **Tahap 0 — Fondasi AI Dinamis & Matriks Approval (Backend & Database):**
   - Migrasi `sql/2026-12-15.ai_foundation.sql` **sudah diterapkan** ke database `proyekGMN_test`:
     - Tabel `ai_provider_config` (terisi 3 seed provider: Google Gemini, Groq, OpenAI).
     - Tabel `ai_request_log` (log pemakaian & latensi AI).
     - Tabel `approval_matrix_rules` (aturan approval berjenjang).
     - Tabel `approval_queue` (antrean *human-in-the-loop* WA & Desktop).
     - Kolom `whatsapp_no` sudah ditambahkan ke tabel `m_user_system`.
   - Seluruh *hardcode* API key/model lama di `php-func/function.all.php` (`mpCallChatGPT`) dan `php-func/project.analysis.php` sudah direfaktor menggunakan helper terpusat `php-func/ai_client.php`.
   - Isolasi database `dev` sudah terpasang di `config.php` & `php-class/crudClass.php` (`RAB_DB_NAME=proyekGMN_test` otomatis saat diakses dari folder `proyekgmn-dev`).
   - Menu sudah terdaftar dan dipindahkan ke bawah **`I. MASTER` -> `SYS ADMIN`** di `proyekGMN_test`:
     - `id = 173`: **Konfigurasi AI Provider** (`php_url = ai_provider_settings.php`, `js_url = ai_provider_settings.js`)
     - `id = 174`: **Matriks Approval** (`php_url = approval_matrix.php`, `js_url = approval_matrix.js`)
   - Endpoint `php-crud/ai_provider_settingsCRD.php` dan `php-crud/approval_matrixCRD.php` sudah diperbaiki agar memakai method resmi `crudClass.php` (`prepare()` / `execute()`, bukan `$db->fetchAll()`).

---

## 2. Masalah Terakhir yang Sedang Diselesaikan (1 Langkah Lagi)
Ketika `views/router?id=173` dan `views/router?id=174` dibuka di browser, halaman tampil dengan kotak modal `SAVE / DISCARD` kosong karena **`js/ai_provider_settings.js` dan `js/approval_matrix.js` belum mengikuti pola framework internal `includes/many-template-icn.php` + ExtJS 3.4.1** (seperti yang dipakai `js/clients.js`):

1. **Global Store `mainDs`:** Harus dideklarasikan global (`mainDs = new Ext.data.Store(...)` tanpa `var`/`let`) karena search box global di `many-template-icn.php` memanggil `mainDs.load(...)`.
2. **Sintaks ExtJS 3.4.1 (Bukan ExtJS 4+):**
   - Di `js/approval_matrix.js` baris 54 masih tertulis `Ext.tab.Panel` (ExtJS 4+) sehingga memicu `Uncaught TypeError: Cannot read properties of undefined (reading 'Panel')`. Di ExtJS 3.4.1 namanya adalah `Ext.TabPanel`.
   - Di `js/ai_provider_settings.js` baris 62 masih memakai `flex: 1` (ExtJS 4+); ExtJS 3.4.1 memakai `width` + `viewConfig: { forceFit: true }`.
3. **Standar Form & Toolbar Bawaan Template (`many-template-icn.php`):**
   - Halaman master tidak membuat `Ext.Window` baru, melainkan merender form ke `<div id="editorFormMain"></div>` memakai `new stdForm(...)` + `myTextField` / `myComboBox`, terhubung ke tombol `#addData`, `#editData`, `#deleteData`, `#saveEdit`, dan ditutup di akhir `Ext.onReady` dengan `document.getElementById('editorWdw').style.display = 'none';`.

---

## 3. Langkah Melanjutkan Sesi Berikutnya

### Langkah 1 — Buka Terminal & Jalankan Claude Code
```bash
cd /home/myadmin/proyekgmn-dev && git status && claude
```
*(Ketik `/clear` di dalam Claude Code, lalu tempelkan prompt di bawah ini).*

### Langkah 2 — Prompt Siap Pakai untuk Menyelesaikan UI Tahap 0
```text
Bandingkan `js/clients.js` (yang berjalan 100% normal) dengan `js/ai_provider_settings.js` dan `js/approval_matrix.js`. Masalah layar stuck pada kotak SAVE/DISCARD disebabkan `ai_provider_settings.js` dan `approval_matrix.js` belum mengikuti pola framework bawaan `includes/many-template-icn.php` + ExtJS 3.4.1.

Refactor `js/ai_provider_settings.js` dan `js/approval_matrix.js` sekarang agar 100% mengikuti pola `js/clients.js`:
1. Gunakan global `mainDs = new Ext.data.Store({ url: '../php-crud/...', baseParams: { task: 'list' }, reader: new Ext.data.JsonReader({ root: 'data', totalProperty: 'totalCount' }, ...) })` (tanpa `var`/`let`, dan pastikan CRD mendukung `task = 'list'` maupun `'read'`).
2. Render `gridMain = new Ext.grid.GridPanel({ store: mainDs, renderTo: 'divMainGrid', height: maxGridHeight(document.getElementById('divMainGrid')), ... })` memakai `width` (JANGAN pakai `flex: 1` karena itu ExtJS 4+).
3. Gunakan form standar `new stdForm({ renderTo: 'editorFormMain', ... })` dengan helper `myTextField` / `myComboBox` / `myTextArea` dan hubungkan ke tombol bawaan template (`document.getElementById('addData')`, `'editData'`, `'deleteData'`, `'saveEdit'`), serta tutup dengan `document.getElementById('editorWdw').style.display = 'none';` di akhir `Ext.onReady`.
4. Tambahkan tombol **Test Koneksi AI** pada toolbar grid atau form editor di `ai_provider_settings.js` (memanggil `task: 'test_connection'`), dan di `approval_matrix.js` ganti `Ext.tab.Panel` menjadi `Ext.TabPanel` (ExtJS 3.4.1).
5. Verifikasi langsung dengan Playwright headless (login `admin` -> buka `http://127.0.0` dan `id=174`), pastikan `.x-grid3-row` ter-render dan tidak ada `console.error` / `pageerror`, lalu commit ke branch `dev`.
```

### Langkah 3 — Verifikasi Manual & Lanjut ke MVP #1 (Smart GRN Multimodal)
1. Buka `http://127.0.0` (**Konfigurasi AI Provider**), tekan `Ctrl + Shift + R`, masukkan **API Key** provider Anda, aktifkan, klik **Save**, lalu klik **Test Koneksi**.
2. Buka `http://127.0.0` (**Matriks Approval**), pastikan aturan approval tampil normal.
3. Push ke GitHub (`git push origin dev`), lalu jalankan `/auto-sdlc` untuk **MVP #1: Smart GRN & WH Receiving Multimodal** yang langsung memakai `php-func/ai_client.php` dan `php-func/approval_engine.php`.
