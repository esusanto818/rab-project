# Audit Gap: SPK -> Prestasi Subkontraktor

**Pasangan:** SPK (`subcon_contracts`) -> Prestasi (`subcon_progress`)

a. **Propagasi:** Ya.
   - Bukti: `php-crud/subcon.progressCRD.php:44` (`$spk_id = (int)($_REQUEST['spk_id'] ?? 0);`). Menggunakan `spk_id` sebagai filter inspeksi.
   - Kesimpulan: Aman. Propagasi ID sudah berjalan.

b. **State Machine:** Sebagian.
   - Bukti: `php-crud/subconCRD.php:48-50` (`SC_TRANSITIONS`). Prestasi hanya bisa dibuat/disetujui jika SPK berstatus 'Disetujui'.
   - Kesimpulan: Aman untuk transisi utama.

c. **Guard:** Ya.
   - Bukti: `php-crud/subconCRD.php:16-19` (Komentar aturan: Progres kumulatif tidak boleh turun, maks 100%, potongan retensi/PPh/Uang Muka).
   - Kesimpulan: Aman, logika guard ada di backend controller.

d. **Atomisitas:** Sebagian.
   - Bukti: `php-crud/subconCRD.php` menggunakan `new crud()`. Tidak terlihat perintah `beginTransaction()` secara eksplisit di controller.
   - Kesimpulan: Gap. Risiko ketidakkonsistenan data saat gagal di tengah proses jurnal otomatis.

e. **Idempoten:** Sebagian.
   - Bukti: `php-crud/subcon.progressCRD.php` memiliki `save_progress_draft` dan `approve_inspection`. Tidak ditemukan guard eksplisit untuk menghindari double-post melalui token.
   - Kesimpulan: Gap. Risiko double submission.

f. **Hak Akses:** Ya.
   - Bukti: `php-crud/subcon.progressCRD.php:29-39` (Cek `$_SESSION['FormAccess']`).
   - Kesimpulan: Aman.

g. **Konsistensi:** Ya.
   - Bukti: `php-crud/subconCRD.php:17` (Perhitungan PPN/PPh/Retensi sudah didefinisikan).
   - Kesimpulan: Aman.

---
**Catatan Konteks:**
- Tabel `subcon_contracts`, `subcon_progress`, `subcon_payments` memang sudah dipakai (terlihat dari `subconCRD.php`).
- DDL yang disebutkan sudah diimplementasikan (tidak perlu skema paralel).

**File yang dibaca:**
- `php-crud/subconCRD.php`
- `php-crud/subcon.progressCRD.php`
- `php-func/user.valid.php`
- `php-func/function.all.php`
