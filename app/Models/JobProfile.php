<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['peminatan_id', 'nama', 'urutan'])]
class JobProfile extends Model
{
    /**
     * @return BelongsTo<Peminatan, $this>
     */
    public function peminatan(): BelongsTo
    {
        return $this->belongsTo(Peminatan::class);
    }
}
