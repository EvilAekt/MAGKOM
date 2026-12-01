<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\JalurEnum;
use App\Enums\JenjangEnum;
use App\Enums\RoleEnum;
use App\Enums\StatusPenempatanEnum;
use App\Enums\SumberPenempatanEnum;
use App\Models\Bidang;
use App\Models\Jurusan;
use App\Models\Penempatan;
use App\Models\PesertaProfil;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PembimbingPesertaShowFotoTest extends TestCase
{
    use RefreshDatabase;

    protected User $pembimbing;

    protected User $peserta;

    protected Bidang $bidang;

    protected Jurusan $jurusan;

    protected Penempatan $penempatan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bidang = Bidang::create([
            'nama_bidang' => 'Sekretariat Dinas',
            'deskripsi' => 'Bidang kesekretariatan',
            'aktif' => true,
        ]);

        $this->jurusan = Jurusan::create([
            'nama_jurusan' => 'Administrasi Perkantoran',
            'kategori' => 'smk',
        ]);

        $this->pembimbing = new User([
            'nama' => 'Budi Pembimbing',
            'email' => 'budi.pembimbing@magkom.test',
            'password' => bcrypt('Password123!'),
            'status_aktif' => true,
            'must_change_password' => false,
        ]);
        $this->pembimbing->role = RoleEnum::Pembimbing;
        $this->pembimbing->email_verified_at = now();
        $this->pembimbing->save();

        $this->peserta = new User([
            'nama' => 'Febrian Peserta',
            'email' => 'febrian@magkom.test',
            'password' => bcrypt('Password123!'),
            'status_aktif' => true,
            'must_change_password' => false,
        ]);
        $this->peserta->role = RoleEnum::Peserta;
        $this->peserta->email_verified_at = now();
        $this->peserta->save();

        $this->penempatan = Penempatan::create([
            'peserta_id' => $this->peserta->id,
            'bidang_id' => $this->bidang->id,
            'pembimbing_id' => $this->pembimbing->id,
            'tgl_mulai' => now()->subDays(5)->toDateString(),
            'tgl_selesai' => now()->addDays(55)->toDateString(),
            'status' => StatusPenempatanEnum::Aktif,
            'sumber' => SumberPenempatanEnum::Online,
            'jalur' => JalurEnum::Umum,
        ]);
    }

    public function test_profil_peserta_bimbingan_menampilkan_foto_profil_dari_peserta_profil(): void
    {
        Storage::fake('public');
        $fotoPath = 'profil/peserta/febrian-avatar.jpg';
        Storage::disk('public')->put($fotoPath, 'fake-image-bytes');

        PesertaProfil::create([
            'user_id' => $this->peserta->id,
            'jenjang' => JenjangEnum::Smk,
            'jurusan_id' => $this->jurusan->id,
            'institusi' => 'SMK Negeri 2 Depok Sleman',
            'nim_nisn' => '1029384756',
            'no_hp' => '081234567890',
            'foto' => $fotoPath,
        ]);

        $response = $this->actingAs($this->pembimbing)
            ->get(route('pembimbing.peserta.show', $this->penempatan));

        $response->assertOk();
        $response->assertSee('class="mentee-avatar-img"', false);
        $response->assertSee($fotoPath, false);
        $response->assertSee('class="mentee-avatar-initials is-hidden"', false);
    }

    public function test_profil_peserta_bimbingan_menampilkan_fallback_inisial_jika_tanpa_foto(): void
    {
        PesertaProfil::create([
            'user_id' => $this->peserta->id,
            'jenjang' => JenjangEnum::Smk,
            'jurusan_id' => $this->jurusan->id,
            'institusi' => 'SMK Negeri 2 Depok Sleman',
            'nim_nisn' => '1029384756',
            'no_hp' => '081234567890',
            'foto' => null,
        ]);

        $response = $this->actingAs($this->pembimbing)
            ->get(route('pembimbing.peserta.show', $this->penempatan));

        $response->assertOk();
        $response->assertDontSee('class="mentee-avatar-img"', false);
        $response->assertSee('<span class="mentee-avatar-initials ">FE</span>', false);
    }

    public function test_pembimbing_lain_ditolak_403_saat_mengakses_profil_peserta_bimbingan(): void
    {
        $otherPembimbing = new User([
            'nama' => 'Pembimbing Lain',
            'email' => 'pembimbing.lain@magkom.test',
            'password' => bcrypt('Password123!'),
            'status_aktif' => true,
            'must_change_password' => false,
        ]);
        $otherPembimbing->role = RoleEnum::Pembimbing;
        $otherPembimbing->email_verified_at = now();
        $otherPembimbing->save();

        $response = $this->actingAs($otherPembimbing)
            ->get(route('pembimbing.peserta.show', $this->penempatan));

        $response->assertForbidden();
    }

    public function test_direktori_peserta_bimbingan_menampilkan_foto_profil_dan_fallback_inisial(): void
    {
        Storage::fake('public');
        $fotoPath = 'profil/peserta/febrian-list.jpg';
        Storage::disk('public')->put($fotoPath, 'fake-image-bytes');

        PesertaProfil::create([
            'user_id' => $this->peserta->id,
            'jenjang' => JenjangEnum::Smk,
            'jurusan_id' => $this->jurusan->id,
            'institusi' => 'SMK Negeri 2 Depok Sleman',
            'nim_nisn' => '1029384756',
            'no_hp' => '081234567890',
            'foto' => $fotoPath,
        ]);

        $pesertaTanpaFoto = new User([
            'nama' => 'Rani Tanpa Foto',
            'email' => 'rani.nofoto@magkom.test',
            'password' => bcrypt('Password123!'),
            'status_aktif' => true,
            'must_change_password' => false,
        ]);
        $pesertaTanpaFoto->role = RoleEnum::Peserta;
        $pesertaTanpaFoto->email_verified_at = now();
        $pesertaTanpaFoto->save();

        PesertaProfil::create([
            'user_id' => $pesertaTanpaFoto->id,
            'jenjang' => JenjangEnum::Smk,
            'jurusan_id' => $this->jurusan->id,
            'institusi' => 'SMK Negeri 1 Sleman',
            'nim_nisn' => '9988776655',
            'no_hp' => '081299887766',
            'foto' => null,
        ]);

        Penempatan::create([
            'peserta_id' => $pesertaTanpaFoto->id,
            'bidang_id' => $this->bidang->id,
            'pembimbing_id' => $this->pembimbing->id,
            'tgl_mulai' => now()->subDays(3)->toDateString(),
            'tgl_selesai' => now()->addDays(57)->toDateString(),
            'status' => StatusPenempatanEnum::Aktif,
            'sumber' => SumberPenempatanEnum::Online,
            'jalur' => JalurEnum::Umum,
        ]);

        $response = $this->actingAs($this->pembimbing)
            ->get(route('pembimbing.peserta.index'));

        $response->assertOk();
        $response->assertSee('class="mentee-list-avatar-img"', false);
        $response->assertSee($fotoPath, false);
        $response->assertSee('<span class="mentee-list-avatar-initials is-hidden">FP</span>', false);
        $response->assertSee('<span class="mentee-list-avatar-initials ">RT</span>', false);
    }
}
