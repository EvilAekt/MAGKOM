# Plan: Upload Foto Tim oleh Ketua di Biodata & Tampil di Verifikasi Berkas Pendaftaran (Admin)

**Tanggal**: 2026-12-01  
**Target Modul**:
- Portal Peserta — Biodata & Profil (`/peserta/profil`)
- Portal Admin — Verifikasi Berkas Pendaftaran (`/admin/pendaftaran` & `/admin/pendaftaran/{pendaftaran}`)

---

## 1. Tujuan

1. Memungkinkan **Ketua Tim** mengunggah, mengganti, dan menghapus **Foto Tim** langsung dari halaman **Biodata & Profil Peserta** (`/peserta/profil`) pada bagian kartu **Tim**.
2. Menampilkan **Foto Tim** tersebut pada halaman **Verifikasi Berkas Pendaftaran Peserta** di portal Admin — baik di daftar (`/admin/pendaftaran`) maupun di header detail pendaftaran (`/admin/pendaftaran/{pendaftaran}`, menggantikan lingkaran inisial seperti `TI`) — di seluruh kondisi status termasuk **Diterima** dan **Ditolak**.

---

## 2. Asumsi & Pertanyaan Terbuka

### Asumsi Kerja
- Penyimpanan foto tim mengikuti mekanisme foto profil peserta (`Storage::disk('public')`, folder `profil-tim/`, diakses via `asset('storage/'.$this->foto)`), dengan validasi gambar `jpeg,png,jpg,webp` maksimal `2048` KB (2 MB).
- Hanya **Ketua Tim** (`kelompok_magang.ketua_user_id === auth()->id()`) yang berhak mengunggah/menghapus foto tim; **Anggota Tim** hanya dapat melihat foto tim (read-only).
- Jika tim belum mengunggah foto tim, tampilan fallback tetap menggunakan lingkaran inisial 2 huruf seperti saat ini (zero regression).
- Perubahan skema database (migrasi tambah kolom `foto` di `kelompok_magang`), file Blade (`peserta/profil/show.blade.php`, `admin/pendaftaran/index.blade.php`, `admin/pendaftaran/show.blade.php`), CSS, dan JS memerlukan persetujuan eksplisit pengguna sebelum dieksekusi sesuai `.agents/rules/AGENTS.md`.

### Pertanyaan Terbuka
1. Apakah Anda menyetujui penambahan kolom nullable `foto` pada tabel `kelompok_magang` melalui migration baru, serta perubahan markup pada 3 file Blade (`peserta/profil/show.blade.php`, `admin/pendaftaran/index.blade.php`, `admin/pendaftaran/show.blade.php`)?

---

## 3. Pendekatan Teknis

- **Opsi 1 (Terpilih — Kolom `foto` pada `kelompok_magang` & Terintegrasi Form Biodata)**:
  - Menambah kolom nullable `foto` pada tabel `kelompok_magang` dengan accessor `foto_url` di model `KelompokMagang`.
  - Menambahkan input `foto_tim` dan `hapus_foto_tim` pada form biodata (`#formBiodataPeserta`) di dalam kartu **Tim** khusus untuk Ketua Tim, diproses secara transaksional di `UpdatePesertaProfilAction` (lengkap dengan cleanup file lama pasca-commit & `AuditService`).
  - Menampilkan `kelompokMagang->foto_url` di `.adm-avatar-circle` (`admin/pendaftaran/show.blade.php`) dan `.cv-avatar-sm` (`admin/pendaftaran/index.blade.php`).
  - *Kelebihan*: Konsisten 100% dengan pola `PesertaProfil::foto` & `foto_url`, transaksi atomik (tidak ada orphan file), mudah di-eager-load, dan UX menyatu dengan tombol Simpan Biodata.
  - *Kekurangan*: Memerlukan 1 migration penambahan kolom dan penyesuaian pada 3 file Blade.
- **Opsi 2**: Menggunakan tabel `berkas` / `jenis_dokumen` terpisah untuk foto tim.
  - *Kelebihan*: Tidak mengubah skema `kelompok_magang`.
  - *Kekurangan*: Over-engineering untuk metadata avatar tim, memperumit query daftar verifikasi berkas, dan tidak selaras dengan pola `foto` pada profil.

---

## 4. Perubahan File

| File | Aksi | Ringkasan Perubahan |
| :--- | :--- | :--- |
| `database/migrations/2026_12_01_180000_add_foto_to_kelompok_magang_table.php` | Create *(Butuh Persetujuan)* | Menambah kolom `foto` (string nullable) setelah `nama_kelompok` pada tabel `kelompok_magang`. |
| `app/Models/KelompokMagang.php` | Modify | Menambah `'foto'` ke `$fillable` dan accessor `getFotoUrlAttribute()`. |
| `app/Http/Requests/PesertaProfilRequest.php` | Modify | Menambah validasi `foto_tim` (`nullable|image|mimes:jpeg,png,jpg,webp|max:2048`) dan `hapus_foto_tim` (`nullable|boolean`). |
| `app/Http/Controllers/Peserta/ProfilController.php` | Modify | Meneruskan `fotoTimFile` dan `hapusFotoTim` ke `UpdatePesertaProfilAction`. |
| `app/Actions/Peserta/Profil/UpdatePesertaProfilAction.php` | Modify | Memproses upload/hapus `foto_tim` khusus jika `$user->id === $kelompokMagang->ketua_user_id`, menghapus file lama pasca-commit, dan mencatat audit trail. |
| `resources/views/peserta/profil/show.blade.php` | Modify *(Butuh Persetujuan)* | Menampilkan avatar foto tim di header kartu Tim dan kontrol `Pilih Foto Tim` / `Hapus Foto Tim` khusus Ketua Tim. |
| `resources/js/pages/peserta/profil-show.js` | Modify | Menambahkan handler preview & hapus foto tim pada kartu Tim (DOM-safe, tanpa inline script). |
| `resources/css/pages/peserta/profil-show.css` | Modify | Menambahkan styling avatar tim dan tombol upload/hapus foto tim di kartu Tim (termasuk `[data-theme="dark"]`). |
| `resources/views/admin/pendaftaran/index.blade.php` | Modify *(Butuh Persetujuan)* | Merender `<img>` foto tim pada `.cv-avatar-sm` jika `$isKelompok && $item->kelompokMagang?->foto_url`. |
| `resources/views/admin/pendaftaran/show.blade.php` | Modify *(Butuh Persetujuan)* | Merender `<img>` foto tim pada `.adm-avatar-circle` di `.adm-identity-bar` jika `$isKelompok && $pendaftaran->kelompokMagang?->foto_url` (berlaku untuk semua status: Diterima, Ditolak, dll.). |
| `resources/css/pages/admin/pendaftaran-index.css` & `pendaftaran-show.css` | Modify | Memastikan `.cv-avatar-sm img` dan `.adm-avatar-circle img` tampil rapi (`width: 100%; height: 100%; object-fit: cover; border-radius: inherit`). |
| `tests/Feature/PesertaProfilFotoTimTest.php` | Create | Feature test upload/hapus foto tim oleh Ketua, penolakan/pengabaian untuk Anggota, dan tampilan foto tim di Verifikasi Berkas Admin (Diterima & Ditolak). |

---

## 5. Langkah Implementasi

### Fase 1: Database & Model *(⚠️ Perubahan Skema — Butuh Persetujuan)*
- [ ] Buat migration `add_foto_to_kelompok_magang_table` untuk menambah kolom `string('foto')->nullable()->after('nama_kelompok')` dengan `down()` yang menghapus kolom tersebut.
- [ ] Jalankan migration pada environment lokal & testing (`php artisan migrate`).
- [ ] Perbarui [KelompokMagang.php](file:///d:/MAGKOM/app/Models/KelompokMagang.php): tambah `'foto'` ke `$fillable` dan accessor `getFotoUrlAttribute(): ?string`.

### Fase 2: Backend Upload & Otorisasi Ketua Tim
- [ ] Perbarui [PesertaProfilRequest.php](file:///d:/MAGKOM/app/Http/Requests/PesertaProfilRequest.php) untuk memvalidasi `foto_tim` dan `hapus_foto_tim`.
- [ ] Perbarui [ProfilController.php](file:///d:/MAGKOM/app/Http/Controllers/Peserta/ProfilController.php) agar meneruskan `fotoTimFile` dan `hapusFotoTim` ke `UpdatePesertaProfilAction`.
- [ ] Perbarui [UpdatePesertaProfilAction.php](file:///d:/MAGKOM/app/Actions/Peserta/Profil/UpdatePesertaProfilAction.php):
  - Cek apakah user adalah ketua tim (`KelompokMagang::where('ketua_user_id', $lockedUser->id)->lockForUpdate()->first()`).
  - Jika bukan ketua tim, abaikan/tolak manipulasi `foto_tim`/`hapus_foto_tim`.
  - Simpan file baru ke `disk('public')` folder `profil-tim` dan jadwalkan penghapusan file lama di callback pasca-commit.
  - Catat perubahan ke `AuditService`.

### Fase 3: Frontend Biodata Peserta (Upload Foto Tim) *(Butuh Persetujuan Blade)*
- [ ] Perbarui [show.blade.php](file:///d:/MAGKOM/resources/views/peserta/profil/show.blade.php#L475-L497) pada kartu `DATA TIM KELOMPOK MAGANG`: tampilkan foto tim (atau inisial), dan khusus `$isKetuaLogin` tampilkan input `#inputFotoTim`, hidden `#inputHapusFotoTim`, tombol `Pilih Foto Tim`, dan `Hapus Foto Tim`.
- [ ] Perbarui [profil-show.js](file:///d:/MAGKOM/resources/js/pages/peserta/profil-show.js) untuk preview instan `FileReader` dan reset saat tombol hapus diklik, serta enable tombol simpan biodata.
- [ ] Perbarui [profil-show.css](file:///d:/MAGKOM/resources/css/pages/peserta/profil-show.css) untuk styling avatar & tombol foto tim (light & dark mode).

### Fase 4: Tampilan Foto Tim di Verifikasi Berkas Admin *(Butuh Persetujuan Blade)*
- [ ] Pastikan `kelompokMagang` ter-eager-load di query/controller [Admin\PendaftaranController](file:///d:/MAGKOM/app/Http/Controllers/Admin/PendaftaranController.php) untuk `index` dan `show`.
- [ ] Perbarui [admin/pendaftaran/index.blade.php](file:///d:/MAGKOM/resources/views/admin/pendaftaran/index.blade.php#L407-L409) agar menampilkan `<img>` foto tim pada `.cv-avatar-sm` saat `$isKelompok && $item->kelompokMagang?->foto_url`.
- [ ] Perbarui [admin/pendaftaran/show.blade.php](file:///d:/MAGKOM/resources/views/admin/pendaftaran/show.blade.php#L68-L70) agar menampilkan `<img>` foto tim pada `.adm-avatar-circle` saat `$isKelompok && $pendaftaran->kelompokMagang?->foto_url` (berlaku di kondisi Diterima, Ditolak, maupun status lainnya).
- [ ] Tambahkan styling `.cv-avatar-sm img` dan `.adm-avatar-circle img` di CSS admin terkait.

### Fase 5: Build & Testing
- [ ] Jalankan `npm.cmd run build` untuk kompilasi aset Vite.
- [ ] Buat dan jalankan `PesertaProfilFotoTimTest` serta `php artisan test` untuk memastikan zero regression.

---

## 6. Strategi Testing

- **Happy Path**:
  - Ketua Tim mengunggah `foto_tim` (JPG/PNG ≤ 2MB) melalui `POST /peserta/profil` → file tersimpan di `storage/app/public/profil-tim/...`, `kelompok_magang.foto` terisi.
  - Admin membuka `/admin/pendaftaran` dan `/admin/pendaftaran/{pendaftaran}` pada status **Diterima** dan **Ditolak** → tag `<img>` dengan `src` foto tim tampil menggantikan lingkaran inisial.
  - Ketua Tim menghapus foto tim (`hapus_foto_tim = 1`) → `kelompok_magang.foto` menjadi `null`, file lama terhapus, dan Admin kembali menampilkan inisial.
- **Sad Path (Security & Validation)**:
  - Anggota Tim (bukan Ketua) mencoba mengirim `foto_tim` atau `hapus_foto_tim` ke `POST /peserta/profil` → `kelompok_magang.foto` tidak berubah (anti-IDOR / role guard).
  - Upload file non-gambar (mis. PDF/PHP) atau ukuran > 2MB → gagal validasi 422.

---

## 7. Risiko & Mitigasi

| Risiko | Dampak | Mitigasi |
| :--- | :--- | :--- |
| Anggota tim memanipulasi payload HTTP untuk mengganti foto tim | Perubahan tidak sah | Validasi kepemilikan `ketua_user_id === $user->id` di server-side (`UpdatePesertaProfilAction`). |
| File foto lama menumpuk di storage atau orphan file saat rollback | Pemborosan disk | Simpan path lama dan hapus hanya setelah transaksi `DB::transaction` berhasil commit; hapus file baru di block `catch` jika transaksi gagal. |
| Gambar tidak proporsional di lingkaran/kotak avatar Admin | UI terdistorsi | Terapkan `object-fit: cover; width: 100%; height: 100%;` dan `overflow: hidden` pada container avatar. |

---

## 8. Kriteria Selesai (Definition of Done)

- [ ] Ketua Tim dapat mengunggah, melihat preview, mengganti, dan menghapus foto tim di `/peserta/profil`.
- [ ] Anggota Tim hanya melihat foto tim tanpa tombol ubah/hapus.
- [ ] Foto tim tampil di halaman Verifikasi Berkas Admin (`/admin/pendaftaran` dan `/admin/pendaftaran/{id}`) baik saat status **Diterima**, **Ditolak**, maupun status lainnya.
- [ ] `npm.cmd run build` dan PHPUnit Feature Test lulus 100%.
