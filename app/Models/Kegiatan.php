<?php

namespace App\Models;

use App\Enums\KategoriKegiatan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'pengajuan_id', 'urutan', 'kategori', 'tingkat', 'nama', 'penyelenggara', 'tanggal_mulai', 'tanggal_selesai',
    'hard_skill_utama_id', 'soft_skill_utama_id', 'hard_skill_pendukung', 'soft_skill_pendukung',
    'bukti_path', 'bukti_nama_file', 'bukti_ukuran',
])]
class Kegiatan extends Model
{
    protected $table = 'kegiatan';

    protected function casts(): array
    {
        return [
            'kategori' => KategoriKegiatan::class,
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'hard_skill_pendukung' => 'array',
            'soft_skill_pendukung' => 'array',
            'bukti_ukuran' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Pengajuan, $this>
     */
    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class);
    }

    /**
     * @return BelongsTo<Skill, $this>
     */
    public function hardSkillUtama(): BelongsTo
    {
        return $this->belongsTo(Skill::class, 'hard_skill_utama_id');
    }

    /**
     * @return BelongsTo<Skill, $this>
     */
    public function softSkillUtama(): BelongsTo
    {
        return $this->belongsTo(Skill::class, 'soft_skill_utama_id');
    }

    /**
     * Periode ringkas untuk tampilan, mis. "Mar 2026", "Jul–Sep 2025", "Des 2025–Feb 2026".
     */
    public function periode(): string
    {
        $mulai = $this->tanggal_mulai->locale('id');
        $selesai = $this->tanggal_selesai?->locale('id');

        if (! $selesai || $selesai->isSameMonth($mulai)) {
            return $mulai->translatedFormat('M Y');
        }

        return $selesai->isSameYear($mulai)
            ? $mulai->translatedFormat('M').'–'.$selesai->translatedFormat('M Y')
            : $mulai->translatedFormat('M Y').'–'.$selesai->translatedFormat('M Y');
    }

    /**
     * Durasi kegiatan untuk tampilan, mis. "4 bulan", "12 hari", "1 hari".
     */
    public function durasi(): string
    {
        if (! $this->tanggal_selesai) {
            return '1 hari';
        }

        // +1 hari: 1 Feb s.d. 31 Mei dihitung penuh 4 bulan.
        $selesai = $this->tanggal_selesai->copy()->addDay();
        $bulan = (int) round($this->tanggal_mulai->floatDiffInMonths($selesai));

        return $bulan >= 1
            ? "{$bulan} bulan"
            : ((int) $this->tanggal_mulai->diffInDays($selesai)).' hari';
    }

    /** Ukuran file bukti format Indonesia, mis. "1,1 MB" atau "820 KB". */
    public function ukuranBukti(): string
    {
        return $this->bukti_ukuran >= 1024 * 1024
            ? number_format($this->bukti_ukuran / 1024 / 1024, 1, ',', '.').' MB'
            : max(1, (int) round($this->bukti_ukuran / 1024)).' KB';
    }
}
