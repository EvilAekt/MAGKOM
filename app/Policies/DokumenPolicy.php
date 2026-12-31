<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Dokumen;
use App\Models\Penempatan;
use App\Models\User;

class DokumenPolicy
{
    /**
     * Menentukan apakah pengguna boleh mengunduh atau melihat dokumen privat (AC-03-9).
     */
    public function view(User $user, Dokumen $dokumen): bool
    {
        // 1. Admin dan SuperAdmin memiliki hak akses audit
        if ($user->isAdmin() || $user->isSuperAdmin()) {
            return true;
        }

        $pendaftaran = $dokumen->pendaftaran;
        if (! $pendaftaran) {
            return false;
        }

        return (new PendaftaranPolicy)->kelola($user, $pendaftaran)
            || ($user->isPembimbing() && Penempatan::where('peserta_id', $pendaftaran->user_id)
                ->where('pembimbing_id', $user->id)
                ->exists());
    }
}
