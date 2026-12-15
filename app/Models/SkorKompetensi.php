<?php

namespace App\Models;

use App\Support\Perhitungan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SkorKompetensi extends Model
{
    protected $table = 'skor_kompetensi';

    protected $primaryKey = null;

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['skor' => 'float', 'skor_akademik' => 'float', 'skor_kegiatan' => 'float'];
    }

    public function labelStatus(): string
    {
        return match ($this->status) {
            Perhitungan::KUAT => 'Kuat',
            Perhitungan::TERPENUHI => 'Terpenuhi',
            default => 'Belum',
        };
    }

    public function kompetensi(): BelongsTo
    {
        return $this->belongsTo(Kompetensi::class, 'kode_kompetensi', 'kode_kompetensi');
    }

    public function calculateGap(float $bobot): float
    {
        return $bobot * (1 - $this->skor);
    }
}
