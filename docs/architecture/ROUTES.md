# Peta Rute dan Endpoint Aplikasi MAGKOM

| Informasi | Keterangan |
|---|---|
| Status | Verified |
| Terakhir Diverifikasi | 2026-12-14 |
| Cakupan | 220 Rute Aplikasi (225 Total termasuk 5 rute internal framework), metode request, controller mapping, nama rute |
| Referensi Implementasi | `routes/web.php`, `routes/api.php`, `app/Http/Controllers/` |

---

## 1. Pendahuluan

Seluruh rute HTTP pada sistem MAGKOM didefinisikan secara terpusat pada berkas `routes/web.php` (serta `/api/user` di `routes/api.php`). Total terdapat **220 rute aplikasi** (**225 total** termasuk 5 rute internal framework: 3 rute `_ignition`, `sanctum/csrf-cookie`, dan `api/user`) yang dikelompokkan ke dalam domain wewenang terpisah dengan perlindungan middleware berlapis.

---

## 2. Struktur Pengelompokan Rute Berdasarkan Prefiks

| Prefiks URI | Jumlah Endpoint | Sasaran Pengguna | Middleware Utama |
|---|---:|---|---|
| `/` (Root & Publik) | 9 | Tamu / Publik / Dashboard Redirect | `web`, `throttle` |
| `/login`, `/register`, `/auth`, `/forgot-password`, `/reset-password`, `/password`, `/email`, `/two-factor-challenge` | 18 | Pengunjung & Autentikasi | `guest` / `auth`, `throttle` |
| `/keamanan/2fa/*` | 5 | Pengguna Terotentikasi (Multi-Role 2FA) | `auth`, `EnsureAccountActive` |
| `/realtime/*` | 4 | Pengguna Terotentikasi | `auth`, `EnsureAccountActive` |
| `/berkas/*` | 2 | Pengguna Terotorisasi Berkas | `auth`, Laravel Policies |
| `/peserta/*` | 28 | Peserta Magang | `auth`, `role:peserta`, `EnsureParticipantWritable` |
| `/pembimbing/*` | 35 | Pembimbing Lapangan ASN | `auth`, `role:pembimbing` |
| `/admin/*` | 57 | Admin Verifikator Kominfo | `auth`, `role:admin` |
| `/superadmin/*` | 62 | SuperAdmin Sistem | `auth`, `role:superadmin`, `EnsureSuperAdminReadOnly` |
| Internal Framework (`_ignition`, `sanctum`, `api/user`) | 5 | Dev Tools / Sanctum | `api` / internal |
| **Total** | **225** | *(220 Rute Aplikasi + 5 Internal)* | |

---

## 3. Rincian Rute per Domain

### 3.1 Rute Publik & Utilitas (9 Endpoint)
| Method | URI | Controller Action | Nama Rute |
|---|---|---|---|
| `GET` | `/` | `Public\LandingController` | `landing` |
| `GET` | `/panduan-alur` | `Public\AlurMagangController` | `panduan-alur` |
| `GET` | `/panduan-magang-pdf` | `Public\PanduanPdfController@download` | `panduan.pdf` |
| `GET` | `/health` | `Public\HealthController` | `health` |
| `GET` | `/kebijakan-privasi` | `Illuminate\Routing\ViewController` | `kebijakan-privasi` |
| `GET` | `/verifikasi-dokumen/{kode}` | `Public\VerifikasiDokumenController` | `dokumen.verifikasi` |
| `GET` | `/captcha/image` | `Public\CaptchaController@image` | `captcha.image` |
| `GET` | `/.well-known/security.txt` | Closure | `security.txt` |
| `GET` | `/dashboard` | Closure (redirect sesuai role) | `dashboard` |

---

### 3.2 Rute Autentikasi, Verifikasi Email, & 2FA (23 Endpoint)
| Method | URI | Controller Action | Nama Rute |
|---|---|---|---|
| `GET` | `/login` | `Auth\AuthController@showLogin` | `login` |
| `POST` | `/login` | `Auth\AuthController@login` | - |
| `GET` | `/register` | `Auth\AuthController@showRegister` | `register` |
| `POST` | `/register` | `Auth\AuthController@register` | - |
| `POST` | `/logout` | `Auth\AuthController@logout` | `logout` |
| `GET` | `/auth/{provider}/redirect` | `Auth\SocialiteController@redirect` | `oauth.redirect` |
| `GET` | `/auth/{provider}/callback` | `Auth\SocialiteController@callback` | `oauth.callback` |
| `GET` | `/forgot-password` | `Auth\ResetPasswordController@showForgot` | `password.request` |
| `POST` | `/forgot-password` | `Auth\ResetPasswordController@sendResetLink` | `password.email` |
| `GET` | `/reset-password/{token}` | `Auth\ResetPasswordController@showReset` | `password.reset` |
| `POST` | `/reset-password` | `Auth\ResetPasswordController@reset` | `password.update` |
| `GET` | `/password/ganti` | `Auth\PasswordController@showGanti` | `password.ganti` |
| `POST` | `/password/ganti` | `Auth\PasswordController@updateGanti` | `password.ganti.update` |
| `GET` | `/email/verify` | `Auth\VerificationController@notice` | `verification.notice` |
| `GET` | `/email/verify/{id}/{hash}` | `Auth\VerificationController@verify` | `verification.verify` |
| `POST` | `/email/verification-notification` | `Auth\VerificationController@resend` | `verification.send` |
| `GET` | `/two-factor-challenge` | `Auth\TwoFactorAuthController@showChallenge` | `two-factor.challenge` |
| `POST` | `/two-factor-challenge` | `Auth\TwoFactorAuthController@verifyChallenge` | `two-factor.challenge.verify` |
| `GET` | `/keamanan/2fa` | `Auth\TwoFactorAuthController@showSettings` | `2fa.settings` |
| `POST` | `/keamanan/2fa/enable` | `Auth\TwoFactorAuthController@enable` | `2fa.enable` |
| `POST` | `/keamanan/2fa/confirm` | `Auth\TwoFactorAuthController@confirm` | `2fa.confirm` |
| `POST` | `/keamanan/2fa/disable` | `Auth\TwoFactorAuthController@disable` | `2fa.disable` |
| `POST` | `/keamanan/2fa/recovery-codes` | `Auth\TwoFactorAuthController@regenerateRecoveryCodes` | `2fa.regenerate-recovery-codes` |

---

### 3.3 Rute Dokumen Privat & Realtime (6 Endpoint)
| Method | URI | Controller Action | Nama Rute |
|---|---|---|---|
| `GET` | `/realtime/stream` | `RealtimeStreamController@stream` | `realtime.stream` |
| `GET` | `/realtime/poll` | `RealtimeStreamController@poll` | `realtime.poll` |
| `POST` | `/realtime/read/{id}` | `RealtimeStreamController@markRead` | `realtime.read` |
| `POST` | `/realtime/read-batch` | `RealtimeStreamController@markReadBatch` | `realtime.read-batch` |
| `GET` | `/berkas/{dokumen}/download` | `Peserta\BerkasController@unduh` | `berkas.download` |
| `GET` | `/berkas/{dokumen}/pratinjau` | `Peserta\BerkasController@pratinjau` | `berkas.pratinjau` |

---

### 3.4 Rute Modul Peserta (`/peserta/*` — 28 Endpoint)
Semua rute di bawah ini dilindungi oleh middleware `auth` dan `role:peserta`.

| Method | URI | Controller Action | Nama Rute |
|---|---|---|---|
| `GET` | `/peserta/dashboard` | `Peserta\DashboardController@index` | `peserta.dashboard` |
| `GET` | `/peserta/pendaftaran` | `Peserta\PendaftaranController@index` | `peserta.pendaftaran.index` |
| `POST` | `/peserta/pendaftaran` | `Peserta\PendaftaranController@store` | `peserta.pendaftaran.store` |
| `GET` | `/peserta/pendaftaran/{pendaftaran}` | `Peserta\PendaftaranController@detail` | `peserta.pendaftaran.detail` |
| `POST` | `/peserta/pendaftaran/{pendaftaran}/ajukan` | `Peserta\PendaftaranController@ajukan` | `peserta.pendaftaran.ajukan` |
| `POST` | `/peserta/pendaftaran/{pendaftaran}/batalkan` | `Peserta\PendaftaranController@batalkan` | `peserta.pendaftaran.batalkan` |
| `POST` | `/peserta/pendaftaran/{pendaftaran}/berkas` | `Peserta\BerkasController@unggah` | `peserta.berkas.unggah` |
| `GET` | `/peserta/pendaftaran/{pendaftaran}/surat-diterima` | `Peserta\PendaftaranController@unduhSuratDiterimaPendaftaran` | `peserta.pendaftaran.surat-diterima` |
| `GET` | `/peserta/pendaftaran/{pendaftaran}/surat-diterima/pratinjau` | `Peserta\PendaftaranController@pratinjauSuratDiterimaPendaftaran` | `peserta.pendaftaran.surat-diterima.pratinjau` |
| `GET` | `/peserta/penempatan/{penempatan}/surat-diterima` | `Peserta\PendaftaranController@unduhSuratDiterima` | `peserta.penempatan.surat-diterima` |
| `GET` | `/peserta/penempatan/{penempatan}/surat-diterima/pratinjau` | `Peserta\PendaftaranController@pratinjauSuratDiterima` | `peserta.penempatan.surat-diterima.pratinjau` |
| `GET` | `/peserta/profil` | `Peserta\ProfilController@show` | `peserta.profil.show` |
| `POST` | `/peserta/profil` | `Peserta\ProfilController@simpan` | `peserta.profil.simpan` |
| `GET` | `/peserta/logbook` | `Peserta\LogbookController@index` | `peserta.logbook.index` |
| `POST` | `/peserta/logbook` | `Peserta\LogbookController@store` | `peserta.logbook.store` |
| `PUT` | `/peserta/logbook/{logbook}` | `Peserta\LogbookController@update` | `peserta.logbook.update` |
| `GET` | `/peserta/logbook/{logbook}/lampiran` | `Peserta\LogbookController@unduhLampiran` | `peserta.logbook.lampiran` |
| `GET` | `/peserta/logbook/{logbook}/unduh` | `Peserta\LogbookController@unduhLampiran` | `peserta.logbook.unduh` |
| `GET` | `/peserta/tugas` | `Peserta\TugasController@index` | `peserta.tugas.index` |
| `GET` | `/peserta/tugas/{tugas}` | `Peserta\TugasController@show` | `peserta.tugas.show` |
| `GET` | `/peserta/tugas/{tugas}/lampiran` | `Peserta\TugasController@unduhLampiran` | `peserta.tugas.lampiran` |
| `POST` | `/peserta/tugas/{tugas}/progres` | `Peserta\TugasController@unggahProgres` | `peserta.tugas.progres` |
| `POST` | `/peserta/tugas/{tugas}/batal-kirim` | `Peserta\TugasController@batalkanPengiriman` | `peserta.tugas.batal-kirim` |
| `GET` | `/peserta/selesai-magang` | `Peserta\SelesaiMagangController@index` | `peserta.selesai-magang.index` |
| `GET` | `/peserta/selesai-magang/unduh` | `Peserta\SelesaiMagangController@unduh` | `peserta.selesai-magang.unduh` |
| `GET` | `/peserta/pengaturan` | `Peserta\PengaturanController@index` | `peserta.pengaturan.index` |
| `PUT` | `/peserta/pengaturan/password` | `Peserta\PengaturanController@updatePassword` | `peserta.pengaturan.password.update` |
| `POST` | `/peserta/pengaturan/preferensi` | `Peserta\PengaturanController@updatePreferensi` | `peserta.pengaturan.preferensi.update` |

---

### 3.5 Rute Modul Pembimbing (`/pembimbing/*` — 35 Endpoint)
Dilindungi oleh middleware `auth` dan `role:pembimbing`.

| Method | URI | Controller Action | Nama Rute |
|---|---|---|---|
| `GET` | `/pembimbing/dashboard` | `Pembimbing\DashboardController@index` | `pembimbing.dashboard` |
| `GET` | `/pembimbing/peserta` | `Pembimbing\PesertaController@index` | `pembimbing.peserta.index` |
| `GET` | `/pembimbing/peserta/{penempatan}` | `Pembimbing\PesertaController@show` | `pembimbing.peserta.show` |
| `POST` | `/pembimbing/penempatan/{penempatan}/selesai` | `Pembimbing\PesertaController@selesai` | `pembimbing.penempatan.selesai` |
| `GET` | `/pembimbing/tugas` | `Pembimbing\TugasController@index` | `pembimbing.tugas.index` |
| `GET` | `/pembimbing/tugas/create` | `Pembimbing\TugasController@create` | `pembimbing.tugas.create` |
| `POST` | `/pembimbing/tugas` | `Pembimbing\TugasController@store` | `pembimbing.tugas.store` |
| `GET` | `/pembimbing/tugas/{tugas}` | `Pembimbing\TugasController@show` | `pembimbing.tugas.show` |
| `GET` | `/pembimbing/tugas/{tugas}/edit` | `Pembimbing\TugasController@edit` | `pembimbing.tugas.edit` |
| `PUT` | `/pembimbing/tugas/{tugas}` | `Pembimbing\TugasController@update` | `pembimbing.tugas.update` |
| `GET` | `/pembimbing/tugas/{tugas}/lampiran` | `Pembimbing\TugasController@unduhLampiran` | `pembimbing.tugas.lampiran` |
| `GET` | `/pembimbing/tugas/{tugas}/progres/{progresLog}/unduh` | `Pembimbing\TugasController@unduhLampiranProgres` | `pembimbing.tugas.progres.unduh` |
| `PUT` | `/pembimbing/tugas/{tugas}/project-assignment` | `Pembimbing\TugasController@updateProjectAssignment` | `pembimbing.tugas.project.assignment` |
| `POST` | `/pembimbing/tugas/{tugas}/selesai` | `Pembimbing\TugasController@selesai` | `pembimbing.tugas.selesai` |
| `GET` | `/pembimbing/tugas/kelompok/{kelompok}` | `Pembimbing\TugasController@kelompokShow` | `pembimbing.tugas.kelompok.show` |
| `GET` | `/pembimbing/tugas/kelompok/{kelompok}/project/create` | `Pembimbing\TugasController@createProjectBersama` | `pembimbing.tugas.kelompok.project.create` |
| `POST` | `/pembimbing/tugas/kelompok/{kelompok}/project` | `Pembimbing\TugasController@storeProjectBersama` | `pembimbing.tugas.kelompok.project.store` |
| `GET` | `/pembimbing/tugas/template` | `Pembimbing\TugasTemplateController@index` | `pembimbing.tugas.template.index` |
| `POST` | `/pembimbing/tugas/template` | `Pembimbing\TugasTemplateController@store` | `pembimbing.tugas.template.store` |
| `PUT` | `/pembimbing/tugas/template/{template}` | `Pembimbing\TugasTemplateController@update` | `pembimbing.tugas.template.update` |
| `DELETE` | `/pembimbing/tugas/template/{template}` | `Pembimbing\TugasTemplateController@destroy` | `pembimbing.tugas.template.destroy` |
| `GET` | `/pembimbing/tugas/template-picker` | `Pembimbing\TugasTemplateController@pickerJson` | `pembimbing.tugas.template.picker` |
| `POST` | `/pembimbing/progres/{progres}/review` | `Pembimbing\TugasController@reviewProgres` | `pembimbing.progres.review` |
| `GET` | `/pembimbing/logbook` | `Pembimbing\LogbookReviewController@index` | `pembimbing.logbook.index` |
| `GET` | `/pembimbing/logbook/{logbook}/lampiran` | `Pembimbing\LogbookReviewController@unduhLampiran` | `pembimbing.logbook.lampiran` |
| `POST` | `/pembimbing/logbook/{logbook}/review` | `Pembimbing\LogbookReviewController@review` | `pembimbing.logbook.review` |
| `POST` | `/pembimbing/logbook/bulk-review` | `Pembimbing\LogbookReviewController@bulkReview` | `pembimbing.logbook.bulk-review` |
| `GET` | `/pembimbing/laporan-kinerja` | `Pembimbing\LaporanKinerjaController@index` | `pembimbing.laporan-kinerja.index` |
| `GET` | `/pembimbing/laporan-kinerja/cetak` | `Pembimbing\LaporanKinerjaController@cetak` | `pembimbing.laporan-kinerja.cetak` |
| `GET` | `/pembimbing/laporan-kinerja/export` | `Pembimbing\LaporanKinerjaController@export` | `pembimbing.laporan-kinerja.export` |
| `GET` | `/pembimbing/profil` | `Pembimbing\ProfilController@show` | `pembimbing.profil.show` |
| `POST\|PUT` | `/pembimbing/profil` | `Pembimbing\ProfilController@update` | `pembimbing.profil.update` |
| `GET` | `/pembimbing/pengaturan` | `Pembimbing\PengaturanController@index` | `pembimbing.pengaturan.index` |
| `PUT` | `/pembimbing/pengaturan/password` | `Pembimbing\PengaturanController@updatePassword` | `pembimbing.pengaturan.password.update` |
| `POST` | `/pembimbing/pengaturan/preferensi` | `Pembimbing\PengaturanController@updatePreferensi` | `pembimbing.pengaturan.preferensi.update` |

---

### 3.6 Rute Modul Admin Verifikator (`/admin/*` — 57 Endpoint)
Dilindungi oleh middleware `auth` dan `role:admin`.

| Method | URI | Controller Action | Nama Rute |
|---|---|---|---|
| `GET` | `/admin/dashboard` | `Admin\DashboardController@index` | `admin.dashboard` |
| `GET` | `/admin/pendaftaran` | `Admin\PendaftaranController@index` | `admin.pendaftaran.index` |
| `GET` | `/admin/pendaftaran/download-zip` | `Admin\PendaftaranController@downloadBundelZip` | `admin.pendaftaran.download-zip` |
| `GET` | `/admin/pendaftaran/{pendaftaran}` | `Admin\PendaftaranController@show` | `admin.pendaftaran.show` |
| `POST` | `/admin/pendaftaran/{pendaftaran}/putuskan` | `Admin\PendaftaranController@putuskan` | `admin.pendaftaran.putuskan` |
| `GET` | `/admin/pendaftaran/{pendaftaran}/surat-diterima` | `Admin\PendaftaranController@unduhSuratDiterima` | `admin.pendaftaran.surat-diterima` |
| `GET` | `/admin/pendaftaran/{pendaftaran}/surat-diterima/pratinjau` | `Admin\PendaftaranController@pratinjauSuratDiterima` | `admin.pendaftaran.surat-diterima.pratinjau` |
| `GET` | `/admin/penempatan` | `Admin\PenempatanController@index` | `admin.penempatan.index` |
| `GET` | `/admin/penempatan/antrean/{pendaftaran}` | `Admin\PenempatanController@showAntrean` | `admin.penempatan.antrean.show` |
| `GET` | `/admin/penempatan/ekspor-surat-diterima` | `Admin\PenempatanController@exportRekapSuratDiterima` | `admin.penempatan.ekspor-surat-diterima` |
| `POST` | `/admin/penempatan/manual` | `Admin\PenempatanController@storeManual` | `admin.penempatan.manual` |
| `POST` | `/admin/penempatan/tetapkan` | `Admin\PenempatanController@tetapkan` | `admin.penempatan.tetapkan` |
| `POST` | `/admin/penempatan/bulk-reassign` | `Admin\PenempatanController@bulkReassignPembimbing` | `admin.penempatan.bulk-reassign` |
| `GET` | `/admin/penempatan/{penempatan}` | `Admin\PenempatanController@show` | `admin.penempatan.show` |
| `POST` | `/admin/penempatan/{penempatan}/batalkan` | `Admin\PenempatanController@batalkan` | `admin.penempatan.batalkan` |
| `POST` | `/admin/penempatan/{penempatan}/pindah-pembimbing` | `Admin\PenempatanController@pindahPembimbing` | `admin.penempatan.pindah-pembimbing` |
| `POST` | `/admin/penempatan/{penempatan}/surat-selesai` | `Admin\PenempatanController@uploadSuratSelesai` | `admin.penempatan.surat-selesai.upload` |
| `DELETE` | `/admin/penempatan/{penempatan}/surat-selesai` | `Admin\PenempatanController@hapusSuratSelesai` | `admin.penempatan.surat-selesai.hapus` |
| `GET` | `/admin/penempatan/{penempatan}/surat-selesai` | `Admin\PenempatanController@unduhSuratSelesai` | `admin.penempatan.surat-selesai.unduh` |
| `GET` | `/admin/penempatan/{penempatan}/surat-diterima` | `Admin\PenempatanController@unduhSuratDiterima` | `admin.penempatan.surat-diterima` |
| `GET` | `/admin/penempatan/{penempatan}/surat-diterima/pratinjau` | `Admin\PenempatanController@pratinjauSuratDiterima` | `admin.penempatan.surat-diterima.pratinjau` |
| `GET` | `/admin/kuota` | `Admin\KuotaController@index` | `admin.kuota.index` |
| `POST` | `/admin/kuota` | `Admin\KuotaController@store` | `admin.kuota.store` |
| `PUT` | `/admin/kuota/{kuota}` | `Admin\KuotaController@update` | `admin.kuota.update` |
| `PATCH` | `/admin/kuota/{kuota}/toggle` | `Admin\KuotaController@toggleAktif` | `admin.kuota.toggle` |
| `PUT` | `/admin/kuota/bidang/{bidang}` | `Admin\KuotaController@updateBidangKuota` | `admin.kuota.bidang.update` |
| `POST` | `/admin/kuota/bulan` | `Admin\KuotaController@storeBulan` | `admin.kuota.bulan.store` |
| `PUT` | `/admin/kuota/bulan/{bulanMagang}` | `Admin\KuotaController@updateBulan` | `admin.kuota.bulan.update` |
| `GET` | `/admin/bidang` | `Admin\BidangController@index` | `admin.bidang.index` |
| `POST` | `/admin/bidang` | `Admin\BidangController@store` | `admin.bidang.store` |
| `PUT` | `/admin/bidang/{bidang}` | `Admin\BidangController@update` | `admin.bidang.update` |
| `PATCH` | `/admin/bidang/{bidang}/toggle` | `Admin\BidangController@toggleAktif` | `admin.bidang.toggle` |
| `GET` | `/admin/bulan` | `Admin\BulanController@index` | `admin.bulan.index` |
| `POST` | `/admin/bulan` | `Admin\BulanController@store` | `admin.bulan.store` |
| `PUT` | `/admin/bulan/{bulan}` | `Admin\BulanController@update` | `admin.bulan.update` |
| `PATCH` | `/admin/bulan/{bulan}/toggle` | `Admin\BulanController@toggleAktif` | `admin.bulan.toggle` |
| `GET` | `/admin/jurusan` | `Admin\JurusanController@index` | `admin.jurusan.index` |
| `POST` | `/admin/jurusan` | `Admin\JurusanController@store` | `admin.jurusan.store` |
| `PUT` | `/admin/jurusan/{jurusan}` | `Admin\JurusanController@update` | `admin.jurusan.update` |
| `PATCH` | `/admin/jurusan/{jurusan}/toggle` | `Admin\JurusanController@toggleAktif` | `admin.jurusan.toggle` |
| `GET` | `/admin/slot-khusus` | `Admin\SlotKhususController@index` | `admin.slot-khusus.index` |
| `POST` | `/admin/slot-khusus` | `Admin\SlotKhususController@store` | `admin.slot-khusus.store` |
| `PUT` | `/admin/slot-khusus/{slot_khusus}` | `Admin\SlotKhususController@update` | `admin.slot-khusus.update` |
| `PATCH` | `/admin/slot-khusus/{slot_khusus}/toggle` | `Admin\SlotKhususController@toggleAktif` | `admin.slot-khusus.toggle` |
| `GET` | `/admin/peserta-khusus/create` | `Admin\PesertaJalurKhususController@create` | `admin.peserta-khusus.create` |
| `POST` | `/admin/peserta-khusus` | `Admin\PesertaJalurKhususController@store` | `admin.peserta-khusus.store` |
| `GET` | `/admin/surat-selesai` | `Admin\SuratSelesaiController@index` | `admin.surat-selesai.index` |
| `GET` | `/admin/arsip-peserta` | `Admin\ArsipPesertaController@index` | `admin.arsip.index` |
| `GET` | `/admin/arsip-peserta/{penempatan}` | `Admin\ArsipPesertaController@show` | `admin.arsip.show` |
| `GET` | `/admin/laporan` | `Admin\LaporanController@index` | `admin.laporan.index` |
| `GET` | `/admin/laporan/pendaftaran` | `Admin\LaporanController@pendaftaran` | `admin.laporan.pendaftaran` |
| `GET` | `/admin/laporan/penempatan` | `Admin\LaporanController@penempatan` | `admin.laporan.penempatan` |
| `GET` | `/admin/profil` | `Admin\ProfilController@show` | `admin.profil.show` |
| `POST\|PUT` | `/admin/profil` | `Admin\ProfilController@update` | `admin.profil.update` |
| `GET` | `/admin/pengaturan` | `Admin\PengaturanController@index` | `admin.pengaturan.index` |
| `PUT` | `/admin/pengaturan/password` | `Admin\PengaturanController@updatePassword` | `admin.pengaturan.password.update` |
| `POST` | `/admin/pengaturan/preferensi` | `Admin\PengaturanController@updatePreferensi` | `admin.pengaturan.preferensi.update` |

---

### 3.7 Rute Modul SuperAdmin (`/superadmin/*` — 62 Endpoint)
Dilindungi oleh middleware `auth`, `role:superadmin`, dan `EnsureSuperAdminReadOnly`.

| Method | URI | Controller Action | Nama Rute |
|---|---|---|---|
| `GET` | `/superadmin/dashboard` | `SuperAdmin\DashboardController@index` | `superadmin.dashboard` |
| `POST` | `/superadmin/dashboard/toggle-kran` | `SuperAdmin\DashboardController@toggleKran` | `superadmin.dashboard.toggle-kran` |
| `GET` | `/superadmin/pengaturan` | `SuperAdmin\PengaturanController@index` | `superadmin.pengaturan.index` |
| `PUT` | `/superadmin/pengaturan` | `SuperAdmin\PengaturanController@update` | `superadmin.pengaturan.update` |
| `GET` | `/superadmin/pengaturan/export-json` | `SuperAdmin\PengaturanController@exportMasterSnapshotJson` | `superadmin.pengaturan.export-json` |
| `POST` | `/superadmin/pengaturan/purge-audit` | `SuperAdmin\PengaturanController@triggerPurgeAudit` | `superadmin.pengaturan.purge-audit` |
| `POST` | `/superadmin/pengaturan/reset-hero-image` | `SuperAdmin\PengaturanController@resetHeroImage` | `superadmin.pengaturan.reset-hero` |
| `POST` | `/superadmin/pengaturan/reset-panduan-pdf` | `SuperAdmin\PengaturanController@resetPanduanPdf` | `superadmin.pengaturan.reset-panduan` |
| `GET` | `/superadmin/role` | `SuperAdmin\RoleController@index` | `superadmin.role.index` |
| `PUT` | `/superadmin/role/matrix` | `SuperAdmin\RoleController@updateMatrix` | `superadmin.role.matrix.update` |
| `POST` | `/superadmin/role/permission` | `SuperAdmin\RoleController@storePermission` | `superadmin.role.permission.store` |
| `PUT` | `/superadmin/role/permission/{permission}` | `SuperAdmin\RoleController@updatePermission` | `superadmin.role.permission.update` |
| `DELETE` | `/superadmin/role/permission/{permission}` | `SuperAdmin\RoleController@destroyPermission` | `superadmin.role.permission.destroy` |
| `POST` | `/superadmin/role/sync` | `SuperAdmin\RoleController@syncDefaultPermissions` | `superadmin.role.sync` |
| `GET` | `/superadmin/staf` | `SuperAdmin\StafController@index` | `superadmin.staf.index` |
| `POST` | `/superadmin/staf` | `SuperAdmin\StafController@store` | `superadmin.staf.store` |
| `PUT` | `/superadmin/staf/{staf}` | `SuperAdmin\StafController@update` | `superadmin.staf.update` |
| `PATCH` | `/superadmin/staf/{staf}/toggle` | `SuperAdmin\StafController@toggleAktif` | `superadmin.staf.toggle` |
| `POST` | `/superadmin/staf/{staf}/reset-password` | `SuperAdmin\StafController@resetPassword` | `superadmin.staf.reset-password` |
| `POST` | `/superadmin/staf/{staf}/regenerate-password` | `SuperAdmin\StafController@regenerateTemporaryPassword` | `superadmin.staf.regenerate-password` |
| `ANY` | `/superadmin/bidang` | `RedirectController` → `/admin/bidang` | `superadmin.bidang.index` |
| `ANY` | `/superadmin/bulan` | `RedirectController` → `/admin/bulan` | `superadmin.bulan.index` |
| `ANY` | `/superadmin/jurusan` | `RedirectController` → `/admin/jurusan` | `superadmin.jurusan.index` |
| `ANY` | `/superadmin/slot-khusus` | `RedirectController` → `/admin/slot-khusus` | `superadmin.slot-khusus.index` |
| `ANY` | `/superadmin/peserta-khusus/create` | `RedirectController` → `/admin/peserta-khusus/create` | `superadmin.peserta-khusus.create` |
| `GET` | `/superadmin/audit-log` | `SuperAdmin\AuditLogController@index` | `superadmin.audit-log.index` |
| `GET` | `/superadmin/audit-log/channel/{channel}` | `SuperAdmin\AuditLogController@index` | `superadmin.audit-log.channel` |
| `GET` | `/superadmin/audit-log/export` | `SuperAdmin\AuditLogController@export` | `superadmin.audit-log.export` |
| `GET` | `/superadmin/audit-log/{id}` | `SuperAdmin\AuditLogController@show` | `superadmin.audit-log.show` |
| `GET` | `/superadmin/backup` | `SuperAdmin\BackupController@index` | `superadmin.backup.index` |
| `POST` | `/superadmin/backup/snapshot` | `SuperAdmin\BackupController@triggerSnapshot` | `superadmin.backup.snapshot` |
| `GET` | `/superadmin/backup/{filename}/download` | `SuperAdmin\BackupController@download` | `superadmin.backup.download` |
| `DELETE` | `/superadmin/backup/{filename}` | `SuperAdmin\BackupController@destroy` | `superadmin.backup.destroy` |
| `GET` | `/superadmin/cms-landing` | `SuperAdmin\LandingCmsController@index` | `superadmin.landing.index` |
| `GET` | `/superadmin/cms-landing/preview` | `SuperAdmin\LandingCmsController@preview` | `superadmin.landing.preview` |
| `GET` | `/superadmin/site-editor` | `SuperAdmin\LandingCmsSiteEditorController@index` | `superadmin.site-editor.index` |
| `POST` | `/superadmin/site-editor/save-draft` | `SuperAdmin\LandingCmsSiteEditorController@saveDraft` | `superadmin.site-editor.save-draft` |
| `POST` | `/superadmin/site-editor/publish` | `SuperAdmin\LandingCmsSiteEditorController@publish` | `superadmin.site-editor.publish` |
| `POST` | `/superadmin/site-editor/rollback` | `SuperAdmin\LandingCmsSiteEditorController@rollback` | `superadmin.site-editor.rollback` |
| `DELETE` | `/superadmin/site-editor/discard` | `SuperAdmin\LandingCmsSiteEditorController@discard` | `superadmin.site-editor.discard` |
| `POST` | `/superadmin/site-editor/reset-panduan` | `SuperAdmin\LandingCmsSiteEditorController@resetPanduanPdf` | `superadmin.site-editor.reset-panduan` |
| `POST` | `/superadmin/site-editor/blocks/add` | `SuperAdmin\LandingCmsSiteEditorController@addBlock` | `superadmin.site-editor.blocks.add` |
| `POST` | `/superadmin/site-editor/blocks/delete` | `SuperAdmin\LandingCmsSiteEditorController@deleteBlock` | `superadmin.site-editor.blocks.delete` |
| `POST` | `/superadmin/site-editor/blocks/duplicate` | `SuperAdmin\LandingCmsSiteEditorController@duplicateBlock` | `superadmin.site-editor.blocks.duplicate` |
| `POST` | `/superadmin/site-editor/blocks/reorder` | `SuperAdmin\LandingCmsSiteEditorController@reorderBlocks` | `superadmin.site-editor.blocks.reorder` |
| `POST` | `/superadmin/site-editor/blocks/toggle-lock` | `SuperAdmin\LandingCmsSiteEditorController@toggleLock` | `superadmin.site-editor.blocks.toggle-lock` |
| `POST` | `/superadmin/site-editor/blocks/toggle-visibility` | `SuperAdmin\LandingCmsSiteEditorController@toggleVisibility` | `superadmin.site-editor.blocks.toggle-visibility` |
| `GET` | `/superadmin/site-editor/media` | `SuperAdmin\LandingCmsSiteEditorController@mediaIndex` | `superadmin.site-editor.media.index` |
| `POST` | `/superadmin/site-editor/media/upload` | `SuperAdmin\LandingCmsSiteEditorController@uploadMedia` | `superadmin.site-editor.media.upload` |
| `DELETE` | `/superadmin/site-editor/media/{id}` | `SuperAdmin\LandingCmsSiteEditorController@deleteMedia` | `superadmin.site-editor.media.delete` |
| `GET` | `/superadmin/arsip-peserta` | `SuperAdmin\ArsipPesertaController@index` | `superadmin.arsip.index` |
| `GET` | `/superadmin/arsip-peserta/{penempatan}` | `SuperAdmin\ArsipPesertaController@show` | `superadmin.arsip.show` |
| `GET` | `/superadmin/profil` | `SuperAdmin\ProfilController@show` | `superadmin.profil.show` |
| `POST\|PUT` | `/superadmin/profil` | `SuperAdmin\ProfilController@update` | `superadmin.profil.update` |
| `GET` | `/superadmin/akun` | `SuperAdmin\AkunController@index` | `superadmin.akun.index` |
| `PUT` | `/superadmin/akun/password` | `SuperAdmin\AkunController@updatePassword` | `superadmin.akun.password.update` |
| `POST` | `/superadmin/akun/preferensi` | `SuperAdmin\AkunController@updatePreferensi` | `superadmin.akun.preferensi.update` |
| `GET` | `/superadmin/keamanan/2fa` | `Auth\TwoFactorAuthController@showSettings` | `superadmin.2fa.settings` |
| `POST` | `/superadmin/keamanan/2fa/enable` | `Auth\TwoFactorAuthController@enable` | `superadmin.2fa.enable` |
| `POST` | `/superadmin/keamanan/2fa/confirm` | `Auth\TwoFactorAuthController@confirm` | `superadmin.2fa.confirm` |
| `POST` | `/superadmin/keamanan/2fa/disable` | `Auth\TwoFactorAuthController@disable` | `superadmin.2fa.disable` |
| `POST` | `/superadmin/keamanan/2fa/recovery-codes` | `Auth\TwoFactorAuthController@regenerateRecoveryCodes` | `superadmin.2fa.regenerate-recovery-codes` |
