<?php

namespace App\Models;

use App\Enums\JenisDokumen;
use App\Enums\StatusPengajuan;
use DomainException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

#[Fillable(['id_user', 'nomor_pengajuan', 'kode_peminatan', 'id_job_profile', 'tanggal_pengajuan', 'status', 'catatan_prodi', 'tanggal_verifikasi'])]
class PengajuanProfil extends Model
{
    protected $table = 'pengajuan_profil';

    protected $primaryKey = 'id_pengajuan';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'nomor_pengajuan' => 'integer',
            'status' => StatusPengajuan::class,
            'tanggal_pengajuan' => 'datetime',
            'tanggal_verifikasi' => 'datetime',
        ];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class, 'id_user', 'id_user');
    }

    public function peminatan(): BelongsTo
    {
        return $this->belongsTo(Peminatan::class, 'kode_peminatan', 'kode_peminatan');
    }

    public function jobProfile(): BelongsTo
    {
        return $this->belongsTo(JobProfile::class, 'id_job_profile', 'id_job_profile');
    }

    public function nilaiMataKuliah(): HasMany
    {
        return $this->hasMany(NilaiMataKuliah::class, 'id_pengajuan', 'id_pengajuan');
    }

    public function kegiatan(): HasMany
    {
        return $this->hasMany(KegiatanNonAkademik::class, 'id_pengajuan', 'id_pengajuan')->orderBy('id_kegiatan');
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(Dokumen::class, 'id_pengajuan', 'id_pengajuan');
    }

    public function profilTalenta(): HasOne
    {
        return $this->hasOne(ProfilTalenta::class, 'id_pengajuan', 'id_pengajuan');
    }

    public function kecocokanDipilih(): ?HasilKecocokan
    {
        return $this->profilTalenta?->hasilKecocokan->firstWhere('id_job_profile', $this->id_job_profile);
    }

    public function masihMenunggu(): bool
    {
        return $this->status === StatusPengajuan::Menunggu;
    }

    public function countCourses(): int
    {
        return $this->nilaiMataKuliah()->where('sudah_diambil', true)->count();
    }

    public function countActivities(): int
    {
        return $this->kegiatan()->count();
    }

    public function getDocuments(JenisDokumen $jenis): Collection
    {
        return $this->dokumen()->where('jenis_dokumen', $jenis)->get();
    }

    public function khs(): ?Dokumen
    {
        return $this->dokumen()->where('jenis_dokumen', JenisDokumen::Khs)->first();
    }

    public function approve(User $admin): void
    {
        $this->pastikanDiputuskanOleh($admin);

        DB::transaction(function () {
            $this->update(['status' => StatusPengajuan::Terverifikasi, 'catatan_prodi' => null, 'tanggal_verifikasi' => now()]);
            ProfilTalenta::calculate($this);
        });
    }

    public function reject(User $admin, string $catatan): void
    {
        $this->pastikanDiputuskanOleh($admin);

        if (trim($catatan) === '') {
            throw new DomainException('Catatan prodi wajib diisi saat menolak pengajuan.');
        }

        $this->update(['status' => StatusPengajuan::Ditolak, 'catatan_prodi' => $catatan, 'tanggal_verifikasi' => now()]);
    }

    public function resubmit(): void
    {
        if ($this->status !== StatusPengajuan::Ditolak) {
            throw new DomainException('Hanya pengajuan yang ditolak yang bisa diajukan ulang.');
        }

        $this->update([
            'status' => StatusPengajuan::Menunggu,
            'catatan_prodi' => null,
            'tanggal_verifikasi' => null,
            'tanggal_pengajuan' => now(),
        ]);
    }

    private function pastikanDiputuskanOleh(User $admin): void
    {
        if (! $admin->isAdminProdi()) {
            throw new DomainException('Hanya admin prodi yang bisa memverifikasi pengajuan.');
        }

        if (! $this->masihMenunggu()) {
            throw new DomainException("Pengajuan ini sudah {$this->status->label()}, jadi tidak bisa diubah lagi.");
        }
    }
}
