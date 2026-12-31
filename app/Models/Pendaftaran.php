<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\StatusPendaftaranEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pendaftaran extends Model
{
    use HasFactory;

    protected $table = 'pendaftaran';

    protected $fillable = [
        'user_id',
        'bulan_magang_id',
        'kuota_id',
        'tipe',
        'kelompok_magang_id',
        'durasi_bulan',
        'status',
        'verifikator_id',
        'catatan',
        'file_surat_diterima',
        'surat_diterima_uploaded_at',
        'diajukan_at',
        'diputuskan_at',
    ];

    protected $casts = [
        'status' => StatusPendaftaranEnum::class,
        'durasi_bulan' => 'integer',
        'diajukan_at' => 'datetime',
        'diputuskan_at' => 'datetime',
        'surat_diterima_uploaded_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function kelompokMagang(): BelongsTo
    {
        return $this->belongsTo(KelompokMagang::class, 'kelompok_magang_id');
    }

    public function isKelompok(): bool
    {
        return $this->kelompok_magang_id !== null || $this->tipe === 'kelompok';
    }

    public function lockKelompokMagang(): void
    {
        if ($this->kelompok_magang_id !== null) {
            $this->setRelation('kelompokMagang', $this->kelompokMagang()->lockForUpdate()->first());
        }
    }

    public function bulanMagang(): BelongsTo
    {
        return $this->belongsTo(BulanMagang::class, 'bulan_magang_id');
    }

    public function kuota(): BelongsTo
    {
        return $this->belongsTo(Kuota::class, 'kuota_id');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verifikator_id');
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(Dokumen::class, 'pendaftaran_id');
    }

    public function penempatan(): HasOne
    {
        return $this->hasOne(Penempatan::class, 'pendaftaran_id');
    }

    /**
     * Seluruh record penempatan yang terikat dengan pendaftaran ini (misal pendaftaran kelompok).
     *
     * @return HasMany<Penempatan>
     */
    public function penempatans(): HasMany
    {
        return $this->hasMany(Penempatan::class, 'pendaftaran_id');
    }

    /**
     * Accessor nomor pendaftaran terformat (#REG-XXXXX).
     */
    public function getNomorPendaftaranAttribute(): string
    {
        return '#REG-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Accessor kompatibilitas alias untuk waktu keputusan / verifikasi berkas.
     */
    public function getVerifikasiAtAttribute(): mixed
    {
        return $this->diputuskan_at;
    }

    /**
     * Scope pendaftaran yang masih aktif (BR-17).
     * Pendaftaran dianggap aktif jika statusnya belum final (bukan ditolak).
     */
    public function scopeSedangAktif(Builder $query): Builder
    {
        return $query->whereIn('status', [
            StatusPendaftaranEnum::BerkasBelumLengkap->value,
            StatusPendaftaranEnum::Diajukan->value,
            StatusPendaftaranEnum::PerluPerbaikan->value,
            StatusPendaftaranEnum::Diterima->value,
        ]);
    }

    public function scopeDikelolaOleh(Builder $query, User $user): Builder
    {
        return $query->where(function ($q) use ($user) {
            $q->where(function ($mandiri) use ($user) {
                $mandiri->where('user_id', $user->id)
                    ->whereNull('kelompok_magang_id')
                    ->where(fn ($tipe) => $tipe->where('tipe', '!=', 'kelompok')->orWhereNull('tipe'));
            })->orWhereHas('kelompokMagang', fn ($kelompok) => $kelompok->where('ketua_user_id', $user->id));
        });
    }

    public function scopeStatusKelompokUntuk(Builder $query, User $user): Builder
    {
        return $query->whereHas('kelompokMagang', function ($q) use ($user) {
            $q->where(fn ($ketua) => $ketua->where('ketua_user_id', '!=', $user->id)->orWhereNull('ketua_user_id'))
                ->whereHas('anggota', fn ($anggota) => $anggota->where('user_id', $user->id));
        });
    }
}
