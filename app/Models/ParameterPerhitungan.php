<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ParameterPerhitungan extends Model
{
    protected $table = 'parameter_perhitungan';

    protected $primaryKey = 'id_parameter';

    public $timestamps = false;

    protected $fillable = ['beta', 'ambang_kelayakan', 'is_active', 'keterangan'];

    protected function casts(): array
    {
        return ['beta' => 'float', 'ambang_kelayakan' => 'float', 'is_active' => 'boolean'];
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
