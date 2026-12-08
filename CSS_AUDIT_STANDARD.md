# CSS_AUDIT_STANDARD.md
# Standar Resmi Audit dan Perbaikan CSS — RAB-Project

**Status:** Standar kerja  
**Cakupan:** Audit dan perbaikan CSS seluruh modul  
**Prioritas:** Selesaikan CSS sampai tuntas sebelum pekerjaan logic aplikasi

---

## 1. Tujuan

Menjadikan audit dan perbaikan CSS RAB-Project konsisten, aman, terukur, dan tidak berulang. Fokus utama adalah memulihkan serta menyeragamkan tampilan seluruh modul tanpa mengubah perilaku aplikasi.

## 2. Aturan wajib lingkungan kerja

1. Kerjakan dan uji hanya pada DEV: `/home/myadmin/proyekgmn-dev`.
2. **Dilarang mengubah LIVE:** `/home/myadmin/proyekgmn`.
3. Jangan menjalankan perintah atau script yang dapat menulis ke LIVE.
4. Sebelum patch, pastikan direktori kerja benar-benar DEV.
5. Jangan mengasumsikan lokasi DEV, document root, atau symlink tanpa verifikasi bila hal itu relevan terhadap patch.

## 3. Batas ruang lingkup

Selama status pekerjaan CSS belum dinyatakan selesai oleh pengguna:

- Audit dan perbaiki CSS saja.
- Jangan mengubah PHP, JavaScript, HTML/markup, CRUD, database, endpoint, autentikasi, maupun business logic.
- Jangan melakukan refactor fungsi atau perubahan perilaku modul.
- Jika masalah tampilan tampak berasal dari logic atau markup, catat sebagai temuan terpisah dan **jangan mengubahnya**.
- Jangan memulai pekerjaan logic/security backlog sebelum pengguna menyatakan CSS selesai.

## 4. Acuan dan sumber kebenaran

1. Periksa terlebih dahulu file kode/audit yang sudah diberikan pengguna, termasuk `rab-projet.code.txt` bila tersedia.
2. Periksa catatan audit sebelumnya sebelum mengulang pemeriksaan.
3. Periksa working tree DEV untuk memastikan apakah file aktual berbeda dari snapshot.
4. `css/app-theme.css` merupakan stylesheet tema utama yang sedang distandardisasi; verifikasi pemakaian dan urutan pemuatannya sebelum menyimpulkan.
5. Hormati arsitektur aplikasi yang ada, termasuk ExtJS 3.4.1 dan mekanisme tema yang sudah digunakan.
6. Jangan menganggap isi snapshot selalu sama dengan kondisi working tree.

## 5. Cakupan audit CSS

Audit seluruh modul dan komponen yang relevan, termasuk:

- Konflik selector, duplikasi, specificity, cascade, dan urutan pemuatan stylesheet.
- CSS global, CSS tema, CSS per modul, serta inline style yang relevan.
- Dark mode dan light mode.
- Grid ExtJS: header, body, row, cell, zebra striping, ukuran, alignment, dan overflow.
- Form, input, label, select, textarea, serta validasi visual.
- Button, toolbar, menu, tab, dan ikon.
- Modal/window: header, tombol aksi, close button, ukuran, posisi, dan scroll.
- Panel, container, tabel, layout, spacing, typography, dan warna.
- Konsistensi tampilan lintas modul serta responsivitas pada ukuran layar yang didukung.
- Asset CSS yang gagal dimuat, cache/version query, dan masalah permission bila ada bukti terkait.

Jangan memperluas audit ke fungsi aplikasi. Temuan non-CSS cukup dicatat sebagai catatan di luar ruang lingkup.

## 6. Prinsip analisis

1. Temukan penyebab utama sebelum mengusulkan perubahan.
2. Bedakan masalah CSS yang terbukti dari dugaan.
3. Telusuri selector terkait dan efeknya pada modul lain sebelum mengubah aturan global.
4. Periksa apakah selector masih digunakan sebelum menghapus atau menggabungkannya.
5. Hindari menambah override baru jika aturan yang ada dapat diperbaiki dengan aman.
6. Hindari `!important` kecuali memang diperlukan untuk mengatasi cascade yang terbukti; dokumentasikan alasannya.
7. Pertahankan kompatibilitas dengan browser dan ExtJS yang digunakan proyek.
8. Jangan mengubah desain atau perilaku visual yang sudah dinyatakan benar oleh pengguna tanpa alasan yang jelas.

## 7. Standar patch yang aman

Sebelum setiap patch:

- Pastikan path aktif adalah DEV.
- Pastikan file target dan konteks baris sesuai kondisi aktual.
- Buat backup file sebelum perubahan.
- Gunakan patch terarah; jangan menulis ulang file besar tanpa kebutuhan.
- Sertakan assertion atau pemeriksaan kecocokan agar script berhenti bila konteks tidak sesuai.
- Jangan menimpa perubahan pengguna yang belum diperiksa.

Sesudah setiap patch:

- Jalankan `git diff --check`.
- Tinjau `git diff` untuk memastikan hanya perubahan yang dimaksud.
- Jalankan pemeriksaan sintaks/validasi CSS yang tersedia.
- Pastikan tidak ada file PHP/JS atau file di luar cakupan CSS yang ikut berubah.
- Uji tampilan pada DEV, termasuk dark/light mode dan modul terkait.
- Jika pengujian belum dilakukan, nyatakan dengan jelas; jangan mengklaim patch sudah berhasil secara visual.

## 8. Aturan efisiensi audit

1. Baca hasil audit dan catatan sebelumnya sebelum meminta output terminal baru.
2. Jangan mengulang audit atau meminta output yang sama tanpa alasan.
3. Minta output terminal hanya jika ada kesenjangan bukti yang memengaruhi keputusan.
4. Berikan perintah terminal yang singkat, terarah, dan mudah disalin pengguna (idealnya sekitar satu layar).
5. Utamakan tindakan perbaikan yang aman daripada audit panjang yang tidak menghasilkan kemajuan.
6. Kelompokkan temuan yang memiliki akar masalah sama; hindari daftar duplikasi yang berulang.
7. Jangan melakukan perubahan massal sebelum uji pada cakupan kecil membuktikan pendekatannya aman.

## 9. Format laporan temuan

Untuk setiap temuan, gunakan format ringkas:

| Kolom | Isi |
|---|---|
| ID | Nomor temuan |
| Modul/komponen | Bagian UI yang terdampak |
| Lokasi | File dan nomor baris/selector |
| Bukti | Gejala atau konflik yang dapat diverifikasi |
| Penyebab | Akar masalah, atau tandai belum diketahui |
| Risiko | Dampak terhadap modul lain |
| Tindakan | Perbaikan CSS yang disarankan/dilakukan |
| Status | Belum diperbaiki / Sudah dipatch / Menunggu uji / Selesai |

Jangan menyebut temuan selesai hanya karena kode sudah diubah. Status **Selesai** memerlukan verifikasi yang sesuai.

## 10. Kriteria CSS dinyatakan selesai

CSS baru dapat dinyatakan selesai setelah:

- Seluruh modul dalam cakupan telah diperiksa.
- Temuan CSS yang disepakati telah diperbaiki atau secara eksplisit diterima sebagai pengecualian.
- Tidak ada konflik/duplikasi kritis yang belum ditangani.
- Dark mode dan light mode telah diuji pada halaman dan komponen utama.
- Grid, form, button, toolbar, dan modal utama tampil konsisten.
- Tidak ada regresi visual yang diketahui pada modul yang terdampak patch.
- `git diff --check` bersih dan perubahan telah ditinjau.
- Pengguna menyatakan tahap CSS selesai.

## 11. Format penutup setiap sesi

Akhiri laporan dengan ringkasan singkat:

- **Area diperiksa:**
- **Temuan baru:**
- **Patch dilakukan:**
- **Verifikasi:**
- **Belum selesai / risiko:**
- **Langkah berikutnya:**

Jangan mengulang seluruh riwayat audit. Catat hanya perubahan status dan informasi baru.

---

## Instruksi singkat untuk Claude Code

Sebelum audit atau mengubah CSS, baca file ini dan patuhi seluruh aturannya. Kerjakan hanya di DEV. Jangan mengubah LIVE atau logic aplikasi. Periksa catatan audit sebelumnya agar tidak mengulang pekerjaan. Fokuskan pekerjaan sampai CSS dinyatakan selesai oleh pengguna.
