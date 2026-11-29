<?php

namespace App\Models;

use App\Enums\JenisKompetensi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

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

    public function scopeJenis(Builder $query, JenisKompetensi $jenis): void
    {
        $query->where('jenis', $jenis)->orderBy('nama_kompetensi');
    }

    public function namaRingkas(): string
    {
        return trim(preg_replace('/\s*\(.*\)$/', '', $this->nama_kompetensi));
    }
}
