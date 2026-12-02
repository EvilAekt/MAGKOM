<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\JalurEnum;
use App\Enums\RoleEnum;
use App\Enums\StatusPendaftaranEnum;
use App\Enums\StatusPenempatanEnum;
use App\Enums\StatusTugasEnum;
use App\Enums\SumberPenempatanEnum;
use App\Exceptions\Domain\PendaftaranAktifGandaException;
use App\Models\Bidang;
use App\Models\BulanMagang;
use App\Models\Jurusan;
use App\Models\KelompokAnggota;
use App\Models\KelompokMagang;
use App\Models\Kuota;
use App\Models\Pendaftaran;
use App\Models\Penempatan;
use App\Models\ProgresLog;
use App\Models\Tugas;
use App\Models\User;
use App\Services\QuotaAllocationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Batch2BugfixRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_group_member_is_blocked_from_creating_new_pendaftaran(): void
    {
        $ketua = User::factory()->create(['role' => RoleEnum::Peserta]);
        $anggota = User::factory()->create(['role' => RoleEnum::Peserta]);

        $bidang = Bidang::create(['nama_bidang' => 'Aplikasi', 'kode_bidang' => 'APL', 'aktif' => true]);
        $jurusan = Jurusan::create(['nama_jurusan' => 'Informatika', 'kategori' => 'IT', 'bidang_id' => $bidang->id, 'aktif' => true]);
        $bulan = BulanMagang::create([
            'nama_bulan' => 'Oktober 2026',
            'bulan_mulai' => '2026-10-01',
            'tgl_buka' => now()->subDays(5)->toDateString(),
            'tgl_tutup' => now()->addDays(10)->toDateString(),
            'aktif' => true,
        ]);
        $kuota = Kuota::create([
            'bulan_magang_id' => $bulan->id,
            'jurusan_id' => $jurusan->id,
            'jumlah' => 5,
            'terisi' => 0,
            'aktif' => true,
        ]);

        $kelompok = KelompokMagang::create([
            'ketua_user_id' => $ketua->id,
            'nama_kelompok' => 'Tim Beta',
            'jumlah_anggota' => 2,
        ]);
        KelompokAnggota::create([
            'kelompok_magang_id' => $kelompok->id,
            'user_id' => $anggota->id,
            'nama' => $anggota->nama,
            'nim_nisn' => '220002',
            'email' => $anggota->email,
        ]);

        Pendaftaran::create([
            'user_id' => $ketua->id,
            'bulan_magang_id' => $bulan->id,
            'kuota_id' => $kuota->id,
            'kelompok_magang_id' => $kelompok->id,
            'jalur' => JalurEnum::Umum,
            'tipe_pendaftaran' => 'kelompok',
            'durasi_bulan' => 1,
            'status' => StatusPendaftaranEnum::Diajukan,
            'tanggal_daftar' => now(),
        ]);

        $this->expectException(PendaftaranAktifGandaException::class);
        app(QuotaAllocationService::class)->pastikanTidakAdaPendaftaranAktif($anggota->id);
    }

    public function test_superadmin_can_view_surat_selesai_index_readonly(): void
    {
        $superAdmin = User::factory()->create([
            'role' => RoleEnum::SuperAdmin,
            'status_aktif' => true,
            'must_change_password' => false,
        ]);

        $this->actingAs($superAdmin)
            ->get(route('admin.surat-selesai.index'))
            ->assertOk();
    }

    public function test_pembimbing_can_download_progres_log_file_and_outsider_is_forbidden(): void
    {
        Storage::fake('private');

        $pembimbing = User::factory()->create([
            'role' => RoleEnum::Pembimbing,
            'status_aktif' => true,
            'must_change_password' => false,
        ]);
        $pembimbingLain = User::factory()->create([
            'role' => RoleEnum::Pembimbing,
            'status_aktif' => true,
            'must_change_password' => false,
        ]);
        $peserta = User::factory()->create(['role' => RoleEnum::Peserta]);
        $bidang = Bidang::create(['nama_bidang' => 'IKP', 'kode_bidang' => 'IKP', 'aktif' => true]);

        $penempatan = Penempatan::create([
            'peserta_id' => $peserta->id,
            'pembimbing_id' => $pembimbing->id,
            'bidang_id' => $bidang->id,
            'jalur' => JalurEnum::Umum,
            'sumber' => SumberPenempatanEnum::Online,
            'tgl_mulai' => now()->subDays(5)->toDateString(),
            'tgl_selesai' => now()->addDays(25)->toDateString(),
            'status' => StatusPenempatanEnum::Aktif,
        ]);

        $tugas = Tugas::create([
            'penempatan_id' => $penempatan->id,
            'tipe' => 'individu',
            'judul' => 'Tugas Lampiran Progres',
            'kategori' => 'pengembangan',
            'kompleksitas' => 'sedang',
            'deadline' => now()->addDays(5),
            'status' => StatusTugasEnum::Proses,
            'status_publikasi' => 'dipublikasikan',
        ]);

        $path = "progres/{$tugas->id}/hasil-uji.pdf";
        Storage::disk('private')->put($path, '%PDF-1.4 dummy');

        $progres = ProgresLog::create([
            'tugas_id' => $tugas->id,
            'user_id' => $peserta->id,
            'tgl_lapor' => now()->toDateString(),
            'persentase' => 100,
            'catatan' => 'Selesai',
            'file' => $path,
        ]);

        $this->actingAs($pembimbing)
            ->get(route('pembimbing.tugas.progres.unduh', ['tugas' => $tugas->id, 'progresLog' => $progres->id]))
            ->assertOk();

        $this->actingAs($pembimbingLain)
            ->get(route('pembimbing.tugas.progres.unduh', ['tugas' => $tugas->id, 'progresLog' => $progres->id]))
            ->assertForbidden();
    }

    public function test_superadmin_staf_controller_blocks_peserta_and_active_pembimbing_demotion(): void
    {
        $superAdmin = User::factory()->create([
            'role' => RoleEnum::SuperAdmin,
            'status_aktif' => true,
            'must_change_password' => false,
        ]);
        $peserta = User::factory()->create([
            'role' => RoleEnum::Peserta,
            'status_aktif' => true,
        ]);
        $pembimbing = User::factory()->create([
            'role' => RoleEnum::Pembimbing,
            'status_aktif' => true,
        ]);
        $bidang = Bidang::create(['nama_bidang' => 'Statistik', 'kode_bidang' => 'STA', 'aktif' => true]);

        Penempatan::create([
            'peserta_id' => $peserta->id,
            'pembimbing_id' => $pembimbing->id,
            'bidang_id' => $bidang->id,
            'jalur' => JalurEnum::Umum,
            'sumber' => SumberPenempatanEnum::Online,
            'tgl_mulai' => now()->subDays(5)->toDateString(),
            'tgl_selesai' => now()->addDays(25)->toDateString(),
            'status' => StatusPenempatanEnum::Aktif,
        ]);

        $this->actingAs($superAdmin)
            ->put(route('superadmin.staf.update', $peserta), [
                'nama' => 'Ubah Jadi Admin',
                'email' => $peserta->email,
                'role' => RoleEnum::Admin->value,
            ])
            ->assertSessionHas('error');

        $this->assertSame(RoleEnum::Peserta, $peserta->fresh()->role);

        $this->actingAs($superAdmin)
            ->patch(route('superadmin.staf.toggle', $peserta))
            ->assertSessionHas('error');

        $this->assertTrue($peserta->fresh()->status_aktif);

        $this->actingAs($superAdmin)
            ->put(route('superadmin.staf.update', $pembimbing), [
                'nama' => $pembimbing->nama,
                'email' => $pembimbing->email,
                'role' => RoleEnum::Admin->value,
            ])
            ->assertSessionHas('error');

        $this->assertSame(RoleEnum::Pembimbing, $pembimbing->fresh()->role);
    }

    public function test_superadmin_audit_log_export_supports_ndjson_and_pdf(): void
    {
        $superAdmin = User::factory()->create([
            'role' => RoleEnum::SuperAdmin,
            'status_aktif' => true,
            'must_change_password' => false,
        ]);

        $ndjsonResponse = $this->actingAs($superAdmin)
            ->get(route('superadmin.audit-log.export', ['format' => 'ndjson', 'include_hmac' => 1, 'include_diff' => 1]));

        $ndjsonResponse->assertOk();
        $this->assertStringContainsString('application/x-ndjson', (string) $ndjsonResponse->headers->get('content-type'));

        $pdfResponse = $this->actingAs($superAdmin)
            ->get(route('superadmin.audit-log.export', ['format' => 'pdf']));

        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));
    }
}
