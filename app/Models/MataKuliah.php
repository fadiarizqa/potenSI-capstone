<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['peminatan_id', 'kode', 'nama', 'sks', 'semester', 'urutan'])]
class MataKuliah extends Model
{
    protected $table = 'mata_kuliah';

    protected function casts(): array
    {
        return [
            'sks' => 'integer',
            'semester' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Peminatan, $this>
     */
    public function peminatan(): BelongsTo
    {
        return $this->belongsTo(Peminatan::class);
    }

    /**
     * Mata kuliah dianggap belum bisa diambil kalau semesternya
     * lebih tinggi dari semester mahasiswa saat ini.
     */
    public function sudahBisaDiambil(int $semesterMahasiswa): bool
    {
        return $this->semester <= $semesterMahasiswa;
    }
}
