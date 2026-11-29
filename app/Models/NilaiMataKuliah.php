<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['id_pengajuan', 'kode_mk', 'nilai_angka', 'indeks', 'sudah_diambil'])]
class NilaiMataKuliah extends Model
{
    protected $table = 'nilai_mata_kuliah';

    protected $primaryKey = null;

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['nilai_angka' => 'integer', 'sudah_diambil' => 'boolean'];
    }

    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class, 'kode_mk', 'kode_mk');
    }
}
