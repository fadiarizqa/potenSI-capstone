<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

#[Fillable(['name', 'role', 'nim', 'username', 'email', 'phone', 'angkatan', 'kelas', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'angkatan' => 'integer',
        ];
    }

    /**
     * @return HasOne<DataAkademik, $this>
     */
    public function dataAkademik(): HasOne
    {
        return $this->hasOne(DataAkademik::class);
    }

    /**
     * @return HasMany<NilaiMataKuliah, $this>
     */
    public function nilaiMataKuliah(): HasMany
    {
        return $this->hasMany(NilaiMataKuliah::class);
    }

    /**
     * @return HasMany<Pengajuan, $this>
     */
    public function pengajuan(): HasMany
    {
        return $this->hasMany(Pengajuan::class)->orderByDesc('nomor');
    }

    public function isMahasiswa(): bool
    {
        return $this->role === Role::Mahasiswa;
    }

    public function isProdi(): bool
    {
        return $this->role === Role::Prodi;
    }

    /**
     * Identifier shown under the user's name in the top bar.
     */
    public function identifier(): string
    {
        if (! $this->isMahasiswa()) {
            return $this->role->label();
        }

        // Figma: "1202220000 · EISD" — peminatan dari pengajuan terakhir (kalau sudah ada).
        $kode = $this->pengajuan()->with('peminatan')->first()?->peminatan->kode;

        return $kode ? "{$this->nim} · {$kode}" : (string) $this->nim;
    }

    /**
     * Two-letter initials for the avatar, e.g. "Mellafesa Rofida" -> "MR".
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->filter()
            ->take(2)
            ->map(fn (string $word) => Str::upper(Str::substr($word, 0, 1)))
            ->implode('');
    }
}
