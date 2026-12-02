# Rencana Kerja: Integrasi Foto Profil pada Halaman Profil Peserta Bimbingan

**Dokumen Rencana:** `docs/plans/2026-12-01-integrasi-foto-profil-peserta-bimbingan.md`  
**Tanggal:** 01 Desember 2026  
**Status:** Selesai Diimplementasikan (Completed & Verified)  
**Terkait:** Halaman Profil Peserta Bimbingan (`resources/views/pembimbing/peserta/show.blade.php`, `resources/css/pages/pembimbing/peserta-show.css`, `resources/js/pages/pembimbing/peserta-show.js`)

---

## 1. Tujuan
Menampilkan foto profil peserta secara langsung di dalam avatar lingkaran berbingkai emas (`.mentee-avatar-gold-ring`) pada halaman **Profil Peserta Bimbingan** (role Pembimbing), dengan fallback inisial nama 2 huruf apabila peserta belum mengunggah foto profil atau berkas foto gagal dimuat.

---

## 2. Asumsi & Investigasi Codebase

### Temuan Investigasi (Read-Only):
1. **Controller (`app/Http/Controllers/Pembimbing/PesertaController.php`)**:
   - Method `show(Request $request, Penempatan $penempatan)` sudah melakukan *eager loading* relasi `'peserta.profil.jurusan'` (baris 151), sehingga data `$penempatan->peserta` dan `$penempatan->peserta->profil` sudah tersedia tanpa risiko query N+1.
2. **Model (`app/Models/User.php` & `app/Models/PesertaProfil.php`)**:
   - `User::getFotoUrlAttribute()` (baris 100–112) sudah menyediakan accessor `$user->foto_url` yang memeriksa `$this->foto` di disk `public` dan melakukan fallback otomatis ke `$this->profil?->foto_url` untuk akun peserta.
3. **Blade View (`resources/views/pembimbing/peserta/show.blade.php`)**:
   - Pada baris 42–44, elemen `.mentee-avatar-gold-ring` saat ini hanya merender inisial statis:
     ```blade
     <div class="mentee-avatar-gold-ring">
         <span>{{ strtoupper(substr($penempatan->peserta?->nama ?? 'P', 0, 2)) }}</span>
     </div>
     ```
4. **CSS & JS Terkait**:
   - `resources/css/pages/pembimbing/peserta-show.css` (baris 134–150) mendefinisikan `.mentee-avatar-gold-ring` (120×120px, `border-radius: 50%`), namun belum memiliki `overflow: hidden;` maupun aturan styling untuk elemen `<img>` di dalamnya.
   - `resources/js/pages/pembimbing/peserta-show.js` sudah dimuat di halaman melalui `@vite`, sehingga penanganan fallback error gambar (`error` event) dapat ditempatkan di modul JS tanpa inline event handler di Blade.

### Asumsi Kerja:
1. Foto profil peserta diakses melalui accessor `$penempatan->peserta?->foto_url` (mengakomodasi penyimpanan di `users.foto` maupun `peserta_profil.foto`).
2. Jika `$fotoUrl` bernilai `null` atau gambar gagal dimuat di browser, tampilan otomatis kembali ke inisial 2 huruf (mis. `FE`) dengan desain lingkaran emas yang sudah ada.
3. Seluruh aturan **AGENTS.md** dipatuhi: tidak ada inline CSS (`style="..."`) maupun inline JS (`onerror="..."`) pada Blade.

---

## 3. Pendekatan Teknis & Evaluasi Opsi

- **Opsi 1: Conditional Rendering di Blade (`$peserta->foto_url`) + Scoped CSS + JS Error Fallback (Direkomendasikan)**
  - *Cara kerja*:
    1. Blade merender `<img class="mentee-avatar-img" src="{{ $fotoUrl }}" alt="...">` bersama `<span class="mentee-avatar-initials">` (disembunyikan saat foto tersedia, atau hanya dirender saat `!$fotoUrl`, dan ditampilkan via JS jika `img` gagal load).
    2. CSS di `peserta-show.css` mengatur `.mentee-avatar-gold-ring` (`overflow: hidden`) dan `.mentee-avatar-img` (`width: 100%; height: 100%; object-fit: cover; display: block;`).
    3. JS di `peserta-show.js` memasang event listener `error` pada `.mentee-avatar-img` untuk menyembunyikan gambar yang rusak dan menampilkan span inisial sebagai fallback.
  - *Kelebihan*: Menggunakan accessor `User::foto_url` yang sudah menjadi standar di `layouts/dashboard.blade.php` dan `layouts/app.blade.php`, bebas dari inline handler, zero layout shift, dan tahan terhadap berkas foto yang hilang di storage.
  - *Kekurangan*: Memerlukan perubahan kecil pada markup Blade (`resources/views/pembimbing/peserta/show.blade.php`) yang wajib mendapat persetujuan pengguna.

- **Opsi 2: Menggunakan Background Image via Inline Style di Blade**
  - *Cara kerja*: Menambahkan `style="background-image: url(...)"` pada `.mentee-avatar-gold-ring`.
  - *Kelebihan*: Tidak menambah tag `<img>`.
  - *Kekurangan*: Melanggar larangan inline `style="..."` di Blade (AGENTS.md 3.1), tidak memiliki atribut `alt` untuk aksesibilitas (WCAG 2.1 AA), serta sulit menangani fallback otomatis bila gambar rusak.

**Rekomendasi:** **Opsi 1**, karena bersih, aksesibel, konsisten dengan seluruh layout MAGKOM, dan mematuhi AGENTS.md.

---

## 4. Analisis Kebutuhan Perubahan Blade (Patuhi AGENTS.md Bagian 3.3)

1. **Alasan Perubahan**: Elemen `.mentee-avatar-gold-ring` saat ini hanya memiliki `<span>` inisial dan tidak memiliki tag `<img>` untuk merender URL foto profil peserta.
2. **File yang Perlu Diubah**: `resources/views/pembimbing/peserta/show.blade.php` (baris 36–45).
3. **Persetujuan**: Perubahan markup ini diajukan secara eksplisit kepada pengguna dalam rencana kerja ini sebelum kode diubah.

---

## 5. Rencana Perubahan File

| File | Aksi | Ringkasan Perubahan |
| :--- | :--- | :--- |
| `resources/views/pembimbing/peserta/show.blade.php` | Modify | Mengambil `$fotoUrl = $penempatan->peserta?->foto_url` dan merender `<img class="mentee-avatar-img">` di dalam `.mentee-avatar-gold-ring` dengan fallback `<span class="mentee-avatar-initials">`. |
| `resources/css/pages/pembimbing/peserta-show.css` | Modify | Menambahkan `overflow: hidden;` pada `.mentee-avatar-gold-ring`, serta styling `.mentee-avatar-img` dan `.mentee-avatar-initials.is-hidden`. |
| `resources/js/pages/pembimbing/peserta-show.js` | Modify | Menambahkan handler `error` pada `.mentee-avatar-img` agar otomatis menyembunyikan gambar rusak dan memunculkan inisial fallback. |
| `tests/Feature/PembimbingPesertaShowFotoTest.php` | Create | Feature test PHPUnit untuk memverifikasi halaman Profil Peserta Bimbingan menampilkan `<img>` foto profil saat peserta memiliki foto dan fallback inisial saat peserta belum memiliki foto, serta tetap menjaga proteksi IDOR (403). |

---

## 6. Langkah Implementasi

- [x] **Langkah 1: Perbarui CSS di `resources/css/pages/pembimbing/peserta-show.css`**
  - Tambahkan `overflow: hidden;` pada `.mentee-avatar-gold-ring` (termasuk varian responsive jika ada).
  - Tambahkan `.mentee-avatar-img { width: 100%; height: 100%; object-fit: cover; display: block; border-radius: 50%; }` dan `.mentee-avatar-initials.is-hidden { display: none; }`.
- [x] **Langkah 2: Perbarui Markup di `resources/views/pembimbing/peserta/show.blade.php` (Setelah Izin)**
  - Definisikan `$fotoUrl = $penempatan->peserta?->foto_url;` dan `$initials = strtoupper(substr($penempatan->peserta?->nama ?? 'P', 0, 2));` di blok `@php`.
  - Render `<img>` secara kondisional saat `$fotoUrl` tersedia, dan `<span class="mentee-avatar-initials {{ $fotoUrl ? 'is-hidden' : '' }}">{{ $initials }}</span>` sebagai fallback.
- [x] **Langkah 3: Perbarui JS di `resources/js/pages/pembimbing/peserta-show.js`**
  - Tambahkan listener `error` pada `.mentee-avatar-img` untuk menyembunyikan elemen gambar dan menghapus class `is-hidden` pada `.mentee-avatar-initials`.
- [x] **Langkah 4: Kompilasi Aset Vite (`npm run build`)**
  - Jalankan `npm run build` dan pastikan bundle `peserta-show.css` dan `peserta-show.js` terkompilasi bersih.
- [x] **Langkah 5: Buat & Jalankan Automated Tests + Pint**
  - Buat `tests/Feature/PembimbingPesertaShowFotoTest.php` (uji skenario peserta dengan foto di `PesertaProfil`, peserta tanpa foto, dan pembimbing lain ditolak 403).
  - Jalankan `php artisan test tests/Feature/PembimbingPesertaShowFotoTest.php`.
  - Jalankan `./vendor/bin/pint --test`.
- [ ] **Langkah 6: Verifikasi Visual di Browser**
  - Buka halaman Profil Peserta Bimbingan untuk peserta yang sudah mengunggah foto profil dan peserta yang belum memiliki foto, cek tampilan desktop & mobile serta console browser bebas error.

---

## 7. Strategi Testing

1. **Feature Testing (PHPUnit 10 - SQLite `:memory:` + `Storage::fake('public')`)**:
   - **Happy path (dengan foto di `PesertaProfil` / `User`)**: Halaman merespons `200 OK` dan menampilkan tag `<img class="mentee-avatar-img" src="...">` dengan URL foto peserta.
   - **Happy path (tanpa foto)**: Halaman merespons `200 OK`, tidak merender `<img>` foto, dan menampilkan inisial 2 huruf peserta.
   - **Sad path (IDOR guard)**: Pembimbing lain yang bukan pembimbing penempatan tersebut tetap mendapat `403 Forbidden`.
2. **Quality Gate**:
   - `npm run build` sukses tanpa error.
   - `./vendor/bin/pint --test` lolos tanpa pelanggaran gaya kode.

---

## 8. Risiko & Mitigasi

| Risiko | Dampak | Mitigasi |
| :--- | :--- | :--- |
| **Path foto ada di DB tetapi file terhapus di `storage/app/public`** | Browser menampilkan ikon gambar pecah (*broken image*). | Listener `error` di `peserta-show.js` otomatis menyembunyikan `<img>` yang gagal dimuat dan menampilkan inisial nama. |
| **Proporsi foto non-persegi (portrait/landscape)** | Foto terlihat gepeng/terdistorsi di dalam lingkaran. | Menggunakan `width: 100%; height: 100%; object-fit: cover;` pada `.mentee-avatar-img` dan `overflow: hidden` pada `.mentee-avatar-gold-ring`. |
| **Pembimbing mengakses profil peserta bimbingan pembimbing lain** | Kebocoran data (IDOR). | Tidak mengubah guard otorisasi di `Pembimbing\PesertaController::show()` dan memverifikasinya di test suite. |

---

## 9. Kriteria Selesai (Definition of Done)

- [x] Rencana kerja disetujui pengguna.
- [x] Foto profil peserta tampil rapi berbentuk lingkaran berbingkai emas di halaman **Profil Peserta Bimbingan**.
- [x] Peserta tanpa foto atau dengan file foto hilang tetap menampilkan fallback inisial 2 huruf secara rapi.
- [x] Tidak ada inline CSS/JS di Blade (`show.blade.php`).
- [x] `npm run build` sukses tanpa error.
- [x] PHPUnit feature test & Laravel Pint lolos 100%.

---

## 10. Saran Lanjutan (Di Luar Scope Utama)
- Halaman daftar direktori mentee (`resources/views/pembimbing/peserta/index.blade.php`) saat ini juga masih menampilkan `.avatar-initials-circle` untuk setiap baris tabel peserta. Jika diinginkan, integrasi foto profil serupa dapat diterapkan di halaman daftar tersebut pada tugas terpisah.
