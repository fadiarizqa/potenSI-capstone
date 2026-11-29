<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kode', 'nama', 'urutan'])]
class Peminatan extends Model
{
    protected $table = 'peminatan';

    /**
     * @return HasMany<MataKuliah, $this>
     */
    public function mataKuliah(): HasMany
    {
        return $this->hasMany(MataKuliah::class)->orderBy('urutan');
    }

    /**
     * @return HasMany<JobProfile, $this>
     */
    public function jobProfiles(): HasMany
    {
        return $this->hasMany(JobProfile::class)->orderBy('urutan');
    }
}
