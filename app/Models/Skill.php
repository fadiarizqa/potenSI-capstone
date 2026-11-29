<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['jenis', 'nama', 'urutan'])]
class Skill extends Model
{
    public const HARD = 'hard';

    public const SOFT = 'soft';

    /**
     * @param  Builder<Skill>  $query
     */
    public function scopeJenis(Builder $query, string $jenis): void
    {
        $query->where('jenis', $jenis)->orderBy('urutan');
    }
}
