# Plan: Hapus Ikon Gembok Duplikat di Bawah Menu Surat Selesai Magang Sidebar Peserta

**Tanggal**: 2026-12-01  
**Target Modul**: Layout Portal Peserta (`resources/views/layouts/peserta.blade.php`)

---

## 1. Tujuan

Menghapus blok markup duplikat/yatim `<span class="badge-locked">...</span></div>` yang muncul di bawah item menu **Surat Selesai Magang** pada sidebar peserta ketika peserta belum berstatus diterima (`!$isDiterima`).

---

## 2. Analisis Root Cause & Pertanyaan Terbuka

### Root Cause
Pada [resources/views/layouts/peserta.blade.php](file:///d:/MAGKOM/resources/views/layouts/peserta.blade.php#L190-L198), di dalam cabang `@else` (`!$isDiterima`), tepat setelah penutup `</div>` milik item terkunci **Surat Selesai Magang** (baris 193), terdapat sisa potongan tag `<span class="badge-locked">...</span></div>` (baris 194–197) yang tidak memiliki pembuka `<div class="nav-item-link locked">`. Akibatnya, muncul satu ikon gembok ekstra di bawah menu Surat Selesai Magang sekaligus berpotensi merusak struktur DOM `<nav class="sidebar-nav">`.

### Pertanyaan Terbuka
1. Karena perbaikan ini menghapus 4 baris markup duplikat pada [resources/views/layouts/peserta.blade.php](file:///d:/MAGKOM/resources/views/layouts/peserta.blade.php#L194-L197), apakah Anda menyetujui perubahan tersebut?

---

## 3. Pendekatan Teknis

- **Opsi 1 (Terpilih)**: Menghapus langsung blok duplikat `<span class="badge-locked">...</span></div>` pada baris 194–197 di `resources/views/layouts/peserta.blade.php`.
  - *Kelebihan*: Membersihkan markup HTML yang tidak valid (`</div>` berlebih) dan menghilangkan ikon gembok ekstra tanpa memengaruhi CSS/JS.
  - *Kekurangan*: Menyentuh 1 file Blade (memerlukan persetujuan user).
- **Opsi 2**: Menyembunyikannya dengan CSS `display: none`.
  - *Kelebihan*: Tidak menyentuh Blade.
  - *Kekurangan*: Menyisakan tag `</div>` yatim yang merusak struktur HTML `<nav class="sidebar-nav">`.

---

## 4. Perubahan File

| File | Aksi | Ringkasan Perubahan |
| :--- | :--- | :--- |
| `resources/views/layouts/peserta.blade.php` | Modify *(Butuh Persetujuan)* | Menghapus blok duplikat `<span class="badge-locked">...</span></div>` pada baris 194–197 di bawah item menu `Surat Selesai Magang`. |

---

## 5. Langkah Implementasi

- [ ] *(Setelah persetujuan user)* Hapus baris 194–197 di [resources/views/layouts/peserta.blade.php](file:///d:/MAGKOM/resources/views/layouts/peserta.blade.php#L194-L197).
- [ ] Verifikasi jumlah tag pembuka dan penutup `<div ...>` di dalam `<nav class="sidebar-nav">` sudah seimbang dan tidak ada gembok ekstra saat login sebagai peserta yang belum diterima (`!$isDiterima`).
- [ ] Jalankan PHPUnit test terkait layout/dashboard peserta (`php artisan test --filter=Peserta`).

---

## 6. Strategi Testing

- **Visual Check**: Login sebagai peserta yang belum diterima magang (mis. `ketua.fototim@gmail.com`) → pastikan di sidebar hanya ada 1 ikon gembok di samping masing-masing menu terkunci (`Logbook Mingguan`, `Tugas & Progres`, `Surat Selesai Magang`) dan tidak ada ikon gembok ekstra di bawahnya.
- **Automated Test**: Jalankan `php artisan test --filter=Peserta` untuk memastikan tidak ada regresi pada test portal peserta.

---

## 7. Risiko & Mitigasi

| Risiko | Dampak | Mitigasi |
| :--- | :--- | :--- |
| Menghapus `</div>` yang masih berpasangan | Struktur sidebar berantakan | Sudah diverifikasi bahwa baris 194–197 adalah duplikat setelah `</div>` penutup item `Surat Selesai Magang` (baris 193). |

---

## 8. Kriteria Selesai (Definition of Done)

- [ ] Tidak ada ikon gembok yatim di bawah menu **Surat Selesai Magang** pada sidebar peserta.
- [ ] Struktur HTML `<nav class="sidebar-nav">` valid dan seimbang.
- [ ] PHPUnit test terkait peserta lulus.
