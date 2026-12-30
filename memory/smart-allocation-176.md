---
name: smart-allocation-176
description: Audit dan persiapan implementasi Smart Alokasi Material di modul id=176.
metadata:
  type: project
---

# Audit Status
- [ ] Implementasi tombol "Smart Alokasi (Teks Cepat)" di toolbar.
- [ ] Implementasi dialog ExtJS dengan input proyek, gudang, teks, dan tombol "Proses & Cek RAB".
- [ ] Implementasi integrasi `php-crud/material_allocationCRD.php` (task `parse_smart_allocation` dan `save_smart_allocation`).
- [ ] Verifikasi UI dengan Playwright.

**Why:** Permintaan user untuk mempercepat penginputan alokasi material melalui NLP.
**How to apply:** Edit `js/material_allocation.js` untuk menambahkan UI di toolbar header, tambahkan window ExtJS baru, dan integrasikan dengan backend CRD.
[[material-allocation]]
[[smart-grn-db]]
