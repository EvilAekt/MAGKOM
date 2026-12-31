<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Penempatan;
use App\Models\User;

class PenempatanPolicy
{
    /**
     * Menentukan apakah pengguna boleh melihat daftar penempatan, detail antrean penempatan, atau surat selesai (Admin dan SuperAdmin read-only).
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isSuperAdmin();
    }

    /**
     * Menentukan apakah pengguna boleh melihat rincian penempatan.
     */
    public function view(User $user, Penempatan $penempatan): bool
    {
        return $user->isAdmin()
            || $user->isSuperAdmin()
            || $user->id === $penempatan->peserta_id
            || $user->id === $penempatan->pembimbing_id;
    }

    public function viewSuratDiterima(User $user, Penempatan $penempatan): bool
    {
        if ($user->isAdmin() || $user->isSuperAdmin()
            || ($user->isPembimbing() && $user->id === $penempatan->pembimbing_id)) {
            return true;
        }

        $pendaftaran = $penempatan->pendaftaran;
        if ($pendaftaran?->isKelompok()) {
            return (new PendaftaranPolicy)->kelola($user, $pendaftaran);
        }

        return $this->view($user, $penempatan);
    }

    /**
     * Menentukan apakah pengguna berhak mengekspor data rekapitulasi penempatan (Admin dan SuperAdmin sebagai auditor).
     */
    public function export(User $user): bool
    {
        return $user->isAdmin() || $user->isSuperAdmin();
    }

    /**
     * Menentukan apakah pengguna berhak mengelola penempatan operasional (Task A: SuperAdmin strictly read-only).
     */
    public function manage(User $user): bool
    {
        return $user->isAdmin();
    }
}
