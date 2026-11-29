<?php

namespace App\Models;

use App\Enums\JenisKompetensi;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use InvalidArgumentException;

/**
 * class KegiatanNonAkademik. skor = level rubrik yang dipilih (kategori_kegiatan_skor).
 * Tag kompetensi maks. 3 HARD_SKILL + 3 SOFT_SKILL (config bobot_potensi.maks_tag_*).
 */
#[Fillable(['id_pengajuan', 'kode_kategori', 'skor', 'nama_kegiatan', 'penyelenggara', 'tanggal_mulai', 'tanggal_selesai'])]
class KegiatanNonAkademik extends Model
{
    protected $table = 'kegiatan_non_akademik';

    protected $primaryKey = 'id_kegiatan';

    public $timestamps = false;

    protected function casts(): array
    {
        return ['skor' => 'integer', 'tanggal_mulai' => 'date', 'tanggal_selesai' => 'date'];
    }

    /** @return BelongsTo<PengajuanProfil, $this> */
    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanProfil::class, 'id_pengajuan', 'id_pengajuan');
    }

    /** @return BelongsTo<KategoriKegiatan, $this> */
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriKegiatan::class, 'kode_kategori', 'kode_kategori');
    }

    /** @return BelongsToMany<Kompetensi, $this> */
    public function kompetensi(): BelongsToMany
    {
        return $this->belongsToMany(Kompetensi::class, 'kegiatan_kompetensi', 'id_kegiatan', 'kode_kompetensi');
    }

    /** Dokumen BUKTI_KEGIATAN (tepat satu per kegiatan). @return HasOne<Dokumen, $this> */
    public function dokumen(): HasOne
    {
        return $this->hasOne(Dokumen::class, 'id_kegiatan', 'id_kegiatan');
    }

    /** @param  list<string>  $kode */
    public function selectHardSkills(array $kode): void
    {
        $this->tagKompetensi(JenisKompetensi::HardSkill, $kode, (int) config('bobot_potensi.maks_tag_hard_skill'));
    }

    /** @param  list<string>  $kode */
    public function selectSoftSkills(array $kode): void
    {
        $this->tagKompetensi(JenisKompetensi::SoftSkill, $kode, (int) config('bobot_potensi.maks_tag_soft_skill'));
    }

    /** @return Collection<int, Kompetensi> */
    public function getHardSkills(): Collection
    {
        return $this->kompetensi->where('jenis', JenisKompetensi::HardSkill)->values();
    }

    /** @return Collection<int, Kompetensi> */
    public function getSoftSkills(): Collection
    {
        return $this->kompetensi->where('jenis', JenisKompetensi::SoftSkill)->values();
    }

    /** Kriteria rubrik untuk skor yang dipilih, mis. "≥ 3 bulan dan relevan". */
    public function kriteriaSkor(): ?string
    {
        return $this->kategori?->rubrik->firstWhere('skor', $this->skor)?->kriteria;
    }

    /** Periode ringkas, mis. "Mar 2026", "Jul–Sep 2025", "Des 2025–Feb 2026". */
    public function periode(): string
    {
        if (! $this->tanggal_mulai) {
            return '–';
        }

        $mulai = $this->tanggal_mulai->locale('id');
        $selesai = $this->tanggal_selesai?->locale('id');

        if (! $selesai || $selesai->isSameMonth($mulai)) {
            return $mulai->translatedFormat('M Y');
        }

        return $selesai->isSameYear($mulai)
            ? $mulai->translatedFormat('M').'–'.$selesai->translatedFormat('M Y')
            : $mulai->translatedFormat('M Y').'–'.$selesai->translatedFormat('M Y');
    }

    /** Durasi, mis. "4 bulan", "12 hari", "1 hari". */
    public function durasi(): string
    {
        if (! $this->tanggal_mulai || ! $this->tanggal_selesai) {
            return '1 hari';
        }

        // +1 hari: 1 Feb s.d. 31 Mei dihitung penuh 4 bulan.
        $selesai = $this->tanggal_selesai->copy()->addDay();
        $bulan = (int) round($this->tanggal_mulai->floatDiffInMonths($selesai));

        return $bulan >= 1 ? "{$bulan} bulan" : ((int) $this->tanggal_mulai->diffInDays($selesai)).' hari';
    }

    /** Ganti tag satu jenis kompetensi tanpa menyentuh jenis lainnya. @param  list<string>  $kode */
    private function tagKompetensi(JenisKompetensi $jenis, array $kode, int $maks): void
    {
        $kode = array_values(array_unique($kode));

        if (count($kode) > $maks) {
            throw new InvalidArgumentException("Maksimal {$maks} {$jenis->label()} per kegiatan.");
        }

        $valid = Kompetensi::whereIn('kode_kompetensi', $kode)->where('jenis', $jenis)->pluck('kode_kompetensi')->all();
        if (count($valid) !== count($kode)) {
            throw new InvalidArgumentException("Kode {$jenis->label()} tidak dikenal: ".implode(', ', array_diff($kode, $valid)));
        }

        $lama = $this->kompetensi()->where('jenis', $jenis)->pluck('kompetensi.kode_kompetensi')->all();
        $this->kompetensi()->detach($lama);
        $this->kompetensi()->attach($kode);
        $this->unsetRelation('kompetensi');
    }
}
