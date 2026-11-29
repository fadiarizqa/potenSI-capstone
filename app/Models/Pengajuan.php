<?php

namespace App\Models;

use App\Enums\StatusPengajuan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'nomor', 'peminatan_id', 'job_profile_id', 'status', 'catatan_prodi', 'diverifikasi_at', 'diverifikasi_oleh'])]
class Pengajuan extends Model
{
    protected $table = 'pengajuan';

    protected function casts(): array
    {
        return [
            'status' => StatusPengajuan::class,
            'diverifikasi_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Peminatan, $this>
     */
    public function peminatan(): BelongsTo
    {
        return $this->belongsTo(Peminatan::class);
    }

    /**
     * @return BelongsTo<JobProfile, $this>
     */
    public function jobProfile(): BelongsTo
    {
        return $this->belongsTo(JobProfile::class);
    }

    /**
     * @return HasMany<Kegiatan, $this>
     */
    public function kegiatan(): HasMany
    {
        return $this->hasMany(Kegiatan::class)->orderBy('urutan');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function masihMenunggu(): bool
    {
        return $this->status === StatusPengajuan::Menunggu;
    }
}
