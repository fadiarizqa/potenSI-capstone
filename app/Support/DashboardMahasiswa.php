<?php

namespace App\Support;

use App\Enums\StatusPengajuan;
use App\Models\HasilKecocokan;
use App\Models\JobProfile;
use App\Models\Kompetensi;
use App\Models\Mahasiswa;
use App\Models\PengajuanProfil;
use App\Models\ProfilTalenta;
use Illuminate\Support\Facades\DB;

/**
 * Data ringkasan profil talenta (Dashboard Mahasiswa & tab Ringkasan Data Mahasiswa).
 *
 * - Profil aktif = pengajuan TERVERIFIKASI terbaru, hasil hitungnya di profil_talenta.
 * - Semua angka diambil dari skor_kompetensi & hasil_kecocokan (dihitung back end saat verifikasi);
 *   view hanya menampilkan.
 * - Skala titik (0–5) di radar & gap = S_k × 5, hanya untuk tampilan.
 */
class DashboardMahasiswa
{
    private const SUMBU_RADAR = 6;

    private const SKALA = 5;

    private const BARIS_PERINGKAT = 5;

    private const BARIS_GAP = 5;

    /** Nama parameter query untuk job role radar (dropdown di kartu Hard Skill / Soft Skill). */
    public const PARAM_RADAR = ['hard' => 'radar_hard', 'soft' => 'radar_soft'];

    /**
     * @param  array{hard?: ?int, soft?: ?int}  $radarJob  job role pilihan per radar; kosong = job profile tujuan
     * @return array<string, mixed>
     */
    public static function untuk(Mahasiswa $mahasiswa, array $radarJob = []): array
    {
        $profil = $mahasiswa->pengajuan()
            ->where('status', StatusPengajuan::Terverifikasi)
            ->with(['peminatan', 'jobProfile', 'kegiatan', 'profilTalenta.parameter'])
            ->first();

        $talenta = $profil?->profilTalenta;
        $skor = $talenta ? $talenta->skorKompetensi()->pluck('skor', 'kode_kompetensi')->map(fn ($s) => (float) $s)->all() : [];
        $semuaFrekuensi = ProfilTalenta::frekuensiJobRole();
        $frekuensi = $talenta ? ($semuaFrekuensi[$profil->id_job_profile] ?? []) : [];

        // Job role tiap radar: pilihan dropdown kalau valid, selain itu job profile tujuan.
        $jobRadar = [];
        foreach (['hard', 'soft'] as $jenis) {
            $pilihan = $radarJob[$jenis] ?? null;
            $jobRadar[$jenis] = $pilihan && isset($semuaFrekuensi[$pilihan]) ? $pilihan : $profil?->id_job_profile;
        }
        $frekuensiRadar = fn (string $jenis, string $kolom) => $talenta ? ($semuaFrekuensi[$jobRadar[$jenis]][$kolom] ?? []) : [];

        // Radar memakai skor GABUNGAN: S_k tertinggi dari semua pengajuan terverifikasi, supaya
        // kompetensi yang pernah terbukti (mis. di pengajuan EISD lama) tetap terlihat.
        $skorRadar = $talenta ? self::skorGabungan($mahasiswa) : [];

        return [
            'profil' => $profil,
            'pengajuanTerakhir' => $mahasiswa->pengajuan()->with(['peminatan', 'jobProfile'])->first(),
            'statusAjuan' => self::statusAjuan($mahasiswa),
            'hardSkill' => self::radar($talenta, $skorRadar, $frekuensiRadar('hard', Perhitungan::HARD_SKILL)) + ['idJob' => $jobRadar['hard']],
            'softSkill' => self::radar($talenta, $skorRadar, $frekuensiRadar('soft', Perhitungan::SOFT_SKILL)) + ['idJob' => $jobRadar['soft']],
            'jumlahPengajuanTerverifikasi' => $mahasiswa->pengajuan()->where('status', StatusPengajuan::Terverifikasi)->count(),
            'pilihanJobRadar' => self::pilihanJob(),
            'kecocokan' => $talenta ? self::kecocokan($profil, $talenta, $skor, $frekuensi) : null,
            'peringkatTerbaik' => $talenta ? self::peringkatTerbaik($mahasiswa) : [],
        ];
    }

    /**
     * Section "Kecocokan job role": kecocokan TERBAIK tiap job role dari SEMUA pengajuan
     * terverifikasi mahasiswa (bukan hanya yang terbaru), urut V menurun (seri: id job kecil dulu,
     * lalu pengajuan terbaru). Bagian dashboard lain tetap memakai pengajuan terverifikasi terbaru.
     *
     * dipilih = job ini memang job profile yang dipilih di pengajuan asalnya.
     *
     * @return list<array{nama: string, persen: int, nomor: int, dipilih: bool}>
     */
    private static function peringkatTerbaik(Mahasiswa $mahasiswa): array
    {
        $baris = DB::table('hasil_kecocokan')
            ->join('profil_talenta', 'profil_talenta.id_profil', '=', 'hasil_kecocokan.id_profil')
            ->join('pengajuan_profil', 'pengajuan_profil.id_pengajuan', '=', 'profil_talenta.id_pengajuan')
            ->join('job_profile', 'job_profile.id_job_profile', '=', 'hasil_kecocokan.id_job_profile')
            ->where('pengajuan_profil.id_user', $mahasiswa->id_user)
            ->where('pengajuan_profil.status', StatusPengajuan::Terverifikasi->value)
            ->orderByDesc('hasil_kecocokan.nilai_preferensi')
            ->orderBy('hasil_kecocokan.id_job_profile')
            ->orderByDesc('pengajuan_profil.nomor_pengajuan')
            ->get(['hasil_kecocokan.id_job_profile', 'hasil_kecocokan.nilai_preferensi', 'job_profile.nama_job_profile',
                'pengajuan_profil.nomor_pengajuan', 'pengajuan_profil.id_job_profile as id_job_dipilih']);

        // Baris pertama tiap job = kecocokan terbaiknya (karena sudah terurut).
        return $baris->unique('id_job_profile')->take(self::BARIS_PERINGKAT)->map(fn ($b) => [
            'nama' => $b->nama_job_profile,
            'persen' => self::persen((float) $b->nilai_preferensi),
            'nomor' => (int) $b->nomor_pengajuan,
            'dipilih' => (int) $b->id_job_profile === (int) $b->id_job_dipilih,
        ])->values()->all();
    }

    /**
     * Skor gabungan untuk radar: S_k tertinggi tiap kompetensi dari semua pengajuan terverifikasi.
     * Hanya untuk tampilan radar; hasil_kecocokan tetap dihitung per pengajuan.
     *
     * @return array<string, float>
     */
    private static function skorGabungan(Mahasiswa $mahasiswa): array
    {
        return DB::table('skor_kompetensi')
            ->join('profil_talenta', 'profil_talenta.id_profil', '=', 'skor_kompetensi.id_profil')
            ->join('pengajuan_profil', 'pengajuan_profil.id_pengajuan', '=', 'profil_talenta.id_pengajuan')
            ->where('pengajuan_profil.id_user', $mahasiswa->id_user)
            ->where('pengajuan_profil.status', StatusPengajuan::Terverifikasi->value)
            ->groupBy('skor_kompetensi.kode_kompetensi')
            ->selectRaw('skor_kompetensi.kode_kompetensi, max(skor_kompetensi.skor) as skor')
            ->pluck('skor', 'kode_kompetensi')
            ->map(fn ($s) => (float) $s)
            ->all();
    }

    /** Ambil job role radar dari query string (radar_hard, radar_soft). @return array{hard: ?int, soft: ?int} */
    public static function radarDariRequest(\Illuminate\Http\Request $request): array
    {
        return array_map(fn (string $param) => $request->integer($param) ?: null, self::PARAM_RADAR);
    }

    /** Pilihan dropdown radar: id_job_profile => "EISD · Software Engineer", urut id. @return array<int, string> */
    private static function pilihanJob(): array
    {
        return JobProfile::orderBy('id_job_profile')->get()
            ->mapWithKeys(fn (JobProfile $j) => [$j->id_job_profile => "{$j->kode_peminatan} · {$j->nama_job_profile}"])->all();
    }

    /** Jumlah kegiatan di semua pengajuan, per status pengajuannya. @return array{terverifikasi: int, menunggu: int, ditolak: int} */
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

    /**
     * Sumbu radar = kompetensi job profile tujuan dengan bobot terbesar (maks. 6).
     * profil = S_k × 5; target = bobot relatif kompetensi itu (w_k / w_maks × 5).
     *
     * @param  array<string, float>  $skor
     * @param  array<string, int>  $frekuensi  kode => F untuk satu jenis
     * @return array{label: list<string>, profil: list<float>, target: list<float>, jumlahTerbukti: int}
     */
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

    /**
     * @param  array<string, float>  $skor
     * @param  array<string, array<string, int>>  $frekuensi  frekuensi job profile tujuan
     * @return array<string, mixed>
     */
    private static function kecocokan(PengajuanProfil $profil, ProfilTalenta $talenta, array $skor, array $frekuensi): array
    {
        $hasil = $talenta->getJobMatches();
        $tujuan = $hasil->firstWhere('id_job_profile', $profil->id_job_profile);
        $ambang = $talenta->parameter->ambang_kelayakan;

        $nama = Kompetensi::pluck('nama_kompetensi', 'kode_kompetensi');
        $gap = array_slice(Perhitungan::gap($skor, $frekuensi), 0, self::BARIS_GAP);

        return [
            'persen' => self::persen($tujuan?->nilai_preferensi ?? 0),
            'layak' => $tujuan && $tujuan->nilai_preferensi >= $ambang,
            'kompetensi' => ['terpenuhi' => $tujuan->kompetensi_terpenuhi ?? 0, 'total' => $tujuan->total_kompetensi ?? 0],
            'peringkat' => $hasil->take(self::BARIS_PERINGKAT)
                ->mapWithKeys(fn (HasilKecocokan $h) => [$h->jobProfile->nama_job_profile => self::persen($h->nilai_preferensi)])->all(),
            'peringkatDituju' => $tujuan?->peringkat,
            'teratas' => $hasil->first()?->jobProfile->nama_job_profile,
            'gap' => array_map(fn (array $g) => [
                'skill' => $nama[$g['kode_kompetensi']] ?? $g['kode_kompetensi'],
                'kamu' => (int) round($g['skor'] * self::SKALA),
                'target' => self::SKALA,
            ], $gap),
            'skorPeminatan' => array_map(fn ($v) => self::persen($v), $talenta->calculateMajorFitScores()),
        ];
    }

    private static function persen(float $v): int
    {
        return (int) round($v * 100);
    }
}
