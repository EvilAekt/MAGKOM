<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\JalurEnum;
use App\Enums\JenjangEnum;
use App\Enums\RoleEnum;
use App\Enums\StatusPendaftaranEnum;
use App\Enums\StatusPenempatanEnum;
use App\Enums\SumberPenempatanEnum;
use App\Models\Bidang;
use App\Models\BulanMagang;
use App\Models\Jurusan;
use App\Models\KelompokAnggota;
use App\Models\KelompokMagang;
use App\Models\Kuota;
use App\Models\Pendaftaran;
use App\Models\Penempatan;
use App\Models\PesertaProfil;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPenempatanKelompokDeduplicationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $pembimbing;

    protected Bidang $bidang;

    protected Jurusan $jurusan;

    protected BulanMagang $bulan;

    protected Kuota $kuota;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bidang = Bidang::create([
            'nama_bidang' => 'Aplikasi Informatika & E-Government (EGOV)',
            'deskripsi' => 'Pengembangan aplikasi',
            'aktif' => true,
        ]);

        $this->jurusan = Jurusan::create([
            'nama_jurusan' => 'Teknik Informatika',
            'kategori' => 'mahasiswa',
        ]);

        $this->bulan = BulanMagang::create([
            'nama_bulan' => 'Desember 2026',
            'bulan_mulai' => now()->startOfMonth()->toDateString(),
            'tgl_buka' => now()->subMonth()->startOfMonth()->toDateString(),
            'tgl_tutup' => now()->subDays(5)->toDateString(),
            'aktif' => true,
        ]);

        $this->kuota = Kuota::create([
            'bulan_magang_id' => $this->bulan->id,
            'jurusan_id' => $this->jurusan->id,
            'kuota_total' => 10,
            'kuota_terisi' => 0,
            'aktif' => true,
        ]);

        $this->admin = new User([
            'nama' => 'Admin MagKom',
            'email' => 'admin.dedup@magkom.test',
            'password' => bcrypt('Password123!'),
            'status_aktif' => true,
            'must_change_password' => false,
        ]);
        $this->admin->role = RoleEnum::Admin;
        $this->admin->email_verified_at = now();
        $this->admin->save();

        $this->pembimbing = new User([
            'nama' => 'Budi Pembimbing',
            'email' => 'budi.dedup@magkom.test',
            'password' => bcrypt('Password123!'),
            'bidang_id' => $this->bidang->id,
            'status_aktif' => true,
            'must_change_password' => false,
        ]);
        $this->pembimbing->role = RoleEnum::Pembimbing;
        $this->pembimbing->email_verified_at = now();
        $this->pembimbing->save();
    }

    public function test_kelompok_sudah_ditempatkan_hanya_tampil_satu_baris_dengan_ketua_yang_benar(): void
    {
        $ketua = new User([
            'nama' => 'Praproro Ketua',
            'email' => 'praproro@magkom.test',
            'password' => bcrypt('Password123!'),
            'status_aktif' => true,
        ]);
        $ketua->role = RoleEnum::Peserta;
        $ketua->email_verified_at = now();
        $ketua->save();

        PesertaProfil::create([
            'user_id' => $ketua->id,
            'jenjang' => JenjangEnum::S1,
            'jurusan_id' => $this->jurusan->id,
            'institusi' => 'AMIKOM JOGJA',
            'nim_nisn' => '21.11.0001',
            'no_hp' => '081200000001',
        ]);

        $anggota1 = new User([
            'nama' => 'Anggota Satu',
            'email' => 'anggota1@magkom.test',
            'password' => bcrypt('Password123!'),
            'status_aktif' => true,
        ]);
        $anggota1->role = RoleEnum::Peserta;
        $anggota1->email_verified_at = now();
        $anggota1->save();

        $anggota2 = new User([
            'nama' => 'Anggota Dua',
            'email' => 'anggota2@magkom.test',
            'password' => bcrypt('Password123!'),
            'status_aktif' => true,
        ]);
        $anggota2->role = RoleEnum::Peserta;
        $anggota2->email_verified_at = now();
        $anggota2->save();

        $kelompok = KelompokMagang::create([
            'ketua_user_id' => $ketua->id,
            'nama_kelompok' => 'SUPER',
        ]);

        KelompokAnggota::create([
            'kelompok_magang_id' => $kelompok->id,
            'user_id' => $anggota1->id,
            'nama' => 'Anggota Satu',
            'nim_nisn' => '21.11.0002',
            'no_hp' => '081200000002',
            'email' => 'anggota1@magkom.test',
        ]);

        KelompokAnggota::create([
            'kelompok_magang_id' => $kelompok->id,
            'user_id' => $anggota2->id,
            'nama' => 'Anggota Dua',
            'nim_nisn' => '21.11.0003',
            'no_hp' => '081200000003',
            'email' => 'anggota2@magkom.test',
        ]);

        $pendaftaran = Pendaftaran::create([
            'user_id' => $ketua->id,
            'kuota_id' => $this->kuota->id,
            'bulan_magang_id' => $this->bulan->id,
            'kelompok_magang_id' => $kelompok->id,
            'tipe' => 'kelompok',
            'durasi_bulan' => 3,
            'status' => StatusPendaftaranEnum::Diterima,
            'diajukan_at' => now()->subDays(2),
            'diputuskan_at' => now()->subDay(),
        ]);

        // 3 record penempatan untuk 1 tim (1 Ketua + 2 Anggota)
        foreach ([$ketua, $anggota1, $anggota2] as $peserta) {
            Penempatan::create([
                'pendaftaran_id' => $pendaftaran->id,
                'peserta_id' => $peserta->id,
                'kuota_id' => $this->kuota->id,
                'bidang_id' => $this->bidang->id,
                'pembimbing_id' => $this->pembimbing->id,
                'jalur' => JalurEnum::Umum,
                'sumber' => SumberPenempatanEnum::Online,
                'dibuat_oleh' => $this->admin->id,
                'tgl_mulai' => now()->toDateString(),
                'tgl_selesai' => now()->addMonths(3)->toDateString(),
                'status' => StatusPenempatanEnum::Aktif,
            ]);
        }

        $response = $this->actingAs($this->admin)
            ->get(route('admin.penempatan.index', ['tab' => 'sudah', 'tipe' => 'kelompok']));

        $response->assertOk();
        $penempatanList = $response->viewData('penempatanList');
        $this->assertCount(1, $penempatanList);

        $response->assertSee('SUPER');
        $response->assertSee('Ketua: Praproro Ketua • 2 Anggota');
        $response->assertDontSee('Ketua: Anggota Satu');
        $response->assertDontSee('Ketua: Anggota Dua');

        // Pencarian berdasarkan nama anggota tetap menemukan baris tim tersebut
        $searchRes = $this->actingAs($this->admin)
            ->get(route('admin.penempatan.index', ['tab' => 'sudah', 'q' => 'Anggota Dua']));

        $searchRes->assertOk();
        $this->assertCount(1, $searchRes->viewData('penempatanList'));
        $searchRes->assertSee('SUPER');
    }
}
