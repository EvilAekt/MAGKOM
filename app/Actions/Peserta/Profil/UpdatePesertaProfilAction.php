<?php

declare(strict_types=1);

namespace App\Actions\Peserta\Profil;

use App\Enums\TipeAuditEnum;
use App\Models\KelompokAnggota;
use App\Models\KelompokMagang;
use App\Models\PesertaProfil;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class UpdatePesertaProfilAction
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    /**
     * Menyimpan atau memperbarui biodata profil peserta secara transaksional dengan audit trail dan manajemen berkas aman.
     *
     * @param  array<string, mixed>  $validatedData
     *
     * @throws Throwable
     */
    public function execute(
        User $user,
        array $validatedData,
        ?UploadedFile $fotoFile = null,
        bool $hapusFoto = false,
        bool $persetujuanWali = false,
        ?UploadedFile $fotoTimFile = null,
        bool $hapusFotoTim = false
    ): PesertaProfil {
        $storedNewPhotoPath = null;
        $storedNewTeamPhotoPath = null;
        $oldPhotoToDelete = null;
        $oldTeamPhotoToDelete = null;

        try {
            return DB::transaction(function () use (
                $user,
                $validatedData,
                $fotoFile,
                $hapusFoto,
                $persetujuanWali,
                $fotoTimFile,
                $hapusFotoTim,
                &$storedNewPhotoPath,
                &$storedNewTeamPhotoPath,
                &$oldPhotoToDelete,
                &$oldTeamPhotoToDelete
            ) {
                // 1. Pessimistic lock pada baris pengguna induk
                /** @var User $lockedUser */
                $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                $profil = $lockedUser->profil;

                $nilaiLama = $profil ? $profil->toArray() : null;
                $payload = $validatedData;

                // 2. Data registrasi awal peserta (Institusi, NIM/NISN, Jurusan, Jenjang) bersifat permanen / immutable
                if ($profil && $profil->exists && ! empty($profil->institusi)) {
                    unset($payload['institusi'], $payload['nim_nisn'], $payload['jurusan_id'], $payload['jenjang']);
                }

                // 3. Tangani unggah atau penghapusan berkas foto profil
                if ($hapusFoto) {
                    if ($profil?->foto) {
                        $oldPhotoToDelete = $profil->foto;
                    }
                    $payload['foto'] = null;
                } elseif ($fotoFile instanceof UploadedFile) {
                    if ($profil?->foto) {
                        $oldPhotoToDelete = $profil->foto;
                    }
                    $extension = $fotoFile->getClientOriginalExtension() ?: 'jpg';
                    $filename = 'peserta_'.$lockedUser->id.'_'.time().'_'.bin2hex(random_bytes(4)).'.'.$extension;
                    $storedNewPhotoPath = $fotoFile->storeAs('profil-peserta', $filename, 'public');
                    $payload['foto'] = $storedNewPhotoPath;
                } else {
                    // Hindari menimpa kolom foto jika tidak ada file baru yang diunggah
                    unset($payload['foto']);
                }

                unset($payload['hapus_foto'], $payload['foto_tim'], $payload['hapus_foto_tim']);

                // 4. Tangani persetujuan wali untuk jenjang SMK (UU PDP)
                if ($persetujuanWali) {
                    $payload['persetujuan_wali_at'] = now();
                }
                unset($payload['persetujuan_wali']);

                // 5. Sinkronisasi email pengguna jika diizinkan
                if (isset($payload['email'])) {
                    $newEmail = trim((string) $payload['email']);
                    if ($newEmail !== '' && $newEmail !== $lockedUser->email) {
                        $lockedUser->email = $newEmail;
                        $lockedUser->save();
                    }
                    unset($payload['email']);
                }

                // 6. Simpan atau perbarui entri profil peserta
                $updatedProfil = PesertaProfil::updateOrCreate(
                    ['user_id' => $lockedUser->id],
                    $payload
                );

                // 6b. Sinkronkan nomor HP & email ke keanggotaan kelompok jika peserta adalah anggota tim
                $anggotaSync = [];
                if (! empty($updatedProfil->no_hp)) {
                    $anggotaSync['no_hp'] = $updatedProfil->no_hp;
                }
                if (! empty($lockedUser->email)) {
                    $anggotaSync['email'] = $lockedUser->email;
                }
                if ($anggotaSync !== []) {
                    KelompokAnggota::where('user_id', $lockedUser->id)->update($anggotaSync);
                }

                // 6c. Tangani unggah / hapus foto tim (khusus Ketua Tim)
                if ($hapusFotoTim || $fotoTimFile instanceof UploadedFile) {
                    $kelompok = KelompokMagang::where('ketua_user_id', $lockedUser->id)
                        ->lockForUpdate()
                        ->first();

                    if ($kelompok) {
                        $kelompokLama = $kelompok->toArray();
                        if ($hapusFotoTim) {
                            if ($kelompok->foto) {
                                $oldTeamPhotoToDelete = $kelompok->foto;
                            }
                            $kelompok->foto = null;
                        } elseif ($fotoTimFile instanceof UploadedFile) {
                            if ($kelompok->foto) {
                                $oldTeamPhotoToDelete = $kelompok->foto;
                            }
                            $ext = $fotoTimFile->getClientOriginalExtension() ?: 'jpg';
                            $timFilename = 'tim_'.$kelompok->id.'_'.time().'_'.bin2hex(random_bytes(4)).'.'.$ext;
                            $storedNewTeamPhotoPath = $fotoTimFile->storeAs('profil-tim', $timFilename, 'public');
                            $kelompok->foto = $storedNewTeamPhotoPath;
                        }
                        $kelompok->save();

                        $this->auditService->catat(
                            tipe: TipeAuditEnum::Aksi,
                            tabel: 'kelompok_magang',
                            idData: $kelompok->id,
                            nilaiLama: $kelompokLama,
                            nilaiBaru: $kelompok->toArray(),
                            detail: ['aksi' => $hapusFotoTim ? 'Menghapus foto tim magang' : 'Memperbarui foto tim magang']
                        );
                    }
                }

                // 7. Catat jejak audit
                $this->auditService->catat(
                    tipe: TipeAuditEnum::Aksi,
                    tabel: 'peserta_profil',
                    idData: $updatedProfil->id,
                    nilaiLama: $nilaiLama,
                    nilaiBaru: $updatedProfil->toArray(),
                    detail: ['aksi' => 'Memperbarui biodata profil peserta']
                );

                // 8. Pasca-commit: hapus foto fisik lama secara aman jika diganti/dihapus
                foreach (array_filter([$oldPhotoToDelete, $oldTeamPhotoToDelete]) as $targetPath) {
                    DB::afterCommit(function () use ($targetPath) {
                        if (Storage::disk('public')->exists($targetPath)) {
                            Storage::disk('public')->delete($targetPath);
                        }
                    });
                }

                return $updatedProfil;
            });
        } catch (Throwable $e) {
            // Bersihkan file foto baru jika transaksi database gagal
            foreach (array_filter([$storedNewPhotoPath, $storedNewTeamPhotoPath]) as $newPath) {
                if (Storage::disk('public')->exists($newPath)) {
                    Storage::disk('public')->delete($newPath);
                }
            }

            throw $e;
        }
    }
}
