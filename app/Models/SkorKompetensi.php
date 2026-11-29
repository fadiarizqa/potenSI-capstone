<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** class SkorKompetensi: S_k (0–1) satu kompetensi di satu profil talenta. PK gabungan: hanya insert/delete. */
class SkorKompetensi extends Model
{
    protected $table = 'skor_kompetensi';

    protected $primaryKey = null;

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['skor' => 'float'];
    }

    /** @return BelongsTo<Kompetensi, $this> */
    public function kompetensi(): BelongsTo
    {
        return $this->belongsTo(Kompetensi::class, 'kode_kompetensi', 'kode_kompetensi');
    }

    /** gap_k = w_k · (1 − S_k) */
    public function calculateGap(float $bobot): float
    {
        return $bobot * (1 - $this->skor);
    }
}
