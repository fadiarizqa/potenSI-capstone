<?php

namespace App\Models;

use App\Support\Perhitungan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ParameterPerhitungan extends Model
{
    protected $table = 'parameter_perhitungan';

    protected $primaryKey = 'id_parameter';

    public $timestamps = false;

    protected $fillable = [
        'alpha', 'beta', 'ambang_kelayakan', 'ambang_kuat', 'ambang_terpenuhi', 'pembagi_t', 'f_tag_pendukung',
        'is_active', 'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'alpha' => 'float', 'beta' => 'float', 'ambang_kelayakan' => 'float', 'ambang_kuat' => 'float',
            'ambang_terpenuhi' => 'float', 'pembagi_t' => 'integer', 'f_tag_pendukung' => 'float',
            'is_active' => 'boolean', 'created_at' => 'datetime',
        ];
    }

    /** f_tag per peran tag: utama selalu 1,0 (Master Data v1.3 bagian 4.4). */
    public function fTag(): array
    {
        return [Perhitungan::UTAMA => 1.0, Perhitungan::PENDUKUNG => $this->f_tag_pendukung];
    }

    public static function aktif(): self
    {
        $aktif = static::where('is_active', true)->get();

        if ($aktif->count() !== 1) {
            throw new RuntimeException("Harus ada tepat satu parameter_perhitungan yang aktif (sekarang: {$aktif->count()}).");
        }

        return $aktif->first();
    }

    public function aktifkan(): void
    {
        DB::transaction(function () {
            static::query()->update(['is_active' => false]);
            static::query()->whereKey($this->getKey())->update(['is_active' => true]);
        });
        $this->is_active = true;
        $this->syncOriginalAttribute('is_active');
    }
}
