<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Exceptions\Domain\PendaftaranAktifGandaException;
use App\Models\Pendaftaran;
use App\Services\QuotaAllocationService;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\MySqlConnection;
use PHPUnit\Framework\TestCase;

class QuotaAllocationServiceTest extends TestCase
{
    public function test_active_registration_blocks_chair_when_owner_is_a_different_user(): void
    {
        $ketuaId = 11;
        $abaikanId = 29;
        $connection = $this->getMockBuilder(MySqlConnection::class)
            ->setConstructorArgs([null])
            ->onlyMethods(['select'])
            ->getMock();
        $connection->expects(self::once())->method('select')->willReturnCallback(
            function (string $sql, array $bindings) use ($ketuaId, $abaikanId): array {
                self::assertStringContainsString(
                    'where `status` in (?, ?, ?, ?) and (`user_id` = ? or exists',
                    $sql,
                );
                self::assertStringContainsString(
                    'from `kelompok_magang` where `pendaftaran`.`kelompok_magang_id` = `kelompok_magang`.`id` and `ketua_user_id` = ?',
                    $sql,
                );
                self::assertStringContainsString(
                    'from `kelompok_anggota` where `kelompok_magang`.`id` = `kelompok_anggota`.`kelompok_magang_id` and `user_id` = ?',
                    $sql,
                );
                self::assertStringContainsString(') and `id` != ?', $sql);
                self::assertSame([
                    'berkas_belum_lengkap', 'diajukan', 'perlu_perbaikan', 'diterima',
                    $ketuaId, $ketuaId, $ketuaId, $abaikanId,
                ], $bindings);

                // Pendaftaran aktif milik pengguna lain cocok lewat ketua_user_id.
                return [(object) ['exists' => 1]];
            }
        );

        $resolver = $this->createStub(ConnectionResolverInterface::class);
        $resolver->method('connection')->willReturn($connection);
        $previousResolver = Pendaftaran::getConnectionResolver();
        Pendaftaran::setConnectionResolver($resolver);

        try {
            $this->expectException(PendaftaranAktifGandaException::class);
            (new QuotaAllocationService)->pastikanTidakAdaPendaftaranAktif($ketuaId, $abaikanId);
        } finally {
            if ($previousResolver) {
                Pendaftaran::setConnectionResolver($previousResolver);
            } else {
                Pendaftaran::unsetConnectionResolver();
            }
        }
    }
}
