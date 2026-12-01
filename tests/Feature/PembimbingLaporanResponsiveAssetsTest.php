<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\Bidang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PembimbingLaporanResponsiveAssetsTest extends TestCase
{
    use RefreshDatabase;

    public function test_pembimbing_laporan_peserta_renders_with_responsive_containers_and_popover(): void
    {
        $bidang = Bidang::create([
            'nama_bidang' => 'Aplikasi Informatika & E-Government (EGOV)',
            'deskripsi' => 'Layanan pengembangan aplikasi',
            'aktif' => true,
        ]);

        $pembimbing = new User([
            'nama' => 'Budi Pembimbing',
            'email' => 'budi.laporan@magkom.test',
            'password' => bcrypt('Password123!'),
            'bidang_id' => $bidang->id,
            'status_aktif' => true,
            'must_change_password' => false,
        ]);
        $pembimbing->role = RoleEnum::Pembimbing;
        $pembimbing->email_verified_at = now();
        $pembimbing->save();

        $response = $this->actingAs($pembimbing)
            ->get(route('pembimbing.laporan-kinerja.index'));

        $response->assertOk();
        $response->assertSee('class="classroom-container laporan-kinerja-container"', false);
        $response->assertSee('id="admExportPopover"', false);
        $response->assertSee('class="tiles-grid sc-reveal-up"', false);
        $response->assertSee('laporan-kinerja-index', false);
    }
}
