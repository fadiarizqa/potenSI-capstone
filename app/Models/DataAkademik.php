<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'ipk', 'sks_diambil', 'khs_path', 'khs_nama_file', 'khs_ukuran'])]
class DataAkademik extends Model
{
    protected $table = 'data_akademik';

    protected function casts(): array
    {
        return [
            'ipk' => 'decimal:2',
            'sks_diambil' => 'integer',
            'khs_ukuran' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
