<?php

namespace App\Models;

use App\Support\Perhitungan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
            'layak' => 'boolean',
        ];
    }

    public function profil(): BelongsTo
    {
        return $this->belongsTo(ProfilTalenta::class, 'id_profil', 'id_profil');
    }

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

    public function calculatePreference(float $beta): float
    {
        return $beta * $this->nilai_hard + (1 - $beta) * $this->nilai_soft;
    }

    public function gapPrioritas(): HasMany
    {
        return $this->hasMany(GapPrioritas::class, 'id_profil', 'id_profil')
            ->where('gap_prioritas.id_job_profile', $this->id_job_profile)->orderBy('urutan');
    }

    public function isEligible(): bool
    {
        return (bool) $this->layak;
    }

    public function getCompetencyGaps(): array
    {
        return Perhitungan::gap(
            $this->skorProfil(), ProfilTalenta::frekuensiJobRole()[$this->id_job_profile] ?? [], $this->profil->parameter->ambang_terpenuhi,
        );
    }

    private function hitungJenis(string $jenis): float
    {
        $skor = $this->skorProfil();
        $f = ProfilTalenta::frekuensiJobRole()[$this->id_job_profile][$jenis] ?? [];

        return array_sum(array_map(fn ($w, $kode) => $w * ($skor[$kode] ?? 0.0), Perhitungan::bobot($f), array_keys($f)));
    }

    private function skorProfil(): array
    {
        return $this->profil->skorKompetensi()->pluck('skor', 'kode_kompetensi')->map(fn ($s) => (float) $s)->all();
    }
}
