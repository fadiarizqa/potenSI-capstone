<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RubrikSkorKegiatan extends Model
{
    protected $table = 'kategori_kegiatan_skor';

    protected $primaryKey = null;

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['skor' => 'integer'];
    }
}
