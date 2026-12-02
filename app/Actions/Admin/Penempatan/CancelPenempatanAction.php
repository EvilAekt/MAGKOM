<?php

declare(strict_types=1);

namespace App\Actions\Admin\Penempatan;

use App\Enums\StatusPendaftaranEnum;
use App\Enums\StatusPenempatanEnum;
use App\Enums\TipeAuditEnum;
use App\Models\Pendaftaran;
use App\Models\Penempatan;
use App\Models\User;
use App\Services\AuditService;
use App\Services\QuotaAllocationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CancelPenempatanAction
{
    public function __construct(
        protected AuditService $auditService,
        protected QuotaAllocationService $quotaAllocationService
    ) {}

    /**
     * Membatalkan penerimaan atau mencatat pengunduran diri peserta (AC-07-5, BR-07).
     *
     * @throws \RuntimeException
     */
    public function execute(Penempatan $penempatan, User $admin, string $alasan): Penempatan
    {
        return DB::transaction(function () use ($penempatan, $admin, $alasan) {
            $p = Penempatan::whereKey($penempatan->id)->lockForUpdate()->firstOrFail();

            if ($p->status !== StatusPenempatanEnum::Aktif) {
                throw new \RuntimeException('Hanya penempatan aktif yang dapat dibatalkan atau dicatat pengunduran dirinya.');
            }

            $hariIni = today('Asia/Jakarta');
            $tglMulai = Carbon::parse($p->tgl_mulai);
            $sebelumMulai = $hariIni->lt($tglMulai);

            if ($sebelumMulai) {
                $pendaftaran = $p->pendaftaran_id
                    ? Pendaftaran::with('kelompokMagang.anggota')->lockForUpdate()->find($p->pendaftaran_id)
                    : null;

                // Hitung jumlah peserta yang dialokasikan (1 individu atau 1 ketua + N anggota kelompok)
                $jumlahPeserta = 1;
                if ($pendaftaran?->kelompok_magang_id && $pendaftaran->kelompokMagang) {
                    $jumlahPeserta = 1 + $pendaftaran->kelompokMagang->anggota->count();
                }

                // Sebelum tanggal mulai: kembalikan kuota sekali untuk seluruh pendaftaran & akun peserta tetap aktif
                if (! $pendaftaran || $pendaftaran->status !== StatusPendaftaranEnum::Dibatalkan) {
                    if ($p->kuota_id) {
                        $this->quotaAllocationService->lepasKuotaUmum((int) $p->kuota_id, $jumlahPeserta);
                    } elseif ($p->slot_khusus_id) {
                        $this->quotaAllocationService->lepasKuotaKhusus((int) $p->slot_khusus_id);
                    }
                }

                if ($pendaftaran) {
                    $pendaftaran->update([
                        'status' => StatusPendaftaranEnum::Dibatalkan,
                        'catatan' => $alasan,
                    ]);

                    // Batalkan seluruh penempatan aktif dalam kelompok/pendaftaran yang sama agar tidak ada penempatan yatim
                    $siblingIds = Penempatan::where('pendaftaran_id', $pendaftaran->id)
                        ->where('id', '!=', $p->id)
                        ->where('status', StatusPenempatanEnum::Aktif)
                        ->lockForUpdate()
                        ->pluck('id');

                    if ($siblingIds->isNotEmpty()) {
                        Penempatan::whereIn('id', $siblingIds)->update([
                            'status' => StatusPenempatanEnum::MengundurkanDiri->value,
                        ]);
                    }
                }
            } else {
                // Sejak tanggal mulai: kuota hangus (tidak dikembalikan), akun peserta dinonaktifkan
                $p->peserta()->update(['status_aktif' => false]);
            }

            $statusLama = $p->status->value;
            $p->update(['status' => StatusPenempatanEnum::MengundurkanDiri]);

            $this->auditService->catat(
                tipe: TipeAuditEnum::Aksi,
                tabel: 'penempatan',
                idData: $p->id,
                nilaiLama: ['status' => $statusLama],
                nilaiBaru: ['status' => StatusPenempatanEnum::MengundurkanDiri->value],
                detail: [
                    'aksi' => $sebelumMulai ? 'Pembatalan sebelum tanggal mulai (kuota dikembalikan)' : 'Pengunduran diri setelah mulai (kuota hangus, akun nonaktif)',
                    'alasan' => $alasan,
                    'admin_id' => $admin->id,
                ],
                user: $admin->id
            );

            return $p;
        });
    }
}
