<?php

namespace App\Models;

use App\Enums\StatusPengajuan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;

/**
 * class Mahasiswa (turunan User). Tabel mahasiswa, PK = FK id_user.
 */
#[Fillable(['id_user', 'nim', 'nama_lengkap', 'email', 'no_telepon', 'angkatan', 'kelas', 'ipk', 'jumlah_sks'])]
class Mahasiswa extends Model
{
    protected $table = 'mahasiswa';

    protected $primaryKey = 'id_user';

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'angkatan' => 'integer',
            'ipk' => 'decimal:2',
            'jumlah_sks' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    /** Semua pengajuan, terbaru (nomor terbesar) lebih dulu. @return HasMany<PengajuanProfil, $this> */
    public function pengajuan(): HasMany
    {
        return $this->hasMany(PengajuanProfil::class, 'id_user', 'id_user')->orderByDesc('nomor_pengajuan');
    }

    /** Data akademik terakhir dari registrasi/resubmit (tabel draft, di luar ERD). @return HasMany<NilaiRegistrasi, $this> */
    public function nilaiRegistrasi(): HasMany
    {
        return $this->hasMany(NilaiRegistrasi::class, 'id_user', 'id_user');
    }

    /** @return HasOne<DokumenRegistrasi, $this> */
    public function khsRegistrasi(): HasOne
    {
        return $this->hasOne(DokumenRegistrasi::class, 'id_user', 'id_user');
    }

    /** Ada pengajuan yang masih MENUNGGU_VERIFIKASI. */
    public function hasPendingSubmission(): bool
    {
        return $this->pengajuan()->where('status', StatusPengajuan::Menunggu)->exists();
    }

    /**
     * Boleh membuat pengajuan baru hanya jika TIDAK punya pengajuan berstatus
     * MENUNGGU_VERIFIKASI atau DITOLAK (pengajuan ditolak harus di-resubmit).
     */
    public function canSubmit(): bool
    {
        return ! $this->pengajuan()->whereIn('status', [StatusPengajuan::Menunggu, StatusPengajuan::Ditolak])->exists();
    }

    /** Pengajuan yang menghalangi pengajuan baru (menunggu atau ditolak), kalau ada. */
    public function pengajuanPenghalang(): ?PengajuanProfil
    {
        return $this->pengajuan()->whereIn('status', [StatusPengajuan::Menunggu, StatusPengajuan::Ditolak])->first();
    }

    /** @return Collection<int, PengajuanProfil> */
    public function viewApprovedHistory(): Collection
    {
        return $this->pengajuan()->where('status', StatusPengajuan::Terverifikasi)->get();
    }

    public function countApprovedSubmission(): int
    {
        return $this->pengajuan()->where('status', StatusPengajuan::Terverifikasi)->count();
    }

    /** Profil aktif = pengajuan TERVERIFIKASI terbaru. */
    public function pengajuanAktif(): ?PengajuanProfil
    {
        return $this->pengajuan()->where('status', StatusPengajuan::Terverifikasi)->first();
    }

    public function nomorPengajuanBerikutnya(): int
    {
        return (int) $this->pengajuan()->max('nomor_pengajuan') + 1;
    }

    public function initials(): string
    {
        return self::inisial($this->nama_lengkap);
    }

    public static function inisial(string $nama): string
    {
        return User::inisialDari($nama);
    }
}
