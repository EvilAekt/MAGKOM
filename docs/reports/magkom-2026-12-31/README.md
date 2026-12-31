# MAGKOM • Laporan pelaksanaan 31 Desember 2026

Implementasi lokal atas revisi `25a707b` mencakup 32 file aplikasi dan tes. Satu Coder dan satu Reviewer digunakan melalui Paseo. Review statis independen lulus setelah satu putaran perbaikan. Belum ada perubahan produksi.

## Akses dokumen

Ketua ditentukan melalui relasi kelompok dan ketua_user_id. Anggota yang terhubung melalui user_id mendapat nomor dan status pendaftaran tanpa daftar berkas, catatan verifikasi, URL privat atau tindakan pengelolaan kelompok. Pengecekan dilakukan sebelum validasi unggah dan diulang setelah penguncian. Pengajuan tetap memerlukan berkas wajib ketua, kelompok dan setiap anggota. Akses mandiri mengikuti pemilik, sedangkan akses petugas mengikuti peran dan penugasan. Dokumen lama tidak dipindahkan. Tidak ada operasi atas berkas pengguna dalam pengujian.

## Transfer dan waktu muat

Median kunjungan awal pada 390 × 844. [Detail pengukuran, data tiga ulangan dan 24 tangkapan layar](performa.md) mencakup kunjungan ulang, LCP, CLS, jumlah permintaan dan komposisi aset.

| Halaman | Byte awal | Byte akhir | Hemat | Load awal → akhir | LCP awal → akhir |
|---|---:|---:|---:|---:|---:|
| / | 293.786 | 138.967 | 52,7% | 855 → 637 ms | 692 → 636 ms |
| /register | 599.736 | 131.120 | 78,1% | 2.419 → 647 ms | 520 → 468 ms |
| /peserta/pendaftaran | 300.223 | 208.050 | 30,7% | 1.078 → 1.051 ms | 924 → 916 ms |

Ketiga halaman berada di bawah target dalam simulasi lokal. Pengukuran memakai HTML Laravel yang dirender dengan data sintetis, layanan lokal dan tanpa font eksternal. Kecepatan backend nyata dan penggunaan dengan CMS, font serta layanan eksternal belum diketahui. Pada kunjungan ulang register naik 140 byte, sedangkan dua halaman lain turun. Logo register berubah dari PNG 385.171 byte menjadi WebP 6.416 byte tanpa unduhan PNG tambahan. Foto dokumentasi baru dimuat saat slide dibuka.

## Pemeriksaan dan review

- **Lulus** — PHPUnit tanpa bootstrap aplikasi pada tests/Unit, 17 tes dan 79 asersi. Sintaks 31 file PHP termasuk Blade, Pint dalam mode pemeriksaan, pemeriksaan sintaks JavaScript, git diff --check dan build Vite di direktori terpisah berhasil.
- **Lulus dengan data tiruan** — GET melalui kernel Laravel dengan koneksi tiruan tanpa PDO. Dashboard dan indeks menampilkan status kelompok bersama riwayat mandiri. Detail anggota hanya memuat status dan nomor terkait. Peserta luar ditolak. Anggota ditolak pada kedua jalur surat berbasis pendaftaran. Tautan dokumen bertanda tangan yang valid mengembalikan berkas contoh untuk ketua dan menolak anggota serta peserta luar, baik pratinjau maupun unduhan.
- **Lulus di Chromium lokal** — slide foto, pemilihan tipe tim, gambar CAPTCHA lokal dan pembukaan menu peserta diuji tanpa pengiriman form. Tidak terdeteksi pengecualian JavaScript, respons lokal gagal atau lebar konten berlebih dalam pengukuran akhir. Tombol Tindakan untuk panel dashboard yang tidak tersedia pada indeks pendaftaran tidak dimuat lagi di halaman tersebut.
- **Review independen** — empat temuan ditutup. Pemeriksaan pendaftaran aktif kini mencakup ketua berbeda pemilik. Status kelompok tidak tersisih oleh riwayat mandiri di fase seleksi. Audit memprioritaskan risiko JSON Laravel dan menambahkan 20 advisori Axios dari repositori resmi. Reviewer melakukan pemeriksaan ulang statis, Ketua menjalankan ulang tes.
- **Belum diuji** — tujuh rangkaian fitur dengan RefreshDatabase, konkurensi MySQL, penggantian fisik dokumen, pemindaian antivirus, pengajuan dan pembatalan penuh, validasi CAPTCHA eksternal, serta sesi pengguna nyata. Perlu lingkungan uji terisolasi yang mengizinkan penulisan sebelum pengujian tersebut.

## Tindak lanjut DevOps

[Audit package](audit.md) mencatat 155 kecocokan pada 24 package, termasuk tiga kritis. Periksa prioritas menurut jalur penggunaan dan keterpaparan, khususnya JSON Laravel, unggahan Symfony, serta isolasi server Vite. [Inventaris](inventaris.csv) dan [daftar advisori](advisori.csv) tersedia untuk evaluasi kompatibilitas. Upgrade Laravel tetap ditunda. Periksa efektivitas cache dan kompresi pada server yang diizinkan serta bangun ulang aset saat rilis disetujui.

Aset lokal hero_dokumentasi_diskominfo.webp yang rusak dicadangkan di direktori pengujian sementara dan dipulihkan byte demi byte dari Git sebelum perbandingan. Dua salinan lokal lain, auth_office_bg.webp dan hero_office_bg.webp, berbeda dari Git meski tidak ditandai git status. Keduanya tidak dimuat pada pengukuran ini dan dibiarkan utuh. Periksa integritasnya sebelum rilis. Build uji tidak menimpa public/build.

Tidak ada instalasi atau pembaruan package, perubahan lockfile, database, .env, konfigurasi produksi, commit, push, PR atau deployment. Perubahan awal .gitignore dan kedua arsip deploy tetap dipertahankan.

## Daftar file aplikasi dan tes

| File | Alasan |
|---|---|
| `app/Actions/Peserta/Pendaftaran/AjukanPendaftaranAction.php` | Periksa ketua setelah mengunci pendaftaran dan kelompok sebelum pengajuan. |
| `app/Actions/Peserta/Pendaftaran/BatalkanPendaftaranAction.php` | Periksa ulang kewenangan pembatalan dalam transaksi. |
| `app/Actions/Peserta/Pendaftaran/CreatePendaftaranAction.php` | Periksa ulang izin pembuatan setelah penguncian akun. |
| `app/Http/Controllers/Peserta/BerkasController.php` | Kirim data tervalidasi dan aktor unggahan ke penyimpanan. |
| `app/Http/Controllers/Peserta/DashboardController.php` | Pisahkan status anggota dari informasi pendaftaran yang dikelola. |
| `app/Http/Controllers/Peserta/PendaftaranController.php` | Batasi data detail serta unduhan dan pratinjau surat. |
| `app/Http/Requests/PendaftaranRequest.php` | Otorisasi pembuatan sebelum validasi. |
| `app/Http/Requests/UnggahDokumenRequest.php` | Periksa izin dan batasi identitas anggota sesuai kelompok. |
| `app/Models/Pendaftaran.php` | Samakan kriteria kelompok, penguncian dan cakupan kueri. |
| `app/Policies/DokumenPolicy.php` | Batasi akses privat dan pertahankan kewenangan petugas. |
| `app/Policies/PendaftaranPolicy.php` | Pisahkan status dari hak kelola, buat, ubah dan batal. |
| `app/Policies/PenempatanPolicy.php` | Periksa izin untuk surat melalui penempatan. |
| `app/Queries/Peserta/Pendaftaran/PendaftaranIndexQuery.php` | Ambil hanya ID dan status untuk riwayat keanggotaan. |
| `app/Services/DocumentStorageService.php` | Periksa aktor, pendaftaran dan anggota saat mengganti referensi privat. |
| `app/Services/QuotaAllocationService.php` | Cegah pendaftaran aktif ganda bagi ketua yang berbeda dari pemilik catatan. |
| `resources/js/pages/public/landing-canvas-runtime.js` | Pastikan pembaruan gambar editor berlaku pada elemen picture. |
| `resources/views/auth/partials/_left_panel.blade.php` | Gunakan logo WebP panel kiri. |
| `resources/views/auth/partials/_modal_privasi_syarat.blade.php` | Gunakan logo WebP pada modal privasi. |
| `resources/views/layouts/auth-depth.blade.php` | Logo HP, favicon tunggal dan kurangi permintaan font. |
| `resources/views/layouts/auth.blade.php` | Hilangkan permintaan favicon kedua. |
| `resources/views/layouts/peserta.blade.php` | Batasi skrip dan tombol dashboard pada indeks pendaftaran serta gunakan satu favicon. |
| `resources/views/peserta/dashboard.blade.php` | Batasi bagian onboarding sesuai data yang dikelola. |
| `resources/views/peserta/dashboard/partials/_bento_hero.blade.php` | Tampilkan tautan surat hanya dengan izin. |
| `resources/views/peserta/dashboard/partials/_phase_seleksi.blade.php` | Tampilkan status kelompok secara terpisah dari riwayat mandiri. |
| `resources/views/peserta/pendaftaran/index.blade.php` | Pisahkan status kelompok dan kendalikan tampilan formulir. |
| `resources/views/public/blocks/footer.blade.php` | Gunakan WebP untuk logo mitra. |
| `resources/views/public/blocks/hero.blade.php` | Tunda foto slide dan gunakan partial yang sama. |
| `resources/views/public/landing.blade.php` | Hapus unduhan favicon kedua. |
| `resources/views/peserta/pendaftaran/status.blade.php` | Tampilkan halaman status tanpa berkas atau catatan. |
| `resources/views/public/partials/hero-image.blade.php` | Gunakan WebP bawaan dan pertahankan URL gambar khusus. |
| `tests/Unit/PendaftaranPolicyTest.php` | Uji hak akses, status, petugas dan penolakan unggahan. |
| `tests/Unit/QuotaAllocationServiceTest.php` | Uji regresi pengecekan ketua berbeda pemilik dengan kueri tiruan. |
