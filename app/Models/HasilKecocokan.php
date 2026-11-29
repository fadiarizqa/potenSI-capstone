<?php

namespace App\Models;

use App\Support\Perhitungan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** class HasilKecocokan: kecocokan satu profil talenta dengan satu job role. PK gabungan: hanya insert/delete. */
class HasilKecocokan extends Model
{
    protected $table = 'hasil_kecocokan';

    protected $primaryKey = null;

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'nilai_hard' => 'float',
            'nilai_soft' => 'float',
            'nilai_preferensi' => 'float',
            'peringkat' => 'integer',
            'kompetensi_terpenuhi' => 'integer',
            'total_kompetensi' => 'integer',
        ];
    }

    /** @return BelongsTo<ProfilTalenta, $this> */
    public function profil(): BelongsTo
    {
        return $this->belongsTo(ProfilTalenta::class, 'id_profil', 'id_profil');
    }

    /** @return BelongsTo<JobProfile, $this> */
    public function jobProfile(): BelongsTo
    {
        return $this->belongsTo(JobProfile::class, 'id_job_profile', 'id_job_profile');
    }

    public function calculateHardScore(): float
    {
        return $this->hitungJenis(Perhitungan::HARD_SKILL);
    }

    public function calculateSoftScore(): float
    {
        return $this->hitungJenis(Perhitungan::SOFT_SKILL);
    }

    /** V = β · V_hard + (1 − β) · V_soft */
    public function calculatePreference(float $beta): float
    {
        return $beta * $this->nilai_hard + (1 - $beta) * $this->nilai_soft;
    }

    /** Layak jika V ≥ ambang_kelayakan dari parameter yang dipakai profil ini. */
    public function isEligible(): bool
    {
        return $this->nilai_preferensi >= $this->profil->parameter->ambang_kelayakan;
    }

    /**
     * Gap tiap kompetensi job role ini, terbesar dulu.
     *
     * @return list<array{kode_kompetensi: string, jenis: string, bobot: float, skor: float, gap: float}>
     */
    public function getCompetencyGaps(): array
    {
        return Perhitungan::gap($this->skorProfil(), ProfilTalenta::frekuensiJobRole()[$this->id_job_profile] ?? []);
    }

    private function hitungJenis(string $jenis): float
    {
        $skor = $this->skorProfil();
        $f = ProfilTalenta::frekuensiJobRole()[$this->id_job_profile][$jenis] ?? [];

        return array_sum(array_map(fn ($w, $kode) => $w * ($skor[$kode] ?? 0.0), Perhitungan::bobot($f), array_keys($f)));
    }

    /** @return array<string, float> */
    private function skorProfil(): array
    {
        return $this->profil->skorKompetensi()->pluck('skor', 'kode_kompetensi')->map(fn ($s) => (float) $s)->all();
    }
}
