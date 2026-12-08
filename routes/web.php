<?php

declare(strict_types=1);

use App\Enums\RoleEnum;
use App\Http\Controllers\Admin\ArsipPesertaController as AdminArsipPesertaController;
use App\Http\Controllers\Admin\BidangController as AdminBidangController;
use App\Http\Controllers\Admin\BulanController as AdminBulanController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\JurusanController as AdminJurusanController;
use App\Http\Controllers\Admin\KuotaController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\PendaftaranController as AdminPendaftaranController;
use App\Http\Controllers\Admin\PenempatanController as AdminPenempatanController;
use App\Http\Controllers\Admin\PengaturanController as AdminPengaturanController;
use App\Http\Controllers\Admin\PesertaJalurKhususController as AdminPesertaJalurKhususController;
use App\Http\Controllers\Admin\ProfilController as AdminProfilController;
use App\Http\Controllers\Admin\SlotKhususController as AdminSlotKhususController;
use App\Http\Controllers\Admin\SuratSelesaiController as AdminSuratSelesaiController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Auth\SocialiteController;
use App\Http\Controllers\Auth\TwoFactorAuthController;
use App\Http\Controllers\Auth\VerificationController;
use App\Http\Controllers\Pembimbing\DashboardController as PembimbingDashboardController;
use App\Http\Controllers\Pembimbing\LaporanKinerjaController as PembimbingLaporanKinerjaController;
use App\Http\Controllers\Pembimbing\LogbookReviewController as PembimbingLogbookReviewController;
use App\Http\Controllers\Pembimbing\PengaturanController as PembimbingPengaturanController;
use App\Http\Controllers\Pembimbing\PesertaController as PembimbingPesertaController;
use App\Http\Controllers\Pembimbing\ProfilController as PembimbingProfilController;
use App\Http\Controllers\Pembimbing\TugasController as PembimbingTugasController;
use App\Http\Controllers\Pembimbing\TugasTemplateController as PembimbingTugasTemplateController;
use App\Http\Controllers\Peserta\BerkasController;
use App\Http\Controllers\Peserta\DashboardController as PesertaDashboardController;
use App\Http\Controllers\Peserta\LogbookController as PesertaLogbookController;
use App\Http\Controllers\Peserta\PendaftaranController as PesertaPendaftaranController;
use App\Http\Controllers\Peserta\PengaturanController as PesertaPengaturanController;
use App\Http\Controllers\Peserta\ProfilController as PesertaProfilController;
use App\Http\Controllers\Peserta\SelesaiMagangController as PesertaSelesaiMagangController;
use App\Http\Controllers\Peserta\TugasController as PesertaTugasController;
use App\Http\Controllers\Public\AlurMagangController;
use App\Http\Controllers\Public\CaptchaController;
use App\Http\Controllers\Public\HealthController;
use App\Http\Controllers\Public\LandingController;
use App\Http\Controllers\Public\PanduanPdfController;
use App\Http\Controllers\Public\VerifikasiDokumenController;
use App\Http\Controllers\RealtimeStreamController;
use App\Http\Controllers\SuperAdmin\AkunController as SuperAdminAkunController;
use App\Http\Controllers\SuperAdmin\ArsipPesertaController;
use App\Http\Controllers\SuperAdmin\AuditLogController;
use App\Http\Controllers\SuperAdmin\BackupController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\LandingCmsController;
use App\Http\Controllers\SuperAdmin\LandingCmsSiteEditorController;
use App\Http\Controllers\SuperAdmin\PengaturanController;
use App\Http\Controllers\SuperAdmin\ProfilController as SuperAdminProfilController;
use App\Http\Controllers\SuperAdmin\RoleController;
use App\Http\Controllers\SuperAdmin\StafController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Portal MagKom (Magang Kominfo)
|--------------------------------------------------------------------------
*/

// Rute Publik (F-01, NFR-O1, NFR-R1, PRD 4.3 Poin 1, SEC-74)
Route::get('/', LandingController::class)->name('landing');
Route::get('/panduan-alur', AlurMagangController::class)->name('panduan-alur');
Route::get('/panduan-magang-pdf', [PanduanPdfController::class, 'download'])->name('panduan.pdf');
Route::get('/health', HealthController::class)->name('health')->middleware('throttle:30,1');
Route::view('/kebijakan-privasi', 'public.kebijakan-privasi')->name('kebijakan-privasi');
Route::get('/.well-known/security.txt', function () {
    $path = public_path('.well-known/security.txt');
    if (file_exists($path)) {
        return response(file_get_contents($path), 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
        ]);
    }
    abort(404);
})->name('security.txt');
Route::get('/verifikasi-dokumen/{kode}', VerifikasiDokumenController::class)
    ->name('dokumen.verifikasi')
    ->middleware('throttle:60,1');

Route::get('/captcha/image', [CaptchaController::class, 'image'])
    ->name('captcha.image')
    ->middleware('throttle:60,1');

// Rute Autentikasi Publik & Reset Password (F-02, F-14, F-18)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:pendaftaran');

    // OAuth Social Login (F-18: Google khusus peserta)
    Route::get('/auth/{provider}/redirect', [SocialiteController::class, 'redirect'])->name('oauth.redirect');
    Route::get('/auth/{provider}/callback', [SocialiteController::class, 'callback'])->name('oauth.callback');

    // Reset Password
    Route::get('/forgot-password', [ResetPasswordController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [ResetPasswordController::class, 'sendResetLink'])->name('password.email')->middleware('throttle:5,1');
    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'reset'])->name('password.update')->middleware('throttle:6,1');
});

// Otentikasi Dua Faktor (2FA Challenge - AUTH-002)
Route::get('/two-factor-challenge', [TwoFactorAuthController::class, 'showChallenge'])->name('two-factor.challenge');
Route::post('/two-factor-challenge', [TwoFactorAuthController::class, 'verifyChallenge'])->name('two-factor.challenge.verify')->middleware('throttle:10,1');

// Logout (SEC-04: POST only with CSRF protection)
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Universal Dashboard Shortcut & Smart Role Redirect (F-02, PRD 4.3)
Route::get('/dashboard', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    $role = auth()->user()->role;
    $enumRole = $role instanceof RoleEnum ? $role : RoleEnum::tryFrom((string) $role);

    $targetRoute = match ($enumRole) {
        RoleEnum::SuperAdmin => 'superadmin.dashboard',
        RoleEnum::Admin => 'admin.dashboard',
        RoleEnum::Pembimbing => 'pembimbing.dashboard',
        default => 'peserta.dashboard',
    };

    return redirect()->route($targetRoute);
})->name('dashboard');

// Verifikasi Email Calon Peserta (F-02 AC-02-4)
Route::middleware('auth')->group(function () {
    Route::get('/email/verify', [VerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [VerificationController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    // Penegakan Ganti Password Wajib Staf (BR-15, AC-11-5)
    Route::get('/password/ganti', [PasswordController::class, 'showGanti'])->name('password.ganti');
    Route::post('/password/ganti', [PasswordController::class, 'updateGanti'])->name('password.ganti.update');
});

// Unduh & Pratinjau Dokumen Privat dengan Temporary Signed URL (AC-03-9)
Route::get('/berkas/{dokumen}/download', [BerkasController::class, 'unduh'])
    ->name('berkas.download')
    ->middleware(['signed:relative', 'auth']);

Route::get('/berkas/{dokumen}/pratinjau', [BerkasController::class, 'pratinjau'])
    ->name('berkas.pratinjau')
    ->middleware(['signed:relative', 'auth']);

// Rute Peserta Magang (F-02, F-03, F-08, F-09, F-10, F-12, SEC-03)
Route::middleware(['auth', 'verified', 'must_change_password', 'account.active', 'role:peserta'])->prefix('peserta')->name('peserta.')->group(function () {
    Route::get('/dashboard', [PesertaDashboardController::class, 'index'])->name('dashboard');

    Route::get('/profil', [PesertaProfilController::class, 'show'])->name('profil.show');
    Route::post('/profil', [PesertaProfilController::class, 'simpan'])->name('profil.simpan');

    // Pengaturan Akun & Preferensi Peserta
    Route::get('/pengaturan', [PesertaPengaturanController::class, 'index'])->name('pengaturan.index');
    Route::put('/pengaturan/password', [PesertaPengaturanController::class, 'updatePassword'])->name('pengaturan.password.update');
    Route::post('/pengaturan/preferensi', [PesertaPengaturanController::class, 'updatePreferensi'])->name('pengaturan.preferensi.update');

    Route::get('/pendaftaran', [PesertaPendaftaranController::class, 'index'])->name('pendaftaran.index');
    Route::post('/pendaftaran', [PesertaPendaftaranController::class, 'store'])->name('pendaftaran.store');
    Route::get('/pendaftaran/{pendaftaran}', [PesertaPendaftaranController::class, 'detail'])->name('pendaftaran.detail');
    Route::post('/pendaftaran/{pendaftaran}/ajukan', [PesertaPendaftaranController::class, 'ajukan'])->name('pendaftaran.ajukan');
    Route::post('/pendaftaran/{pendaftaran}/batalkan', [PesertaPendaftaranController::class, 'batalkan'])->name('pendaftaran.batalkan');
    Route::post('/pendaftaran/{pendaftaran}/berkas', [BerkasController::class, 'unggah'])->name('berkas.unggah');
    Route::get('/pendaftaran/{pendaftaran}/surat-diterima', [PesertaPendaftaranController::class, 'unduhSuratDiterimaPendaftaran'])->name('pendaftaran.surat-diterima');
    Route::get('/pendaftaran/{pendaftaran}/surat-diterima/pratinjau', [PesertaPendaftaranController::class, 'pratinjauSuratDiterimaPendaftaran'])->name('pendaftaran.surat-diterima.pratinjau');
    Route::get('/penempatan/{penempatan}/surat-diterima', [PesertaPendaftaranController::class, 'unduhSuratDiterima'])->name('penempatan.surat-diterima');
    Route::get('/penempatan/{penempatan}/surat-diterima/pratinjau', [PesertaPendaftaranController::class, 'pratinjauSuratDiterima'])->name('penempatan.surat-diterima.pratinjau');

    // Pelaksanaan Magang: Khusus Peserta yang Telah Resmi Diterima & Ditempatkan
    Route::middleware('peserta.diterima')->group(function () {
        // Pelaksanaan: Tugas & Progres (F-08)
        Route::get('/tugas', [PesertaTugasController::class, 'index'])->name('tugas.index');
        Route::get('/tugas/{tugas}', [PesertaTugasController::class, 'show'])->name('tugas.show');
        Route::get('/tugas/{tugas}/lampiran', [PesertaTugasController::class, 'unduhLampiran'])->name('tugas.lampiran');
        Route::post('/tugas/{tugas}/progres', [PesertaTugasController::class, 'unggahProgres'])->name('tugas.progres');
        Route::post('/tugas/{tugas}/batal-kirim', [PesertaTugasController::class, 'batalkanPengiriman'])->name('tugas.batal-kirim');

        // Pelaksanaan: Logbook Harian (F-09, F-15)
        Route::get('/logbook', [PesertaLogbookController::class, 'index'])->name('logbook.index');
        Route::post('/logbook', [PesertaLogbookController::class, 'store'])->name('logbook.store');
        Route::put('/logbook/{logbook}', [PesertaLogbookController::class, 'update'])->name('logbook.update');
        Route::get('/logbook/{logbook}/lampiran', [PesertaLogbookController::class, 'unduhLampiran'])->name('logbook.lampiran');
        Route::get('/logbook/{logbook}/unduh', [PesertaLogbookController::class, 'unduhLampiran'])->name('logbook.unduh');

        // Selesai Magang & Unduh Surat Keterangan Selesai (Kebutuhan 4 PRD MagKom)
        Route::get('/selesai-magang', [PesertaSelesaiMagangController::class, 'index'])->name('selesai-magang.index');
        Route::get('/selesai-magang/unduh', [PesertaSelesaiMagangController::class, 'unduh'])->name('selesai-magang.unduh');
    });
});

// Rute Pembimbing Magang (F-08, F-09, F-10, F-12, SEC-03, SEC-12)
Route::middleware(['auth', 'verified', 'must_change_password', 'account.active', 'role:pembimbing,admin,superadmin', 'superadmin.readonly', '2fa.enforced'])->prefix('pembimbing')->name('pembimbing.')->group(function () {
    Route::get('/dashboard', [PembimbingDashboardController::class, 'index'])->name('dashboard');

    // RBAC-001: Dynamic permission untuk modul bimbingan & logbook
    Route::middleware('permission:bimbingan.logbook-tugas')->group(function () {
        Route::get('/peserta', [PembimbingPesertaController::class, 'index'])->name('peserta.index');
        Route::get('/peserta/{penempatan}', [PembimbingPesertaController::class, 'show'])->name('peserta.show');

        // Template Tugas Mandiri & API Picker (PRD F-08)
        Route::get('/tugas/template', [PembimbingTugasTemplateController::class, 'index'])->name('tugas.template.index');
        Route::post('/tugas/template', [PembimbingTugasTemplateController::class, 'store'])->name('tugas.template.store');
        Route::get('/tugas/template-picker', [PembimbingTugasTemplateController::class, 'pickerJson'])->name('tugas.template.picker');
        Route::put('/tugas/template/{template}', [PembimbingTugasTemplateController::class, 'update'])->name('tugas.template.update');
        Route::delete('/tugas/template/{template}', [PembimbingTugasTemplateController::class, 'destroy'])->name('tugas.template.destroy');

        Route::get('/tugas', [PembimbingTugasController::class, 'index'])->name('tugas.index');
        Route::get('/tugas/create', [PembimbingTugasController::class, 'create'])->name('tugas.create');
        Route::post('/tugas', [PembimbingTugasController::class, 'store'])->name('tugas.store');
        Route::get('/tugas/kelompok/{kelompok}', [PembimbingTugasController::class, 'kelompokShow'])->name('tugas.kelompok.show');
        Route::get('/tugas/kelompok/{kelompok}/project/create', [PembimbingTugasController::class, 'createProjectBersama'])->name('tugas.kelompok.project.create');
        Route::post('/tugas/kelompok/{kelompok}/project', [PembimbingTugasController::class, 'storeProjectBersama'])->name('tugas.kelompok.project.store');
        Route::put('/tugas/{tugas}/project-assignment', [PembimbingTugasController::class, 'updateProjectAssignment'])->name('tugas.project.assignment');
        Route::get('/tugas/{tugas}', [PembimbingTugasController::class, 'show'])->name('tugas.show');
        Route::get('/tugas/{tugas}/edit', [PembimbingTugasController::class, 'edit'])->name('tugas.edit');
        Route::put('/tugas/{tugas}', [PembimbingTugasController::class, 'update'])->name('tugas.update');
        Route::get('/tugas/{tugas}/lampiran', [PembimbingTugasController::class, 'unduhLampiran'])->name('tugas.lampiran');
        Route::get('/tugas/{tugas}/progres/{progresLog}/unduh', [PembimbingTugasController::class, 'unduhLampiranProgres'])->name('tugas.progres.unduh');
        Route::post('/tugas/{tugas}/selesai', [PembimbingTugasController::class, 'selesai'])->name('tugas.selesai');
        Route::post('/progres/{progres}/review', [PembimbingTugasController::class, 'reviewProgres'])->name('progres.review');

        Route::get('/logbook', [PembimbingLogbookReviewController::class, 'index'])->name('logbook.index');
        Route::get('/logbook/{logbook}/lampiran', [PembimbingLogbookReviewController::class, 'unduhLampiran'])->name('logbook.lampiran');
        Route::post('/logbook/bulk-review', [PembimbingLogbookReviewController::class, 'bulkReview'])->name('logbook.bulk-review');
        Route::post('/logbook/{logbook}/review', [PembimbingLogbookReviewController::class, 'review'])->name('logbook.review');

        Route::post('/penempatan/{penempatan}/selesai', [PembimbingPesertaController::class, 'selesai'])->name('penempatan.selesai');
    });

    // Laporan Kinerja Mentoring ASN Sleman (RBAC-001)
    Route::middleware('permission:laporan.kinerja-portofolio')->group(function () {
        Route::get('/laporan-kinerja', [PembimbingLaporanKinerjaController::class, 'index'])->name('laporan-kinerja.index');
        Route::get('/laporan-kinerja/export', [PembimbingLaporanKinerjaController::class, 'export'])->name('laporan-kinerja.export');
        Route::get('/laporan-kinerja/cetak', [PembimbingLaporanKinerjaController::class, 'cetak'])->name('laporan-kinerja.cetak');
    });

    // Profil & Pengaturan Akun Pembimbing
    Route::get('/profil', [PembimbingProfilController::class, 'show'])->name('profil.show');
    Route::match(['post', 'put'], '/profil', [PembimbingProfilController::class, 'update'])->name('profil.update');
    Route::get('/pengaturan', [PembimbingPengaturanController::class, 'index'])->name('pengaturan.index');
    Route::put('/pengaturan/password', [PembimbingPengaturanController::class, 'updatePassword'])->name('pengaturan.password.update');
    Route::post('/pengaturan/preferensi', [PembimbingPengaturanController::class, 'updatePreferensi'])->name('pengaturan.preferensi.update');
});

// Rute Admin & SuperAdmin (F-04, F-05, F-07, F-17, SEC-03, Task A SuperAdmin Read-Only)
Route::middleware(['auth', 'verified', 'must_change_password', 'account.active', 'role:admin,superadmin', 'superadmin.readonly', '2fa.enforced'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    // Modul Kuota Bulanan & Bidang (RBAC-001)
    Route::middleware('permission:kuota.manajemen')->group(function () {
        Route::get('/kuota', [KuotaController::class, 'index'])->name('kuota.index');
        Route::post('/kuota', [KuotaController::class, 'store'])->name('kuota.store');
        Route::post('/kuota/bulan', [KuotaController::class, 'storeBulan'])->name('kuota.bulan.store');
        Route::put('/kuota/bulan/{bulanMagang}', [KuotaController::class, 'updateBulan'])->name('kuota.bulan.update');
        Route::put('/kuota/bidang/{bidang}', [KuotaController::class, 'updateBidangKuota'])->name('kuota.bidang.update');
        Route::put('/kuota/{kuota}', [KuotaController::class, 'update'])->name('kuota.update');
        Route::patch('/kuota/{kuota}/toggle', [KuotaController::class, 'toggleAktif'])->name('kuota.toggle');

        // Periode Magang
        Route::get('/bulan', [AdminBulanController::class, 'index'])->name('bulan.index');
        Route::post('/bulan', [AdminBulanController::class, 'store'])->name('bulan.store');
        Route::put('/bulan/{bulan}', [AdminBulanController::class, 'update'])->name('bulan.update');
        Route::patch('/bulan/{bulan}/toggle', [AdminBulanController::class, 'toggleAktif'])->name('bulan.toggle');

        // Master Data Jurusan
        Route::get('/jurusan', [AdminJurusanController::class, 'index'])->name('jurusan.index');
        Route::post('/jurusan', [AdminJurusanController::class, 'store'])->name('jurusan.store');
        Route::put('/jurusan/{jurusan}', [AdminJurusanController::class, 'update'])->name('jurusan.update');
        Route::patch('/jurusan/{jurusan}/toggle', [AdminJurusanController::class, 'toggleAktif'])->name('jurusan.toggle');

        // Master Data Unit Kerja (Bidang Dinas)
        Route::get('/bidang', [AdminBidangController::class, 'index'])->name('bidang.index');
        Route::post('/bidang', [AdminBidangController::class, 'store'])->name('bidang.store');
        Route::put('/bidang/{bidang}', [AdminBidangController::class, 'update'])->name('bidang.update');
        Route::patch('/bidang/{bidang}/toggle', [AdminBidangController::class, 'toggleAktif'])->name('bidang.toggle');
    });

    // Modul Slot Khusus & Pendaftaran Peserta Jalur Khusus (RBAC-001)
    Route::middleware('permission:kuota.slot-khusus')->group(function () {
        Route::get('/slot-khusus', [AdminSlotKhususController::class, 'index'])->name('slot-khusus.index');
        Route::post('/slot-khusus', [AdminSlotKhususController::class, 'store'])->name('slot-khusus.store');
        Route::put('/slot-khusus/{slot_khusus}', [AdminSlotKhususController::class, 'update'])->name('slot-khusus.update');
        Route::patch('/slot-khusus/{slot_khusus}/toggle', [AdminSlotKhususController::class, 'toggleAktif'])->name('slot-khusus.toggle');

        // Pendaftaran Peserta Jalur Khusus (Task D)
        Route::get('/peserta-khusus/create', [AdminPesertaJalurKhususController::class, 'create'])->name('peserta-khusus.create');
        Route::post('/peserta-khusus', [AdminPesertaJalurKhususController::class, 'store'])->name('peserta-khusus.store');
    });

    // Modul Verifikasi Berkas & Seleksi Administratif (RBAC-001)
    Route::middleware('permission:seleksi.verifikasi-berkas')->group(function () {
        Route::get('/pendaftaran', [AdminPendaftaranController::class, 'index'])->name('pendaftaran.index');
        Route::get('/pendaftaran/download-zip', [AdminPendaftaranController::class, 'downloadBundelZip'])->name('pendaftaran.download-zip');
        Route::get('/pendaftaran/{pendaftaran}', [AdminPendaftaranController::class, 'show'])->name('pendaftaran.show');
        Route::get('/pendaftaran/{pendaftaran}/surat-diterima', [AdminPendaftaranController::class, 'unduhSuratDiterima'])->name('pendaftaran.surat-diterima');
        Route::get('/pendaftaran/{pendaftaran}/surat-diterima/pratinjau', [AdminPendaftaranController::class, 'pratinjauSuratDiterima'])->name('pendaftaran.surat-diterima.pratinjau');
        Route::post('/pendaftaran/{pendaftaran}/putuskan', [AdminPendaftaranController::class, 'putuskan'])->name('pendaftaran.putuskan');
    });

    // Modul Penetapan Penempatan & Pembimbing (RBAC-001)
    Route::middleware('permission:penempatan.pembimbing')->group(function () {
        Route::get('/penempatan', [AdminPenempatanController::class, 'index'])->name('penempatan.index');
        Route::post('/penempatan/tetapkan', [AdminPenempatanController::class, 'tetapkan'])->name('penempatan.tetapkan');
        Route::get('/penempatan/ekspor-surat-diterima', [AdminPenempatanController::class, 'exportRekapSuratDiterima'])->name('penempatan.ekspor-surat-diterima');
        Route::post('/penempatan/manual', [AdminPenempatanController::class, 'storeManual'])->name('penempatan.manual');
        Route::post('/penempatan/bulk-reassign', [AdminPenempatanController::class, 'bulkReassignPembimbing'])->name('penempatan.bulk-reassign');
        Route::get('/penempatan/antrean/{pendaftaran}', [AdminPenempatanController::class, 'showAntrean'])->name('penempatan.antrean.show');
        Route::get('/penempatan/{penempatan}', [AdminPenempatanController::class, 'show'])->name('penempatan.show');
        Route::get('/penempatan/{penempatan}/surat-diterima', [AdminPenempatanController::class, 'unduhSuratDiterima'])->name('penempatan.surat-diterima');
        Route::get('/penempatan/{penempatan}/surat-diterima/pratinjau', [AdminPenempatanController::class, 'pratinjauSuratDiterima'])->name('penempatan.surat-diterima.pratinjau');
        Route::post('/penempatan/{penempatan}/pindah-pembimbing', [AdminPenempatanController::class, 'pindahPembimbing'])->name('penempatan.pindah-pembimbing');
        Route::post('/penempatan/{penempatan}/batalkan', [AdminPenempatanController::class, 'batalkan'])->name('penempatan.batalkan');
        Route::post('/penempatan/{penempatan}/surat-selesai', [AdminPenempatanController::class, 'uploadSuratSelesai'])->name('penempatan.surat-selesai.upload');
        Route::delete('/penempatan/{penempatan}/surat-selesai', [AdminPenempatanController::class, 'hapusSuratSelesai'])->name('penempatan.surat-selesai.hapus');
        Route::get('/penempatan/{penempatan}/surat-selesai', [AdminPenempatanController::class, 'unduhSuratSelesai'])->name('penempatan.surat-selesai.unduh');
        Route::get('/surat-selesai', [AdminSuratSelesaiController::class, 'index'])->name('surat-selesai.index');
    });

    // Modul Pelaporan & Arsip (RBAC-001)
    Route::middleware('permission:laporan.kinerja-portofolio')->group(function () {
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/pendaftaran', [LaporanController::class, 'pendaftaran'])->name('laporan.pendaftaran');
        Route::get('/laporan/penempatan', [LaporanController::class, 'penempatan'])->name('laporan.penempatan');
        Route::get('/arsip-peserta', [AdminArsipPesertaController::class, 'index'])->name('arsip.index');
        Route::get('/arsip-peserta/{penempatan}', [AdminArsipPesertaController::class, 'show'])->name('arsip.show');
    });

    // Profil & Pengaturan Akun Administrator
    Route::get('/profil', [AdminProfilController::class, 'show'])->name('profil.show');
    Route::match(['post', 'put'], '/profil', [AdminProfilController::class, 'update'])->name('profil.update');
    Route::get('/pengaturan', [AdminPengaturanController::class, 'index'])->name('pengaturan.index');
    Route::put('/pengaturan/password', [AdminPengaturanController::class, 'updatePassword'])->name('pengaturan.password.update');
    Route::post('/pengaturan/preferensi', [AdminPengaturanController::class, 'updatePreferensi'])->name('pengaturan.preferensi.update');
});

// Rute Khusus SuperAdmin (F-06, F-11, F-13, SEC-03)
Route::middleware(['auth', 'verified', 'must_change_password', 'account.active', 'role:superadmin', '2fa.enforced'])->prefix('superadmin')->name('superadmin.')->group(function () {
    Route::get('/dashboard', [SuperAdminDashboardController::class, 'index'])->name('dashboard');
    Route::post('/dashboard/toggle-kran', [SuperAdminDashboardController::class, 'toggleKran'])->name('dashboard.toggle-kran');

    // Redirects Backward Compatibility (Fungsi dipindahkan ke Administrasi Magang)
    Route::redirect('/bulan', '/admin/bulan', 302)->name('bulan.index');
    Route::redirect('/slot-khusus', '/admin/slot-khusus', 302)->name('slot-khusus.index');
    Route::redirect('/peserta-khusus/create', '/admin/peserta-khusus/create', 302)->name('peserta-khusus.create');
    Route::redirect('/jurusan', '/admin/jurusan', 302)->name('jurusan.index');
    Route::redirect('/bidang', '/admin/bidang', 302)->name('bidang.index');

    // Manajemen Staf Internal (F-11)
    Route::get('/staf', [StafController::class, 'index'])->name('staf.index');
    Route::post('/staf', [StafController::class, 'store'])->name('staf.store');
    Route::put('/staf/{staf}', [StafController::class, 'update'])->name('staf.update');
    Route::post('/staf/{staf}/reset-password', [StafController::class, 'resetPassword'])->name('staf.reset-password');
    Route::post('/staf/{staf}/regenerate-password', [StafController::class, 'regenerateTemporaryPassword'])->name('staf.regenerate-password');
    Route::patch('/staf/{staf}/toggle', [StafController::class, 'toggleAktif'])->name('staf.toggle');

    // Matriks Hak Akses dan Role (Figma SA-02, PRD 3.1 & 3.3)
    Route::get('/role', [RoleController::class, 'index'])->name('role.index');
    Route::post('/role/permission', [RoleController::class, 'storePermission'])->name('role.permission.store');
    Route::put('/role/permission/{permission}', [RoleController::class, 'updatePermission'])->name('role.permission.update');
    Route::delete('/role/permission/{permission}', [RoleController::class, 'destroyPermission'])->name('role.permission.destroy');
    Route::put('/role/matrix', [RoleController::class, 'updateMatrix'])->name('role.matrix.update');
    Route::post('/role/sync', [RoleController::class, 'syncDefaultPermissions'])->name('role.sync');

    // Parameter Pengaturan Sistem (F-11, PRD 10.3 NFR-A5)
    Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan.index');
    Route::get('/pengaturan/export-json', [PengaturanController::class, 'exportMasterSnapshotJson'])->name('pengaturan.export-json');
    Route::put('/pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');
    Route::post('/pengaturan/purge-audit', [PengaturanController::class, 'triggerPurgeAudit'])->name('pengaturan.purge-audit');
    Route::post('/pengaturan/reset-hero-image', [PengaturanController::class, 'resetHeroImage'])->name('pengaturan.reset-hero');
    Route::post('/pengaturan/reset-panduan-pdf', [PengaturanController::class, 'resetPanduanPdf'])->name('pengaturan.reset-panduan');

    // CMS Pengelolaan Landing Page Publik
    Route::get('/cms-landing', [LandingCmsController::class, 'index'])->name('landing.index');
    Route::get('/cms-landing/preview', [LandingCmsController::class, 'preview'])->name('landing.preview');

    // WordPress.org Style Site Editor (Gutenberg Block Canvas & Right Inspector)
    Route::prefix('site-editor')->name('site-editor.')->group(function () {
        Route::get('/', [LandingCmsSiteEditorController::class, 'index'])->name('index');
        Route::post('/save-draft', [LandingCmsSiteEditorController::class, 'saveDraft'])->name('save-draft');
        Route::post('/publish', [LandingCmsSiteEditorController::class, 'publish'])->name('publish');
        Route::delete('/discard', [LandingCmsSiteEditorController::class, 'discard'])->name('discard');
        Route::post('/rollback', [LandingCmsSiteEditorController::class, 'rollback'])->name('rollback');

        // Media Library & Picker (Simple File Picker)
        Route::get('/media', [LandingCmsSiteEditorController::class, 'mediaIndex'])->name('media.index');
        Route::post('/media/upload', [LandingCmsSiteEditorController::class, 'uploadMedia'])->name('media.upload');
        Route::delete('/media/{id}', [LandingCmsSiteEditorController::class, 'deleteMedia'])->name('media.delete');
        Route::post('/reset-panduan', [LandingCmsSiteEditorController::class, 'resetPanduanPdf'])->name('reset-panduan');

        // Block Management Engine (Task 2)
        Route::prefix('blocks')->name('blocks.')->group(function () {
            Route::post('/add', [LandingCmsSiteEditorController::class, 'addBlock'])->name('add');
            Route::post('/duplicate', [LandingCmsSiteEditorController::class, 'duplicateBlock'])->name('duplicate');
            Route::post('/delete', [LandingCmsSiteEditorController::class, 'deleteBlock'])->name('delete');
            Route::post('/reorder', [LandingCmsSiteEditorController::class, 'reorderBlocks'])->name('reorder');
            Route::post('/toggle-visibility', [LandingCmsSiteEditorController::class, 'toggleVisibility'])->name('toggle-visibility');
            Route::post('/toggle-lock', [LandingCmsSiteEditorController::class, 'toggleLock'])->name('toggle-lock');
        });
    });

    // Arsip Peserta Magang (F-12 AC-12-4, PRD 9.2)
    Route::get('/arsip-peserta', [ArsipPesertaController::class, 'index'])->name('arsip.index');
    Route::get('/arsip-peserta/{penempatan}', [ArsipPesertaController::class, 'show'])->name('arsip.show');

    // Audit Log Trail (F-13 AC-13-6 & Multi-Channel Stream)
    Route::get('/audit-log/export', [AuditLogController::class, 'export'])->name('audit-log.export');
    Route::get('/audit-log/channel/{channel}', [AuditLogController::class, 'index'])->name('audit-log.channel');
    Route::get('/audit-log/{id}', [AuditLogController::class, 'show'])->name('audit-log.show')->whereNumber('id');
    Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit-log.index');

    // Hub Cadangan Basis Data (Disaster Recovery & Backup) (SEC-03)
    Route::get('/backup', [BackupController::class, 'index'])->name('backup.index');
    Route::post('/backup/snapshot', [BackupController::class, 'triggerSnapshot'])->name('backup.snapshot');
    Route::get('/backup/{filename}/download', [BackupController::class, 'download'])->name('backup.download');
    Route::delete('/backup/{filename}', [BackupController::class, 'destroy'])->name('backup.destroy');

    // Profil & Akun / Preferensi Pribadi SuperAdmin
    Route::get('/profil', [SuperAdminProfilController::class, 'show'])->name('profil.show');
    Route::match(['post', 'put'], '/profil', [SuperAdminProfilController::class, 'update'])->name('profil.update');
    Route::get('/akun', [SuperAdminAkunController::class, 'index'])->name('akun.index');
    Route::put('/akun/password', [SuperAdminAkunController::class, 'updatePassword'])->name('akun.password.update');
    Route::post('/akun/preferensi', [SuperAdminAkunController::class, 'updatePreferensi'])->name('akun.preferensi.update');

    // Keamanan Akun & Otentikasi Dua Faktor (2FA Aliases SuperAdmin)
    Route::get('/keamanan/2fa', [TwoFactorAuthController::class, 'showSettings'])->name('2fa.settings');
    Route::post('/keamanan/2fa/enable', [TwoFactorAuthController::class, 'enable'])->name('2fa.enable');
    Route::post('/keamanan/2fa/confirm', [TwoFactorAuthController::class, 'confirm'])->name('2fa.confirm');
    Route::post('/keamanan/2fa/disable', [TwoFactorAuthController::class, 'disable'])->name('2fa.disable');
    Route::post('/keamanan/2fa/recovery-codes', [TwoFactorAuthController::class, 'regenerateRecoveryCodes'])->name('2fa.regenerate-recovery-codes');
});

// Otentikasi Dua Faktor Terpadu untuk Seluruh Staf (AUTH-002: Multi-Role 2FA)
Route::middleware(['auth', 'verified', 'must_change_password', 'account.active'])->group(function () {
    Route::get('/keamanan/2fa', [TwoFactorAuthController::class, 'showSettings'])->name('2fa.settings');
    Route::post('/keamanan/2fa/enable', [TwoFactorAuthController::class, 'enable'])->name('2fa.enable');
    Route::post('/keamanan/2fa/confirm', [TwoFactorAuthController::class, 'confirm'])->name('2fa.confirm');
    Route::post('/keamanan/2fa/disable', [TwoFactorAuthController::class, 'disable'])->name('2fa.disable');
    Route::post('/keamanan/2fa/recovery-codes', [TwoFactorAuthController::class, 'regenerateRecoveryCodes'])->name('2fa.regenerate-recovery-codes');
});

// Server-Sent Events (SSE) Real-time Stream & Notifikasi Fallback (RFC 8895 / PERF-001)
Route::middleware(['auth', 'verified', 'must_change_password', 'account.active'])->group(function () {
    Route::get('/realtime/stream', [RealtimeStreamController::class, 'stream'])->name('realtime.stream');
    Route::get('/realtime/poll', [RealtimeStreamController::class, 'poll'])->name('realtime.poll')->middleware('throttle:60,1');
    Route::post('/realtime/read-batch', [RealtimeStreamController::class, 'markReadBatch'])->name('realtime.read-batch');
    Route::post('/realtime/read/{id}', [RealtimeStreamController::class, 'markRead'])->name('realtime.read');
});
