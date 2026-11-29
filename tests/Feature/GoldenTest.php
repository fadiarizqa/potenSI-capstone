<?php

namespace Tests\Feature;

use App\Enums\StatusPengajuan;
use App\Models\Mahasiswa;
use App\Models\PengajuanProfil;
use App\Models\ProfilTalenta;
use App\Support\DataAkademik;
use App\Support\Perhitungan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GoldenTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private const TOLERANSI = 0.001 + 1e-9;

    private const NILAI = [
        'BBK2AAB3' => [78, 'AB'],
        'BBK1JAB3' => [85, 'A'],
        'BBK2DAB3' => [82, 'A'],
        'BBK3EAB3' => [75, 'AB'],
    ];

    private const SKOR = [
        'SS-DAD' => 0.8675, 'HS-TST' => 0.8500, 'HS-PRG' => 0.6675, 'HS-SDLC' => 0.6375,
        'SS-EAL' => 0.6325, 'SS-X-KOM' => 0.6250, 'HS-DOC' => 0.5825, 'SS-CLL' => 0.5600,
        'HS-WEB' => 0.5100, 'HS-DB' => 0.5100, 'SS-CRE' => 0.5100, 'SS-LSI' => 0.4750,
        'HS-ALG' => 0.4250, 'HS-SDS' => 0.4075, 'SS-ANL' => 0.4075, 'SS-SYS' => 0.3900,
        'HS-REQ' => 0.3850, 'HS-PM' => 0.3750, 'HS-UXD' => 0.2000, 'HS-PRT' => 0.2000,
        'HS-AI' => 0.1000,
    ];

    private const KECOCOKAN = [
        1 => [1, 0.453, 0.485, 0.466, 10, 17],
        2 => [2, 0.284, 0.581, 0.403, 5, 11],
        14 => [3, 0.313, 0.429, 0.360, 10, 22],
        6 => [4, 0.202, 0.541, 0.338, 8, 18],
        3 => [5, 0.230, 0.499, 0.337, 6, 12],
        4 => [6, 0.150, 0.583, 0.324, 6, 17],
        5 => [7, 0.128, 0.616, 0.323, 5, 16],
        11 => [8, 0.226, 0.397, 0.294, 7, 18],
        13 => [9, 0.210, 0.398, 0.285, 7, 21],
        9 => [10, 0.136, 0.424, 0.251, 6, 22],
        8 => [11, 0.159, 0.378, 0.246, 6, 25],
        12 => [12, 0.175, 0.337, 0.240, 7, 24],
        10 => [13, 0.129, 0.379, 0.229, 6, 21],
        7 => [14, 0.066, 0.447, 0.218, 6, 18],
        15 => [15, 0.000, 0.487, 0.195, 5, 14],
    ];

    private const PEMINATAN = ['EISD' => 0.402, 'EDM' => 0.328, 'ERP' => 0.280, 'EIM' => 0.254, 'SAG' => 0.239];

    private const GAP_SE = [
        ['SS-RFA', 0.167, 0.0, 0.167],
        ['HS-CLD', 0.121, 0.0, 0.121],
        ['HS-AI', 0.091, 0.100, 0.082],
    ];

    private static function kegiatanMahasiswaA(): array
    {
        return [
            'k1' => self::kegiatan('MAGANG', 5, 'HS-TST', ['HS-PRG', 'HS-SDLC'], 'SS-DAD', ['SS-EAL', 'SS-X-KOM']),
            'k2' => self::kegiatan('SERTIFIKAT', 4, 'HS-TST', ['HS-DOC'], 'SS-DAD', []),
            'k3' => self::kegiatan('LOMBA', 2, 'HS-UXD', ['HS-PRT'], 'SS-CRE', ['SS-LSI']),
            'k4' => self::kegiatan('PELATIHAN', 2, 'HS-WEB', ['HS-DB'], 'SS-CLL', []),
            'k5' => self::kegiatan('SEMINAR', 1, 'HS-AI', [], 'SS-CLL', []),
        ];
    }

    private static function kegiatan(string $kategori, int $skor, string $hardUtama, array $hard, string $softUtama, array $soft): array
    {
        return [
            'kategori' => $kategori, 'skor' => $skor, 'nama' => "Kegiatan {$kategori}", 'penyelenggara' => 'Penyelenggara Uji',
            'tanggal_mulai' => '2026-01-01', 'tanggal_selesai' => '2026-05-01',
            'hard_utama' => $hardUtama, 'hard_pendukung' => $hard, 'soft_utama' => $softUtama, 'soft_pendukung' => $soft,
            'bukti' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
        ];
    }

    private function mahasiswaA(): Mahasiswa
    {
        Storage::fake('local');
        $mahasiswa = $this->buatMahasiswa('1202230001');
        DataAkademik::simpanDraft($mahasiswa, 3.6, 110,
            collect(self::NILAI)->map(fn (array $n) => ['nilai_angka' => $n[0], 'indeks' => $n[1]]), null);

        return $mahasiswa->refresh();
    }

    private function ajukanDanVerifikasi(Mahasiswa $mahasiswa, array $kegiatan): PengajuanProfil
    {
        $this->actingAs($mahasiswa->user)
            ->post(route('mahasiswa.profil-karier.profil.store'), ['kode_peminatan' => 'EISD', 'id_job_profile' => 1])
            ->assertSessionHasNoErrors();
        $this->post(route('mahasiswa.profil-karier.submit'), ['kegiatan' => $kegiatan])->assertSessionHasNoErrors();

        $pengajuan = $mahasiswa->pengajuan()->firstOrFail();
        $this->actingAs($this->admin())->post(route('prodi.approval.verifikasi', $pengajuan))->assertSessionHasNoErrors();

        $pengajuan->refresh();
        $this->assertSame(StatusPengajuan::Terverifikasi, $pengajuan->status);

        return $pengajuan;
    }

    public function test_mahasiswa_dummy_sama_dengan_hitungan_excel(): void
    {
        $profil = $this->ajukanDanVerifikasi($this->mahasiswaA(), self::kegiatanMahasiswaA())->profilTalenta;

        $skor = $profil->skorKompetensi()->pluck('skor', 'kode_kompetensi')->map(fn ($s) => (float) $s);
        $this->assertCount(51, $skor);
        foreach (self::SKOR as $kode => $harapan) {
            $this->assertEqualsWithDelta($harapan, $skor[$kode], self::TOLERANSI, "S_k {$kode}");
        }
        $this->assertSame([], $skor->except(array_keys(self::SKOR))->filter(fn ($s) => $s > 0)->all(), 'kompetensi lain harus 0');

        $hasil = $profil->hasilKecocokan->keyBy('id_job_profile');
        $this->assertCount(15, $hasil);
        foreach (self::KECOCOKAN as $idJob => [$peringkat, $vHard, $vSoft, $v, $terpenuhi, $total]) {
            $h = $hasil[$idJob];
            $this->assertEqualsWithDelta($vHard, $h->nilai_hard, self::TOLERANSI, "V_hard job {$idJob}");
            $this->assertEqualsWithDelta($vSoft, $h->nilai_soft, self::TOLERANSI, "V_soft job {$idJob}");
            $this->assertEqualsWithDelta($v, $h->nilai_preferensi, self::TOLERANSI, "V job {$idJob}");
            $this->assertSame($peringkat, $h->peringkat, "peringkat job {$idJob}");
            $this->assertSame($terpenuhi, $h->kompetensi_terpenuhi, "terpenuhi job {$idJob}");
            $this->assertSame($total, $h->total_kompetensi, "total kompetensi job {$idJob}");
            $this->assertFalse($h->isEligible(), "layak job {$idJob}");
        }

        $peminatan = $profil->calculateMajorFitScores();
        foreach (self::PEMINATAN as $kode => $harapan) {
            $this->assertEqualsWithDelta($harapan, $peminatan[$kode], self::TOLERANSI, "skor peminatan {$kode}");
        }
        $gap = array_slice(Perhitungan::gap($skor->all(), ProfilTalenta::frekuensiJobRole()[1]), 0, 3);
        foreach (self::GAP_SE as $i => [$kode, $w, $s, $g]) {
            $this->assertSame($kode, $gap[$i]['kode_kompetensi'], 'urutan gap ke-'.($i + 1));
            $this->assertEqualsWithDelta($w, $gap[$i]['bobot'], self::TOLERANSI, "w {$kode}");
            $this->assertEqualsWithDelta($s, $gap[$i]['skor'], self::TOLERANSI, "S {$kode}");
            $this->assertEqualsWithDelta($g, $gap[$i]['gap'], self::TOLERANSI, "gap {$kode}");
        }
    }

    public function test_sensitivitas_sertifikat_aws_menutup_gap_software_engineer(): void
    {
        $kegiatan = self::kegiatanMahasiswaA() + ['k6' => self::kegiatan('SERTIFIKAT', 3, 'HS-CLD', [], 'SS-RFA', [])];
        $profil = $this->ajukanDanVerifikasi($this->mahasiswaA(), $kegiatan)->profilTalenta;

        $skor = $profil->skorKompetensi()->pluck('skor', 'kode_kompetensi')->map(fn ($s) => (float) $s);
        $this->assertEqualsWithDelta(0.300, $skor['HS-CLD'], self::TOLERANSI);
        $this->assertEqualsWithDelta(0.300, $skor['SS-RFA'], self::TOLERANSI);

        $hasil = $profil->hasilKecocokan->keyBy('id_job_profile');
        $se = $hasil[1];
        $this->assertEqualsWithDelta(0.490, $se->nilai_hard, self::TOLERANSI);
        $this->assertEqualsWithDelta(0.535, $se->nilai_soft, self::TOLERANSI);
        $this->assertEqualsWithDelta(0.508, $se->nilai_preferensi, self::TOLERANSI);
        $this->assertTrue($se->isEligible());
        $this->assertEqualsWithDelta(0.422, $profil->calculateMajorFitScores()['EISD'], self::TOLERANSI);

        $this->assertEqualsWithDelta(0.403, $hasil[2]->nilai_preferensi, self::TOLERANSI);
    }
}
