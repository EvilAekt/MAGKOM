# Plan: Perbaikan Akses 403 Saat Pembimbing Membuka Berkas PDF Logbook Peserta

**Tanggal**: 2026-12-01  
**Target Modul**: Pembimbing — Logbook Mingguan (`/pembimbing/logbook`)

---

## 1. Tujuan

Memperbaiki error **403 Akses Ditolak** yang dialami Pembimbing (serta Admin/SuperAdmin yang mengakses modul pembimbing) ketika mengklik tautan **"Berkas PDF"** pada daftar logbook peserta di halaman `/pembimbing/logbook`, agar berkas PDF lampiran logbook dapat dibuka/diunduh dengan otorisasi yang tepat.

---

## 2. Analisis Root Cause & Asumsi

### Root Cause
1. Pada [resources/views/pembimbing/logbook/index.blade.php](file:///d:/MAGKOM/resources/views/pembimbing/logbook/index.blade.php#L290-L295), tombol **"Berkas PDF"** mengarah ke route `peserta.logbook.lampiran`:
   ```blade
   <a href="{{ route('peserta.logbook.lampiran', $log) }}" ...>
   ```
2. Di [routes/web.php](file:///d:/MAGKOM/routes/web.php#L159-L197), route `peserta.logbook.lampiran` (`/peserta/logbook/{logbook}/lampiran`) berada di dalam grup middleware portal peserta yang menerapkan `role:peserta`.
3. Akibatnya, saat akun **Pembimbing** mengklik tautan tersebut, middleware `role:peserta` langsung menolak request dengan **403 Akses Ditolak** sebelum menyentuh controller maupun policy.
4. Padahal secara domain, [App\Policies\LogbookPolicy::view()](file:///d:/MAGKOM/app/Policies/LogbookPolicy.php#L19-L32) **sudah mengizinkan** `pembimbing_id === $user->id`, `isAdmin()`, dan `isSuperAdmin()`, serta [App\Services\Peserta\LogbookAttachmentService](file:///d:/MAGKOM/app/Http/Controllers/Peserta/LogbookController.php#L29) sudah tersedia untuk menangani respons unduhan/pratinjau dari disk privat.

### Pertanyaan Terbuka
1. Karena perbaikan memerlukan penggantian `route('peserta.logbook.lampiran', $log)` menjadi `route('pembimbing.logbook.lampiran', $log)` pada `resources/views/pembimbing/logbook/index.blade.php` baris 291, apakah Anda menyetujui perubahan 1 baris atribut `href` pada file Blade tersebut?

---

## 3. Pendekatan Teknis

- **Opsi 1 (Terpilih — Parity dengan Modul Tugas)**: Menambahkan route khusus `pembimbing.logbook.lampiran` di dalam grup `pembimbing` (`permission:bimbingan.logbook-tugas`) yang memanggil `Pembimbing\LogbookReviewController::unduhLampiran(Logbook $logbook)`, menggunakan `Gate::authorize('view', $logbook)` dan `LogbookAttachmentService::downloadResponse($logbook)`, lalu memperbarui link di `pembimbing/logbook/index.blade.php`.
  - *Kelebihan*: Konsisten dengan pola `pembimbing.tugas.lampiran` vs `peserta.tugas.lampiran`, tetap menjaga isolasi middleware `role:peserta` dan `role:pembimbing,admin,superadmin`, tidak menduplikasi logika download file, dan menjaga audit/RBAC `permission:bimbingan.logbook-tugas`.
  - *Kekurangan*: Menyentuh 1 baris `href` di `resources/views/pembimbing/logbook/index.blade.php` (butuh persetujuan user).
- **Opsi 2**: Membuka middleware route `peserta.logbook.lampiran` agar bisa diakses oleh `role:peserta,pembimbing,admin,superadmin`.
  - *Kelebihan*: Tidak perlu mengubah file Blade.
  - *Kekurangan*: Mencampur batas keamanan antar portal (`/peserta/*` diakses oleh non-peserta) dan melewati middleware `permission:bimbingan.logbook-tugas` serta `superadmin.readonly`.

---

## 4. Perubahan File

| File | Aksi | Ringkasan Perubahan |
| :--- | :--- | :--- |
| `routes/web.php` | Modify | Menambahkan route `GET /pembimbing/logbook/{logbook}/lampiran` dengan nama `pembimbing.logbook.lampiran` di dalam grup `permission:bimbingan.logbook-tugas`. |
| `app/Http/Controllers/Pembimbing/LogbookReviewController.php` | Modify | Meng-inject `LogbookAttachmentService` pada constructor dan menambahkan method `unduhLampiran(Logbook $logbook): Response` dengan `Gate::authorize('view', $logbook)`. |
| `resources/views/pembimbing/logbook/index.blade.php` | Modify *(Butuh Persetujuan)* | Mengubah `href="{{ route('peserta.logbook.lampiran', $log) }}"` menjadi `href="{{ route('pembimbing.logbook.lampiran', $log) }}"` pada baris 291. |
| `tests/Feature/Pembimbing/LogbookLampiranTest.php` *(atau test file terkait)* | Create / Modify | Menambahkan Feature Test untuk verifikasi akses pembimbing pemilik bimbingan (200 OK), pembimbing lain (403 IDOR check), peserta (403 di route pembimbing), dan admin/superadmin. |

---

## 5. Langkah Implementasi

- [ ] **Route**: Tambahkan `Route::get('/logbook/{logbook}/lampiran', [PembimbingLogbookReviewController::class, 'unduhLampiran'])->name('logbook.lampiran');` di [routes/web.php](file:///d:/MAGKOM/routes/web.php#L235-L238) di dalam grup `permission:bimbingan.logbook-tugas`.
- [ ] **Controller**: Pada [app/Http/Controllers/Pembimbing/LogbookReviewController.php](file:///d:/MAGKOM/app/Http/Controllers/Pembimbing/LogbookReviewController.php), tambahkan dependency `LogbookAttachmentService $attachmentService` dan method `unduhLampiran(Logbook $logbook): Response` yang memanggil `Gate::authorize('view', $logbook)` lalu mengembalikan `$this->attachmentService->downloadResponse($logbook)`.
- [ ] **Blade View** *(Setelah persetujuan user)*: Pada [resources/views/pembimbing/logbook/index.blade.php](file:///d:/MAGKOM/resources/views/pembimbing/logbook/index.blade.php#L291), ubah `route('peserta.logbook.lampiran', $log)` menjadi `route('pembimbing.logbook.lampiran', $log)`.
- [ ] **Testing**: Tambahkan/jalankan PHPUnit Feature Test untuk memastikan otorisasi dan respons unduhan berjalan sesuai `LogbookPolicy::view` dan tidak membuka celah IDOR.
- [ ] **Quality Gate**: Jalankan `./vendor/bin/pint --test` dan `./vendor/bin/phpstan analyse` pada file terkait (jika environment PHP tersedia).

---

## 6. Strategi Testing

- **Happy Path**:
  - Pembimbing yang membimbing peserta (`penempatan.pembimbing_id === pembimbing.id`) mengakses `GET /pembimbing/logbook/{logbook}/lampiran` → **200 OK** dengan header PDF/download yang valid.
  - Admin atau SuperAdmin (read-only GET) mengakses `GET /pembimbing/logbook/{logbook}/lampiran` → **200 OK**.
- **Sad Path (Security / IDOR / RBAC)**:
  - Pembimbing lain yang **bukan** pembimbing peserta tersebut mengakses `GET /pembimbing/logbook/{logbook}/lampiran` → **403 Forbidden** (`LogbookPolicy::view`).
  - Peserta mengakses `GET /pembimbing/logbook/{logbook}/lampiran` → **403 Forbidden** (`role:pembimbing,admin,superadmin`).
  - Logbook tanpa `file_laporan` atau file tidak ditemukan → **404 Not Found** (sesuai perilaku `LogbookAttachmentService`).

---

## 7. Risiko & Mitigasi

| Risiko | Dampak | Mitigasi |
| :--- | :--- | :--- |
| Pembimbing mengakses PDF peserta lain (IDOR) | Kebocoran dokumen logbook antar bimbingan | `Gate::authorize('view', $logbook)` memvalidasi `penempatan->pembimbing_id === $user->id`. |
| Perubahan pada file Blade tanpa izin | Melanggar aturan `.agents/rules/AGENTS.md` §3.3 | Meminta persetujuan eksplisit user untuk mengubah 1 baris `route(...)` di `pembimbing/logbook/index.blade.php`. |
| SuperAdmin terblokir oleh `superadmin.readonly` | SuperAdmin tidak bisa melihat lampiran | Middleware `superadmin.readonly` mengizinkan method `GET`/`HEAD`, sehingga route `GET` tetap dapat diakses read-only sesuai `LogbookPolicy::view`. |

---

## 8. Kriteria Selesai (Definition of Done)

- [ ] Pembimbing dapat membuka/mengunduh berkas PDF logbook peserta bimbingannya tanpa error 403.
- [ ] Pembimbing lain tetap mendapat 403 saat mencoba mengakses lampiran logbook bukan bimbingannya.
- [ ] Perubahan Blade hanya pada atribut `href` baris 291 dengan persetujuan user.
- [ ] Feature Test lulus tanpa regresi.

---

## Saran Lanjutan (Di Luar Scope Utama)
- Pada [resources/views/pembimbing/dashboard/partials/_tab_antrean.blade.php](file:///d:/MAGKOM/resources/views/pembimbing/dashboard/partials/_tab_antrean.blade.php#L55-L59), label `"Berkas PDF Tersedia"` saat ini hanya berupa teks `<span>`; jika diinginkan, dapat dijadikan tautan langsung ke `route('pembimbing.logbook.lampiran', $logbook)` agar pembimbing bisa membuka PDF langsung dari tab antrean dashboard.
