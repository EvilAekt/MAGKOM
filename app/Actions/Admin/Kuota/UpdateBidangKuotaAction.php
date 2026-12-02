<?php

declare(strict_types=1);

namespace App\Actions\Admin\Kuota;

use App\Enums\TipeAuditEnum;
use App\Models\Bidang;
use App\Models\BulanMagang;
use App\Models\Jurusan;
use App\Models\Kuota;
use App\Services\AuditService;
use App\Support\Pengaturan;
use Illuminate\Support\Facades\DB;

class UpdateBidangKuotaAction
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    /**
     * Memperbarui kuota bidang secara transaksional dengan row-level lock dan penegakan BR-12.
     *
     * @param  array<int|string, int|string>  $alokasi
     * @return array{success: bool, message: string}
     */
    public function execute(Bidang $bidang, int $bulanMagangId, array $alokasi, string $statusBidang = 'buka'): array
    {
        return DB::transaction(function () use ($bidang, $bulanMagangId, $alokasi, $statusBidang) {
            if (! BulanMagang::whereKey($bulanMagangId)->exists()) {
                return [
                    'success' => false,
                    'message' => 'Bulan magang tidak ditemukan.',
                ];
            }

            // Jika admin memilih status tutup bidang, seluruh kuota jurusan dinolkan (kecuali yang sudah terisi peserta)
            if ($statusBidang === 'tutup') {
                foreach ($bidang->jurusan as $j) {
                    $kuota = Kuota::where('bulan_magang_id', $bulanMagangId)
                        ->where('jurusan_id', $j->id)
                        ->lockForUpdate()
                        ->first();

                    if (! $kuota) {
                        $kuota = new Kuota([
                            'bulan_magang_id' => $bulanMagangId,
                            'jurusan_id' => $j->id,
                        ]);
                    }

                    // Pertahankan sejumlah terisi jika ada peserta aktif agar tidak merusak relasi (BR-12)
                    $kuota->jumlah = $kuota->exists ? $kuota->terisi : 0;
                    $kuota->aktif = ($kuota->jumlah > 0);
                    $kuota->save();
                }

                $this->auditService->catat(
                    tipe: TipeAuditEnum::Aksi,
                    tabel: 'kuota',
                    idData: $bidang->id,
                    nilaiBaru: ['status_bidang' => 'tutup', 'alokasi' => []],
                    detail: ['aksi' => "Menutup kuota penempatan bidang {$bidang->nama_bidang}"]
                );

                return [
                    'success' => true,
                    'message' => "Kuota penempatan bidang {$bidang->nama_bidang} berhasil ditutup.",
                ];
            }

            // Jika status buka, validasi seluruh jurusan & batas maksimum bulanan (BR-01, BR-12) sebelum menyimpan
            $jurusanIds = array_values(array_unique(array_map('intval', array_keys($alokasi))));
            if (! empty($jurusanIds) && Jurusan::whereIn('id', $jurusanIds)->count() !== count($jurusanIds)) {
                return [
                    'success' => false,
                    'message' => 'Terdapat kejuruan yang tidak valid pada alokasi kuota.',
                ];
            }

            $totalAlokasi = 0;
            $pendingRows = [];
            foreach ($alokasi as $jurusanId => $jumlah) {
                $jurusanIdInt = (int) $jurusanId;
                $jumlah = max(0, (int) $jumlah);
                $totalAlokasi += $jumlah;

                $kuota = Kuota::where('bulan_magang_id', $bulanMagangId)
                    ->where('jurusan_id', $jurusanIdInt)
                    ->lockForUpdate()
                    ->first();

                if (! $kuota) {
                    $kuota = new Kuota([
                        'bulan_magang_id' => $bulanMagangId,
                        'jurusan_id' => $jurusanIdInt,
                    ]);
                }

                // Cegah penurunan di bawah peserta yang sudah diterima (BR-12)
                if ($kuota->exists && $jumlah < $kuota->terisi) {
                    return [
                        'success' => false,
                        'message' => "Jumlah kuota untuk kejuruan tidak boleh lebih kecil dari peserta yang sudah diterima ({$kuota->terisi}).",
                    ];
                }

                $pendingRows[] = ['kuota' => $kuota, 'jumlah' => $jumlah];
            }

            // Penegakan BR-01: Total kuota seluruh jurusan dalam satu bulan <= kuota_umum_maks_per_bulan
            $maksPerBulan = Pengaturan::int('kuota_umum_maks_per_bulan', 12);
            $kuotaLainSum = (int) Kuota::where('bulan_magang_id', $bulanMagangId)
                ->when(! empty($jurusanIds), fn ($q) => $q->whereNotIn('jurusan_id', $jurusanIds))
                ->sum('jumlah');

            if ($kuotaLainSum <= $maksPerBulan && ($kuotaLainSum + $totalAlokasi) > $maksPerBulan) {
                return [
                    'success' => false,
                    'message' => "Total kuota bulan ini ({$kuotaLainSum} + {$totalAlokasi}) melebihi batas maksimum bulanan ({$maksPerBulan} peserta).",
                ];
            }

            foreach ($pendingRows as $row) {
                $kuota = $row['kuota'];
                $kuota->jumlah = $row['jumlah'];
                $kuota->aktif = ($row['jumlah'] > 0);
                $kuota->save();
            }

            $this->auditService->catat(
                tipe: TipeAuditEnum::Aksi,
                tabel: 'kuota',
                idData: $bidang->id,
                nilaiBaru: ['status_bidang' => 'buka', 'alokasi' => $alokasi, 'total_kapasitas' => $totalAlokasi],
                detail: ['aksi' => "Memperbarui kuota bidang {$bidang->nama_bidang}"]
            );

            return [
                'success' => true,
                'message' => "Alokasi kuota bidang {$bidang->nama_bidang} berhasil diperbarui (Total Kapasitas: {$totalAlokasi} peserta).",
            ];
        });
    }
}
