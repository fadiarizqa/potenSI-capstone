<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;

#[Fillable(['username', 'password_hash', 'role'])]
#[Hidden(['password_hash'])]
class User extends Authenticatable
{
    protected $primaryKey = 'id_user';

    protected $authPasswordName = 'password_hash';

    protected $rememberTokenName = '';

    protected function casts(): array
    {
        return [
            'password_hash' => 'hashed',
            'role' => Role::class,
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function mahasiswa(): HasOne
    {
        return $this->hasOne(Mahasiswa::class, 'id_user', 'id_user');
    }

    public function isMahasiswa(): bool
    {
        return $this->role === Role::Mahasiswa;
    }

    public function isAdminProdi(): bool
    {
        return $this->role === Role::AdminProdi;
    }

    public function getNameAttribute(): string
    {
        return $this->isMahasiswa() ? (string) $this->mahasiswa?->nama_lengkap : $this->username;
    }

    public function identifier(): string
    {
        if (! $this->isMahasiswa()) {
            return $this->role->label();
        }

        $kode = $this->mahasiswa?->pengajuan()->first()?->kode_peminatan;

        return $kode ? "{$this->username} · {$kode}" : $this->username;
    }

    public function initials(): string
    {
        return Mahasiswa::inisial($this->name);
    }

    public static function inisialDari(string $nama): string
    {
        return Str::of($nama)->explode(' ')->filter()->take(2)
            ->map(fn (string $kata) => Str::upper(Str::substr($kata, 0, 1)))->implode('');
    }
}
