<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\StatusPendaftaranEnum;
use App\Models\Pendaftaran;
use App\Models\User;

class PendaftaranPolicy
{
    public function create(User $user): bool
    {
        return $user->isPeserta() && ($user->kelompokMagang || ! $user->kelompokAnggota);
    }

    /**
     * Menentukan apakah pengguna dapat melihat rincian pendaftaran.
     */
    public function view(User $user, Pendaftaran $pendaftaran): bool
    {
        return $this->viewBerkas($user, $pendaftaran)
            || ($pendaftaran->kelompok_magang_id !== null
                && $pendaftaran->kelompokMagang?->anggota()->where('user_id', $user->id)->exists());
    }

    public function viewBerkas(User $user, Pendaftaran $pendaftaran): bool
    {
        return $user->isAdmin() || $user->isSuperAdmin() || $this->kelola($user, $pendaftaran);
    }

    public function kelola(User $user, Pendaftaran $pendaftaran): bool
    {
        if ($pendaftaran->isKelompok()) {
            return $user->id !== null && $user->id === $pendaftaran->kelompokMagang?->ketua_user_id;
        }

        return $user->id === $pendaftaran->user_id;
    }

    /**
     * Menentukan apakah peserta dapat mengubah/mengunggah ulang berkas.
     */
    public function update(User $user, Pendaftaran $pendaftaran): bool
    {
        if (! $this->kelola($user, $pendaftaran)) {
            return false;
        }

        return in_array($pendaftaran->status, [
            StatusPendaftaranEnum::BerkasBelumLengkap,
            StatusPendaftaranEnum::PerluPerbaikan,
        ], true);
    }

    /**
     * Menentukan apakah peserta dapat membatalkan pendaftaran mandiri (AC-03-9).
     */
    public function cancel(User $user, Pendaftaran $pendaftaran): bool
    {
        if (! $this->kelola($user, $pendaftaran)) {
            return false;
        }

        return in_array($pendaftaran->status, [
            StatusPendaftaranEnum::BerkasBelumLengkap,
            StatusPendaftaranEnum::Diajukan,
            StatusPendaftaranEnum::PerluPerbaikan,
        ], true);
    }

    /**
     * Menentukan apakah admin dapat mereview dan memutuskan pendaftaran (Task A: SuperAdmin strictly read-only).
     */
    public function review(User $user, Pendaftaran $pendaftaran): bool
    {
        return $user->isAdmin();
    }
}
