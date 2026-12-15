<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Lowongan acuan bobot job role (Master Data v1.3 bagian 10). */
class LowonganReferensi extends Model
{
    protected $table = 'lowongan_referensi';

    protected $primaryKey = 'id_lowongan';

    public $timestamps = false;

    protected function casts(): array
    {
        return ['tanggal_diambil' => 'date'];
    }

    public function jobProfile(): BelongsTo
    {
        return $this->belongsTo(JobProfile::class, 'id_job_profile', 'id_job_profile');
    }

    public function kompetensi(): BelongsToMany
    {
        return $this->belongsToMany(Kompetensi::class, 'lowongan_kompetensi', 'id_lowongan', 'kode_kompetensi')->withPivot('nilai_sifat');
    }
}
