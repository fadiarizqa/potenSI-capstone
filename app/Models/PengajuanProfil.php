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

/**
 * class PengajuanProfil.
 * Status: MENUNGGU_VERIFIKASI → TERVERIFIKASI (approve) atau DITOLAK (reject).
 * resubmit() hanya dari DITOLAK; nomor pengajuan tetap, status kembali MENUNGGU_VERIFIKASI.
 */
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

    /** @return BelongsTo<Mahasiswa, $this> */
    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class, 'id_user', 'id_user');
    }

    /** @return BelongsTo<Peminatan, $this> */
    public function peminatan(): BelongsTo
    {
        return $this->belongsTo(Peminatan::class, 'kode_peminatan', 'kode_peminatan');
    }

    /** @return BelongsTo<JobProfile, $this> */
    public function jobProfile(): BelongsTo
    {
        return $this->belongsTo(JobProfile::class, 'id_job_profile', 'id_job_profile');
    }

    /** @return HasMany<NilaiMataKuliah, $this> */
    public function nilaiMataKuliah(): HasMany
    {
        return $this->hasMany(NilaiMataKuliah::class, 'id_pengajuan', 'id_pengajuan');
    }

    /** @return HasMany<KegiatanNonAkademik, $this> */
    public function kegiatan(): HasMany
    {
        return $this->hasMany(KegiatanNonAkademik::class, 'id_pengajuan', 'id_pengajuan')->orderBy('id_kegiatan');
    }

    /** @return HasMany<Dokumen, $this> */
    public function dokumen(): HasMany
    {
        return $this->hasMany(Dokumen::class, 'id_pengajuan', 'id_pengajuan');
    }

    /** @return HasOne<ProfilTalenta, $this> */
    public function profilTalenta(): HasOne
    {
        return $this->hasOne(ProfilTalenta::class, 'id_pengajuan', 'id_pengajuan');
    }

    /**
     * Hasil kecocokan job profile yang dipilih di pengajuan ini (ada setelah TERVERIFIKASI).
     * Untuk daftar, eager load 'profilTalenta.hasilKecocokan' supaya tidak N+1.
     */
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

    /** @return Collection<int, Dokumen> */
    public function getDocuments(JenisDokumen $jenis): Collection
    {
        return $this->dokumen()->where('jenis_dokumen', $jenis)->get();
    }

    public function khs(): ?Dokumen
    {
        return $this->dokumen()->where('jenis_dokumen', JenisDokumen::Khs)->first();
    }

    /** Verifikasi oleh admin prodi, lalu hitung profil talenta dari pengajuan ini. */
    public function approve(User $admin): void
    {
        $this->pastikanDiputuskanOleh($admin);

        DB::transaction(function () {
            $this->update(['status' => StatusPengajuan::Terverifikasi, 'catatan_prodi' => null, 'tanggal_verifikasi' => now()]);
            ProfilTalenta::calculate($this);
        });
    }

    /** Tolak dengan catatan (wajib). */
    public function reject(User $admin, string $catatan): void
    {
        $this->pastikanDiputuskanOleh($admin);

        if (trim($catatan) === '') {
            throw new DomainException('Catatan prodi wajib diisi saat menolak pengajuan.');
        }

        $this->update(['status' => StatusPengajuan::Ditolak, 'catatan_prodi' => $catatan, 'tanggal_verifikasi' => now()]);
    }

    /** Ajukan ulang pengajuan yang ditolak. Nomor pengajuan tidak berubah. */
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
