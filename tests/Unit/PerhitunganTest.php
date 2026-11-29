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

    private const KONVERSI = ['A' => 1.0, 'AB' => 0.875, 'B' => 0.75, 'BC' => 0.625, 'C' => 0.5, 'D' => 0.25, 'E' => 0.0];

    /** @return array{kode_mk: string, nilai_angka: ?int, indeks: ?string, sudah_diambil: bool} */
    private static function mk(string $kode, ?int $angka, ?string $indeks = null, bool $diambil = true): array
    {
        return ['kode_mk' => $kode, 'nilai_angka' => $angka, 'indeks' => $indeks, 'sudah_diambil' => $diambil];
    }

    public function test_skor_mk_rata_rata_tertimbang_dan_mk_belum_diambil_bernilai_nol(): void
    {
        $pemetaan = ['MK1' => ['HS-PRG' => 0.6, 'HS-DB' => 0.4], 'MK2' => ['HS-DB' => 1.0], 'MK3' => ['HS-WEB' => 1.0, 'HS-DB' => 0.5]];
        $nilai = [self::mk('MK1', 80), self::mk('MK2', 60), self::mk('MK3', null, null, false)];

        $smk = Perhitungan::skorMataKuliah($nilai, $pemetaan, self::KONVERSI);

        $this->assertEqualsWithDelta(0.8, $smk['HS-PRG'], 1e-12);            // 0,6·0,8 / 0,6
        $this->assertEqualsWithDelta(0.92 / 1.9, $smk['HS-DB'], 1e-12);      // (0,4·0,8 + 1·0,6 + 0,5·0) / (0,4 + 1 + 0,5)
        $this->assertSame(0.0, $smk['HS-WEB']);                              // MK3 belum diambil → n = 0, tetap di pembagi
        $this->assertArrayNotHasKey('HS-AI', $smk);                          // tidak ada MK di pengajuan untuk HS-AI
    }

    public function test_belum_diambil_menurunkan_skor_mk(): void
    {
        $pemetaan = ['MK1' => ['HS-PRG' => 1.0], 'MK2' => ['HS-PRG' => 1.0]];

        $satu = Perhitungan::skorMataKuliah([self::mk('MK1', 90)], $pemetaan, self::KONVERSI);
        $dua = Perhitungan::skorMataKuliah([self::mk('MK1', 90), self::mk('MK2', null, null, false)], $pemetaan, self::KONVERSI);

        $this->assertEqualsWithDelta(0.9, $satu['HS-PRG'], 1e-12);
        $this->assertEqualsWithDelta(0.45, $dua['HS-PRG'], 1e-12);           // (0,9 + 0) / 2
    }

    public function test_konversi_indeks_dipakai_saat_nilai_angka_kosong(): void
    {
        $pemetaan = ['MK1' => ['HS-PRG' => 1.0], 'MK2' => ['HS-PRG' => 1.0]];

        $smk = Perhitungan::skorMataKuliah([self::mk('MK1', null, 'AB'), self::mk('MK2', null, 'C')], $pemetaan, self::KONVERSI);

        $this->assertEqualsWithDelta((0.875 + 0.5) / 2, $smk['HS-PRG'], 1e-12);
        // nilai_angka menang atas indeks
        $this->assertEqualsWithDelta(0.6, Perhitungan::nilaiMataKuliah(self::mk('MK1', 60, 'A'), self::KONVERSI), 1e-12);
    }

    public function test_skor_kompetensi_memakai_porsi_akademik_jika_ada_mk_selain_itu_nk(): void
    {
        $s = Perhitungan::skorKompetensi(['HS-PRG' => 1.0, 'HS-DB' => 0.4], ['HS-DB' => 0.8, 'HS-WEB' => 0.0], ['HS-PRG', 'HS-DB', 'HS-WEB', 'SS-ANL'], 0.5);

        $this->assertEqualsWithDelta(1.0, $s['HS-PRG'], 1e-12);   // tidak ada MK → N_k
        $this->assertEqualsWithDelta(0.6, $s['HS-DB'], 1e-12);    // 0,5·0,8 + 0,5·0,4
        $this->assertSame(0.0, $s['HS-WEB']);
        $this->assertSame(0.0, $s['SS-ANL']);

        // porsi lain: 0,7·0,8 + 0,3·0,4 = 0,68
        $this->assertEqualsWithDelta(0.68, Perhitungan::skorKompetensi(['HS-DB' => 0.4], ['HS-DB' => 0.8], ['HS-DB'], 0.7)['HS-DB'], 1e-12);
    }

    /** Contoh wajib CLAUDE.md bagian 7 (pemetaan PBO & WAD dari master data). */
    public function test_contoh_wajib_claude_md_pbo_85_wad_82_magang_prg(): void
    {
        $pemetaan = [
            'BBK1JAB3' => ['HS-PRG' => 1.0, 'HS-SDS' => 1.0, 'HS-ALG' => 0.5, 'HS-TST' => 0.5, 'SS-ANL' => 0.5, 'SS-DAD' => 0.5],
            'BBK2DAB3' => ['HS-WEB' => 1.0, 'HS-PRG' => 1.0, 'HS-DB' => 0.5, 'HS-SDLC' => 0.5, 'SS-CRE' => 0.5, 'SS-DAD' => 0.5, 'SS-CLL' => 0.5],
        ];
        $smk = Perhitungan::skorMataKuliah([self::mk('BBK1JAB3', 85), self::mk('BBK2DAB3', 82)], $pemetaan, self::KONVERSI);
        $nk = Perhitungan::skorKegiatan([['kode_kategori' => 'MAGANG', 'skor' => 5, 'kompetensi' => ['HS-PRG']]], self::BATAS, 10);
        $s = Perhitungan::skorKompetensi($nk, $smk, ['HS-PRG', 'HS-WEB'], 0.5);

        $this->assertEqualsWithDelta(0.835, $smk['HS-PRG'], 0.001);  // (0,85 + 0,82) / 2
        $this->assertEqualsWithDelta(0.5, $nk['HS-PRG'], 0.001);
        $this->assertEqualsWithDelta(0.6675, $s['HS-PRG'], 0.001);   // terpenuhi
        $this->assertEqualsWithDelta(0.82, $smk['HS-WEB'], 0.001);
        $this->assertEqualsWithDelta(0.41, $s['HS-WEB'], 0.001);     // belum terpenuhi

        $h = Perhitungan::kecocokan($s, [1 => ['HARD_SKILL' => ['HS-PRG' => 1, 'HS-WEB' => 1], 'SOFT_SKILL' => []]], 0.6, 0.5, 0.5);
        $this->assertSame(1, $h[1]['kompetensi_terpenuhi']);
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

        $h = Perhitungan::kecocokan($skor, $frekuensi, 0.6, 0.5, 0.5);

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
        $h = Perhitungan::kecocokan(['HS-PRG' => 0.5], [7 => $f, 3 => $f], 0.6, 0.5, 0.5);

        $this->assertSame(1, $h[3]['peringkat']);
        $this->assertSame(2, $h[7]['peringkat']);
    }

    public function test_ambang_terpenuhi_terpisah_dari_ambang_kelayakan(): void
    {
        $f = [1 => ['HARD_SKILL' => ['HS-PRG' => 1], 'SOFT_SKILL' => ['SS-ANL' => 1]]];
        $skor = ['HS-PRG' => 0.6, 'SS-ANL' => 0.6];   // V = 0,6

        $h = Perhitungan::kecocokan($skor, $f, 0.6, 0.5, 0.7);

        $this->assertSame(0, $h[1]['kompetensi_terpenuhi']);   // 0,6 < ambang_terpenuhi 0,7
        $this->assertTrue($h[1]['layak']);                     // 0,6 ≥ ambang_kelayakan 0,5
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
