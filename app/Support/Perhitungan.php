<?php

namespace App\Support;

/**
 * ===================================================================
 *  RUMUS PERHITUNGAN PROFIL TALENTA (CLAUDE.md bagian 4)
 * ===================================================================
 * Semua fungsi di sini murni (tanpa database), supaya mudah dites (golden test).
 * Angka bobot TIDAK ditulis di sini; semuanya masuk lewat parameter
 * (dari tabel job_role_kompetensi, kategori_kegiatan, parameter_perhitungan).
 *
 * Skor kegiatan per kompetensi:
 *   Σskor_k = Σ per kategori  min(Σ skor kegiatan kategori itu yang ditag k, batas_per_kompetensi)
 *   N_k     = min(Σskor_k / pembagi, 1)                    pembagi = 10
 *
 * Skor akademik per kompetensi (keputusan 29 Nov 2026):
 *   A_k = Σ(bobot_pemetaan · nilai_angka/100) / Σ bobot_pemetaan
 *         atas MK yang dipetakan ke k dan sudah_diambil = 1 (nilai_angka tidak NULL)
 *
 * Skor kompetensi:
 *   S_k = (A_k + N_k) / 2   jika A_k terdefinisi
 *   S_k = N_k               jika tidak (k tidak punya pemetaan MK yang sudah diambil)
 *
 * Kecocokan per job role (w_k = F_k / ΣF, terpisah HARD_SKILL & SOFT_SKILL):
 *   V_hard = Σ w_k · S_k ,  V_soft = Σ w_k · S_k
 *   V      = β · V_hard + (1 − β) · V_soft
 *   gap_k  = w_k · (1 − S_k)
 *   kompetensi terpenuhi jika S_k ≥ ambang_kelayakan
 *   layak jika V ≥ ambang_kelayakan
 *   peringkat = urutan V menurun (seri: id_job_profile kecil lebih dulu)
 *
 * Skor per peminatan (calculateMajorFitScores, keputusan 29 Nov 2026):
 *   rata-rata V dari job role di peminatan itu.
 */
class Perhitungan
{
    public const HARD_SKILL = 'HARD_SKILL';

    public const SOFT_SKILL = 'SOFT_SKILL';

    /** Presisi kolom DECIMAL(4,3) di database. */
    public const DESIMAL = 3;

    /**
     * N_k dari kegiatan non-akademik.
     *
     * @param  iterable<array{kode_kategori: string, skor: int, kompetensi: list<string>}>  $kegiatan
     * @param  array<string, int>  $batasPerKategori  kode_kategori => batas_per_kompetensi
     * @return array<string, float> kode_kompetensi => N_k (hanya kompetensi yang ditag)
     */
    public static function skorKegiatan(iterable $kegiatan, array $batasPerKategori, int $pembagi): array
    {
        $perKategori = []; // [kode_kategori][kode_kompetensi] => Σ skor

        foreach ($kegiatan as $k) {
            foreach (array_unique($k['kompetensi']) as $kode) {
                $perKategori[$k['kode_kategori']][$kode] = ($perKategori[$k['kode_kategori']][$kode] ?? 0) + (int) $k['skor'];
            }
        }

        $total = [];
        foreach ($perKategori as $kategori => $perKompetensi) {
            $batas = $batasPerKategori[$kategori] ?? 0;
            foreach ($perKompetensi as $kode => $skor) {
                $total[$kode] = ($total[$kode] ?? 0) + min($skor, $batas);
            }
        }

        return array_map(fn (int $skor) => min($skor / $pembagi, 1.0), $total);
    }

    /**
     * A_k dari nilai mata kuliah.
     *
     * @param  iterable<array{kode_mk: string, nilai_angka: ?int, sudah_diambil: bool}>  $nilai
     * @param  array<string, array<string, float>>  $pemetaan  kode_mk => [kode_kompetensi => bobot]
     * @return array<string, float> kode_kompetensi => A_k (hanya kompetensi yang terdefinisi)
     */
    public static function skorAkademik(iterable $nilai, array $pemetaan): array
    {
        $pembilang = [];
        $penyebut = [];

        foreach ($nilai as $n) {
            if (! $n['sudah_diambil'] || $n['nilai_angka'] === null) {
                continue;
            }

            foreach ($pemetaan[$n['kode_mk']] ?? [] as $kode => $bobot) {
                $pembilang[$kode] = ($pembilang[$kode] ?? 0) + $bobot * ($n['nilai_angka'] / 100);
                $penyebut[$kode] = ($penyebut[$kode] ?? 0) + $bobot;
            }
        }

        $hasil = [];
        foreach ($pembilang as $kode => $jumlah) {
            if ($penyebut[$kode] > 0) {
                $hasil[$kode] = min(max($jumlah / $penyebut[$kode], 0.0), 1.0);
            }
        }

        return $hasil;
    }

    /**
     * S_k untuk setiap kompetensi.
     *
     * @param  array<string, float>  $nk
     * @param  array<string, float>  $ak
     * @param  list<string>  $semuaKode  seluruh kode kompetensi master data
     * @return array<string, float>
     */
    public static function skorKompetensi(array $nk, array $ak, array $semuaKode): array
    {
        $hasil = [];
        foreach ($semuaKode as $kode) {
            $n = $nk[$kode] ?? 0.0;
            $hasil[$kode] = array_key_exists($kode, $ak) ? ($ak[$kode] + $n) / 2 : $n;
        }

        return $hasil;
    }

    /**
     * w_k = F_k / ΣF.
     *
     * @param  array<string, int>  $frekuensi
     * @return array<string, float>
     */
    public static function bobot(array $frekuensi): array
    {
        $total = array_sum($frekuensi);

        return $total > 0 ? array_map(fn (int $f) => $f / $total, $frekuensi) : [];
    }

    /**
     * Kecocokan semua job role + peringkatnya.
     *
     * @param  array<string, float>  $skor  kode_kompetensi => S_k
     * @param  array<int, array<string, array<string, int>>>  $frekuensi  id_job_profile => [jenis => [kode => F]]
     * @return array<int, array{nilai_hard: float, nilai_soft: float, nilai_preferensi: float, kompetensi_terpenuhi: int, total_kompetensi: int, layak: bool, peringkat: int}>
     */
    public static function kecocokan(array $skor, array $frekuensi, float $beta, float $ambang): array
    {
        $hasil = [];

        foreach ($frekuensi as $idJob => $perJenis) {
            $nilai = [];
            $terpenuhi = 0;
            $total = 0;

            foreach ([self::HARD_SKILL, self::SOFT_SKILL] as $jenis) {
                $nilai[$jenis] = 0.0;
                foreach (self::bobot($perJenis[$jenis] ?? []) as $kode => $w) {
                    $s = $skor[$kode] ?? 0.0;
                    $nilai[$jenis] += $w * $s;
                    $total++;
                    if (round($s, self::DESIMAL) >= $ambang) {
                        $terpenuhi++;
                    }
                }
            }

            $v = $beta * $nilai[self::HARD_SKILL] + (1 - $beta) * $nilai[self::SOFT_SKILL];

            $hasil[$idJob] = [
                'nilai_hard' => $nilai[self::HARD_SKILL],
                'nilai_soft' => $nilai[self::SOFT_SKILL],
                'nilai_preferensi' => $v,
                'kompetensi_terpenuhi' => $terpenuhi,
                'total_kompetensi' => $total,
                'layak' => round($v, self::DESIMAL) >= $ambang,
            ];
        }

        $urutan = array_keys($hasil);
        usort($urutan, fn (int $a, int $b) => [$hasil[$b]['nilai_preferensi'], $a] <=> [$hasil[$a]['nilai_preferensi'], $b]);
        foreach ($urutan as $i => $idJob) {
            $hasil[$idJob]['peringkat'] = $i + 1;
        }

        return $hasil;
    }

    /**
     * gap_k = w_k · (1 − S_k), terurut dari gap terbesar.
     *
     * @param  array<string, float>  $skor
     * @param  array<string, array<string, int>>  $frekuensiJob  [jenis => [kode => F]]
     * @return list<array{kode_kompetensi: string, jenis: string, bobot: float, skor: float, gap: float}>
     */
    public static function gap(array $skor, array $frekuensiJob): array
    {
        $baris = [];
        foreach ($frekuensiJob as $jenis => $f) {
            foreach (self::bobot($f) as $kode => $w) {
                $s = $skor[$kode] ?? 0.0;
                $baris[] = ['kode_kompetensi' => $kode, 'jenis' => $jenis, 'bobot' => $w, 'skor' => $s, 'gap' => $w * (1 - $s)];
            }
        }

        usort($baris, fn ($a, $b) => [$b['gap'], $a['kode_kompetensi']] <=> [$a['gap'], $b['kode_kompetensi']]);

        return $baris;
    }

    /**
     * Rata-rata V per peminatan.
     *
     * @param  array<int, float>  $preferensi  id_job_profile => V
     * @param  array<int, string>  $peminatanJob  id_job_profile => kode_peminatan
     * @return array<string, float>
     */
    public static function skorPeminatan(array $preferensi, array $peminatanJob): array
    {
        $kelompok = [];
        foreach ($preferensi as $idJob => $v) {
            if (isset($peminatanJob[$idJob])) {
                $kelompok[$peminatanJob[$idJob]][] = $v;
            }
        }

        return array_map(fn (array $v) => array_sum($v) / count($v), $kelompok);
    }
}
