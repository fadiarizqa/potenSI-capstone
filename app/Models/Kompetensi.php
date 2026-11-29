<?php

namespace App\Models;

use App\Enums\JenisKompetensi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** class Kompetensi. Kode HS-* (HARD_SKILL) dan SS-* (SOFT_SKILL) dari master data. */
class Kompetensi extends Model
{
    protected $table = 'kompetensi';

    protected $primaryKey = 'kode_kompetensi';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['jenis' => JenisKompetensi::class];
    }

    /** @param  Builder<Kompetensi>  $query */
    public function scopeJenis(Builder $query, JenisKompetensi $jenis): void
    {
        $query->where('jenis', $jenis)->orderBy('nama_kompetensi');
    }

    /** Nama ringkas untuk label grafik: "Keamanan siber (arsitektur …)" → "Keamanan siber". */
    public function namaRingkas(): string
    {
        return trim(preg_replace('/\s*\(.*\)$/', '', $this->nama_kompetensi));
    }
}
