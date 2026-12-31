<?php

declare(strict_types=1);

namespace App\Queries\Peserta\Pendaftaran;

use App\Enums\JalurEnum;
use App\Enums\JenjangEnum;
use App\Enums\StatusKetersediaanEnum;
use App\Enums\StatusPendaftaranEnum;
use App\Enums\StatusPenempatanEnum;
use App\Models\BulanMagang;
use App\Models\Kuota;
use App\Models\Pendaftaran;
use App\Models\Penempatan;
use App\Models\User;
use App\Services\BulanStatusService;
use Illuminate\Support\Collection;

class PendaftaranIndexQuery
{
    public function __construct(
        protected BulanStatusService $bulanStatusService
    ) {}

    /**
     * Mengambil seluruh data yang dibutuhkan untuk halaman indeks pendaftaran peserta.
     *
     * @return array{
     *     profilIncomplete: bool,
     *     persentaseProfil: int,
     *     pendaftaranList: Collection<int, Pendaftaran>,
     *     statusKelompokList: Collection<int, Pendaftaran>,
     *     bisaDaftar: bool,
     *     pendaftaranAktif: ?Pendaftaran,
     *     penempatanKhusus: ?Penempatan,
     *     bulanAktifList: Collection<int, BulanMagang>,
     *     profil: mixed,
     *     kuotaList: Collection<int, Kuota>
     * }
     */
    public function getIndexData(User $user): array
    {
        $profil = $user->profil;
        $profil?->loadMissing(['jurusan.bidang']);

        $bisaDaftar = $user->can('create', Pendaftaran::class);
        $pendaftaranQuery = Pendaftaran::dikelolaOleh($user);
        $statusKelompokList = Pendaftaran::statusKelompokUntuk($user)->latest()->get(['id', 'status']);

        $hasPenempatanKhusus = Penempatan::where('peserta_id', $user->id)
            ->where('jalur', JalurEnum::Khusus)
            ->whereIn('status', [StatusPenempatanEnum::Aktif, StatusPenempatanEnum::Selesai])
            ->exists();

        if ($bisaDaftar && $statusKelompokList->isEmpty() && ! $hasPenempatanKhusus
            && (! $profil || ! $profil->isLengkap()) && ! $pendaftaranQuery->exists()) {
            $persentase = $profil ? $profil->hitungKelengkapan()['persentase'] : 0;

            return [
                'profilIncomplete' => true,
                'persentaseProfil' => $persentase,
                'pendaftaranList' => collect(),
                'statusKelompokList' => $statusKelompokList,
                'bisaDaftar' => $bisaDaftar,
                'pendaftaranAktif' => null,
                'penempatanKhusus' => null,
                'bulanAktifList' => collect(),
                'profil' => $profil,
                'kuotaList' => collect(),
            ];
        }

        $pendaftaranList = $pendaftaranQuery->with(['bulanMagang', 'kuota.jurusan', 'penempatan.bidang'])
            ->orderBy('created_at', 'desc')
            ->get();

        $pendaftaranAktif = $pendaftaranList->first(function ($p) {
            return in_array($p->status->value, [
                StatusPendaftaranEnum::BerkasBelumLengkap->value,
                StatusPendaftaranEnum::Diajukan->value,
                StatusPendaftaranEnum::PerluPerbaikan->value,
                StatusPendaftaranEnum::Diterima->value,
            ], true);
        });

        $penempatanKhusus = null;
        if (! $pendaftaranAktif) {
            $penempatanKhusus = Penempatan::with(['bidang', 'pembimbing', 'slotKhusus'])
                ->where('peserta_id', $user->id)
                ->where('jalur', JalurEnum::Khusus)
                ->whereIn('status', [StatusPenempatanEnum::Aktif, StatusPenempatanEnum::Selesai])
                ->latest('id')
                ->first();
        }

        $kategoriJurusan = match ($profil?->jenjang) {
            JenjangEnum::Smk => 'smk',
            JenjangEnum::D3, JenjangEnum::S1 => 'mahasiswa',
            default => null,
        };

        $bulanAktifList = ! $bisaDaftar ? collect() : BulanMagang::with(['kuota' => function ($q) use ($kategoriJurusan) {
            $q->where('aktif', true)->with('jurusan');
            if ($kategoriJurusan) {
                $q->whereHas('jurusan', function ($jq) use ($kategoriJurusan) {
                    $jq->where('kategori', $kategoriJurusan);
                });
            }
        }])
            ->where('aktif', true)
            ->orderBy('bulan_mulai', 'asc')
            ->get()
            ->filter(function ($bulan) {
                return $this->bulanStatusService->status($bulan) === StatusKetersediaanEnum::Tersedia;
            });

        $kuotaList = collect();
        if ($bisaDaftar && $profil && $profil->jurusan_id) {
            $kuotaList = Kuota::with(['bulanMagang', 'jurusan.bidang'])
                ->where('jurusan_id', $profil->jurusan_id)
                ->where('aktif', true)
                ->whereHas('bulanMagang', function ($q) {
                    $q->where('aktif', true);
                })
                ->get()
                ->filter(function ($kuota) {
                    return $kuota->bulanMagang && $this->bulanStatusService->status($kuota->bulanMagang, $kuota) === StatusKetersediaanEnum::Tersedia;
                })
                ->values();
        }

        return [
            'profilIncomplete' => false,
            'persentaseProfil' => 100,
            'pendaftaranList' => $pendaftaranList,
            'statusKelompokList' => $statusKelompokList,
            'bisaDaftar' => $bisaDaftar,
            'pendaftaranAktif' => $pendaftaranAktif,
            'penempatanKhusus' => $penempatanKhusus,
            'bulanAktifList' => $bulanAktifList,
            'profil' => $profil,
            'kuotaList' => $kuotaList,
        ];
    }
}
