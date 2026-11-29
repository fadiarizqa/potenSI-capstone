<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** class MataKuliah. kode_mk = kode resmi Kurikulum 2024. */
class MataKuliah extends Model
{
    protected $table = 'mata_kuliah';

    protected $primaryKey = 'kode_mk';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['sks' => 'integer', 'semester' => 'integer'];
    }

    /** @return BelongsTo<Peminatan, $this> */
    public function peminatan(): BelongsTo
    {
        return $this->belongsTo(Peminatan::class, 'kode_peminatan', 'kode_peminatan');
    }

    /** @return HasMany<PemetaanKompetensi, $this> */
    public function pemetaanKompetensi(): HasMany
    {
        return $this->hasMany(PemetaanKompetensi::class, 'kode_mk', 'kode_mk');
    }

    /** MK belum bisa diambil kalau semesternya di atas semester mahasiswa (semester NULL = selalu bisa). */
    public function sudahBisaDiambil(int $semesterMahasiswa): bool
    {
        return $this->semester === null || $this->semester <= $semesterMahasiswa;
    }
}
