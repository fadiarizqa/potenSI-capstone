<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobProfile extends Model
{
    protected $table = 'job_profile';

    protected $primaryKey = 'id_job_profile';

    public $timestamps = false;

    public function peminatan(): BelongsTo
    {
        return $this->belongsTo(Peminatan::class, 'kode_peminatan', 'kode_peminatan');
    }

    public function kebutuhanKompetensi(): HasMany
    {
        return $this->hasMany(KebutuhanKompetensi::class, 'id_job_profile', 'id_job_profile');
    }

    public function getRequiredCompetencies(): Collection
    {
        return $this->kebutuhanKompetensi()->with('kompetensi')->get();
    }
}
