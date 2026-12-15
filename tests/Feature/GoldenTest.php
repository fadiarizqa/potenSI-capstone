<?php

namespace Tests\Feature;

use App\Enums\StatusPengajuan;
use App\Models\KegiatanNonAkademik;
use App\Models\Mahasiswa;
use App\Models\PengajuanProfil;
use App\Support\DataAkademik;
use Database\Seeders\MasterDataV13Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GoldenTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    /** Hasil disimpan 4 desimal; acuan dari docs/bobot_potensi.py dengan SKS Kurikulum 2024. */
    private const TOLERANSI = 0.0001 + 1e-9;

    private const NILAI = [
        'BBK2AAB3' => [78, 'AB'],
        'BBK1JAB3' => [85, 'A'],
        'BBK2DAB3' => [82, 'A'],
        'BBK3EAB3' => [75, 'AB'],
    ];

    /** kode => [A_k (null = tidak tersedia), N_k, S_k, status] */
    private const SKOR = [
        'HS-AI' => [null, 0.1, 0.1, 'BELUM'], 'HS-ALG' => [1.0, 0.0, 0.6, 'TERPENUHI'],
        'HS-DB' => [1.0, 0.1, 0.64, 'TERPENUHI'], 'HS-DMOD' => [0.875, 0.0, 0.525, 'TERPENUHI'],
        'HS-DOC' => [0.875, 0.2, 0.605, 'TERPENUHI'], 'HS-INT' => [1.0, 0.0, 0.6, 'TERPENUHI'],
        'HS-PM' => [0.875, 0.0, 0.525, 'TERPENUHI'], 'HS-PRC' => [0.875, 0.0, 0.525, 'TERPENUHI'],
        'HS-PRG' => [0.975, 0.25, 0.685, 'TERPENUHI'], 'HS-PRT' => [null, 0.1, 0.1, 'BELUM'],
        'HS-REQ' => [0.875, 0.0, 0.525, 'TERPENUHI'], 'HS-SDLC' => [0.9167, 0.25, 0.65, 'TERPENUHI'],
        'HS-SDS' => [0.9375, 0.0, 0.5625, 'TERPENUHI'], 'HS-TST' => [0.9583, 0.9, 0.935, 'KUAT'],
        'HS-UXD' => [null, 0.2, 0.2, 'BELUM'], 'HS-WEB' => [1.0, 0.2, 0.68, 'TERPENUHI'],
        'SS-ANL' => [0.9375, 0.0, 0.5625, 'TERPENUHI'], 'SS-CLL' => [null, 0.3, 0.3, 'BELUM'],
        'SS-CRE' => [1.0, 0.2, 0.68, 'TERPENUHI'], 'SS-DAD' => [0.9375, 0.9, 0.9225, 'KUAT'],
        'SS-EAL' => [0.875, 0.25, 0.625, 'TERPENUHI'], 'SS-LSI' => [0.875, 0.1, 0.565, 'TERPENUHI'],
        'SS-RFA' => [1.0, 0.0, 0.6, 'TERPENUHI'], 'SS-RMO' => [0.875, 0.0, 0.525, 'TERPENUHI'],
        'SS-SYS' => [0.875, 0.0, 0.525, 'TERPENUHI'], 'SS-X-KOM' => [0.875, 0.25, 0.625, 'TERPENUHI'],
    ];

    /** id_job => [peringkat, V_hard, V_soft, V, terpenuhi, jumlah kompetensi, layak] */
    private const KECOCOKAN = [
        14 => [1, 0.4469, 0.5885, 0.5035, 15, 22, true],
        2 => [2, 0.4189, 0.6245, 0.5011, 13, 17, true],
        1 => [3, 0.4310, 0.5806, 0.4909, 15, 21, false],
        6 => [4, 0.2976, 0.6509, 0.4389, 15, 24, false],
        3 => [5, 0.2923, 0.6080, 0.4186, 10, 14, false],
        13 => [6, 0.3505, 0.4911, 0.4067, 12, 21, false],
        4 => [7, 0.2503, 0.6078, 0.3933, 11, 18, false],
        9 => [8, 0.2266, 0.5423, 0.3529, 12, 25, false],
        5 => [9, 0.1626, 0.6092, 0.3412, 9, 20, false],
        11 => [10, 0.1953, 0.5147, 0.3231, 12, 23, false],
        15 => [11, 0.1400, 0.5623, 0.3089, 9, 14, false],
        12 => [12, 0.1747, 0.5037, 0.3063, 9, 18, false],
        8 => [13, 0.1862, 0.4451, 0.2898, 12, 25, false],
        10 => [14, 0.0807, 0.5428, 0.2655, 6, 15, false],
        7 => [15, 0.1157, 0.4869, 0.2642, 11, 25, false],
    ];

    /** Skor peminatan = V tertinggi, urut peringkat; [skor, rata-rata V]. */
    private const PEMINATAN = [
        'ERP' => [0.5035, 0.4064], 'EISD' => [0.5011, 0.4702], 'EDM' => [0.4389, 0.3911],
        'SAG' => [0.3529, 0.3023], 'EIM' => [0.3231, 0.2983],
    ];

    /** Gap prioritas Software Engineer: hanya yang S < 0,5, maks 3 hard + 3 soft. */
    private const GAP_SE = [['HS-CLD', 0.1224], ['HS-AI', 0.1102], ['HS-IAC', 0.0408], ['SS-CLL', 0.1167]];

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

    private function ajukanDanVerifikasi(Mahasiswa $mahasiswa, array $kegiatan, array $verifikasi = []): PengajuanProfil
    {
        $this->actingAs($mahasiswa->user)
            ->post(route('mahasiswa.profil-karier.profil.store'), ['kode_peminatan' => 'EISD', 'id_job_profile' => 1])
            ->assertSessionHasNoErrors();
        $this->post(route('mahasiswa.profil-karier.submit'), ['kegiatan' => $kegiatan])->assertSessionHasNoErrors();

        $pengajuan = $mahasiswa->pengajuan()->firstOrFail();
        $this->actingAs($this->admin())->post(route('prodi.approval.verifikasi', $pengajuan), $verifikasi)->assertSessionHasNoErrors();

        $pengajuan->refresh();
        $this->assertSame(StatusPengajuan::Terverifikasi, $pengajuan->status);

        return $pengajuan;
    }

    public function test_mahasiswa_dummy_sama_dengan_implementasi_acuan_python(): void
    {
        $profil = $this->ajukanDanVerifikasi($this->mahasiswaA(), self::kegiatanMahasiswaA())->profilTalenta;
        $this->assertSame(MasterDataV13Seeder::KETERANGAN_PARAMETER, $profil->parameter->keterangan);

        $skor = $profil->skorKompetensi()->get()->keyBy('kode_kompetensi');
        $this->assertCount(51, $skor);
        foreach (self::SKOR as $kode => [$a, $n, $s, $status]) {
            $k = $skor[$kode];
            $a === null ? $this->assertNull($k->skor_akademik, "A_k {$kode}") : $this->assertEqualsWithDelta($a, $k->skor_akademik, self::TOLERANSI, "A_k {$kode}");
            $this->assertEqualsWithDelta($n, $k->skor_kegiatan, self::TOLERANSI, "N_k {$kode}");
            $this->assertEqualsWithDelta($s, $k->skor, self::TOLERANSI, "S_k {$kode}");
            $this->assertSame($status, $k->status, "status {$kode}");
        }
        $lain = $skor->except(array_keys(self::SKOR));
        $this->assertSame([], $lain->filter(fn ($k) => $k->skor > 0)->keys()->all(), 'kompetensi lain harus 0');
        $this->assertSame([], $lain->filter(fn ($k) => $k->status !== 'BELUM')->keys()->all());

        $hasil = $profil->hasilKecocokan->keyBy('id_job_profile');
        $this->assertCount(15, $hasil);
        foreach (self::KECOCOKAN as $idJob => [$peringkat, $vHard, $vSoft, $v, $terpenuhi, $total, $layak]) {
            $h = $hasil[$idJob];
            $this->assertEqualsWithDelta($vHard, $h->nilai_hard, self::TOLERANSI, "V_hard job {$idJob}");
            $this->assertEqualsWithDelta($vSoft, $h->nilai_soft, self::TOLERANSI, "V_soft job {$idJob}");
            $this->assertEqualsWithDelta($v, $h->nilai_preferensi, self::TOLERANSI, "V job {$idJob}");
            $this->assertSame($peringkat, $h->peringkat, "peringkat job {$idJob}");
            $this->assertSame($terpenuhi, $h->kompetensi_terpenuhi, "terpenuhi job {$idJob}");
            $this->assertSame($total, $h->total_kompetensi, "total kompetensi job {$idJob}");
            $this->assertSame($layak, $h->isEligible(), "layak job {$idJob}");
        }

        $peminatan = $profil->skorPeminatan()->get();
        $this->assertSame(array_keys(self::PEMINATAN), $peminatan->pluck('kode_peminatan')->all(), 'urutan peminatan');
        foreach ($peminatan as $p) {
            $this->assertEqualsWithDelta(self::PEMINATAN[$p->kode_peminatan][0], $p->skor, self::TOLERANSI, "skor peminatan {$p->kode_peminatan}");
            $this->assertEqualsWithDelta(self::PEMINATAN[$p->kode_peminatan][1], $p->rata_rata_v, self::TOLERANSI, "rata-rata V {$p->kode_peminatan}");
        }

        $gap = $hasil[1]->gapPrioritas()->join('kompetensi', 'kompetensi.kode_kompetensi', '=', 'gap_prioritas.kode_kompetensi')
            ->reorder()->orderBy('kompetensi.jenis')->orderBy('urutan')->get(['gap_prioritas.*']);
        $this->assertSame(array_column(self::GAP_SE, 0), $gap->pluck('kode_kompetensi')->all(), 'urutan gap SE');
        foreach (self::GAP_SE as $i => [$kode, $g]) {
            $this->assertEqualsWithDelta($g, $gap[$i]->gap, self::TOLERANSI, "gap {$kode}");
        }
    }

    public function test_sensitivitas_sertifikat_aws_membuat_software_engineer_teratas(): void
    {
        $kegiatan = self::kegiatanMahasiswaA() + ['k6' => self::kegiatan('SERTIFIKAT', 3, 'HS-CLD', [], 'SS-RFA', [])];
        $profil = $this->ajukanDanVerifikasi($this->mahasiswaA(), $kegiatan)->profilTalenta;

        $skor = $profil->skorKompetensi()->pluck('skor', 'kode_kompetensi')->map(fn ($s) => (float) $s);
        $this->assertEqualsWithDelta(0.300, $skor['HS-CLD'], self::TOLERANSI);
        $this->assertEqualsWithDelta(0.720, $skor['SS-RFA'], self::TOLERANSI);

        $hasil = $profil->hasilKecocokan->keyBy('id_job_profile');
        $se = $hasil[1];
        $this->assertSame(1, $se->peringkat);
        $this->assertEqualsWithDelta(0.4678, $se->nilai_hard, self::TOLERANSI);
        $this->assertEqualsWithDelta(0.6006, $se->nilai_soft, self::TOLERANSI);
        $this->assertEqualsWithDelta(0.5209, $se->nilai_preferensi, self::TOLERANSI);
        $this->assertTrue($se->isEligible());
        $this->assertEqualsWithDelta(0.5209, $profil->calculateMajorFitScores()['EISD'], self::TOLERANSI);
        $this->assertSame('EISD', array_key_first($profil->calculateMajorFitScores()));
        $this->assertEqualsWithDelta(0.5011, $hasil[2]->nilai_preferensi, self::TOLERANSI);
    }

    public function test_checklist_prodi_kegiatan_dan_tag_yang_tidak_disetujui_tidak_dihitung(): void
    {
        $mahasiswa = $this->mahasiswaA();
        $kegiatan = ['k1' => self::kegiatan('MAGANG', 5, 'HS-TST', ['HS-PRG'], 'SS-DAD', ['SS-EAL']),
            'k2' => self::kegiatan('LOMBA', 3, 'HS-UXD', [], 'SS-CRE', [])];

        $this->actingAs($mahasiswa->user)
            ->post(route('mahasiswa.profil-karier.profil.store'), ['kode_peminatan' => 'EISD', 'id_job_profile' => 1]);
        $this->post(route('mahasiswa.profil-karier.submit'), ['kegiatan' => $kegiatan])->assertSessionHasNoErrors();
        $pengajuan = $mahasiswa->pengajuan()->firstOrFail();
        [$magang, $lomba] = $pengajuan->kegiatan->all();

        $this->actingAs($this->admin())->get(route('prodi.approval.show', $pengajuan))->assertOk()
            ->assertSee('form="form-verifikasi"', false)
            ->assertSee('name="persetujuan['.$magang->id_kegiatan.'][tag][HS-TST]"', false);

        // Magang: semua hard skill ditolak (tidak relevan). Lomba: kegiatan ditolak.
        $this->post(route('prodi.approval.verifikasi', $pengajuan), [
            'persetujuan_dikirim' => '1',
            'persetujuan' => [
                $magang->id_kegiatan => ['disetujui' => '1', 'tag' => ['SS-DAD' => '1', 'SS-EAL' => '1']],
            ],
        ])->assertSessionHasNoErrors();

        $magang->refresh();
        $this->assertSame(KegiatanNonAkademik::DIVERIFIKASI, $magang->status_verifikasi);
        $this->assertFalse($magang->relevan);
        $this->assertSame(2, $magang->skor, 'magang tidak relevan dinilai skor 2');
        $this->assertSame(['HS-PRG' => false, 'HS-TST' => false, 'SS-DAD' => true, 'SS-EAL' => true],
            $magang->kompetensi->mapWithKeys(fn ($k) => [$k->kode_kompetensi => (bool) $k->pivot->disetujui])->sortKeys()->all());
        $this->assertSame(KegiatanNonAkademik::DITOLAK, $lomba->refresh()->status_verifikasi);

        $nk = $pengajuan->refresh()->profilTalenta->skorKompetensi()->pluck('skor_kegiatan', 'kode_kompetensi')->map(fn ($s) => (float) $s);
        $this->assertEqualsWithDelta(0.2, $nk['SS-DAD'], self::TOLERANSI, 'skor 2 × f_tag utama 1,0 / 10');
        $this->assertEqualsWithDelta(0.1, $nk['SS-EAL'], self::TOLERANSI, 'skor 2 × f_tag pendukung 0,5 / 10');
        $this->assertSame(0.0, $nk['HS-TST']);
        $this->assertSame(0.0, $nk['HS-UXD'], 'kegiatan ditolak tidak dihitung');
        $this->assertSame(0.0, $nk['SS-CRE']);

        $this->actingAs($mahasiswa->user)->get(route('mahasiswa.status-verifikasi.show', $pengajuan->nomor_pengajuan))->assertOk()
            ->assertSee('Tidak dihitung')->assertSee('Tidak relevan');
    }
}
