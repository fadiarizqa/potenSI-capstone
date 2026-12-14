<?php

namespace App\Support;

/**
 * Rumus SAW PotenSI, Master Data v1.3 bagian 4. Fungsi murni (tanpa database) yang
 * mengikuti docs/bobot_potensi.py; nama fungsi Python dicantumkan di tiap komentar.
 */
class Perhitungan
{
    public const HARD_SKILL = 'HARD_SKILL';

    public const SOFT_SKILL = 'SOFT_SKILL';

    public const UTAMA = 'UTAMA';

    public const PENDUKUNG = 'PENDUKUNG';

    public const KUAT = 'KUAT';

    public const TERPENUHI = 'TERPENUHI';

    public const BELUM = 'BELUM';

    /** Presisi simpan skor dan V (DECIMAL(5,4) di ERD v4). */
    public const DESIMAL = 4;

    public const INDEKS_MAKS = 4.0;

    public const MAGANG = 'MAGANG';

    public const SKOR_MAGANG_TIDAK_RELEVAN = 2;

    /** hitung_bobot: w_k = F_k / ΣF untuk satu jenis. */
    public static function bobot(array $frekuensi): array
    {
        $frekuensi = array_filter($frekuensi, fn ($f) => $f > 0);
        $total = array_sum($frekuensi);

        return $total > 0 ? array_map(fn ($f) => $f / $total, $frekuensi) : [];
    }

    /**
     * hitung_skor_akademik untuk semua kompetensi sekaligus.
     * A_k = [Σ indeks·SKS·f / Σ SKS·f] / 4, hanya MK yang sudah diambil dan punya nilai huruf.
     *
     * @param  iterable<array{kode_mk:string, sks:int, indeks:?string, sudah_diambil:bool}>  $nilai
     * @param  array<string, array<string, float>>  $pemetaan  [kode_mk][kode_kompetensi] = f_m
     * @param  array<string, float>  $skalaIndeks  huruf → indeks 0–4
     * @return array<string, float> hanya kompetensi yang punya minimal satu MK terhitung
     */
    public static function skorAkademik(iterable $nilai, array $pemetaan, array $skalaIndeks): array
    {
        $pembilang = [];
        $penyebut = [];

        foreach ($nilai as $n) {
            if (! $n['sudah_diambil'] || $n['indeks'] === null || $n['indeks'] === '') {
                continue;
            }
            if (! array_key_exists($n['indeks'], $skalaIndeks)) {
                throw new \InvalidArgumentException("Nilai huruf tidak dikenal: {$n['indeks']} ({$n['kode_mk']})");
            }
            if ((int) $n['sks'] <= 0) {
                throw new \InvalidArgumentException("SKS harus > 0 ({$n['kode_mk']})");
            }

            foreach ($pemetaan[$n['kode_mk']] ?? [] as $kode => $f) {
                $pembilang[$kode] = ($pembilang[$kode] ?? 0) + $skalaIndeks[$n['indeks']] * $n['sks'] * $f;
                $penyebut[$kode] = ($penyebut[$kode] ?? 0) + $n['sks'] * $f;
            }
        }

        $hasil = [];
        foreach ($penyebut as $kode => $p) {
            if ($p > 0) {
                $hasil[$kode] = $pembilang[$kode] / $p / self::INDEKS_MAKS;
            }
        }

        return $hasil;
    }

    /** Kegiatan.relevan: minimal satu tag hard skill disetujui. */
    public static function relevan(array $tag): bool
    {
        foreach ($tag as $t) {
            if ($t['disetujui'] && $t['jenis'] === self::HARD_SKILL) {
                return true;
            }
        }

        return false;
    }

    /**
     * validasi_kegiatan: daftar pelanggaran aturan (kosong = valid). Kegiatan yang tidak
     * valid dilewati saat menghitung.
     *
     * @param  array{kode_kategori:string, skor:int, dihitung:bool, tag:list<array{kode:string, jenis:string, peran:string, disetujui:bool}>}  $k
     */
    public static function validasiKegiatan(array $k, int $skorMaks): array
    {
        $galat = [];
        if ($k['skor'] < 0 || $k['skor'] > $skorMaks) {
            $galat[] = "Skor {$k['skor']} di luar 0–{$skorMaks} untuk {$k['kode_kategori']}";
        }
        foreach ([self::HARD_SKILL, self::SOFT_SKILL] as $jenis) {
            $tag = array_values(array_filter($k['tag'], fn ($t) => $t['jenis'] === $jenis));
            $utama = count(array_filter($tag, fn ($t) => $t['peran'] === self::UTAMA));
            $pendukung = count($tag) - $utama;
            if ($tag && $utama !== 1) {
                $galat[] = "Tag {$jenis}: harus tepat 1 utama, didapat {$utama}";
            }
            if ($pendukung > 2) {
                $galat[] = "Tag {$jenis}: maksimal 2 pendukung, didapat {$pendukung}";
            }
            if (count(array_unique(array_column($tag, 'kode'))) !== count($tag)) {
                $galat[] = "Tag {$jenis}: kode kompetensi ganda";
            }
        }
        if (! $k['tag']) {
            $galat[] = 'Kegiatan belum punya tag';
        }
        if ($k['dihitung'] && ! self::relevan($k['tag'])
            && $k['kode_kategori'] === self::MAGANG && $k['skor'] > self::SKOR_MAGANG_TIDAK_RELEVAN) {
            $galat[] = 'Magang tidak relevan: skor maksimal 2';
        }

        return $galat;
    }

    /**
     * hitung_skor_kegiatan untuk semua kompetensi sekaligus.
     * N_k = min(Σ_kategori min(Σ skor·f_tag, batas) / T, 1). Hanya kegiatan diverifikasi dan tag
     * disetujui; kegiatan tidak relevan hanya menyumbang soft skill.
     *
     * @param  array<string, int>  $batasPerKategori
     * @param  array<string, float>  $fTag  peran → f_tag
     * @return array<string, float>
     */
    public static function skorKegiatan(iterable $kegiatan, array $batasPerKategori, float $pembagi, array $fTag): array
    {
        $perKategori = [];

        foreach ($kegiatan as $k) {
            if (! $k['dihitung']) {
                continue;
            }
            $relevan = self::relevan($k['tag']);
            foreach ($k['tag'] as $t) {
                if (! $t['disetujui'] || ($t['jenis'] === self::HARD_SKILL && ! $relevan)) {
                    continue;
                }
                $perKategori[$k['kode_kategori']][$t['kode']] = ($perKategori[$k['kode_kategori']][$t['kode']] ?? 0)
                    + $k['skor'] * $fTag[$t['peran']];
            }
        }

        $total = [];
        foreach ($perKategori as $kategori => $perKompetensi) {
            foreach ($perKompetensi as $kode => $skor) {
                $total[$kode] = ($total[$kode] ?? 0) + min($skor, $batasPerKategori[$kategori] ?? 0);
            }
        }

        return array_map(fn ($s) => min($s / $pembagi, 1.0), $total);
    }

    /** skor_gabungan: S_k = α·A_k + (1−α)·N_k, atau N_k bila A_k tidak tersedia. */
    public static function skorGabungan(?float $a, float $n, float $alpha): float
    {
        return $a === null ? $n : $alpha * $a + (1 - $alpha) * $n;
    }

    /** status_kompetensi. */
    public static function status(float $s, float $ambangKuat, float $ambangTerpenuhi): string
    {
        return match (true) {
            $s >= $ambangKuat => self::KUAT,
            $s >= $ambangTerpenuhi => self::TERPENUHI,
            default => self::BELUM,
        };
    }

    /**
     * hitung_skor_kompetensi untuk daftar kompetensi.
     *
     * @return array<string, array{akademik:?float, kegiatan:float, gabungan:float, status:string}>
     */
    public static function skorKompetensi(array $semuaKode, array $akademik, array $kegiatan, float $alpha, float $ambangKuat, float $ambangTerpenuhi): array
    {
        $hasil = [];
        foreach ($semuaKode as $kode) {
            $a = $akademik[$kode] ?? null;
            $n = $kegiatan[$kode] ?? 0.0;
            $s = self::skorGabungan($a, $n, $alpha);
            $hasil[$kode] = ['akademik' => $a, 'kegiatan' => $n, 'gabungan' => $s, 'status' => self::status($s, $ambangKuat, $ambangTerpenuhi)];
        }

        return $hasil;
    }

    /**
     * Gap prioritas satu job role: hanya kompetensi dengan S < ambang_terpenuhi, urut
     * (−gap, kode), maksimal $maks per jenis. $maks = null untuk semua kompetensi belum terpenuhi.
     *
     * @param  array<string, array<string, int>>  $frekuensiJob  [jenis][kode] = F
     * @return list<array{kode_kompetensi:string, jenis:string, bobot:float, skor:float, gap:float}>
     */
    public static function gap(array $skor, array $frekuensiJob, float $ambangTerpenuhi, ?int $maks = null): array
    {
        $hasil = [];
        foreach ([self::HARD_SKILL, self::SOFT_SKILL] as $jenis) {
            $kandidat = [];
            foreach (self::bobot($frekuensiJob[$jenis] ?? []) as $kode => $w) {
                $s = $skor[$kode] ?? 0.0;
                if ($s < $ambangTerpenuhi) {
                    $kandidat[] = ['kode_kompetensi' => $kode, 'jenis' => $jenis, 'bobot' => $w, 'skor' => $s, 'gap' => $w * (1 - $s)];
                }
            }
            usort($kandidat, fn ($a, $b) => [$b['gap'], $a['kode_kompetensi']] <=> [$a['gap'], $b['kode_kompetensi']]);
            array_push($hasil, ...($maks === null ? $kandidat : array_slice($kandidat, 0, $maks)));
        }

        return $hasil;
    }

    /**
     * hitung_kecocokan + urutkan_hasil untuk semua job role.
     *
     * @param  array<string, float>  $skor  S_k
     * @param  array<int, array<string, array<string, int>>>  $frekuensi  [idJob][jenis][kode] = F
     * @param  array<int, string>  $kodeJob  idJob → kode job role (pemecah seri peringkat)
     */
    public static function kecocokan(array $skor, array $frekuensi, array $kodeJob, float $beta, float $ambangKelayakan, float $ambangTerpenuhi, int $gapMaks): array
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
                    if ($s >= $ambangTerpenuhi) {
                        $terpenuhi++;
                    }
                }
            }

            $v = $beta * $nilai[self::HARD_SKILL] + (1 - $beta) * $nilai[self::SOFT_SKILL];

            $hasil[$idJob] = [
                'nilai_hard' => $nilai[self::HARD_SKILL],
                'nilai_soft' => $nilai[self::SOFT_SKILL],
                'nilai_preferensi' => $v,
                'layak' => $v >= $ambangKelayakan,
                'kompetensi_terpenuhi' => $terpenuhi,
                'total_kompetensi' => $total,
                'gap' => self::gap($skor, $perJenis, $ambangTerpenuhi, $gapMaks),
            ];
        }

        $urutan = array_keys($hasil);
        usort($urutan, fn ($a, $b) => [$hasil[$b]['nilai_preferensi'], (string) ($kodeJob[$a] ?? $a)]
            <=> [$hasil[$a]['nilai_preferensi'], (string) ($kodeJob[$b] ?? $b)]);
        foreach ($urutan as $i => $idJob) {
            $hasil[$idJob]['peringkat'] = $i + 1;
        }

        return $hasil;
    }

    /**
     * hitung_skor_peminatan: skor = V tertinggi; seri dipecah rata-rata V lalu kode.
     *
     * @return array<string, array{skor:float, rata_rata_v:float, peringkat:int}> urut peringkat
     */
    public static function skorPeminatan(array $preferensi, array $peminatanJob): array
    {
        $kelompok = [];
        foreach ($preferensi as $idJob => $v) {
            if (isset($peminatanJob[$idJob])) {
                $kelompok[$peminatanJob[$idJob]][] = $v;
            }
        }

        $data = [];
        foreach ($kelompok as $kode => $v) {
            $data[] = [$kode, max($v), array_sum($v) / count($v)];
        }
        usort($data, fn ($a, $b) => [$b[1], $b[2], $a[0]] <=> [$a[1], $a[2], $b[0]]);

        $hasil = [];
        foreach ($data as $i => [$kode, $skor, $rata]) {
            $hasil[$kode] = ['skor' => $skor, 'rata_rata_v' => $rata, 'peringkat' => $i + 1];
        }

        return $hasil;
    }
}
