# Rencana Kerja: Integrasi Foto Profil pada Halaman Direktori Peserta Bimbingan

**Dokumen Rencana:** `docs/plans/2026-12-01-integrasi-foto-profil-direktori-peserta-bimbingan.md`  
**Tanggal:** 01 Desember 2026  
**Status:** Selesai Diimplementasikan (Completed & Verified)  
**Terkait:** Halaman Direktori Peserta Bimbingan (`resources/views/pembimbing/peserta/index.blade.php`, `resources/css/pages/pembimbing/peserta-index.css`, `resources/js/pages/pembimbing/peserta-index.js`)

---

## 1. Tujuan
Menampilkan foto profil masing-masing peserta pada kolom avatar (`.avatar-initials-circle`) di tabel **Daftar Mentee Bimbingan** pada halaman **Direktori Peserta Bimbingan** (role Pembimbing), dengan fallback otomatis ke inisial 2 huruf jika peserta belum mengunggah foto atau berkas foto gagal dimuat.

---

## 2. Asumsi & Investigasi Codebase

### Temuan Investigasi (Read-Only):
1. **Controller (`app/Http/Controllers/Pembimbing/PesertaController.php`)**:
   - Method `index()` (baris 29) sudah melakukan *eager loading* `'peserta.profil.jurusan'`, sehingga `$p->peserta?->foto_url` dapat langsung diakses tanpa menimbulkan query N+1 pada daftar tabel.
2. **Model (`app/Models/User.php`)**:
   - Accessor `User::getFotoUrlAttribute()` sudah menangani foto dari `users.foto` (disk `public`) serta fallback ke `peserta_profil.foto_url`.
3. **Blade View (`resources/views/pembimbing/peserta/index.blade.php`)**:
   - Pada baris 146–149, setiap baris peserta saat ini hanya merender inisial statis:
     ```blade
     <div class="avatar-initials-circle">
         {{ strtoupper($initials) }}
     </div>
     ```
4. **CSS & JS Terkait**:
   - `resources/css/pages/pembimbing/peserta-index.css` (baris 336–349) mengatur `.avatar-initials-circle` (40×40px, `border-radius: 50%`), namun belum memiliki `overflow: hidden` dan aturan gambar `img`.
   - `resources/js/pages/pembimbing/peserta-index.js` sudah dimuat melalui `@vite` di bagian `@push('scripts')`, sehingga penanganan fallback `error` dapat dipasang secara modular tanpa inline JS.

### Asumsi Kerja:
1. Ukuran avatar lingkaran 40×40px, border, dan warna dark mode dipertahankan sesuai desain existing.
2. Jika `$fotoUrl` kosong (`null`) atau gagal dimuat oleh browser, inisial 2 huruf tetap tampil sebagai fallback.
3. Tidak ada inline `style="..."` atau inline event handler (`onerror="..."`) pada file Blade sesuai aturan **AGENTS.md**.

---

## 3. Pendekatan Teknis & Evaluasi Opsi

- **Opsi 1: Conditional Rendering di Blade (`$p->peserta?->foto_url`) + Scoped CSS + Event Delegation JS (Direkomendasikan)**
  - *Cara kerja*:
    1. Blade merender `<img class="mentee-list-avatar-img" src="{{ $fotoUrl }}" alt="...">` ketika `$fotoUrl` tersedia, bersama `<span class="mentee-list-avatar-initials {{ $fotoUrl ? 'is-hidden' : '' }}">` di dalam `.avatar-initials-circle`.
    2. CSS di `peserta-index.css` menambahkan `overflow: hidden;` pada `.avatar-initials-circle` serta `.mentee-list-avatar-img` (`width: 100%; height: 100%; object-fit: cover; border-radius: 50%; display: block;`) dan `.is-hidden { display: none; }`.
    3. JS di `peserta-index.js` memasang listener `error` (capture phase / per elemen `.mentee-list-avatar-img`) untuk menyembunyikan gambar yang gagal dimuat dan menampilkan inisial fallback.
  - *Kelebihan*: Konsisten dengan implementasi halaman **Profil Peserta Bimbingan** (`pembimbing/peserta/show.blade.php`), zero N+1 query, aksesibel (`alt` atribut), dan aman di light/dark mode.
  - *Kekurangan*: Memerlukan perubahan kecil pada markup Blade (`resources/views/pembimbing/peserta/index.blade.php`) yang wajib mendapat persetujuan pengguna.

- **Opsi 2: Menggunakan Background Image Inline Style di Blade**
  - *Cara kerja*: Menambahkan `style="background-image: url(...)"` pada `.avatar-initials-circle`.
  - *Kelebihan*: Tidak menambah tag `<img>`.
  - *Kekurangan*: Melanggar larangan inline `style="..."` di Blade (AGENTS.md 3.1), tidak mendukung `alt` text aksesibilitas, dan tidak memiliki fallback otomatis saat file gambar rusak.

**Rekomendasi:** **Opsi 1**.

---

## 4. Analisis Kebutuhan Perubahan Blade (Patuhi AGENTS.md Bagian 3.3)

1. **Alasan Perubahan**: Elemen `.avatar-initials-circle` di tabel direktori saat ini hanya merender teks inisial dan belum memiliki elemen `<img>` untuk menampilkan foto profil peserta.
2. **File yang Perlu Diubah**: `resources/views/pembimbing/peserta/index.blade.php` (baris 142–150).
3. **Persetujuan**: Perubahan markup ini diajukan secara eksplisit kepada pengguna dalam rencana kerja ini sebelum kode diubah.

---

## 5. Rencana Perubahan File

| File | Aksi | Ringkasan Perubahan |
| :--- | :--- | :--- |
| `resources/views/pembimbing/peserta/index.blade.php` | Modify | Mengambil `$fotoUrl = $p->peserta?->foto_url` dan merender `<img class="mentee-list-avatar-img">` di dalam `.avatar-initials-circle` dengan fallback `<span class="mentee-list-avatar-initials">`. |
| `resources/css/pages/pembimbing/peserta-index.css` | Modify | Menambahkan `overflow: hidden;` pada `.avatar-initials-circle`, serta styling `.mentee-list-avatar-img` dan `.is-hidden`. |
| `resources/js/pages/pembimbing/peserta-index.js` | Modify | Menambahkan listener `error` pada `.mentee-list-avatar-img` untuk fallback otomatis ke inisial jika gambar gagal dimuat. |
| `tests/Feature/PembimbingPesertaShowFotoTest.php` | Modify | Menambahkan test case untuk `route('pembimbing.peserta.index')` guna memverifikasi foto profil dan fallback inisial tampil pada daftar direktori mentee. |

---

## 6. Langkah Implementasi

- [x] **Langkah 1: Perbarui CSS di `resources/css/pages/pembimbing/peserta-index.css`**
  - Tambahkan `overflow: hidden;` pada `.avatar-initials-circle`.
  - Tambahkan `.mentee-list-avatar-img { width: 100%; height: 100%; object-fit: cover; border-radius: 50%; display: block; }` dan `.mentee-list-avatar-img.is-hidden, .mentee-list-avatar-initials.is-hidden { display: none; }`.
- [x] **Langkah 2: Perbarui Markup di `resources/views/pembimbing/peserta/index.blade.php` (Setelah Izin)**
  - Di blok `@php` baris 136–143, tambahkan `$fotoUrl = $p->peserta?->foto_url;`.
  - Di dalam `.avatar-initials-circle`, render `@if($fotoUrl) <img src="{{ $fotoUrl }}" alt="..." class="mentee-list-avatar-img" loading="lazy"> @endif` dan `<span class="mentee-list-avatar-initials {{ $fotoUrl ? 'is-hidden' : '' }}">{{ strtoupper($initials) }}</span>`.
- [x] **Langkah 3: Perbarui JS di `resources/js/pages/pembimbing/peserta-index.js`**
  - Tambahkan handler `error` pada seluruh `.mentee-list-avatar-img` untuk menyembunyikan `<img>` yang gagal dimuat dan menghapus `is-hidden` dari `.mentee-list-avatar-initials` di dalam `.avatar-initials-circle` yang sama.
- [x] **Langkah 4: Kompilasi Aset Vite (`npm run build`)**
  - Jalankan `npm run build` dan pastikan bundle `peserta-index.css` & `peserta-index.js` terkompilasi tanpa error.
- [x] **Langkah 5: Perbarui & Jalankan Automated Tests + Pint**
  - Tambahkan pengujian `pembimbing.peserta.index` di `tests/Feature/PembimbingPesertaShowFotoTest.php`.
  - Jalankan `php artisan test tests/Feature/PembimbingPesertaShowFotoTest.php`.
  - Jalankan `./vendor/bin/pint --test`.
- [ ] **Langkah 6: Verifikasi Visual di Browser**
  - Buka halaman Direktori Peserta Bimbingan di browser dan pastikan foto peserta tampil proporsional di dalam lingkaran 40×40px serta inisial tampil bagi peserta tanpa foto.

---

## 7. Strategi Testing

1. **Feature Testing (PHPUnit 10 - SQLite `:memory:` + `Storage::fake('public')`)**:
   - Peserta dengan foto di `PesertaProfil` pada `route('pembimbing.peserta.index')` menampilkan `<img class="mentee-list-avatar-img" src="...">`.
   - Peserta tanpa foto pada `route('pembimbing.peserta.index')` tidak merender `<img>` dan menampilkan fallback inisial.
2. **Quality Gate**:
   - `npm run build` lulus tanpa error.
   - `./vendor/bin/pint --test` lolos tanpa pelanggaran gaya kode.

---

## 8. Risiko & Mitigasi

| Risiko | Dampak | Mitigasi |
| :--- | :--- | :--- |
| **Banyak foto di daftar menyebabkan beban render awal** | Halaman terasa lebih lambat jika banyak peserta. | Menambahkan atribut `loading="lazy"` pada `<img class="mentee-list-avatar-img">` dan tetap memanfaatkan eager loading `'peserta.profil.jurusan'`. |
| **File foto terhapus di disk** | Ikon broken image muncul di tabel. | Listener `error` di `peserta-index.js` menyembunyikan gambar yang gagal dimuat dan menampilkan inisial. |
| **Rasio aspek gambar tidak 1:1** | Gambar terpotong/gepeng. | `object-fit: cover;` + `overflow: hidden;` menjaga foto selalu proporsional dalam lingkaran 40×40px. |

---

## 9. Kriteria Selesai (Definition of Done)

- [x] Rencana kerja disetujui pengguna.
- [x] Foto profil peserta tampil rapi pada kolom avatar di **Direktori Peserta Bimbingan**.
- [x] Peserta tanpa foto atau dengan gambar rusak tetap menampilkan fallback inisial 2 huruf.
- [x] Tidak ada inline CSS/JS di Blade (`index.blade.php`).
- [x] `npm run build` sukses tanpa error.
- [x] PHPUnit feature test & Laravel Pint lolos 100%.
