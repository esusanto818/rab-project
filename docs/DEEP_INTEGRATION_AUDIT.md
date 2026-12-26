# DEEP INTEGRATION AUDIT: CLIENT-SUPPLIED & SUBCONTRACTOR MATERIALS

## 1. Pemetaan Fitur Barang Titipan (Client-Supplied Material)
- **Tabel Utama:** `spk_material_supply` (kolom `owner_type`, `supply_source`) dan `subcon_contract_materials` (kolom `material_supply_by`).
- **Logika:**
    - Sistem menggunakan `owner_type` ('CLIENT', 'COMPANY') dan `material_supply_by` untuk membedakan asal material.
    - `whrcvCRD.php` dan `warehouse.issuingCRD.php` sudah memiliki guardrail khusus untuk `material_source = 'CLIENT_SUPPLIED'` (biaya 0, jurnal skip).
- **Temuan:** Fitur titipan sudah terintegrasi di jalur penerimaan (WMS) dan jurnal, namun belum eksplisit di modul `project_invoice` untuk pelaporan atau pengurangan tagihan (jika titipan dianggap pengurang nilai kontrak).

## 2. Peran Subcontractor
- **Tabel Utama:** `subcontractors`, `subcon_contracts`, `subcon_contract_materials`.
- **Logika:**
    - Subkon dapat dikaitkan dengan penyediaan material melalui `subcon_contract_materials`.
    - `spk_material_supply` menghubungkan material dengan SPK dan subcontractor tertentu.
- **Temuan:** Integrasi antara pengeluaran material ke subkon (`warehouse_issuing`) dan pengurang termin pembayaran subkon (`subcon_invoices`) perlu dipastikan konsisten agar tidak ada double-charging nilai material.

## 3. Rekomendasi Patch
- **Modul Invoice:** Perlu penambahan indikator "Nilai material titipan" di invoice untuk transparansi.
- **Modul Subcon:** Sinkronisasi `subcon_contracts.material_supply` dengan data realisasi di `spk_material_supply`.
