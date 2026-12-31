<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\RoleEnum;
use App\Enums\StatusPendaftaranEnum;
use App\Http\Requests\UnggahDokumenRequest;
use App\Models\Dokumen;
use App\Models\JenisDokumen;
use App\Models\KelompokAnggota;
use App\Models\KelompokMagang;
use App\Models\Pendaftaran;
use App\Models\Penempatan;
use App\Models\User;
use App\Policies\DokumenPolicy;
use App\Policies\PendaftaranPolicy;
use App\Policies\PenempatanPolicy;
use App\Services\AntivirusScanService;
use App\Services\AuditService;
use App\Services\DocumentStorageService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\TestCase;

class PendaftaranPolicyTest extends TestCase
{
    public function test_group_chair_can_manage_registration_even_when_record_owner_differs(): void
    {
        $pendaftaran = $this->pendaftaranKelompok();
        $ketua = $this->user(1);
        $policy = new PendaftaranPolicy;

        self::assertTrue($policy->view($ketua, $pendaftaran));
        self::assertTrue($policy->viewBerkas($ketua, $pendaftaran));
        self::assertTrue($policy->update($ketua, $pendaftaran));
        self::assertTrue($policy->cancel($ketua, $pendaftaran));
        $penempatan = (new Penempatan)->forceFill(['peserta_id' => 2])->setRelation('pendaftaran', $pendaftaran);
        self::assertTrue((new PenempatanPolicy)->viewSuratDiterima($ketua, $penempatan));

        foreach ([null, 25] as $anggotaId) {
            $dokumen = (new Dokumen)->forceFill(['kelompok_anggota_id' => $anggotaId])->setRelation('pendaftaran', $pendaftaran);
            self::assertTrue((new DokumenPolicy)->view($ketua, $dokumen));
        }

        $pendaftaran->status = StatusPendaftaranEnum::Diajukan;
        self::assertFalse($policy->update($ketua, $pendaftaran));
        self::assertTrue($policy->cancel($ketua, $pendaftaran));

        $pendaftaran->status = StatusPendaftaranEnum::Diterima;
        self::assertTrue($policy->viewBerkas($ketua, $pendaftaran));
        self::assertFalse($policy->cancel($ketua, $pendaftaran));
    }

    public function test_linked_member_only_sees_status_and_outsiders_are_denied(): void
    {
        $policy = new PendaftaranPolicy;
        $anggota = $this->user(2);
        $luar = $this->user(3);
        $pendaftaran = $this->pendaftaranKelompok();
        $relasiAnggota = $this->createMock(HasMany::class);
        $kelompok = $this->createPartialMock(KelompokMagang::class, ['anggota']);
        $kelompok->forceFill(['id' => 10, 'ketua_user_id' => 1]);
        $kelompok->method('anggota')->willReturn($relasiAnggota);
        $pendaftaran->setRelation('kelompokMagang', $kelompok);

        $userId = null;
        $relasiAnggota->method('__call')->willReturnCallback(
            function (string $method, array $arguments) use (&$userId, $relasiAnggota) {
                if ($method === 'where') {
                    self::assertSame('user_id', $arguments[0]);
                    $userId = $arguments[1];

                    return $relasiAnggota;
                }

                self::assertSame('exists', $method);

                return $userId === 2;
            }
        );

        self::assertTrue($policy->view($anggota, $pendaftaran));
        self::assertFalse($policy->view($luar, $pendaftaran));
        self::assertFalse($policy->viewBerkas($anggota, $pendaftaran));
        self::assertFalse($policy->update($anggota, $pendaftaran));
        self::assertFalse($policy->cancel($anggota, $pendaftaran));

        $dokumen = (new Dokumen)->setRelation('pendaftaran', $pendaftaran);
        $penempatan = (new Penempatan)->forceFill(['peserta_id' => 2])->setRelation('pendaftaran', $pendaftaran);
        self::assertFalse((new DokumenPolicy)->view($anggota, $dokumen));
        self::assertFalse((new PenempatanPolicy)->viewSuratDiterima($anggota, $penempatan));
    }

    public function test_individual_owner_and_staff_keep_document_access(): void
    {
        $pendaftaran = (new Pendaftaran)->forceFill(['user_id' => 2, 'tipe' => 'mandiri', 'status' => StatusPendaftaranEnum::PerluPerbaikan]);
        $dokumen = (new Dokumen)->setRelation('pendaftaran', $pendaftaran);
        $penempatan = (new Penempatan)->forceFill(['peserta_id' => 2, 'pembimbing_id' => 4])
            ->setRelation('pendaftaran', $pendaftaran);
        $owner = $this->user(2);
        $outsider = $this->user(3);
        $policy = new PendaftaranPolicy;

        self::assertTrue($policy->update($owner, $pendaftaran));
        self::assertTrue($policy->cancel($owner, $pendaftaran));
        self::assertFalse($policy->view($outsider, $pendaftaran));
        self::assertFalse((new DokumenPolicy)->view($outsider, $dokumen));
        self::assertFalse((new PenempatanPolicy)->viewSuratDiterima($outsider, $penempatan));

        foreach ([$owner, $this->user(5, RoleEnum::Admin), $this->user(6, RoleEnum::SuperAdmin)] as $user) {
            self::assertTrue($policy->viewBerkas($user, $pendaftaran));
            self::assertTrue((new DokumenPolicy)->view($user, $dokumen));
            self::assertTrue((new PenempatanPolicy)->viewSuratDiterima($user, $penempatan));
        }

        self::assertTrue((new PenempatanPolicy)->viewSuratDiterima($this->user(4, RoleEnum::Pembimbing), $penempatan));
    }

    public function test_only_individual_participant_or_chair_can_create_registration(): void
    {
        $mandiri = $this->user(3)->setRelation('kelompokMagang', null)->setRelation('kelompokAnggota', null);
        $anggota = $this->user(2)->setRelation('kelompokMagang', null)->setRelation('kelompokAnggota', new KelompokAnggota);
        $ketua = $this->user(1)->setRelation('kelompokMagang', new KelompokMagang);
        $policy = new PendaftaranPolicy;

        self::assertTrue($policy->create($mandiri));
        self::assertFalse($policy->create($anggota));
        self::assertTrue($policy->create($ketua));
        self::assertFalse($policy->create($this->user(4, RoleEnum::Admin)));
    }

    public function test_upload_request_rejects_unauthorized_actor_before_building_validator(): void
    {
        $anggota = $this->createPartialMock(User::class, ['can']);
        $anggota->forceFill(['id' => 2, 'role' => RoleEnum::Peserta]);
        $pendaftaran = $this->pendaftaranKelompok();
        $anggota->expects(self::once())->method('can')->with('update', $pendaftaran)->willReturn(false);

        $request = $this->createPartialMock(UnggahDokumenRequest::class, ['route', 'getValidatorInstance']);
        $request->initialize();
        $request->setContainer(new Container);
        $request->expects(self::once())->method('route')->with('pendaftaran')->willReturn($pendaftaran);
        $request->expects(self::never())->method('getValidatorInstance');
        $request->setUserResolver(fn () => $anggota);

        $this->expectException(AuthorizationException::class);
        $request->validateResolved();
    }

    public function test_group_upload_service_rejects_missing_actor_before_processing_file(): void
    {
        $antivirus = $this->createMock(AntivirusScanService::class);
        $antivirus->expects(self::never())->method('assertClean');
        $service = new DocumentStorageService($antivirus, $this->createStub(AuditService::class));

        $this->expectException(AuthorizationException::class);
        $service->simpan($this->pendaftaranKelompok(), new JenisDokumen, new UploadedFile(__FILE__, 'berkas.pdf'));
    }

    private function user(int $id, RoleEnum $role = RoleEnum::Peserta): User
    {
        return (new User)->forceFill(['id' => $id, 'role' => $role]);
    }

    private function pendaftaranKelompok(): Pendaftaran
    {
        $kelompok = (new KelompokMagang)->forceFill(['id' => 10, 'ketua_user_id' => 1]);

        return (new Pendaftaran)->forceFill([
            'user_id' => 2,
            'kelompok_magang_id' => 10,
            'tipe' => 'kelompok',
            'status' => StatusPendaftaranEnum::BerkasBelumLengkap,
        ])->setRelation('kelompokMagang', $kelompok);
    }
}
