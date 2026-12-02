# Plan: Penyelarasan Teks Placeholder Formulir Pendaftaran (`register.blade.php`) dengan Halaman Ganti Kata Sandi

**Tanggal**: 2026-12-01  
**Target Modul**: Auth — Pendaftaran Akun (`/register`)

---

## 1. Tujuan

Menyelaraskan teks *placeholder* pada formulir pendaftaran ([resources/views/auth/register.blade.php](file:///d:/MAGKOM/resources/views/auth/register.blade.php)) agar menggunakan bahasa Indonesia yang rapi, konsisten, dan informatif seperti pada halaman **Ganti Kata Sandi** ([resources/views/auth/ganti-password.blade.php](file:///d:/MAGKOM/resources/views/auth/ganti-password.blade.php)) — khususnya mengganti `"Password"` dan `"Confirm password"` (serta placeholder berbahasa Inggris/terpotong lainnya seperti `"Full name"` dan `"No"`).

---

## 2. Asumsi & Pertanyaan Terbuka

### Asumsi Kerja
- Tidak ada test di `tests/` yang melakukan assertion terhadap string `"Confirm password"` atau `"Full name"`.
- Perubahan hanya menyasar atribut `placeholder="..."` pada elemen `<input>` di `resources/views/auth/register.blade.php` tanpa mengubah `name`, `id`, `aria-label`, struktur HTML, CSS, maupun JavaScript.
- Sesuai aturan proyek (`.agents/rules/AGENTS.md` §3.3), pengubahan file Blade (`resources/views/auth/register.blade.php`) memerlukan persetujuan eksplisit pengguna.

### Pertanyaan Terbuka
1. Apakah Anda menyetujui perubahan atribut `placeholder` pada [resources/views/auth/register.blade.php](file:///d:/MAGKOM/resources/views/auth/register.blade.php) untuk field Kata Sandi, Konfirmasi Kata Sandi, Nama Lengkap, dan Nomor WhatsApp (baik pada bagian Identitas Akun Utama maupun Rekan Anggota)?

---

## 3. Pendekatan Teknis

- **Opsi 1 (Terpilih)**: Memperbarui atribut `placeholder` langsung di [resources/views/auth/register.blade.php](file:///d:/MAGKOM/resources/views/auth/register.blade.php) mengikuti gaya bahasa [resources/views/auth/ganti-password.blade.php](file:///d:/MAGKOM/resources/views/auth/ganti-password.blade.php):
  - Field Kata Sandi (`#sandi` & `#anggota_{i}_password`): `"Min. 8 karakter (huruf & angka)"`
  - Field Konfirmasi Kata Sandi (`#sandi_confirmation` & `#anggota_{i}_password_confirmation`): `"Ulangi kata sandi"`
  - Field Nama Lengkap (`#nama` & `anggota[i][nama]`): `"Masukkan nama lengkap"` (utama) / `"Nama lengkap"` (rekan anggota)
  - Field Nomor WhatsApp (`#telp` & `anggota[i][no_hp]`): `"Masukkan nomor WhatsApp"` (utama) / `"No. WhatsApp / HP"` (rekan anggota)
  - *Kelebihan*: Perubahan minimal, langsung selaras dengan `ganti-password.blade.php`, tidak memengaruhi CSS/JS atau logika validasi backend.
  - *Kekurangan*: Menyentuh file Blade (memerlukan persetujuan user).
- **Opsi 2**: Mengubah placeholder secara dinamis lewat JavaScript di `auth-depth.js`.
  - *Kelebihan*: Tidak menyentuh Blade.
  - *Kekurangan*: Anti-pattern (FOUC/kedipan teks sebelum JS load) dan tidak sesuai praktik Blade MagKom.

---

## 4. Perubahan File

| File | Aksi | Ringkasan Perubahan |
| :--- | :--- | :--- |
| `resources/views/auth/register.blade.php` | Modify *(Butuh Persetujuan)* | Memperbarui `placeholder` pada input kata sandi (`#sandi`, `#sandi_confirmation`), identitas akun (`#nama`, `#telp`), serta input rekan anggota (`anggota[i][nama]`, `no_hp`, `password`, `password_confirmation`) ke bahasa Indonesia yang rapi dan konsisten. |

---

## 5. Langkah Implementasi

- [ ] *(Setelah persetujuan user)* Perbarui placeholder pada bagian **Identitas Akun Calon Peserta** di [resources/views/auth/register.blade.php](file:///d:/MAGKOM/resources/views/auth/register.blade.php#L214-L252):
  - `#nama`: `Full name` → `Masukkan nama lengkap`
  - `#telp`: `No` → `Masukkan nomor WhatsApp`
  - `#sandi`: `Password` → `Min. 8 karakter (huruf & angka)`
  - `#sandi_confirmation`: `Confirm password` → `Ulangi kata sandi`
- [ ] *(Setelah persetujuan user)* Perbarui placeholder pada bagian **Rekan Anggota** di [resources/views/auth/register.blade.php](file:///d:/MAGKOM/resources/views/auth/register.blade.php#L166-L182):
  - `anggota[i][nama]`: `Full name` → `Nama lengkap`
  - `anggota[i][no_hp]`: `No` → `No. WhatsApp / HP`
  - `anggota[i][password]`: `Password` → `Min. 8 karakter (huruf & angka)`
  - `anggota[i][password_confirmation]`: `Confirm password` → `Ulangi kata sandi`
- [ ] Periksa ulang tampilan halaman `/register` (mode individu & kelompok) agar teks placeholder tidak terpotong pada lebar mobile maupun desktop.

---

## 6. Strategi Testing

- **Visual Check**: Buka `/register` di desktop & mobile, pastikan seluruh placeholder tampil penuh, rapi, tidak terpotong, dan selaras dengan `/ganti-password`.
- **Automated Test**: Jalankan `php artisan test --filter=Auth` (jika environment PHP tersedia) untuk memastikan tidak ada regresi pada alur registrasi.

---

## 7. Risiko & Mitigasi

| Risiko | Dampak | Mitigasi |
| :--- | :--- | :--- |
| Placeholder pada kartu Rekan Anggota (grid 2 kolom) terlalu panjang di layar sempit | Teks placeholder terpotong (`...`) | Gunakan teks ringkas untuk rekan anggota (`Nama lengkap`, `No. WhatsApp / HP`, `Min. 8 karakter (huruf & angka)`, `Ulangi kata sandi`). |
| Perubahan file Blade tanpa persetujuan | Melanggar `.agents/rules/AGENTS.md` §3.3 | Meminta persetujuan eksplisit user sebelum mengedit `register.blade.php`. |

---

## 8. Kriteria Selesai (Definition of Done)

- [ ] Seluruh placeholder pada `/register` berbahasa Indonesia yang rapi dan selaras dengan halaman Ganti Kata Sandi.
- [ ] Tidak ada perubahan pada `name`, `id`, validasi, CSS, atau JS.
- [ ] Tampilan mobile dan desktop tetap rapi tanpa teks terpotong.
