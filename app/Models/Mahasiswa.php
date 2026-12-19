<?php

namespace App\Models;

use App\Enums\StatusPengajuan;
use App\Support\Semester;
use DomainException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;

#[Fillable(['id_user', 'nim', 'nama_lengkap', 'email', 'no_telepon', 'angkatan', 'kelas', 'foto_profil', 'ipk', 'jumlah_sks',
    'status_akademik', 'catatan_akademik', 'tanggal_pengajuan_akademik', 'tanggal_verifikasi_akademik'])]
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
            'status_akademik' => StatusPengajuan::class,
            'tanggal_pengajuan_akademik' => 'datetime',
            'tanggal_verifikasi_akademik' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function pengajuan(): HasMany
    {
        return $this->hasMany(PengajuanProfil::class, 'id_user', 'id_user')->orderByDesc('nomor_pengajuan');
    }

    public function nilaiRegistrasi(): HasMany
    {
        return $this->hasMany(NilaiRegistrasi::class, 'id_user', 'id_user');
    }

    public function khsRegistrasi(): HasOne
    {
        return $this->hasOne(DokumenRegistrasi::class, 'id_user', 'id_user');
    }

    public function hasPendingSubmission(): bool
    {
        return $this->pengajuan()->where('status', StatusPengajuan::Menunggu)->exists();
    }

    public function canSubmit(): bool
    {
        return ! $this->pengajuan()->whereIn('status', [StatusPengajuan::Menunggu, StatusPengajuan::Ditolak])->exists();
    }

    /** Pengajuan ditolak terbaru yang perlu diperbaiki (revisi M4). */
    public function pengajuanDitolak(): ?PengajuanProfil
    {
        return $this->pengajuan()->where('status', StatusPengajuan::Ditolak)->first();
    }

    public function pengajuanPenghalang(): ?PengajuanProfil
    {
        return $this->pengajuan()->whereIn('status', [StatusPengajuan::Menunggu, StatusPengajuan::Ditolak])->first();
    }

    public function viewApprovedHistory(): Collection
    {
        return $this->pengajuan()->where('status', StatusPengajuan::Terverifikasi)->get();
    }

    public function countApprovedSubmission(): int
    {
        return $this->pengajuan()->where('status', StatusPengajuan::Terverifikasi)->count();
    }

    public function pengajuanAktif(): ?PengajuanProfil
    {
        return $this->pengajuan()->where('status', StatusPengajuan::Terverifikasi)->first();
    }

    /*
     * Verifikasi data akademik (catatan persiapan UAT no. 2 & 3). Data akademik = indeks MK, SKS, dan KHS
     * di nilai_registrasi / dokumen_registrasi. Pengajuan profil karier baru boleh dibuat atau
     * diajukan ulang kalau data akademik terbarunya sudah disetujui Prodi.
     */

    public function akademikTerverifikasi(): bool
    {
        return $this->status_akademik === StatusPengajuan::Terverifikasi;
    }

    public function akademikMenunggu(): bool
    {
        return $this->status_akademik === StatusPengajuan::Menunggu;
    }

    /** Dipanggil setiap kali mahasiswa mengisi atau memperbarui data akademik. */
    public function ajukanAkademik(): void
    {
        $this->update([
            'status_akademik' => StatusPengajuan::Menunggu,
            'catatan_akademik' => null,
            'tanggal_pengajuan_akademik' => now(),
            'tanggal_verifikasi_akademik' => null,
        ]);
    }

    public function setujuiAkademik(User $admin): void
    {
        $this->pastikanBisaDiverifikasi($admin);

        $this->update([
            'status_akademik' => StatusPengajuan::Terverifikasi,
            'catatan_akademik' => null,
            'tanggal_verifikasi_akademik' => now(),
        ]);
    }

    public function tolakAkademik(User $admin, string $catatan): void
    {
        $this->pastikanBisaDiverifikasi($admin);

        if (trim($catatan) === '') {
            throw new DomainException('Catatan prodi wajib diisi saat menolak data akademik.');
        }

        $this->update([
            'status_akademik' => StatusPengajuan::Ditolak,
            'catatan_akademik' => $catatan,
            'tanggal_verifikasi_akademik' => now(),
        ]);
    }

    /**
     * Pengingat berkala: data akademik terakhir disetujui pada semester yang lebih awal
     * dari semester berjalan, jadi kemungkinan ada indeks baru yang belum dimasukkan.
     */
    public function perluPerbaruiAkademik(): bool
    {
        if (! $this->akademikTerverifikasi() || ! $this->angkatan || ! $this->tanggal_verifikasi_akademik) {
            return false;
        }

        return Semester::berjalan($this->angkatan, $this->tanggal_verifikasi_akademik) < Semester::berjalan($this->angkatan);
    }

    private function pastikanBisaDiverifikasi(User $admin): void
    {
        if (! $admin->isAdminProdi()) {
            throw new DomainException('Hanya admin prodi yang bisa memverifikasi data akademik.');
        }

        if (! $this->akademikMenunggu()) {
            throw new DomainException("Data akademik ini sudah {$this->status_akademik->label()}, jadi tidak bisa diubah lagi.");
        }
    }

    /** URL foto profil (lewat route karena file disimpan di disk privat), atau null kalau belum ada. */
    public function fotoUrl(): ?string
    {
        return $this->foto_profil ? route('foto-profil', ['mahasiswa' => $this->id_user, 'v' => crc32($this->foto_profil)]) : null;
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
