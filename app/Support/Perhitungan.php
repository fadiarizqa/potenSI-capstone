<?php

namespace App\Support;

class Perhitungan
{
    public const HARD_SKILL = 'HARD_SKILL';

    public const SOFT_SKILL = 'SOFT_SKILL';

    public const DESIMAL = 3;

    public static function skorKegiatan(iterable $kegiatan, array $batasPerKategori, int $pembagi): array
    {
        $perKategori = [];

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

    public static function nilaiMataKuliah(array $n, array $konversiIndeks): float
    {
        if (! $n['sudah_diambil']) {
            return 0.0;
        }

        $skala = $n['nilai_angka'] !== null
            ? $n['nilai_angka'] / 100
            : ($konversiIndeks[$n['indeks'] ?? ''] ?? 0.0);

        return min(max($skala, 0.0), 1.0);
    }

    public static function skorMataKuliah(iterable $nilai, array $pemetaan, array $konversiIndeks): array
    {
        $pembilang = [];
        $penyebut = [];

        foreach ($nilai as $n) {
            $nm = self::nilaiMataKuliah($n, $konversiIndeks);

            foreach ($pemetaan[$n['kode_mk']] ?? [] as $kode => $bobot) {
                $pembilang[$kode] = ($pembilang[$kode] ?? 0) + $bobot * $nm;
                $penyebut[$kode] = ($penyebut[$kode] ?? 0) + $bobot;
            }
        }

        $hasil = [];
        foreach ($penyebut as $kode => $jumlahBobot) {
            if ($jumlahBobot > 0) {
                $hasil[$kode] = $pembilang[$kode] / $jumlahBobot;
            }
        }

        return $hasil;
    }

    public static function skorKompetensi(array $nk, array $smk, array $semuaKode, float $porsiAkademik): array
    {
        $hasil = [];
        foreach ($semuaKode as $kode) {
            $n = $nk[$kode] ?? 0.0;
            $hasil[$kode] = array_key_exists($kode, $smk)
                ? $porsiAkademik * $smk[$kode] + (1 - $porsiAkademik) * $n
                : $n;
        }

        return $hasil;
    }

    public static function bobot(array $frekuensi): array
    {
        $total = array_sum($frekuensi);

        return $total > 0 ? array_map(fn (int $f) => $f / $total, $frekuensi) : [];
    }

    public static function kecocokan(array $skor, array $frekuensi, float $beta, float $ambangKelayakan, float $ambangTerpenuhi): array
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
                    if (round($s, self::DESIMAL) >= $ambangTerpenuhi) {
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
                'layak' => round($v, self::DESIMAL) >= $ambangKelayakan,
            ];
        }

        $urutan = array_keys($hasil);
        usort($urutan, fn (int $a, int $b) => [$hasil[$b]['nilai_preferensi'], $a] <=> [$hasil[$a]['nilai_preferensi'], $b]);
        foreach ($urutan as $i => $idJob) {
            $hasil[$idJob]['peringkat'] = $i + 1;
        }

        return $hasil;
    }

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
