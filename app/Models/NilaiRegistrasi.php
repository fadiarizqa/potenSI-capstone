<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Draft nilai MK terakhir mahasiswa (di luar ERD). PK gabungan (id_user, kode_mk): hanya insert/delete. */
#[Fillable(['id_user', 'kode_mk', 'nilai_angka', 'indeks', 'sudah_diambil'])]
class NilaiRegistrasi extends Model
{
    protected $table = 'nilai_registrasi';

    protected $primaryKey = null;

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['nilai_angka' => 'integer', 'sudah_diambil' => 'boolean'];
    }

    /** @return BelongsTo<MataKuliah, $this> */
    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class, 'kode_mk', 'kode_mk');
    }
}
