# Audit Gap: RAB -> Alokasi Material

**Pasangan:** RAB (`budget_items`) -> Alokasi Material (`project_material_allocations`)

a. **Propagasi:** Sebagian. Menggunakan `budget_item_id` (anak dari RAB) bukan `rab_id` langsung.
   - Bukti: `php-crud/material_allocationCRD.php:61` (`budget_item_id = :bid`)
   - Kesimpulan: Aman selama `budget_items` konsisten di bawah RAB.

b. **State Machine:** Tidak ditemukan.
   - Bukti: Grep `rab` dan `status` di `material_allocationCRD.php`. Hanya ada status `ACTIVE` / `PENDING_APPROVAL`. Tidak ada pengecekan status RAB (approved/locked).
   - Kesimpulan: Gap. Alokasi bisa dibuat meski RAB belum disetujui.

c. **Guard:** Ya.
   - Bukti: `php-crud/material_allocationCRD.php:84` (Query `SUM(qty_allocated)` di `project_material_allocations` dibandingkan dengan `bi.qty_plan` di `budget_items`).
   - Kesimpulan: Aman, ada validasi limit qty per budget item.

d. **Atomisitas:** Sebagian.
   - Bukti: `php-crud/material_allocationCRD.php` menggunakan `new crud()`. Tidak terlihat perintah `beginTransaction()` / `commit()` eksplisit di file ini.
   - Kesimpulan: Gap. Operasi mungkin tidak atomik jika terjadi error di tengah.

e. **Idempoten:** Tidak ditemukan.
   - Bukti: Grep "idempotent" / "duplicate" di `material_allocationCRD.php`. Tidak ada pengecekan `allocation_no` unik sebelum insert atau token.
   - Kesimpulan: Gap. Risiko double submit.

f. **Hak Akses:** Ya.
   - Bukti: `php-crud/material_allocationCRD.php:30-32` (cek `$_SESSION['FormAccess']`).
   - Kesimpulan: Aman.

g. **Konsistensi:** Ya.
   - Bukti: `php-crud/material_allocationCRD.php:68` (`COALESCE(NULLIF(bi.unit, ''), m.unit, '')`).
   - Kesimpulan: Aman, ambil unit dari RAB, fallback ke Master Material.

---
**File yang dibaca:** 
- `php-crud/material_allocationCRD.php`
- `php-crud/rabCRD.php`
- `php-func/user.valid.php`
- `php-func/function.all.php`
