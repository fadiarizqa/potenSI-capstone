<?php

namespace App\Models;

use App\Enums\JenisKompetensi;
use App\Enums\StatusPengajuan;
use App\Support\Perhitungan;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * class ProfilTalenta: hasil perhitungan satu pengajuan TERVERIFIKASI (0..1 per pengajuan).
 * Rumus ada di App\Support\Perhitungan; class ini mengambil data dan menyimpan hasilnya.
 */
class ProfilTalenta extends Model
{
    protected $table = 'profil_talenta';

    protected $primaryKey = 'id_profil';

    const UPDATED_AT = null;

    protected $fillable = ['id_pengajuan', 'id_parameter'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    /** @return BelongsTo<PengajuanProfil, $this> */
    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanProfil::class, 'id_pengajuan', 'id_pengajuan');
    }

    /** @return BelongsTo<ParameterPerhitungan, $this> */
    public function parameter(): BelongsTo
    {
        return $this->belongsTo(ParameterPerhitungan::class, 'id_parameter', 'id_parameter');
    }

    /** @return HasMany<SkorKompetensi, $this> */
    public function skorKompetensi(): HasMany
    {
        return $this->hasMany(SkorKompetensi::class, 'id_profil', 'id_profil');
    }

    /** @return HasMany<HasilKecocokan, $this> */
    public function hasilKecocokan(): HasMany
    {
        return $this->hasMany(HasilKecocokan::class, 'id_profil', 'id_profil')->orderBy('peringkat');
    }

    /**
     * Hitung (atau hitung ulang) profil talenta dari pengajuan TERVERIFIKASI,
     * memakai parameter_perhitungan yang aktif saat ini.
     */
    public static function calculate(PengajuanProfil $pengajuan): self
    {
        if ($pengajuan->status !== StatusPengajuan::Terverifikasi) {
            throw new DomainException('Profil talenta hanya dihitung untuk pengajuan TERVERIFIKASI.');
        }

        return DB::transaction(function () use ($pengajuan) {
            $parameter = ParameterPerhitungan::aktif();

            $pengajuan->profilTalenta()->delete();
            $profil = $pengajuan->profilTalenta()->create(['id_parameter' => $parameter->id_parameter]);

            $skor = $profil->calculateCompetencyScores($pengajuan);
            $profil->rankJobProfiles($skor, $parameter);

            return $profil->fresh();
        });
    }

    /**
     * S_k untuk semua kompetensi master data, disimpan ke skor_kompetensi.
     *
     * @return array<string, float> kode_kompetensi => S_k (belum dibulatkan)
     */
    public function calculateCompetencyScores(PengajuanProfil $pengajuan): array
    {
        $kegiatan = $pengajuan->kegiatan()->with('kompetensi:kode_kompetensi')->get()->map(fn (KegiatanNonAkademik $k) => [
            'kode_kategori' => $k->kode_kategori,
            'skor' => $k->skor,
            'kompetensi' => $k->kompetensi->pluck('kode_kompetensi')->all(),
        ]);

        $nk = Perhitungan::skorKegiatan(
            $kegiatan,
            KategoriKegiatan::pluck('batas_per_kompetensi', 'kode_kategori')->map(fn ($b) => (int) $b)->all(),
            (int) config('bobot_potensi.pembagi_skor_kegiatan'),
        );

        $pemetaan = [];
        foreach (PemetaanKompetensi::all() as $p) {
            $pemetaan[$p->kode_mk][$p->kode_kompetensi] = $p->bobot;
        }

        $smk = Perhitungan::skorMataKuliah(
            $pengajuan->nilaiMataKuliah()->get()->map(fn (NilaiMataKuliah $n) => [
                'kode_mk' => $n->kode_mk, 'nilai_angka' => $n->nilai_angka,
                'indeks' => $n->indeks, 'sudah_diambil' => (bool) $n->sudah_diambil,
            ]),
            $pemetaan,
            config('bobot_potensi.konversi_indeks'),
        );

        $skor = Perhitungan::skorKompetensi(
            $nk, $smk, Kompetensi::pluck('kode_kompetensi')->all(), (float) config('bobot_potensi.porsi_akademik'),
        );

        $this->skorKompetensi()->delete();
        SkorKompetensi::insert(collect($skor)->map(fn (float $s, string $kode) => [
            'id_profil' => $this->id_profil,
            'kode_kompetensi' => $kode,
            'skor' => round($s, Perhitungan::DESIMAL),
        ])->values()->all());

        return $skor;
    }

    /**
     * V_hard, V_soft, V, kompetensi terpenuhi, dan peringkat semua job role → hasil_kecocokan.
     *
     * @param  array<string, float>  $skor
     */
    public function rankJobProfiles(array $skor, ParameterPerhitungan $parameter): void
    {
        $hasil = Perhitungan::kecocokan(
            $skor, self::frekuensiJobRole(), $parameter->beta, $parameter->ambang_kelayakan,
            (float) config('bobot_potensi.ambang_terpenuhi'),
        );

        $this->hasilKecocokan()->delete();
        HasilKecocokan::insert(collect($hasil)->map(fn (array $h, int $idJob) => [
            'id_profil' => $this->id_profil,
            'id_job_profile' => $idJob,
            'nilai_hard' => round($h['nilai_hard'], Perhitungan::DESIMAL),
            'nilai_soft' => round($h['nilai_soft'], Perhitungan::DESIMAL),
            'nilai_preferensi' => round($h['nilai_preferensi'], Perhitungan::DESIMAL),
            'peringkat' => $h['peringkat'],
            'kompetensi_terpenuhi' => $h['kompetensi_terpenuhi'],
            'total_kompetensi' => $h['total_kompetensi'],
        ])->values()->all());
    }

    /** @return Collection<int, SkorKompetensi> */
    public function getCompetencyScores(JenisKompetensi $jenis): Collection
    {
        return $this->skorKompetensi()->with('kompetensi')
            ->whereHas('kompetensi', fn ($q) => $q->where('jenis', $jenis))
            ->orderByDesc('skor')->get();
    }

    /** @return Collection<int, HasilKecocokan> */
    public function getJobMatches(): Collection
    {
        return $this->hasilKecocokan()->with('jobProfile')->get();
    }

    public function getTopJobProfile(): ?HasilKecocokan
    {
        return $this->hasilKecocokan()->with('jobProfile')->where('peringkat', 1)->first();
    }

    /** Rata-rata V per peminatan. @return array<string, float> kode_peminatan => skor */
    public function calculateMajorFitScores(): array
    {
        return Perhitungan::skorPeminatan(
            $this->hasilKecocokan()->pluck('nilai_preferensi', 'id_job_profile')->map(fn ($v) => (float) $v)->all(),
            JobProfile::pluck('kode_peminatan', 'id_job_profile')->all(),
        );
    }

    /**
     * Frekuensi F semua job role dari tabel job_role_kompetensi.
     *
     * @return array<int, array<string, array<string, int>>> id_job_profile => [jenis => [kode => F]]
     */
    public static function frekuensiJobRole(): array
    {
        $hasil = [];
        $baris = DB::table('job_role_kompetensi')
            ->join('kompetensi', 'kompetensi.kode_kompetensi', '=', 'job_role_kompetensi.kode_kompetensi')
            ->orderBy('job_role_kompetensi.id_job_profile')
            ->get(['job_role_kompetensi.id_job_profile', 'job_role_kompetensi.kode_kompetensi', 'job_role_kompetensi.frekuensi', 'kompetensi.jenis']);

        foreach ($baris as $b) {
            $hasil[(int) $b->id_job_profile][$b->jenis][$b->kode_kompetensi] = (int) $b->frekuensi;
        }

        return $hasil;
    }
}
