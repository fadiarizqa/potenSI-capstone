<?php

namespace App\Models;

use App\Enums\JenisDokumen;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;

/**
 * class Dokumen. KHS (id_kegiatan NULL) atau BUKTI_KEGIATAN (tepat satu per kegiatan).
 * ukuran_file disimpan dalam KB; batasnya config('potensi.dokumen_maks_kb').
 */
#[Fillable(['id_pengajuan', 'id_kegiatan', 'jenis_dokumen', 'nama_file', 'path_file', 'ukuran_file', 'tipe_file', 'tanggal_unggah'])]
class Dokumen extends Model
{
    protected $table = 'dokumen';

    protected $primaryKey = 'id_dokumen';

    public $timestamps = false;

    protected function casts(): array
    {
        return ['jenis_dokumen' => JenisDokumen::class, 'ukuran_file' => 'float', 'tanggal_unggah' => 'datetime'];
    }

    /** @return BelongsTo<PengajuanProfil, $this> */
    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanProfil::class, 'id_pengajuan', 'id_pengajuan');
    }

    /** Simpan file ke storage privat dan kembalikan kolom dokumen (tanpa id). @return array<string, mixed> */
    public static function upload(UploadedFile $file, string $folder): array
    {
        return [
            'nama_file' => mb_substr($file->getClientOriginalName(), 0, 255),
            'path_file' => $file->store($folder, 'local'),
            'ukuran_file' => round($file->getSize() / 1024, 2),
            'tipe_file' => mb_substr(strtolower($file->getClientOriginalExtension() ?: 'pdf'), 0, 10),
            'tanggal_unggah' => now(),
        ];
    }

    public function validateSize(): bool
    {
        return $this->ukuran_file <= (float) config('potensi.dokumen_maks_kb');
    }

    public function ukuranLabel(): string
    {
        return self::formatUkuran($this->ukuran_file);
    }

    /** "1,1 MB" / "820 KB" dari ukuran dalam KB (tanpa ekstensi intl, yang sering tidak ada di XAMPP). */
    public static function formatUkuran(float $kb): string
    {
        return $kb >= 1024
            ? number_format($kb / 1024, 1, ',', '.').' MB'
            : max(1, (int) round($kb)).' KB';
    }
}
