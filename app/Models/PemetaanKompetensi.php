<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PemetaanKompetensi extends Model
{
    protected $table = 'pemetaan_kompetensi';

    protected $primaryKey = null;

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['bobot' => 'float'];
    }

    public function kompetensi(): BelongsTo
    {
        return $this->belongsTo(Kompetensi::class, 'kode_kompetensi', 'kode_kompetensi');
    }
}
