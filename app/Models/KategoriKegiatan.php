<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriKegiatan extends Model
{
    protected $table = 'kategori_kegiatan';

    protected $primaryKey = 'kode_kategori';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['urutan' => 'integer', 'skor_maks' => 'integer', 'batas_per_kompetensi' => 'integer'];
    }

    public function rubrik(): HasMany
    {
        return $this->hasMany(RubrikSkorKegiatan::class, 'kode_kategori', 'kode_kategori')->orderByDesc('skor');
    }

    public function getRubrik(): Collection
    {
        return $this->rubrik;
    }

    public static function terurut(): Collection
    {
        return static::with('rubrik')->orderBy('urutan')->get();
    }
}
