<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** class Peminatan. Kode peminatan berasal dari master data (EISD, EDM, SAG, EIM, ERP). */
class Peminatan extends Model
{
    protected $table = 'peminatan';

    protected $primaryKey = 'kode_peminatan';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    /** Urutan tampilan peminatan (sama dengan master data). */
    public const URUTAN = ['EISD', 'EDM', 'SAG', 'EIM', 'ERP'];

    /** @return HasMany<MataKuliah, $this> */
    public function mataKuliah(): HasMany
    {
        return $this->hasMany(MataKuliah::class, 'kode_peminatan', 'kode_peminatan')->orderBy('semester')->orderBy('kode_mk');
    }

    /** @return HasMany<JobProfile, $this> */
    public function jobProfiles(): HasMany
    {
        return $this->hasMany(JobProfile::class, 'kode_peminatan', 'kode_peminatan')->orderBy('id_job_profile');
    }

    /** @return Collection<int, MataKuliah> */
    public function getRequiredCourses(): Collection
    {
        return $this->mataKuliah;
    }

    /** @return Collection<int, JobProfile> */
    public function getJobProfiles(): Collection
    {
        return $this->jobProfiles;
    }

    /** Semua peminatan dalam urutan master data. @return Collection<int, Peminatan> */
    public static function terurut(array $with = []): Collection
    {
        return static::with($with)->get()->sortBy(fn (Peminatan $p) => array_search($p->kode_peminatan, self::URUTAN, true))->values();
    }
}
