<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * class KebutuhanKompetensi (tabel job_role_kompetensi). Sumber bobot: frekuensi F.
 * Kolom bobot (4 desimal) hanya untuk tampilan; perhitungan memakai w = F / ΣF.
 */
class KebutuhanKompetensi extends Model
{
    protected $table = 'job_role_kompetensi';

    protected $primaryKey = null;

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['frekuensi' => 'integer', 'bobot' => 'float'];
    }

    /** @return BelongsTo<Kompetensi, $this> */
    public function kompetensi(): BelongsTo
    {
        return $this->belongsTo(Kompetensi::class, 'kode_kompetensi', 'kode_kompetensi');
    }

    /** @return BelongsTo<JobProfile, $this> */
    public function jobProfile(): BelongsTo
    {
        return $this->belongsTo(JobProfile::class, 'id_job_profile', 'id_job_profile');
    }
}
