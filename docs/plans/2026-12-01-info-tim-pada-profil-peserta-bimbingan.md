# Rencana Kerja: Penambahan Informasi Asal Tim pada Detail Profil Peserta Bimbingan

**Dokumen Rencana:** `docs/plans/2026-12-01-info-tim-pada-profil-peserta-bimbingan.md`  
**Tanggal:** 01 Desember 2026  
**Status:** Selesai Diimplementasikan (Completed & Verified)  
**Terkait:** Direktori & Profil Peserta Bimbingan Pembimbing (`app/Http/Controllers/Pembimbing/PesertaController.php`, `resources/views/pembimbing/peserta/show.blade.php`, `resources/css/pages/pembimbing/peserta-show.css`)

---

## 1. Tujuan
1. Memastikan halaman **Direktori Peserta Bimbingan** (`pembimbing.peserta.index`) tetap menampilkan **seluruh peserta bimbingan secara per-individu** (baik peserta jalur individu maupun seluruh anggota tim mulai dari Ketua hingga Anggota, bukan digabung atas nama tim).
2. Menambahkan informasi **Tim Magang** (nama tim beserta peran: **Ketua Tim** atau **Anggota Tim**) pada panel **DATA PESERTA** di sisi kanan hero card pada halaman **Profil Peserta Bimbingan** (`pembimbing.peserta.show`) khusus bagi peserta yang berasal dari pendaftaran tim/kelompok.

---

## 2. Investigasi Codebase (Read-Only)

1. **Direktori Peserta Bimbingan (`Pembimbing\PesertaController@index`)**:
   - Query saat ini (`app/Http/Controllers/Pembimbing/PesertaController.php:29-34`) sudah mengambil seluruh record `Penempatan` milik pembimbing tanpa deduplikasi/penggabungan tim, sehingga peserta individu maupun seluruh personel tim (ketua dan anggota) sudah tampil satu per satu.
   - Eager loading dapat dilengkapi dengan `'pendaftaran.kelompokMagang'` agar bila dibutuhkan untuk pencarian nama tim (`q`), nama tim juga dapat dicari di direktori tanpa N+1 query.
2. **Detail Profil Peserta Bimbingan (`Pembimbing\PesertaController@show` & `show.blade.php`)**:
   - Pada `PesertaController@show` (baris 150–157), relasi yang di-load adalah `'pendaftaran'`, namun belum menyertakan `'pendaftaran.kelompokMagang'`.
   - Pada `resources/views/pembimbing/peserta/show.blade.php` (baris 75–98), bagian kanan hero card (`.mentee-hero-right` -> `.data-peserta-grid`) saat ini hanya menampilkan:
     - `EMAIL` | `TELEPON / WA`
     - `PROGRAM STUDI` / `KOMPETENSI KEAHLIAN` | `NIM` / `NISN`
     - `BIDANG` (`.cell-full-width`)
   - Belum ada sel informasi asal tim bagi peserta yang merupakan ketua maupun anggota dari suatu kelompok/tim.

---

## 3. Pendekatan Teknis

1. **Controller (`app/Http/Controllers/Pembimbing/PesertaController.php`)**:
   - Pada `show()`: tambahkan eager loading `'pendaftaran.kelompokMagang'` di `$penempatan->load([...])` agar data tim tersedia tanpa query tambahan.
   - Pada `index()`: pertahankan seluruh baris per-peserta (tidak ada deduplikasi kelompok) dan dukung pencarian nama tim (`orWhereHas('pendaftaran.kelompokMagang', ...)`).
2. **Blade View (`resources/views/pembimbing/peserta/show.blade.php`)**:
   - Di blok `@php`, cek apakah peserta tergabung dalam tim:
     - `$kelompokMagang = $penempatan->pendaftaran?->kelompokMagang;`
     - `$isTimPeserta = $penempatan->isKelompok() || $kelompokMagang !== null;`
     - `$isKetuaTim = $isTimPeserta && (int) ($kelompokMagang?->ketua_user_id ?? $penempatan->pendaftaran?->user_id) === (int) $penempatan->peserta_id;`
   - Di dalam `.data-peserta-grid` (panel kanan **DATA PESERTA**):
     - Jika `$isTimPeserta` bernilai `true`: tampilkan sel `BIDANG` berdampingan dengan sel baru **TIM MAGANG** (atau 2 kolom rapi dalam `.data-peserta-grid`) yang menampilkan nama tim (`$kelompokMagang?->nama_kelompok ?? 'Tim Magang'`) serta badge peran (`Ketua Tim` / `Anggota Tim`).
     - Jika `$isTimPeserta` bernilai `false` (peserta individu): pertahankan sel `BIDANG` sebagai `.cell-full-width` tanpa perubahan tampilan.
3. **CSS (`resources/css/pages/pembimbing/peserta-show.css`)**:
   - Tambahkan styling badge peran tim yang selaras dengan tema Navy/Amber pada `.mentee-hero-right` (`.data-peserta-tim-badge`, `.is-ketua`, `.is-anggota`).

---

## 4. Analisis Kebutuhan Perubahan Blade (Patuhi AGENTS.md Bagian 3.3)

1. **Alasan Perubahan**: Panel **DATA PESERTA** (`.data-peserta-grid`) di sisi kanan hero card belum memiliki elemen sel untuk menampilkan nama tim dan peran tim (Ketua/Anggota) ketika peserta berasal dari jalur kelompok.
2. **File yang Perlu Diubah**: `resources/views/pembimbing/peserta/show.blade.php` (baris 36–43 dan 94–98).
3. **Persetujuan**: Perubahan markup kecil ini diajukan secara eksplisit kepada pengguna untuk disetujui sebelum implementasi.

---

## 5. Rencana Perubahan File

| File | Aksi | Ringkasan Perubahan |
| :--- | :---: | :--- |
| `app/Http/Controllers/Pembimbing/PesertaController.php` | Modify | Menambahkan eager loading `pendaftaran.kelompokMagang` di `show()` dan pencarian nama kelompok di `index()`. |
| `resources/views/pembimbing/peserta/show.blade.php` | Modify | Menambahkan sel **TIM MAGANG** (nama tim + badge peran `Ketua Tim`/`Anggota Tim`) di `.data-peserta-grid` (sisi kanan **DATA PESERTA**) secara kondisional untuk peserta tim. |
| `resources/css/pages/pembimbing/peserta-show.css` | Modify | Menambahkan styling badge peran tim `.data-peserta-tim-badge` yang selaras dengan desain hero card navy. |
| `tests/Feature/PembimbingPesertaShowFotoTest.php` | Modify | Menambahkan test case untuk memverifikasi: direktori menampilkan seluruh anggota tim (ketua & anggota), dan halaman profil menampilkan nama tim serta peran yang tepat pada **DATA PESERTA** (ketua vs anggota), sedangkan peserta individu tidak menampilkan info tim. |

---

## 6. Langkah Implementasi

- [x] **Langkah 1: Perbarui `app/Http/Controllers/Pembimbing/PesertaController.php`**
  - Tambahkan `'pendaftaran.kelompokMagang'` pada `$penempatan->load([...])` di `show()`.
  - Tambahkan `orWhereHas('pendaftaran.kelompokMagang', ...)` pada pencarian `q` di `index()`.
- [x] **Langkah 2: Perbarui CSS di `resources/css/pages/pembimbing/peserta-show.css`**
  - Tambahkan `.data-peserta-tim-wrap`, `.data-peserta-tim-badge`, `.data-peserta-tim-badge.is-ketua`, dan `.data-peserta-tim-badge.is-anggota`.
- [x] **Langkah 3: Perbarui Markup di `resources/views/pembimbing/peserta/show.blade.php` (Setelah Izin)**
  - Tampilkan sel **TIM MAGANG** di dalam `.data-peserta-grid` ketika `$isTimPeserta` bernilai `true`.
- [x] **Langkah 4: Kompilasi Aset Vite (`npm run build`)**
  - Jalankan `npm run build` dan pastikan `peserta-show.css` terkompilasi bersih.
- [x] **Langkah 5: Perbarui & Jalankan Automated Tests + Pint**
  - Tambahkan pengujian skenario ketua tim, anggota tim, dan peserta individu di `tests/Feature/PembimbingPesertaShowFotoTest.php`.
  - Jalankan `php artisan test tests/Feature/PembimbingPesertaShowFotoTest.php`.
  - Jalankan `./vendor/bin/pint --test`.

---

## 7. Kriteria Selesai (Definition of Done)

- [x] Rencana kerja disetujui pengguna.
- [x] Direktori Peserta Bimbingan menampilkan seluruh peserta individu maupun seluruh anggota tim (ketua dan anggota) per-baris.
- [x] Halaman Profil Peserta Bimbingan menampilkan nama tim dan peran (**Ketua Tim** / **Anggota Tim**) di panel kanan **DATA PESERTA** bagi peserta tim, dan tidak menampilkannya bagi peserta individu.
- [x] `npm run build`, PHPUnit tests, dan `./vendor/bin/pint --test` lolos 100%.
