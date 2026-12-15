<?php

namespace App\Models;

use App\Enums\JenisKompetensi;
use App\Enums\StatusPengajuan;
use App\Support\DataAkademik;
use App\Support\Perhitungan;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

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

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanProfil::class, 'id_pengajuan', 'id_pengajuan');
    }

    public function parameter(): BelongsTo
    {
        return $this->belongsTo(ParameterPerhitungan::class, 'id_parameter', 'id_parameter');
    }

    public function skorKompetensi(): HasMany
    {
        return $this->hasMany(SkorKompetensi::class, 'id_profil', 'id_profil');
    }

    public function hasilKecocokan(): HasMany
    {
        return $this->hasMany(HasilKecocokan::class, 'id_profil', 'id_profil')->orderBy('peringkat');
    }

    public function skorPeminatan(): HasMany
    {
        return $this->hasMany(SkorPeminatan::class, 'id_profil', 'id_profil')->orderBy('peringkat');
    }

    public function gapPrioritas(): HasMany
    {
        return $this->hasMany(GapPrioritas::class, 'id_profil', 'id_profil');
    }

    /** Peringatan perhitungan terakhir (mis. kegiatan yang dilewati), tidak disimpan. */
    public array $peringatan = [];

    /**
     * Hitung seluruh profil satu pengajuan dengan parameter aktif (Master Data v1.3 bagian 4.8,
     * docs/bobot_potensi.py hitung_profil). Profil lama pengajuan ini diganti.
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

            $skor = $profil->calculateCompetencyScores($pengajuan, $parameter);
            $profil->rankJobProfiles($skor, $parameter);

            $hasil = $profil->fresh();
            $hasil->peringatan = $profil->peringatan;

            return $hasil;
        });
    }

    /** @return array<string, float> S_k per kode kompetensi */
    public function calculateCompetencyScores(PengajuanProfil $pengajuan, ?ParameterPerhitungan $parameter = null): array
    {
        $parameter ??= $this->parameter;
        $kategori = KategoriKegiatan::all()->keyBy('kode_kategori');

        $kegiatan = [];
        foreach ($pengajuan->kegiatan()->with('kompetensi')->get() as $k) {
            $data = [
                'kode_kategori' => $k->kode_kategori,
                'skor' => (int) $k->skor,
                'dihitung' => $k->dihitung(),
                'tag' => $k->tagUntukPerhitungan(),
            ];
            $galat = Perhitungan::validasiKegiatan($data, (int) ($kategori[$k->kode_kategori]->skor_maks ?? 0));
            if ($galat) {
                $this->peringatan[] = "Kegiatan {$k->id_kegiatan} dilewati: ".implode('; ', $galat);

                continue;
            }
            $kegiatan[] = $data;
        }

        $nk = Perhitungan::skorKegiatan(
            $kegiatan,
            $kategori->map(fn (KategoriKegiatan $k) => (int) $k->batas_per_kompetensi)->all(),
            (float) $parameter->pembagi_t,
            $parameter->fTag(),
        );

        $pemetaan = [];
        foreach (PemetaanKompetensi::all() as $p) {
            $pemetaan[$p->kode_mk][$p->kode_kompetensi] = (float) $p->bobot;
        }

        $sks = MataKuliah::pluck('sks', 'kode_mk');
        $ak = Perhitungan::skorAkademik(
            $pengajuan->nilaiMataKuliah()->get()->map(fn (NilaiMataKuliah $n) => [
                'kode_mk' => $n->kode_mk,
                'sks' => (int) ($sks[$n->kode_mk] ?? 0),
                'indeks' => $n->indeks,
                'sudah_diambil' => (bool) $n->sudah_diambil,
            ]),
            $pemetaan,
            DataAkademik::skalaIndeks(),
        );

        $skor = Perhitungan::skorKompetensi(
            Kompetensi::orderBy('kode_kompetensi')->pluck('kode_kompetensi')->all(), $ak, $nk,
            $parameter->alpha, $parameter->ambang_kuat, $parameter->ambang_terpenuhi,
        );

        $this->skorKompetensi()->delete();
        SkorKompetensi::insert(collect($skor)->map(fn (array $s, string $kode) => [
            'id_profil' => $this->id_profil,
            'kode_kompetensi' => $kode,
            'skor_akademik' => $s['akademik'] === null ? null : round($s['akademik'], Perhitungan::DESIMAL),
            'skor_kegiatan' => round($s['kegiatan'], Perhitungan::DESIMAL),
            'skor' => round($s['gabungan'], Perhitungan::DESIMAL),
            'status' => $s['status'],
        ])->values()->all());

        return array_map(fn (array $s) => $s['gabungan'], $skor);
    }

    public function rankJobProfiles(array $skor, ParameterPerhitungan $parameter): void
    {
        $hasil = Perhitungan::kecocokan(
            $skor, self::frekuensiJobRole(), JobProfile::pluck('kode_job_profile', 'id_job_profile')->filter()->all(),
            $parameter->beta, $parameter->ambang_kelayakan, $parameter->ambang_terpenuhi,
            (int) config('bobot_potensi.gap_maks_per_jenis'),
        );

        $this->hasilKecocokan()->delete();
        HasilKecocokan::insert(collect($hasil)->map(fn (array $h, int $idJob) => [
            'id_profil' => $this->id_profil,
            'id_job_profile' => $idJob,
            'nilai_hard' => round($h['nilai_hard'], Perhitungan::DESIMAL),
            'nilai_soft' => round($h['nilai_soft'], Perhitungan::DESIMAL),
            'nilai_preferensi' => round($h['nilai_preferensi'], Perhitungan::DESIMAL),
            'layak' => $h['layak'],
            'peringkat' => $h['peringkat'],
            'kompetensi_terpenuhi' => $h['kompetensi_terpenuhi'],
            'total_kompetensi' => $h['total_kompetensi'],
        ])->values()->all());

        $gap = [];
        foreach ($hasil as $idJob => $h) {
            $urutan = [];
            foreach ($h['gap'] as $g) {
                $urutan[$g['jenis']] = ($urutan[$g['jenis']] ?? 0) + 1;
                $gap[] = [
                    'id_profil' => $this->id_profil, 'id_job_profile' => $idJob, 'kode_kompetensi' => $g['kode_kompetensi'],
                    'gap' => round($g['gap'], Perhitungan::DESIMAL), 'urutan' => $urutan[$g['jenis']],
                ];
            }
        }
        if ($gap) {
            GapPrioritas::insert($gap);
        }

        $this->skorPeminatan()->delete();
        SkorPeminatan::insert(collect(Perhitungan::skorPeminatan(
            array_map(fn (array $h) => $h['nilai_preferensi'], $hasil),
            JobProfile::pluck('kode_peminatan', 'id_job_profile')->all(),
        ))->map(fn (array $p, string $kode) => [
            'id_profil' => $this->id_profil,
            'kode_peminatan' => $kode,
            'skor' => round($p['skor'], Perhitungan::DESIMAL),
            'rata_rata_v' => round($p['rata_rata_v'], Perhitungan::DESIMAL),
            'peringkat' => $p['peringkat'],
        ])->values()->all());
    }

    public function getCompetencyScores(JenisKompetensi $jenis): Collection
    {
        return $this->skorKompetensi()->with('kompetensi')
            ->whereHas('kompetensi', fn ($q) => $q->where('jenis', $jenis))
            ->orderByDesc('skor')->get();
    }

    public function getJobMatches(): Collection
    {
        return $this->hasilKecocokan()->with('jobProfile')->get();
    }

    public function getTopJobProfile(): ?HasilKecocokan
    {
        return $this->hasilKecocokan()->with('jobProfile')->where('peringkat', 1)->first();
    }

    /** Skor per peminatan = V tertinggi job role-nya (v1.3), urut peringkat. @return array<string, float> */
    public function calculateMajorFitScores(): array
    {
        return $this->skorPeminatan()->pluck('skor', 'kode_peminatan')->map(fn ($v) => (float) $v)->all();
    }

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
