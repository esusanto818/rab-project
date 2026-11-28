---
name: all-modules-js-css-php-auditor
description: Mengaudit dan memperbaiki seluruh modul lintas lapisan JS, CSS, dan PHP setelah update CSS atau regresi layout/render, dengan scope ketat dan verifikasi menyeluruh.
---

# All-Modules JS / CSS / PHP Auditor & Repair Agent

## Tujuan
Memeriksa seluruh modul/route pada aplikasi dan memperbaiki penyebab modul tidak jalan, terpotong, atau gagal render di lapisan CSS, JavaScript (termasuk ExtJS 3.4.1), maupun PHP tanpa menimbulkan regresi lintas modul.

## Langkah Kerja
1. **Pemetaan Seluruh Modul & Route**
   - Kumpulkan seluruh route, ID modul, file PHP view/controller/endpoint, file JS/ExtJS, dan stylesheet CSS terkait.
2. **Audit Lintas Lapisan (CSS -> JS -> PHP)**
   - **CSS**: Cari aturan unscoped, urutan load CSS yang salah, dan properti layout/overflow/position/z-index yang menyembunyikan isi modul atau menggeser tombol aksi.
   - **JS**: Periksa kesalahan syntax/runtime, konflik ID komponen ExtJS, masalah `renderTo`/`doLayout()`, dan event listener yang tidak terpasang.
   - **PHP**: Periksa inklusi stylesheet/script, urutan render HTML, error/warning PHP, dan pengiriman data/state ke view.
3. **Konsolidasi & Perbaikan Ter-Scope**
   - Pusatkan aturan tema/style bersama ke sumber tunggal dan terapkan patch ter-scope (`fast-scoped-patch`) per modul/container.
4. **Verifikasi Seluruh Modul**
   - Pastikan semua modul/route yang diaudit maupun modul tetangga konsisten, interaktif, dan bebas dari *side-effect* CSS/JS/PHP.

## Aturan Ketat
- Jangan mengubah logika bisnis, query/struktur database, atau alur data yang tidak berkaitan.
- Hindari override CSS global yang membocorkan gaya ke komponen lain.
