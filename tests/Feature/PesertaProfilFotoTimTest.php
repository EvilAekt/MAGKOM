<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\JenjangEnum;
use App\Enums\RoleEnum;
use App\Enums\StatusPendaftaranEnum;
use App\Models\BulanMagang;
use App\Models\Jurusan;
use App\Models\KelompokAnggota;
use App\Models\KelompokMagang;
use App\Models\Kuota;
use App\Models\Pendaftaran;
use App\Models\PesertaProfil;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PesertaProfilFotoTimTest extends TestCase
{
    use RefreshDatabase;

    protected User $ketua;

    protected User $anggota;

    protected User $admin;

    protected KelompokMagang $kelompok;

    protected Jurusan $jurusan;

    protected Kuota $kuota;

    protected BulanMagang $bulan;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->jurusan = Jurusan::create([
            'nama_jurusan' => 'Ilmu Komunikasi',
            'kategori' => 'mahasiswa',
            'aktif' => true,
        ]);

        $this->ketua = User::factory()->create([
            'nama' => 'Ketua Tim UAD',
            'email' => 'ketua.tim@gmail.com',
            'role' => RoleEnum::Peserta,
            'status_aktif' => true,
            'must_change_password' => false,
            'email_verified_at' => now(),
        ]);

        $this->anggota = User::factory()->create([
            'nama' => 'Anggota Tim UAD',
            'email' => 'anggota.tim@gmail.com',
            'role' => RoleEnum::Peserta,
            'status_aktif' => true,
            'must_change_password' => false,
            'email_verified_at' => now(),
        ]);

        $this->admin = User::factory()->create([
            'nama' => 'Admin Verifikator',
            'email' => 'admin.verif@gmail.com',
            'role' => RoleEnum::Admin,
            'status_aktif' => true,
            'must_change_password' => false,
            'email_verified_at' => now(),
        ]);

        PesertaProfil::create([
            'user_id' => $this->ketua->id,
            'nim_nisn' => '2100112233',
            'institusi' => 'Universitas Ahmad Dahlan',
            'jurusan_id' => $this->jurusan->id,
            'jenjang' => JenjangEnum::S1,
            'no_hp' => '081234567890',
        ]);

        PesertaProfil::create([
            'user_id' => $this->anggota->id,
            'nim_nisn' => '2100112244',
            'institusi' => 'Universitas Ahmad Dahlan',
            'jurusan_id' => $this->jurusan->id,
            'jenjang' => JenjangEnum::S1,
            'no_hp' => '081234567891',
        ]);

        $this->kelompok = KelompokMagang::create([
            'ketua_user_id' => $this->ketua->id,
            'nama_kelompok' => 'Tim Inovasi Data UAD',
        ]);

        KelompokAnggota::create([
            'kelompok_magang_id' => $this->kelompok->id,
            'user_id' => $this->anggota->id,
            'nama' => $this->anggota->nama,
            'nim_nisn' => '2100112244',
            'no_hp' => '081234567891',
            'email' => $this->anggota->email,
        ]);

        $this->bulan = BulanMagang::create([
            'nama' => 'Januari 2027',
            'bulan_mulai' => '2027-01-01',
            'tgl_buka' => '2026-11-01',
            'tgl_tutup' => '2026-12-25',
            'aktif' => true,
        ]);

        $this->kuota = Kuota::create([
            'bulan_magang_id' => $this->bulan->id,
            'jurusan_id' => $this->jurusan->id,
            'jumlah' => 10,
            'terisi' => 0,
            'aktif' => true,
        ]);
    }

    public function test_ketua_dapat_upload_dan_hapus_foto_tim_di_biodata(): void
    {
        $fotoTim = UploadedFile::fake()->image('foto-tim.jpg', 400, 400);

        $response = $this->actingAs($this->ketua)->post(route('peserta.profil.simpan'), [
            'nim_nisn' => '2100112233',
            'institusi' => 'Universitas Ahmad Dahlan',
            'jurusan_id' => $this->jurusan->id,
            'jenjang' => JenjangEnum::S1->value,
            'no_hp' => '081234567890',
            'foto_tim' => $fotoTim,
        ]);

        $response->assertRedirect(route('peserta.profil.show'));
        $this->kelompok->refresh();

        $this->assertNotNull($this->kelompok->foto);
        Storage::disk('public')->assertExists($this->kelompok->foto);

        $storedPath = $this->kelompok->foto;

        // Hapus foto tim
        $deleteResp = $this->actingAs($this->ketua)->post(route('peserta.profil.simpan'), [
            'nim_nisn' => '2100112233',
            'institusi' => 'Universitas Ahmad Dahlan',
            'jurusan_id' => $this->jurusan->id,
            'jenjang' => JenjangEnum::S1->value,
            'no_hp' => '081234567890',
            'hapus_foto_tim' => '1',
        ]);

        $deleteResp->assertRedirect(route('peserta.profil.show'));
        $this->kelompok->refresh();

        $this->assertNull($this->kelompok->foto);
        Storage::disk('public')->assertMissing($storedPath);
    }

    public function test_anggota_biasa_tidak_dapat_mengubah_foto_tim(): void
    {
        $fotoTim = UploadedFile::fake()->image('ilegal.jpg', 300, 300);

        $response = $this->actingAs($this->anggota)->post(route('peserta.profil.simpan'), [
            'nim_nisn' => '2100112244',
            'institusi' => 'Universitas Ahmad Dahlan',
            'jurusan_id' => $this->jurusan->id,
            'jenjang' => JenjangEnum::S1->value,
            'no_hp' => '081234567891',
            'foto_tim' => $fotoTim,
        ]);

        $response->assertRedirect(route('peserta.profil.show'));
        $this->kelompok->refresh();

        $this->assertNull($this->kelompok->foto);
    }

    public function test_foto_tim_terlihat_di_verifikasi_berkas_admin_pada_kondisi_diterima_dan_ditolak(): void
    {
        $fotoTim = UploadedFile::fake()->image('tim-uad.png', 400, 400);
        $path = $fotoTim->storeAs('profil-tim', 'tim_uad.png', 'public');
        $this->kelompok->update(['foto' => $path]);
        $expectedUrl = $this->kelompok->fresh()->foto_url;

        $pendaftaranDiterima = Pendaftaran::create([
            'user_id' => $this->ketua->id,
            'kelompok_magang_id' => $this->kelompok->id,
            'bulan_magang_id' => $this->bulan->id,
            'kuota_id' => $this->kuota->id,
            'tipe' => 'kelompok',
            'durasi_bulan' => 3,
            'status' => StatusPendaftaranEnum::Diterima,
            'diajukan_at' => now(),
        ]);

        $pendaftaranDitolak = Pendaftaran::create([
            'user_id' => $this->ketua->id,
            'kelompok_magang_id' => $this->kelompok->id,
            'bulan_magang_id' => $this->bulan->id,
            'kuota_id' => $this->kuota->id,
            'tipe' => 'kelompok',
            'durasi_bulan' => 3,
            'status' => StatusPendaftaranEnum::Ditolak,
            'diajukan_at' => now(),
            'catatan_admin' => 'Kuota penuh.',
        ]);

        // Index daftar verifikasi berkas (filter diterima & ditolak)
        $indexDiterima = $this->actingAs($this->admin)->get(route('admin.pendaftaran.index', ['status' => 'diterima']));
        $indexDiterima->assertOk();
        $indexDiterima->assertSee($expectedUrl, false);

        $indexDitolak = $this->actingAs($this->admin)->get(route('admin.pendaftaran.index', ['status' => 'ditolak']));
        $indexDitolak->assertOk();
        $indexDitolak->assertSee($expectedUrl, false);

        // Detail verifikasi berkas (diterima & ditolak)
        $showDiterima = $this->actingAs($this->admin)->get(route('admin.pendaftaran.show', $pendaftaranDiterima));
        $showDiterima->assertOk();
        $showDiterima->assertSee($expectedUrl, false);

        $showDitolak = $this->actingAs($this->admin)->get(route('admin.pendaftaran.show', $pendaftaranDitolak));
        $showDitolak->assertOk();
        $showDitolak->assertSee($expectedUrl, false);
    }
}
