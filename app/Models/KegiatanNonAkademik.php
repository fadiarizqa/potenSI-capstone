<?php

namespace App\Models;

use App\Enums\JenisKompetensi;
use App\Support\Perhitungan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use InvalidArgumentException;

#[Fillable(['id_pengajuan', 'kode_kategori', 'skor', 'nama_kegiatan', 'penyelenggara', 'tanggal_mulai', 'tanggal_selesai', 'status_verifikasi', 'relevan'])]
class KegiatanNonAkademik extends Model
{
    public const MENUNGGU = 'MENUNGGU';

    public const DIVERIFIKASI = 'DIVERIFIKASI';

    public const DITOLAK = 'DITOLAK';

    protected $table = 'kegiatan_non_akademik';

    protected $primaryKey = 'id_kegiatan';

    public $timestamps = false;

    protected function casts(): array
    {
        return ['skor' => 'integer', 'tanggal_mulai' => 'date', 'tanggal_selesai' => 'date', 'relevan' => 'boolean'];
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanProfil::class, 'id_pengajuan', 'id_pengajuan');
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriKegiatan::class, 'kode_kategori', 'kode_kategori');
    }

    public function kompetensi(): BelongsToMany
    {
        return $this->belongsToMany(Kompetensi::class, 'kegiatan_kompetensi', 'id_kegiatan', 'kode_kompetensi')
            ->withPivot(['peran', 'disetujui'])
            ->orderByRaw("kegiatan_kompetensi.peran = 'UTAMA' DESC")
            ->orderBy('kegiatan_kompetensi.kode_kompetensi');
    }

    public function dihitung(): bool
    {
        return $this->status_verifikasi === self::DIVERIFIKASI;
    }

    public function ditolak(): bool
    {
        return $this->status_verifikasi === self::DITOLAK;
    }

    /**
     * Tag dalam bentuk masukan Perhitungan (kode, jenis, peran, disetujui).
     *
     * @return list<array{kode:string, jenis:string, peran:string, disetujui:bool}>
     */
    public function tagUntukPerhitungan(): array
    {
        return $this->kompetensi->map(fn (Kompetensi $k) => [
            'kode' => $k->kode_kompetensi,
            'jenis' => $k->jenis->value,
            'peran' => $k->pivot->peran,
            'disetujui' => (bool) $k->pivot->disetujui,
        ])->all();
    }

    public function dokumen(): HasOne
    {
        return $this->hasOne(Dokumen::class, 'id_kegiatan', 'id_kegiatan');
    }

    public function selectHardSkills(array $kode): void
    {
        $this->tagKompetensi(JenisKompetensi::HardSkill, $kode, (int) config('bobot_potensi.maks_tag_hard_skill'));
    }

    public function selectSoftSkills(array $kode): void
    {
        $this->tagKompetensi(JenisKompetensi::SoftSkill, $kode, (int) config('bobot_potensi.maks_tag_soft_skill'));
    }

    public function getHardSkills(): Collection
    {
        return $this->kompetensi->where('jenis', JenisKompetensi::HardSkill)->values();
    }

    public function getSoftSkills(): Collection
    {
        return $this->kompetensi->where('jenis', JenisKompetensi::SoftSkill)->values();
    }

    public function kriteriaSkor(): ?string
    {
        return $this->kategori?->rubrik->firstWhere('skor', $this->skor)?->kriteria;
    }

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

    public function durasi(): string
    {
        if (! $this->tanggal_mulai || ! $this->tanggal_selesai) {
            return '1 hari';
        }

        $selesai = $this->tanggal_selesai->copy()->addDay();
        $bulan = (int) round($this->tanggal_mulai->floatDiffInMonths($selesai));

        return $bulan >= 1 ? "{$bulan} bulan" : ((int) $this->tanggal_mulai->diffInDays($selesai)).' hari';
    }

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

        // Urutan masukan: kode pertama = skill utama, sisanya pendukung (Master Data v1.3 bagian 9).
        $lama = $this->kompetensi()->where('jenis', $jenis)->pluck('kompetensi.kode_kompetensi')->all();
        $this->kompetensi()->detach($lama);
        $this->kompetensi()->attach(collect($kode)->mapWithKeys(fn (string $k, int $i) => [
            $k => ['peran' => $i === 0 ? Perhitungan::UTAMA : Perhitungan::PENDUKUNG, 'disetujui' => true],
        ])->all());
        $this->unsetRelation('kompetensi');
    }
}
