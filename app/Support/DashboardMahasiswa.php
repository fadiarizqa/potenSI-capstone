<?php

namespace App\Support;

use App\Enums\StatusPengajuan;
use App\Models\HasilKecocokan;
use App\Models\JobProfile;
use App\Models\Kompetensi;
use App\Models\Mahasiswa;
use App\Models\PengajuanProfil;
use App\Models\ProfilTalenta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardMahasiswa
{
    private const SUMBU_RADAR = 6;

    private const SKALA = 5;

    private const BARIS_PERINGKAT = 5;

    public const PARAM_RADAR = ['hard' => 'radar_hard', 'soft' => 'radar_soft'];

    public const PARAM_RADAR_PENGAJUAN = ['hard' => 'radar_hard_pengajuan', 'soft' => 'radar_soft_pengajuan'];

    /**
     * Semua angka di dashboard mengacu ke pengajuan yang terakhir diverifikasi (bukan akumulasi).
     * Radar hard/soft skill bisa dialihkan ke pengajuan terverifikasi lain lewat dropdown.
     */
    public static function untuk(Mahasiswa $mahasiswa, array $radarJob = [], array $radarPengajuan = []): array
    {
        $terverifikasi = self::pengajuanTerverifikasi($mahasiswa);
        $profil = $terverifikasi->first();

        $talenta = $profil?->profilTalenta;
        $skor = self::skorProfil($talenta);
        $semuaFrekuensi = ProfilTalenta::frekuensiJobRole();
        $frekuensi = $talenta ? ($semuaFrekuensi[$profil->id_job_profile] ?? []) : [];

        $radar = [];
        foreach (['hard' => Perhitungan::HARD_SKILL, 'soft' => Perhitungan::SOFT_SKILL] as $jenis => $kolom) {
            $sumber = $terverifikasi->firstWhere('nomor_pengajuan', $radarPengajuan[$jenis] ?? null) ?? $profil;
            $pilihan = $radarJob[$jenis] ?? null;
            $idJob = $pilihan && isset($semuaFrekuensi[$pilihan]) ? $pilihan : $sumber?->id_job_profile;
            $skorSumber = $sumber === $profil ? $skor : self::skorProfil($sumber?->profilTalenta);

            $radar[$jenis] = self::radar($sumber?->profilTalenta, $skorSumber, $sumber ? ($semuaFrekuensi[$idJob][$kolom] ?? []) : [])
                + ['idJob' => $idJob, 'nomor' => $sumber?->nomor_pengajuan, 'terakhir' => $sumber === $profil];
        }

        return [
            'profil' => $profil,
            'pengajuanTerakhir' => $mahasiswa->pengajuan()->with(['peminatan', 'jobProfile'])->first(),
            'statusAjuan' => self::statusAjuan($mahasiswa),
            'hardSkill' => $radar['hard'],
            'softSkill' => $radar['soft'],
            'jumlahPengajuanTerverifikasi' => $terverifikasi->count(),
            'pilihanJobRadar' => self::pilihanJob(),
            'pilihanPengajuanRadar' => $terverifikasi->mapWithKeys(fn (PengajuanProfil $p) => [
                $p->nomor_pengajuan => "Pengajuan #{$p->nomor_pengajuan} · {$p->kode_peminatan}".($p === $profil ? ' (terakhir)' : ''),
            ])->all(),
            'kecocokan' => $talenta ? self::kecocokan($profil, $talenta, $skor, $frekuensi) : null,
            'peringkatTerbaik' => $talenta ? self::peringkatTerakhir($profil, $talenta) : [],
            'riwayatPengajuan' => self::riwayat($mahasiswa),
        ];
    }

    /** Pengajuan terverifikasi, yang paling akhir diverifikasi lebih dulu. */
    private static function pengajuanTerverifikasi(Mahasiswa $mahasiswa)
    {
        return $mahasiswa->pengajuan()
            ->where('status', StatusPengajuan::Terverifikasi)
            ->with(['peminatan', 'jobProfile', 'kegiatan', 'profilTalenta.parameter'])
            ->reorder()
            ->orderByDesc('tanggal_verifikasi')
            ->orderByDesc('nomor_pengajuan')
            ->get();
    }

    private static function skorProfil(?ProfilTalenta $talenta): array
    {
        return $talenta ? $talenta->skorKompetensi()->pluck('skor', 'kode_kompetensi')->map(fn ($s) => (float) $s)->all() : [];
    }

    private static function peringkatTerakhir(PengajuanProfil $profil, ProfilTalenta $talenta): array
    {
        return $talenta->getJobMatches()->take(self::BARIS_PERINGKAT)->map(fn (HasilKecocokan $h) => [
            'nama' => $h->jobProfile->nama_job_profile,
            'persen' => self::persen($h->nilai_preferensi),
            'nomor' => (int) $profil->nomor_pengajuan,
            'dipilih' => (int) $h->id_job_profile === (int) $profil->id_job_profile,
        ])->values()->all();
    }

    /** Hasil kecocokan setiap pengajuan: job dipilih dan job teratas. */
    private static function riwayat(Mahasiswa $mahasiswa): array
    {
        return $mahasiswa->pengajuan()->with(['jobProfile', 'profilTalenta.hasilKecocokan.jobProfile'])->get()
            ->map(function (PengajuanProfil $p) {
                $teratas = $p->profilTalenta?->hasilKecocokan->first();
                $dipilih = $p->kecocokanDipilih();

                return [
                    'pengajuan' => $p,
                    'dipilih' => $dipilih ? ['persen' => self::persen($dipilih->nilai_preferensi), 'peringkat' => $dipilih->peringkat] : null,
                    'teratas' => $teratas ? ['nama' => $teratas->jobProfile->nama_job_profile, 'persen' => self::persen($teratas->nilai_preferensi)] : null,
                ];
            })->all();
    }

    public static function radarDariRequest(Request $request): array
    {
        return array_map(fn (string $param) => $request->integer($param) ?: null, self::PARAM_RADAR);
    }

    public static function radarPengajuanDariRequest(Request $request): array
    {
        return array_map(fn (string $param) => $request->integer($param) ?: null, self::PARAM_RADAR_PENGAJUAN);
    }

    private static function pilihanJob(): array
    {
        return JobProfile::orderBy('id_job_profile')->get()
            ->mapWithKeys(fn (JobProfile $j) => [$j->id_job_profile => "{$j->kode_peminatan} · {$j->nama_job_profile}"])->all();
    }

    private static function statusAjuan(Mahasiswa $mahasiswa): array
    {
        $jumlah = DB::table('kegiatan_non_akademik')
            ->join('pengajuan_profil', 'pengajuan_profil.id_pengajuan', '=', 'kegiatan_non_akademik.id_pengajuan')
            ->where('pengajuan_profil.id_user', $mahasiswa->id_user)
            ->selectRaw('pengajuan_profil.status, count(*) as total')
            ->groupBy('pengajuan_profil.status')
            ->pluck('total', 'status');

        return [
            'terverifikasi' => (int) ($jumlah[StatusPengajuan::Terverifikasi->value] ?? 0),
            'menunggu' => (int) ($jumlah[StatusPengajuan::Menunggu->value] ?? 0),
            'ditolak' => (int) ($jumlah[StatusPengajuan::Ditolak->value] ?? 0),
        ];
    }

    private static function radar(?ProfilTalenta $talenta, array $skor, array $frekuensi): array
    {
        $bobot = Perhitungan::bobot($frekuensi);
        arsort($bobot);
        $sumbu = array_slice($bobot, 0, self::SUMBU_RADAR, true);
        $maks = max($sumbu ?: [1]);
        $nama = Kompetensi::whereIn('kode_kompetensi', array_keys($sumbu))->get()->keyBy('kode_kompetensi');

        return [
            'label' => array_map(fn ($kode) => $nama[$kode]?->namaRingkas() ?? $kode, array_keys($sumbu)),
            'profil' => array_map(fn ($kode) => round(($skor[$kode] ?? 0) * self::SKALA, 2), array_keys($sumbu)),
            'target' => array_map(fn ($w) => round($w / $maks * self::SKALA, 2), array_values($sumbu)),
            'jumlahTerbukti' => $talenta ? count(array_filter(array_intersect_key($skor, $frekuensi), fn ($s) => $s > 0)) : 0,
        ];
    }

    private static function kecocokan(PengajuanProfil $profil, ProfilTalenta $talenta, array $skor, array $frekuensi): array
    {
        $hasil = $talenta->getJobMatches();
        $tujuan = $hasil->firstWhere('id_job_profile', $profil->id_job_profile);

        $kompetensi = Kompetensi::all()->keyBy('kode_kompetensi');
        $status = $talenta->skorKompetensi()->pluck('status', 'kode_kompetensi');
        $kodeJob = array_merge(array_keys($frekuensi[Perhitungan::HARD_SKILL] ?? []), array_keys($frekuensi[Perhitungan::SOFT_SKILL] ?? []));
        $jumlahStatus = array_merge([Perhitungan::KUAT => 0, Perhitungan::TERPENUHI => 0, Perhitungan::BELUM => 0],
            array_count_values(array_map(fn ($kode) => $status[$kode] ?? Perhitungan::BELUM, $kodeJob)));

        // Gap yang ditampilkan hanya kompetensi yang punya bukti di data mahasiswa: ada MK terpetakan
        // yang sudah diambil (skor akademik tersedia) atau kegiatan yang mendukung (skor kegiatan > 0).
        // Urutan dan batas per jenis sama dengan gap prioritas (bobot × (1 − skor), maks. per jenis).
        $rinci = $talenta->skorKompetensi()->get()->keyBy('kode_kompetensi');
        $relevan = fn (string $kode) => isset($rinci[$kode])
            && ($rinci[$kode]->skor_akademik !== null || $rinci[$kode]->skor_kegiatan > 0);
        $maksGap = (int) config('bobot_potensi.gap_maks_per_jenis');
        $gap = collect($tujuan ? $tujuan->getCompetencyGaps() : [])
            ->filter(fn ($g) => $relevan($g['kode_kompetensi']))
            ->groupBy('jenis')->flatMap(fn ($daftar) => $daftar->take($maksGap))->values();

        // Kompetensi job profile yang sudah Terpenuhi/Kuat (status tersimpan saat perhitungan),
        // urut hard skill lalu soft skill, masing-masing dari bobot terbesar.
        $terpenuhi = [];
        foreach ([Perhitungan::HARD_SKILL, Perhitungan::SOFT_SKILL] as $jenis) {
            $bobot = Perhitungan::bobot($frekuensi[$jenis] ?? []);
            arsort($bobot);
            foreach (array_keys($bobot) as $kode) {
                $st = $status[$kode] ?? Perhitungan::BELUM;
                if ($st === Perhitungan::BELUM || ! isset($kompetensi[$kode])) {
                    continue;
                }
                $terpenuhi[] = [
                    'skill' => $kompetensi[$kode]->nama_kompetensi,
                    'jenis' => $kompetensi[$kode]->jenis->label(),
                    'persen' => self::persen($skor[$kode] ?? 0),
                    'kuat' => $st === Perhitungan::KUAT,
                ];
            }
        }

        return [
            'persen' => self::persen($tujuan?->nilai_preferensi ?? 0),
            'layak' => (bool) $tujuan?->layak,
            'kompetensi' => ['terpenuhi' => $tujuan->kompetensi_terpenuhi ?? 0, 'total' => $tujuan->total_kompetensi ?? 0, 'status' => $jumlahStatus],
            'peringkat' => $hasil->take(self::BARIS_PERINGKAT)
                ->mapWithKeys(fn (HasilKecocokan $h) => [$h->jobProfile->nama_job_profile => self::persen($h->nilai_preferensi)])->all(),
            'peringkatDituju' => $tujuan?->peringkat,
            'teratas' => $hasil->first()?->jobProfile->nama_job_profile,
            'gap' => $gap->map(fn ($g) => [
                'skill' => $kompetensi[$g['kode_kompetensi']]->nama_kompetensi ?? $g['kode_kompetensi'],
                'jenis' => $kompetensi[$g['kode_kompetensi']]->jenis->label(),
                'persen' => self::persen($g['skor']),
                'gap' => $g['gap'],
            ])->all(),
            'terpenuhi' => $terpenuhi,
            'skorPeminatan' => array_map(fn ($v) => self::persen($v), $talenta->calculateMajorFitScores()),
        ];
    }

    private static function persen(float $v): int
    {
        return (int) round($v * 100);
    }
}
