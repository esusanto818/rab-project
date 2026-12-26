# Rangkuman Perubahan & Panduan Pengujian (20 Desember 2026)

Seluruh perubahan berikut telah diterapkan pada lingkungan **Dev** (`~/proyekgmn-dev`, DB `proyekGMN_test`) dan **Produksi** (`~/proyekgmn`, DB `proyekGMN`).

---

## 1. Perubahan Database (PostgreSQL)
1. **Tabel `public.subcon_contracts`**:
   - Menambahkan kolom `material_supply VARCHAR(20) NOT NULL DEFAULT 'EXCLUDE'` (`INCLUDE` = Material By Subcon, `EXCLUDE` = Material By Company).
2. **Tabel `public.spk`**:
   - Menambahkan kolom `subcon_contract_id INTEGER NULL` untuk menautkan SPK lapangan ke Kontrak Subkon induk per task.
3. **Tabel `public.m_user_access_menu`**:
   - Memulihkan izin akses (`user_id = 1`, `access_level = 4`) untuk menu **PROYEK** (`form_id = 118`) dan **RENCANA AMGGARAN BELANJA** (`form_id = 132`).

---

## 2. Modul Proyek & Perencanaan AI (`php-crud/m.proyekCRD.php`, `js/m.proyek.js`, `css/app-theme.css`)
- **Perencanaan AI Mandiri**: AI menyusun WBS (task), kebutuhan material, dan biaya/jasa tanpa dibatasi daftar RAB lama; item baru otomatis didaftarkan ke master (`materials` & `expense_master`) dengan rentang harga `min`–`max`, lalu masuk ke `budget_items` (harga `MAX`) dan alokasi task.
- **Pembersihan Task Lama Otomatis**: Saat menyimpan hasil analisis AI baru, task lama yang masih `Belum Mulai` dan belum dipakai transaksi (PO, SPK, Kontrak Subkon, Gudang, Invoice terbayar) beserta item RAB yatimnya otomatis dibersihkan agar total RAB tidak bengkak.
- **Pelacakan Nomor Dokumen Pengunci**: Alasan status `Terkunci` kini mencantumkan nomor dokumen spesifik (`PO`, `SPK`, `Kontrak Subkon`, `Pengeluaran Gudang`, atau `Invoice`).
- **Desain Ulang Modal Review & Edit**:
  - Ringkasan anggaran dalam 4 kartu KPI (`Total RAB`, `Komposisi Material vs Jasa`, `Plafon Budget & Kontrak`, `Ringkasan & Status`).
  - Panel analisis AI & panduan diringkas dalam drawer lipat.
  - Nomor urut sub-task (`1.`, `2.`, `3.`, dst.) tampil otomatis pada grid utama dan grid editor.

---

## 3. Modul Kontrak Subkontraktor (`php-crud/subconCRD.php`, `js/subcon.js`)
- **Penyederhanaan Form**: Menghapus field `Pekerjaan` (judul otomatis digabung dari nama task proyek yang dipilih), `Baris RAB`, `Lingkup`, `Tautan SPK Subkon`, tombol `Isi dari Lingkup SPK`, dan tombol `Bagi Rata ke Semua Baris`; mengubah `Catatan` menjadi `TextArea`.
- **Kolom Material (`Include` / `Exclude`)**: Menambahkan kolom **Material** pada grid utama dan dropdown pilihan pada form (`Exclude (By Company)` / `Include (By Subcon)`).
- **Filter Task Proyek**: Dropdown `Task Proyek` hanya menampilkan task dari proyek terkait yang belum terpakai pada kontrak subkon aktif lain (`status <> 'Dibatalkan'`).

---

## 4. Modul SPK (`php-crud/spkCRD.php`, `js/spk.js`)
- **Alur Kerja**: `Proyek` -> `Task Proyek` -> `Kontrak Subkontraktor` -> `SPK per Task`.
- **Deteksi Otomatis Porsi Task**:
  - Jika **Task Proyek** yang dipilih masuk dalam Kontrak Subkon aktif, tipe SPK otomatis terkunci ke **Subkon (`SUBCON`)** beserta nama subkontraktor dan nomor kontraknya (`subcon_contract_id`), serta mencegah penerbitan SPK ganda untuk task yang sama.
  - Jika **Task Proyek** berada di luar kontrak subkon, SPK otomatis ditetapkan sebagai **Kerja Sendiri (`INTERNAL`)** dan tidak bisa dicampur dengan task subkon dalam satu SPK.

---

## 5. Checklist Pengujian Besok
- [ ] **Menu PROYEK (`router?id=118`)**: Cek tampilan 8 sub-task pada *Gedung Wisma A - Surabaya*, ubah/hapus item di **Edit Task & Material**, lalu klik **Simpan Perubahan**.
- [ ] **Menu Subkontraktor (`router?id=161`)**: Buat Kontrak Subkon baru untuk sebagian task proyek, pilih **Material (`Include` / `Exclude`)**, simpan, lalu klik **Setujui SPK**.
- [ ] **Menu SPK**: Buat SPK baru pada proyek yang sama—uji memilih task porsi **Subkon** dan buat SPK terpisah untuk task porsi **Kerja Sendiri**.
