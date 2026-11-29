<?php

namespace Tests\Unit;

use App\Support\Perhitungan;
use PHPUnit\Framework\TestCase;

/**
 * Rumus CLAUDE.md bagian 4 dengan data kecil yang dihitung manual (angka harapan
 * ditulis di komentar). Tes ini TIDAK boleh diubah supaya lolos — perbaiki kodenya.
 */
class PerhitunganTest extends TestCase
{
    private const BATAS = ['MAGANG' => 10, 'SERTIFIKAT' => 8, 'LOMBA' => 6, 'PELATIHAN' => 4, 'SEMINAR' => 2];

    public function test_skor_kegiatan_dibatasi_per_kategori_lalu_min_1(): void
    {
        $nk = Perhitungan::skorKegiatan([
            // Magang ditag HS-PRG: 5 + 5 + 4 = 14 → dibatasi 10
            ['kode_kategori' => 'MAGANG', 'skor' => 5, 'kompetensi' => ['HS-PRG']],
            ['kode_kategori' => 'MAGANG', 'skor' => 5, 'kompetensi' => ['HS-PRG']],
            ['kode_kategori' => 'MAGANG', 'skor' => 4, 'kompetensi' => ['HS-PRG']],
            // Sertifikat 4 → HS-PRG +4 (total 14 → 14/10 → min 1 = 1), HS-DB 4 → 0,4
            ['kode_kategori' => 'SERTIFIKAT', 'skor' => 4, 'kompetensi' => ['HS-PRG', 'HS-DB']],
            // Seminar 1 × 3 = 3 → dibatasi 2 → 0,2
            ['kode_kategori' => 'SEMINAR', 'skor' => 1, 'kompetensi' => ['SS-ANL']],
            ['kode_kategori' => 'SEMINAR', 'skor' => 1, 'kompetensi' => ['SS-ANL']],
            ['kode_kategori' => 'SEMINAR', 'skor' => 1, 'kompetensi' => ['SS-ANL']],
        ], self::BATAS, 10);

        $this->assertEqualsWithDelta(1.0, $nk['HS-PRG'], 1e-12);
        $this->assertEqualsWithDelta(0.4, $nk['HS-DB'], 1e-12);
        $this->assertEqualsWithDelta(0.2, $nk['SS-ANL'], 1e-12);
        $this->assertArrayNotHasKey('HS-WEB', $nk);
    }

    public function test_tag_ganda_dalam_satu_kegiatan_dihitung_sekali(): void
    {
        $nk = Perhitungan::skorKegiatan([['kode_kategori' => 'LOMBA', 'skor' => 3, 'kompetensi' => ['HS-PRG', 'HS-PRG']]], self::BATAS, 10);

        $this->assertEqualsWithDelta(0.3, $nk['HS-PRG'], 1e-12);
    }

    public function test_skor_akademik_rata_rata_tertimbang_hanya_mk_yang_diambil(): void
    {
        $pemetaan = ['MK1' => ['HS-PRG' => 0.6, 'HS-DB' => 0.4], 'MK2' => ['HS-DB' => 1.0], 'MK3' => ['HS-WEB' => 1.0]];
        $nilai = [
            ['kode_mk' => 'MK1', 'nilai_angka' => 80, 'sudah_diambil' => true],
            ['kode_mk' => 'MK2', 'nilai_angka' => 60, 'sudah_diambil' => true],
            ['kode_mk' => 'MK3', 'nilai_angka' => null, 'sudah_diambil' => false],
        ];

        $ak = Perhitungan::skorAkademik($nilai, $pemetaan);

        $this->assertEqualsWithDelta(0.8, $ak['HS-PRG'], 1e-12);             // 0,6·0,8 / 0,6
        $this->assertEqualsWithDelta(0.92 / 1.4, $ak['HS-DB'], 1e-12);       // (0,4·0,8 + 1·0,6) / 1,4
        $this->assertArrayNotHasKey('HS-WEB', $ak);                          // MK belum diambil → A_k tidak terdefinisi
    }

    public function test_skor_kompetensi_rata_rata_jika_ada_ak_selain_itu_nk(): void
    {
        $s = Perhitungan::skorKompetensi(['HS-PRG' => 1.0, 'HS-DB' => 0.4], ['HS-DB' => 0.8], ['HS-PRG', 'HS-DB', 'SS-ANL']);

        $this->assertEqualsWithDelta(1.0, $s['HS-PRG'], 1e-12);
        $this->assertEqualsWithDelta(0.6, $s['HS-DB'], 1e-12);   // (0,8 + 0,4) / 2
        $this->assertSame(0.0, $s['SS-ANL']);
    }

    public function test_bobot_f_per_sigma_f_berjumlah_satu(): void
    {
        $w = Perhitungan::bobot(['A' => 8, 'B' => 4, 'C' => 3]);

        $this->assertEqualsWithDelta(8 / 15, $w['A'], 1e-12);
        $this->assertEqualsWithDelta(1.0, array_sum($w), 1e-9);
    }

    public function test_kecocokan_peringkat_dan_kelayakan(): void
    {
        $skor = ['HS-PRG' => 1.0, 'HS-DB' => 0.6, 'SS-ANL' => 0.2, 'SS-X-KOM' => 0.0];
        $frekuensi = [
            1 => ['HARD_SKILL' => ['HS-PRG' => 3, 'HS-DB' => 1], 'SOFT_SKILL' => ['SS-ANL' => 1, 'SS-X-KOM' => 1]],
            2 => ['HARD_SKILL' => ['HS-DB' => 2], 'SOFT_SKILL' => ['SS-ANL' => 2]],
        ];

        $h = Perhitungan::kecocokan($skor, $frekuensi, 0.6, 0.5);

        // Job 1: V_hard = 0,75·1 + 0,25·0,6 = 0,9 ; V_soft = 0,5·0,2 = 0,1 ; V = 0,54 + 0,04 = 0,58
        $this->assertEqualsWithDelta(0.9, $h[1]['nilai_hard'], 1e-12);
        $this->assertEqualsWithDelta(0.1, $h[1]['nilai_soft'], 1e-12);
        $this->assertEqualsWithDelta(0.58, $h[1]['nilai_preferensi'], 1e-12);
        $this->assertSame(2, $h[1]['kompetensi_terpenuhi']);   // PRG & DB ≥ 0,5
        $this->assertSame(4, $h[1]['total_kompetensi']);
        $this->assertTrue($h[1]['layak']);
        $this->assertSame(1, $h[1]['peringkat']);

        // Job 2: V = 0,6·0,6 + 0,4·0,2 = 0,44 → tidak layak, peringkat 2
        $this->assertEqualsWithDelta(0.44, $h[2]['nilai_preferensi'], 1e-12);
        $this->assertSame(1, $h[2]['kompetensi_terpenuhi']);
        $this->assertFalse($h[2]['layak']);
        $this->assertSame(2, $h[2]['peringkat']);
    }

    public function test_peringkat_seri_diurutkan_id_job_terkecil(): void
    {
        $f = ['HARD_SKILL' => ['HS-PRG' => 1], 'SOFT_SKILL' => ['SS-ANL' => 1]];
        $h = Perhitungan::kecocokan(['HS-PRG' => 0.5], [7 => $f, 3 => $f], 0.6, 0.5);

        $this->assertSame(1, $h[3]['peringkat']);
        $this->assertSame(2, $h[7]['peringkat']);
    }

    public function test_gap_terurut_dari_terbesar(): void
    {
        $gap = Perhitungan::gap(
            ['HS-PRG' => 1.0, 'HS-DB' => 0.6, 'SS-ANL' => 0.2],
            ['HARD_SKILL' => ['HS-PRG' => 3, 'HS-DB' => 1], 'SOFT_SKILL' => ['SS-ANL' => 1, 'SS-X-KOM' => 1]],
        );

        // KOM 0,5·1 = 0,5 ; ANL 0,5·0,8 = 0,4 ; DB 0,25·0,4 = 0,1 ; PRG 0
        $this->assertSame(['SS-X-KOM', 'SS-ANL', 'HS-DB', 'HS-PRG'], array_column($gap, 'kode_kompetensi'));
        $this->assertEqualsWithDelta(0.1, $gap[2]['gap'], 1e-12);
    }

    public function test_skor_peminatan_rata_rata_v(): void
    {
        $s = Perhitungan::skorPeminatan([1 => 0.58, 2 => 0.44, 3 => 0.3], [1 => 'EISD', 2 => 'EISD', 3 => 'EDM']);

        $this->assertEqualsWithDelta(0.51, $s['EISD'], 1e-12);
        $this->assertEqualsWithDelta(0.3, $s['EDM'], 1e-12);
    }
}
