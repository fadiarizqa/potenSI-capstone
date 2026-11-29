<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Draft KHS terakhir mahasiswa (di luar ERD). Disalin ke dokumen (KHS) setiap pengajuan. */
#[Fillable(['id_user', 'nama_file', 'path_file', 'ukuran_file', 'tipe_file', 'tanggal_unggah'])]
class DokumenRegistrasi extends Model
{
    protected $table = 'dokumen_registrasi';

    protected $primaryKey = 'id_user';

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['ukuran_file' => 'float', 'tanggal_unggah' => 'datetime'];
    }

    public function ukuranLabel(): string
    {
        return Dokumen::formatUkuran($this->ukuran_file);
    }
}
