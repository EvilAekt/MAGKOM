<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Admin\Kuota\UpdateBidangKuotaAction;
use App\Actions\Admin\Penempatan\CancelPenempatanAction;
use App\Enums\JalurEnum;
use App\Enums\RoleEnum;
use App\Enums\StatusLogbookEnum;
use App\Enums\StatusPendaftaranEnum;
use App\Enums\StatusPenempatanEnum;
use App\Enums\SumberPenempatanEnum;
use App\Models\Bidang;
use App\Models\BulanMagang;
use App\Models\Jurusan;
use App\Models\KelompokAnggota;
use App\Models\KelompokMagang;
use App\Models\Kuota;
use App\Models\Logbook;
use App\Models\Pendaftaran;
use App\Models\Penempatan;
use App\Models\Pengaturan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Batch1BugfixRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_peserta_update_preferensi_returns_json_without_type_error(): void
    {
        $peserta = User::factory()->create([
            'role' => RoleEnum::Peserta,
            'status_aktif' => true,
            'must_change_password' => false,
        ]);

        $response = $this->actingAs($peserta)->postJson(route('peserta.pengaturan.preferensi.update'), [
            'tema' => 'gelap',
            'bahasa' => 'id',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'tema' => 'gelap',
                'bahasa' => 'id',
            ]);
    }

    public function test_peserta_cannot_update_approved_logbook(): void
    {
        $peserta = User::factory()->create([
            'role' => RoleEnum::Peserta,
            'status_aktif' => true,
            'must_change_password' => false,
        ]);
        $pembimbing = User::factory()->create(['role' => RoleEnum::Pembimbing]);
        $bidang = Bidang::create(['nama_bidang' => 'Aplikasi', 'kode_bidang' => 'APL', 'aktif' => true]);

        $penempatan = Penempatan::create([
            'peserta_id' => $peserta->id,
            'pembimbing_id' => $pembimbing->id,
            'bidang_id' => $bidang->id,
            'jalur' => JalurEnum::Umum,
            'sumber' => SumberPenempatanEnum::Online,
            'tgl_mulai' => now()->subDays(10)->toDateString(),
            'tgl_selesai' => now()->addDays(20)->toDateString(),
            'status' => StatusPenempatanEnum::Aktif,
        ]);

        $logbook = Logbook::create([
            'penempatan_id' => $penempatan->id,
            'tanggal' => now()->subDays(1)->toDateString(),
            'kegiatan' => 'Aktivitas awal yang sudah disetujui',
            'status' => StatusLogbookEnum::Disetujui,
            'reviewed_by' => $pembimbing->id,
            'reviewed_at' => now(),
        ]);

        $this->actingAs($peserta)
            ->put(route('peserta.logbook.update', $logbook), [
                'tanggal' => $logbook->tanggal->toDateString(),
                'kegiatan' => 'Percobaan ubah paksa setelah disetujui',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('logbook', [
            'id' => $logbook->id,
            'kegiatan' => 'Aktivitas awal yang sudah disetujui',
            'status' => StatusLogbookEnum::Disetujui->value,
        ]);
    }

    public function test_cancel_group_penempatan_cancels_all_siblings_and_releases_quota_once(): void
    {
        $admin = User::factory()->create(['role' => RoleEnum::Admin]);
        $pembimbing = User::factory()->create(['role' => RoleEnum::Pembimbing]);
        $ketua = User::factory()->create(['role' => RoleEnum::Peserta]);
        $anggota = User::factory()->create(['role' => RoleEnum::Peserta]);

        $bidang = Bidang::create(['nama_bidang' => 'Infrastruktur', 'kode_bidang' => 'INF', 'aktif' => true]);
        $jurusan = Jurusan::create(['nama_jurusan' => 'Teknik Informatika', 'kategori' => 'IT', 'bidang_id' => $bidang->id, 'aktif' => true]);
        $bulan = BulanMagang::create([
            'nama_bulan' => 'Agustus 2026',
            'bulan_mulai' => '2026-08-01',
            'tgl_buka' => now()->subDays(5)->toDateString(),
            'tgl_tutup' => now()->addDays(10)->toDateString(),
            'aktif' => true,
        ]);
        $kuota = Kuota::create([
            'bulan_magang_id' => $bulan->id,
            'jurusan_id' => $jurusan->id,
            'jumlah' => 5,
            'terisi' => 2,
            'aktif' => true,
        ]);

        $kelompok = KelompokMagang::create([
            'ketua_user_id' => $ketua->id,
            'nama_kelompok' => 'Tim Alpha',
            'jumlah_anggota' => 2,
        ]);
        KelompokAnggota::create([
            'kelompok_magang_id' => $kelompok->id,
            'user_id' => $anggota->id,
            'nama' => $anggota->nama,
            'nim_nisn' => '220001',
            'email' => $anggota->email,
        ]);

        $pendaftaran = Pendaftaran::create([
            'user_id' => $ketua->id,
            'bulan_magang_id' => $bulan->id,
            'kuota_id' => $kuota->id,
            'kelompok_magang_id' => $kelompok->id,
            'jalur' => JalurEnum::Umum,
            'tipe_pendaftaran' => 'kelompok',
            'durasi_bulan' => 1,
            'status' => StatusPendaftaranEnum::Diterima,
            'tanggal_daftar' => now(),
        ]);

        $penempatanKetua = Penempatan::create([
            'pendaftaran_id' => $pendaftaran->id,
            'peserta_id' => $ketua->id,
            'pembimbing_id' => $pembimbing->id,
            'bidang_id' => $bidang->id,
            'kuota_id' => $kuota->id,
            'jalur' => JalurEnum::Umum,
            'sumber' => SumberPenempatanEnum::Online,
            'tgl_mulai' => now()->addDays(15)->toDateString(),
            'tgl_selesai' => now()->addDays(45)->toDateString(),
            'status' => StatusPenempatanEnum::Aktif,
        ]);
        $penempatanAnggota = Penempatan::create([
            'pendaftaran_id' => $pendaftaran->id,
            'peserta_id' => $anggota->id,
            'pembimbing_id' => $pembimbing->id,
            'bidang_id' => $bidang->id,
            'kuota_id' => $kuota->id,
            'jalur' => JalurEnum::Umum,
            'sumber' => SumberPenempatanEnum::Online,
            'tgl_mulai' => now()->addDays(15)->toDateString(),
            'tgl_selesai' => now()->addDays(45)->toDateString(),
            'status' => StatusPenempatanEnum::Aktif,
        ]);

        $action = app(CancelPenempatanAction::class);
        $action->execute($penempatanKetua, $admin, 'Batal sebelum mulai');

        $this->assertSame(0, $kuota->fresh()->terisi);
        $this->assertSame(StatusPendaftaranEnum::Dibatalkan, $pendaftaran->fresh()->status);
        $this->assertSame(StatusPenempatanEnum::MengundurkanDiri, $penempatanKetua->fresh()->status);
        $this->assertSame(StatusPenempatanEnum::MengundurkanDiri, $penempatanAnggota->fresh()->status);

        $this->expectException(\RuntimeException::class);
        $action->execute($penempatanAnggota->fresh(), $admin, 'Batal kedua');
    }

    public function test_update_bidang_kuota_enforces_br01_and_validates_jurusan_id(): void
    {
        $bidang = Bidang::create(['nama_bidang' => 'Statistik', 'kode_bidang' => 'STA', 'aktif' => true]);
        $jurusan = Jurusan::create(['nama_jurusan' => 'Statistika', 'kategori' => 'Data', 'bidang_id' => $bidang->id, 'aktif' => true]);
        $bulan = BulanMagang::create([
            'nama_bulan' => 'September 2026',
            'bulan_mulai' => '2026-09-01',
            'tgl_buka' => now()->subDays(5)->toDateString(),
            'tgl_tutup' => now()->addDays(10)->toDateString(),
            'aktif' => true,
        ]);
        Pengaturan::updateOrCreate(
            ['kunci' => 'kuota_umum_maks_per_bulan'],
            ['nilai' => '10', 'tipe' => 'integer']
        );

        $action = app(UpdateBidangKuotaAction::class);

        $invalidJurusanResult = $action->execute($bidang, $bulan->id, [999999 => 5], 'buka');
        $this->assertFalse($invalidJurusanResult['success']);

        $overLimitResult = $action->execute($bidang, $bulan->id, [$jurusan->id => 15], 'buka');
        $this->assertFalse($overLimitResult['success']);
        $this->assertDatabaseCount('kuota', 0);

        $validResult = $action->execute($bidang, $bulan->id, [$jurusan->id => 8], 'buka');
        $this->assertTrue($validResult['success']);
        $this->assertDatabaseHas('kuota', [
            'bulan_magang_id' => $bulan->id,
            'jurusan_id' => $jurusan->id,
            'jumlah' => 8,
        ]);
    }

    public function test_pembimbing_store_project_bersama_blocks_outsider_peserta_and_unsafe_url(): void
    {
        $pembimbing = User::factory()->create([
            'role' => RoleEnum::Pembimbing,
            'status_aktif' => true,
            'must_change_password' => false,
        ]);
        $ketua = User::factory()->create(['role' => RoleEnum::Peserta]);
        $outsider = User::factory()->create(['role' => RoleEnum::Peserta]);
        $bidang = Bidang::create(['nama_bidang' => 'IKP', 'kode_bidang' => 'IKP', 'aktif' => true]);

        Penempatan::create([
            'peserta_id' => $ketua->id,
            'pembimbing_id' => $pembimbing->id,
            'bidang_id' => $bidang->id,
            'jalur' => JalurEnum::Umum,
            'sumber' => SumberPenempatanEnum::Online,
            'tgl_mulai' => now()->subDays(5)->toDateString(),
            'tgl_selesai' => now()->addDays(25)->toDateString(),
            'status' => StatusPenempatanEnum::Aktif,
        ]);

        $kelompok = KelompokMagang::create([
            'ketua_user_id' => $ketua->id,
            'nama_kelompok' => 'Tim IKP',
            'jumlah_anggota' => 1,
        ]);

        $this->actingAs($pembimbing)
            ->post(route('pembimbing.tugas.kelompok.project.store', $kelompok), [
                'judul' => 'Project Uji IDOR',
                'deskripsi' => '<p>Aman</p>',
                'kategori' => 'pengembangan',
                'kompleksitas' => 'sedang',
                'deadline' => now()->addDays(7)->toDateString(),
                'link_referensi' => 'javascript:alert(1)',
                'peserta_ids' => [$outsider->id],
            ])
            ->assertSessionHasErrors(['link_referensi', 'peserta_ids.0']);

        $this->assertDatabaseCount('tugas', 0);
    }
}
