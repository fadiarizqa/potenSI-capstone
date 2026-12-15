<?php

namespace Tests\Unit;

use App\Support\Perhitungan;
use PHPUnit\Framework\TestCase;

/** Rumus Master Data v1.3 bagian 4; padanan docs/test_bobot_potensi.py. */
class PerhitunganTest extends TestCase
{
    private const BATAS = ['MAGANG' => 10, 'SERTIFIKAT' => 8, 'LOMBA' => 6, 'PELATIHAN' => 4, 'SEMINAR' => 2];

    private const F_TAG = ['UTAMA' => 1.0, 'PENDUKUNG' => 0.5];

    private const SKALA = ['A' => 4.0, 'AB' => 3.5, 'B' => 3.0, 'BC' => 2.5, 'C' => 2.0, 'D' => 1.0, 'E' => 0.0];

    private static function tag(string $kode, string $peran = 'UTAMA', bool $disetujui = true): array
    {
        return ['kode' => $kode, 'jenis' => str_starts_with($kode, 'HS-') ? 'HARD_SKILL' : 'SOFT_SKILL', 'peran' => $peran, 'disetujui' => $disetujui];
    }

    private static function keg(string $kategori, int $skor, array $tag, bool $dihitung = true): array
    {
        return ['kode_kategori' => $kategori, 'skor' => $skor, 'dihitung' => $dihitung, 'tag' => $tag];
    }

    private static function mk(string $kode, ?string $indeks, int $sks = 3, bool $diambil = true): array
    {
        return ['kode_mk' => $kode, 'sks' => $sks, 'indeks' => $indeks, 'sudah_diambil' => $diambil];
    }

    public function test_skor_akademik_rata_rata_tertimbang_sks_dan_f_dibagi_4(): void
    {
        $pemetaan = ['MK1' => ['HS-PRG' => 1.0], 'MK2' => ['HS-PRG' => 0.5], 'MK3' => ['HS-PRG' => 1.0]];
        $a = Perhitungan::skorAkademik([self::mk('MK1', 'A', 4), self::mk('MK2', 'C'), self::mk('MK3', null, 3, false)], $pemetaan, self::SKALA);

        // (4·4·1 + 2·3·0,5) / (4·1 + 3·0,5) / 4 = 19 / 5,5 / 4
        $this->assertEqualsWithDelta(19 / 5.5 / 4, $a['HS-PRG'], 1e-12);
    }

    public function test_skor_akademik_tidak_tersedia_bila_tidak_ada_mk_terhitung(): void
    {
        $a = Perhitungan::skorAkademik([self::mk('MK1', null, 3, false), self::mk('MK2', null)], ['MK1' => ['HS-PRG' => 1.0], 'MK2' => ['HS-DB' => 1.0]], self::SKALA);

        $this->assertSame([], $a);
        $this->assertEqualsWithDelta(0.3, Perhitungan::skorGabungan(null, 0.3, 0.6), 1e-12, 'S_k = N_k bila A_k tidak tersedia');
        $this->assertEqualsWithDelta(0.6 * 0.8 + 0.4 * 0.3, Perhitungan::skorGabungan(0.8, 0.3, 0.6), 1e-12);
    }

    public function test_skor_kegiatan_f_tag_batas_kategori_dan_min_1(): void
    {
        $nk = Perhitungan::skorKegiatan([
            self::keg('MAGANG', 5, [self::tag('HS-PRG'), self::tag('HS-DB', 'PENDUKUNG')]),
            self::keg('MAGANG', 5, [self::tag('HS-PRG')]),
            self::keg('MAGANG', 4, [self::tag('HS-PRG')]),
            self::keg('SERTIFIKAT', 4, [self::tag('HS-PRG'), self::tag('HS-DB', 'PENDUKUNG')]),
            self::keg('SEMINAR', 1, [self::tag('HS-PRG'), self::tag('SS-ANL')]),
            self::keg('SEMINAR', 1, [self::tag('HS-PRG'), self::tag('SS-ANL')]),
            self::keg('SEMINAR', 1, [self::tag('HS-PRG'), self::tag('SS-ANL')]),
        ], self::BATAS, 10, self::F_TAG);

        $this->assertEqualsWithDelta(1.0, $nk['HS-PRG'], 1e-12, 'min(10,10)+4+min(3,2) = 16 → 1');
        $this->assertEqualsWithDelta((2.5 + 2) / 10, $nk['HS-DB'], 1e-12, 'pendukung × 0,5');
        $this->assertEqualsWithDelta(0.2, $nk['SS-ANL'], 1e-12, 'seminar dibatasi 2');
    }

    public function test_kegiatan_belum_diverifikasi_dan_tag_ditolak_tidak_dihitung(): void
    {
        $nk = Perhitungan::skorKegiatan([
            self::keg('LOMBA', 3, [self::tag('HS-PRG'), self::tag('SS-ANL')], dihitung: false),
            self::keg('LOMBA', 2, [self::tag('HS-DB'), self::tag('HS-WEB', 'PENDUKUNG', false), self::tag('SS-CRE')]),
        ], self::BATAS, 10, self::F_TAG);

        $this->assertArrayNotHasKey('HS-PRG', $nk);
        $this->assertArrayNotHasKey('SS-ANL', $nk);
        $this->assertArrayNotHasKey('HS-WEB', $nk);
        $this->assertEqualsWithDelta(0.2, $nk['HS-DB'], 1e-12);
    }

    public function test_kegiatan_tidak_relevan_hanya_menyumbang_soft_skill(): void
    {
        $tag = [self::tag('HS-PRG', 'UTAMA', false), self::tag('SS-DAD'), self::tag('SS-EAL', 'PENDUKUNG')];
        $this->assertFalse(Perhitungan::relevan($tag));

        $nk = Perhitungan::skorKegiatan([self::keg('MAGANG', 2, $tag)], self::BATAS, 10, self::F_TAG);
        $this->assertSame(['SS-DAD' => 0.2, 'SS-EAL' => 0.1], $nk);

        $this->assertSame([], Perhitungan::validasiKegiatan(self::keg('MAGANG', 2, $tag), 5));
        $this->assertContains('Magang tidak relevan: skor maksimal 2', Perhitungan::validasiKegiatan(self::keg('MAGANG', 5, $tag), 5));
    }

    public function test_validasi_tag_tepat_satu_utama_maksimal_dua_pendukung(): void
    {
        $galat = Perhitungan::validasiKegiatan(self::keg('LOMBA', 3, [
            self::tag('HS-PRG', 'PENDUKUNG'), self::tag('HS-DB', 'PENDUKUNG'), self::tag('HS-WEB', 'PENDUKUNG'), self::tag('SS-ANL'),
        ]), 3);

        $this->assertContains('Tag HARD_SKILL: harus tepat 1 utama, didapat 0', $galat);
        $this->assertContains('Tag HARD_SKILL: maksimal 2 pendukung, didapat 3', $galat);
        $this->assertContains('Skor 4 di luar 0–3 untuk LOMBA', Perhitungan::validasiKegiatan(self::keg('LOMBA', 4, [self::tag('HS-PRG')]), 3));
    }

    public function test_status_kompetensi(): void
    {
        $this->assertSame('KUAT', Perhitungan::status(0.75, 0.75, 0.5));
        $this->assertSame('TERPENUHI', Perhitungan::status(0.5, 0.75, 0.5));
        $this->assertSame('BELUM', Perhitungan::status(0.4999, 0.75, 0.5));
    }

    public function test_bobot_f_per_sigma_f_berjumlah_satu(): void
    {
        $w = Perhitungan::bobot(['A' => 8, 'B' => 4, 'C' => 3]);

        $this->assertEqualsWithDelta(8 / 15, $w['A'], 1e-12);
        $this->assertEqualsWithDelta(1.0, array_sum($w), 1e-9);
        $this->assertSame([], Perhitungan::bobot([]));
    }

    public function test_kecocokan_v_kelayakan_terpenuhi_dan_gap(): void
    {
        $skor = ['HS-PRG' => 1.0, 'HS-DB' => 0.6, 'SS-ANL' => 0.2, 'SS-X-KOM' => 0.0];
        $frekuensi = [
            1 => ['HARD_SKILL' => ['HS-PRG' => 3, 'HS-DB' => 1], 'SOFT_SKILL' => ['SS-ANL' => 1, 'SS-X-KOM' => 1]],
            2 => ['HARD_SKILL' => ['HS-DB' => 2], 'SOFT_SKILL' => ['SS-ANL' => 2]],
        ];

        $h = Perhitungan::kecocokan($skor, $frekuensi, [1 => 'A-1', 2 => 'A-2'], 0.6, 0.5, 0.5, 3);

        $this->assertEqualsWithDelta(0.9, $h[1]['nilai_hard'], 1e-12);
        $this->assertEqualsWithDelta(0.1, $h[1]['nilai_soft'], 1e-12);
        $this->assertEqualsWithDelta(0.58, $h[1]['nilai_preferensi'], 1e-12);
        $this->assertSame(2, $h[1]['kompetensi_terpenuhi']);
        $this->assertSame(4, $h[1]['total_kompetensi']);
        $this->assertTrue($h[1]['layak']);
        $this->assertSame(1, $h[1]['peringkat']);
        $this->assertSame(['SS-X-KOM', 'SS-ANL'], array_column($h[1]['gap'], 'kode_kompetensi'), 'hanya S < 0,5; hard tidak ada gap');

        $this->assertEqualsWithDelta(0.44, $h[2]['nilai_preferensi'], 1e-12);
        $this->assertFalse($h[2]['layak']);
        $this->assertSame(2, $h[2]['peringkat']);
    }

    public function test_gap_maksimal_tiga_per_jenis_urut_gap_lalu_kode(): void
    {
        $f = ['HARD_SKILL' => ['HS-A' => 1, 'HS-B' => 1, 'HS-C' => 1, 'HS-D' => 1, 'HS-E' => 2], 'SOFT_SKILL' => ['SS-A' => 1]];
        $gap = Perhitungan::gap(['HS-E' => 0.9], $f, 0.5, 3);

        $this->assertSame(['HS-A', 'HS-B', 'HS-C', 'SS-A'], array_column($gap, 'kode_kompetensi'));
    }

    public function test_peringkat_seri_diurutkan_kode_job_role(): void
    {
        $f = ['HARD_SKILL' => ['HS-PRG' => 1], 'SOFT_SKILL' => ['SS-ANL' => 1]];
        $h = Perhitungan::kecocokan(['HS-PRG' => 0.5], [3 => $f, 7 => $f], [3 => 'SAG-ITG', 7 => 'EDM-DA'], 0.6, 0.5, 0.5, 3);

        $this->assertSame(1, $h[7]['peringkat'], 'EDM-DA < SAG-ITG');
        $this->assertSame(2, $h[3]['peringkat']);
    }

    public function test_skor_peminatan_v_tertinggi_seri_pakai_rata_rata(): void
    {
        $s = Perhitungan::skorPeminatan([1 => 0.6, 2 => 0.2, 3 => 0.6, 4 => 0.5, 5 => 0.1], [1 => 'EISD', 2 => 'EISD', 3 => 'EDM', 4 => 'EDM', 5 => 'SAG']);

        $this->assertSame(['EDM', 'EISD', 'SAG'], array_keys($s));
        $this->assertEqualsWithDelta(0.6, $s['EISD']['skor'], 1e-12);
        $this->assertEqualsWithDelta(0.55, $s['EDM']['rata_rata_v'], 1e-12);
        $this->assertSame(3, $s['SAG']['peringkat']);
    }
}
