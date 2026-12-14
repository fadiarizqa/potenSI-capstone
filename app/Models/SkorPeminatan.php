<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SkorPeminatan extends Model
{
    protected $table = 'skor_peminatan';

    protected $primaryKey = null;

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['skor' => 'float', 'rata_rata_v' => 'float', 'peringkat' => 'integer'];
    }

    public function peminatan(): BelongsTo
    {
        return $this->belongsTo(Peminatan::class, 'kode_peminatan', 'kode_peminatan');
    }
}
