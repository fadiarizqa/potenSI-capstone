<?php

namespace App\Support;

use App\Enums\StatusPengajuan;
use App\Models\HasilKecocokan;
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

    /** @return array<string, mixed> */
    public static function untuk(Mahasiswa $mahasiswa): array
    {
        $profil = $mahasiswa->pengajuan()
            ->where('status', StatusPengajuan::Terverifikasi)
            ->with(['peminatan', 'jobProfile', 'kegiatan', 'profilTalenta.parameter'])
            ->first();

        $talenta = $profil?->profilTalenta;
        $skor = $talenta ? $talenta->skorKompetensi()->pluck('skor', 'kode_kompetensi')->map(fn ($s) => (float) $s)->all() : [];
        $frekuensi = $talenta ? (ProfilTalenta::frekuensiJobRole()[$profil->id_job_profile] ?? []) : [];

        return [
            'profil' => $profil,
            'pengajuanTerakhir' => $mahasiswa->pengajuan()->with(['peminatan', 'jobProfile'])->first(),
            'statusAjuan' => self::statusAjuan($mahasiswa),
            'hardSkill' => self::radar($talenta, $skor, $frekuensi[Perhitungan::HARD_SKILL] ?? []),
            'softSkill' => self::radar($talenta, $skor, $frekuensi[Perhitungan::SOFT_SKILL] ?? []),
            'kecocokan' => $talenta ? self::kecocokan($profil, $talenta, $skor, $frekuensi) : null,
        ];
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
