<?php

namespace Tests\Feature;

use App\Enums\JenisDokumen;
use App\Enums\StatusPengajuan;
use App\Models\HasilKecocokan;
use App\Models\Mahasiswa;
use App\Models\PengajuanProfil;
use App\Models\ProfilTalenta;
use App\Support\Perhitungan;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Alur pengajuan end-to-end + aturan status (class diagram) + hasil perhitungan.
 */
class AlurPengajuanTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private Mahasiswa $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->mahasiswa = $this->buatMahasiswa();
    }

    /** Kegiatan magang ≥ 3 bulan (skor 5): 3 HS + 2 SS. @return array<string, mixed> */
    private function kegiatan(array $ubah = []): array
    {
        return array_replace([
            'kategori' => 'MAGANG', 'skor' => 5, 'nama' => 'Magang Backend', 'penyelenggara' => 'PT Uji',
            'tanggal_mulai' => '2026-01-01', 'tanggal_selesai' => '2026-05-01',
            'hard_utama' => 'HS-PRG', 'hard_pendukung' => ['HS-DB', 'HS-WEB'],
            'soft_utama' => 'SS-EAL', 'soft_pendukung' => ['SS-ANL'],
            'bukti' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
        ], $ubah);
    }

    private function submit(?array $kegiatan = null): PengajuanProfil
    {
        $user = $this->mahasiswa->user;
        $this->actingAs($user)->post(route('mahasiswa.profil-karier.profil.store'), ['kode_peminatan' => 'EISD', 'id_job_profile' => 1])
            ->assertRedirect(route('mahasiswa.profil-karier.akademik'));
        $this->get(route('mahasiswa.profil-karier.akademik'))->assertOk();
        $this->get(route('mahasiswa.profil-karier.non-akademik'))->assertOk()->assertSee('Tingkat/capaian kegiatan');
        $this->post(route('mahasiswa.profil-karier.submit'), ['kegiatan' => $kegiatan ?? ['k1' => $this->kegiatan()]])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('mahasiswa.dashboard'));

        return $this->mahasiswa->pengajuan()->firstOrFail();
    }

    public function test_submit_menyimpan_pengajuan_nilai_dokumen_dan_tag(): void
    {
        $p = $this->submit();

        $this->assertSame(1, $p->nomor_pengajuan);
        $this->assertSame(StatusPengajuan::Menunggu, $p->status);
        $this->assertSame(20, $p->nilaiMataKuliah()->count());
        $this->assertSame(1, $p->getDocuments(JenisDokumen::Khs)->count());
        $this->assertSame(1, $p->getDocuments(JenisDokumen::BuktiKegiatan)->count());

        $k = $p->kegiatan()->firstOrFail();
        $this->assertSame(5, $k->skor);
        $this->assertEqualsCanonicalizing(['HS-PRG', 'HS-DB', 'HS-WEB'], $k->getHardSkills()->pluck('kode_kompetensi')->all());
        $this->assertEqualsCanonicalizing(['SS-EAL', 'SS-ANL'], $k->getSoftSkills()->pluck('kode_kompetensi')->all());
        $this->assertNotNull($k->dokumen);
        Storage::disk('local')->assertExists($p->khs()->path_file);
    }

    public function test_maks_tiga_tag_per_jenis_dan_skor_harus_sesuai_rubrik(): void
    {
        $this->actingAs($this->mahasiswa->user)->post(route('mahasiswa.profil-karier.profil.store'), ['kode_peminatan' => 'EISD', 'id_job_profile' => 1]);

        $this->post(route('mahasiswa.profil-karier.submit'), ['kegiatan' => ['k1' => $this->kegiatan([
            'hard_pendukung' => ['HS-DB', 'HS-WEB', 'HS-ALG'],   // utama + 3 = 4 hard skill
            'skor' => 1,                                          // MAGANG tidak punya level 1
        ])]])->assertSessionHasErrors(['kegiatan.k1.hard_pendukung', 'kegiatan.k1.skor']);

        $this->post(route('mahasiswa.profil-karier.submit'), ['kegiatan' => ['k1' => $this->kegiatan(['hard_pendukung' => ['HS-PRG']])]])
            ->assertSessionHasErrors('kegiatan.k1.hard_pendukung');

        $this->assertSame(0, $this->mahasiswa->pengajuan()->count());
    }

    public function test_job_profile_harus_milik_peminatan(): void
    {
        $this->actingAs($this->mahasiswa->user)
            ->post(route('mahasiswa.profil-karier.profil.store'), ['kode_peminatan' => 'EISD', 'id_job_profile' => 4])
            ->assertSessionHasErrors('id_job_profile');
    }

    public function test_alur_tolak_resubmit_verifikasi_dan_perhitungan(): void
    {
        $p = $this->submit();
        $admin = $this->admin();

        // canSubmit() = false selama MENUNGGU_VERIFIKASI
        $this->assertFalse($this->mahasiswa->canSubmit());
        $this->post(route('mahasiswa.profil-karier.profil.store'), ['kode_peminatan' => 'EISD', 'id_job_profile' => 1])->assertSessionHasErrors('pengajuan');

        // Resubmit hanya saat DITOLAK
        $this->get(route('mahasiswa.status-verifikasi.resubmit', 1))->assertRedirect(route('mahasiswa.status-verifikasi.show', 1));

        // Tolak wajib catatan
        $this->actingAs($admin)->post(route('prodi.approval.tolak', $p), ['catatan_prodi' => ''])->assertSessionHasErrorsIn('tolak', 'catatan_prodi');
        $this->post(route('prodi.approval.tolak', $p), ['catatan_prodi' => 'Nilai PBO tidak sesuai KHS, mohon diperbaiki.'])->assertRedirect(route('prodi.approval.show', $p));
        $p->refresh();
        $this->assertSame(StatusPengajuan::Ditolak, $p->status);
        $this->assertNotNull($p->tanggal_verifikasi);

        // Masih tidak bisa membuat pengajuan baru (ada DITOLAK)
        $this->assertFalse($this->mahasiswa->canSubmit());

        // Resubmit: ubah IPK, nilai, dan skor kegiatan (bukti lama dipakai). Nomor tetap.
        $kegiatanLama = $p->kegiatan()->firstOrFail();
        $this->actingAs($this->mahasiswa->user)->get(route('mahasiswa.status-verifikasi.resubmit', 1))->assertOk()->assertSee('Nilai PBO tidak sesuai KHS');
        $this->post(route('mahasiswa.status-verifikasi.resubmit.simpan', 1), [
            'kode_peminatan' => 'EISD', 'id_job_profile' => 1,
            'ipk' => '3.90', 'sks_diambil' => 130,
            'nilai' => ['BBK1JAB3' => 90], 'indeks' => ['BBK1JAB3' => 'A'],
            'kegiatan' => ['e'.$kegiatanLama->id_kegiatan => array_replace($this->kegiatan(['skor' => 4]), ['id' => $kegiatanLama->id_kegiatan, 'bukti' => null])],
        ])->assertSessionHasNoErrors()->assertRedirect(route('mahasiswa.status-verifikasi.show', 1));

        $p->refresh();
        $this->assertSame(1, $p->nomor_pengajuan);
        $this->assertSame(1, $this->mahasiswa->pengajuan()->count());
        $this->assertSame(StatusPengajuan::Menunggu, $p->status);
        $this->assertNull($p->catatan_prodi);
        $this->assertSame('3.90', $this->mahasiswa->refresh()->ipk);
        $this->assertSame(1, $p->nilaiMataKuliah()->where('sudah_diambil', true)->count());
        $this->assertSame(90, $p->nilaiMataKuliah()->where('kode_mk', 'BBK1JAB3')->value('nilai_angka'));
        $this->assertSame(4, $p->kegiatan()->firstOrFail()->skor);
        $this->assertNotNull($p->kegiatan()->firstOrFail()->dokumen);

        // Verifikasi → profil talenta dihitung
        $this->actingAs($admin)->post(route('prodi.approval.verifikasi', $p))->assertRedirect(route('prodi.approval.show', $p));
        $p->refresh();
        $this->assertSame(StatusPengajuan::Terverifikasi, $p->status);

        $profil = $p->profilTalenta;
        $this->assertNotNull($profil);
        $this->assertSame(1, $profil->id_parameter);
        $this->assertSame(51, $profil->skorKompetensi()->count());
        $this->assertSame(15, $profil->hasilKecocokan()->count());
        $this->assertSame(range(1, 15), $profil->hasilKecocokan()->pluck('peringkat')->all());

        // Magang skor 4 ditag PRG/DB/WEB/EAL/ANL → N_k = 4/10 = 0,4.
        // Nilai yang diambil hanya PBO (BBK1JAB3) = 90. Pemetaan PBO: PRG, SDS, ALG, TST, ANL, DAD
        // → A_k = 0,9 untuk keenamnya. S_k = (A_k + N_k)/2 jika A_k ada, selain itu S_k = N_k.
        $skor = $profil->skorKompetensi()->pluck('skor', 'kode_kompetensi');
        $harapanSkor = [
            'HS-PRG' => 0.65, 'SS-ANL' => 0.65,                                  // (0,9 + 0,4)/2
            'HS-SDS' => 0.45, 'HS-ALG' => 0.45, 'HS-TST' => 0.45, 'SS-DAD' => 0.45, // (0,9 + 0)/2
            'HS-DB' => 0.4, 'HS-WEB' => 0.4, 'SS-EAL' => 0.4,                   // tidak dipetakan ke PBO → N_k
            'HS-AI' => 0.0,
        ];
        foreach ($harapanSkor as $kode => $s) {
            $this->assertEqualsWithDelta($s, (float) $skor[$kode], 1e-9, $kode);
        }

        // Hitung manual job 1 (Software Engineer), HS ΣF 33:
        //   PRG 8·0,65 + DB 4·0,4 + SDS 4·0,45 + WEB 4·0,4 + ALG 2·0,45 + TST 1·0,45 = 11,55 → V_hard = 11,55/33 = 0,350
        // SS ΣF 18: EAL 3·0,4 + ANL 2·0,65 + DAD 2·0,45 = 3,4 → V_soft = 3,4/18 = 0,189
        // V = 0,6·0,35 + 0,4·0,18889 = 0,286
        $se = HasilKecocokan::where('id_profil', $profil->id_profil)->where('id_job_profile', 1)->firstOrFail();
        $this->assertEqualsWithDelta(0.350, $se->nilai_hard, 1e-9);
        $this->assertEqualsWithDelta(0.189, $se->nilai_soft, 1e-9);
        $this->assertEqualsWithDelta(0.286, $se->nilai_preferensi, 1e-9);
        $this->assertSame(2, $se->kompetensi_terpenuhi);   // PRG dan ANL 0,65 ≥ ambang 0,5
        $this->assertSame(17, $se->total_kompetensi);       // 9 HS + 8 SS
        $this->assertFalse($se->isEligible());              // 0,286 < 0,5
        $this->assertEqualsWithDelta(0.6 * 0.350 + 0.4 * 0.189, $se->calculatePreference(0.6), 1e-9);
        $this->assertEqualsWithDelta(11.55 / 33, $se->calculateHardScore(), 1e-9);

        // Semua hasil sama dengan rumus murni
        $harapan = Perhitungan::kecocokan($skor->map(fn ($s) => (float) $s)->all(), ProfilTalenta::frekuensiJobRole(), 0.6, 0.5);
        foreach ($profil->hasilKecocokan as $h) {
            $this->assertEqualsWithDelta(round($harapan[$h->id_job_profile]['nilai_preferensi'], 3), $h->nilai_preferensi, 1e-9);
            $this->assertSame($harapan[$h->id_job_profile]['peringkat'], $h->peringkat);
        }

        // Skor per peminatan = rata-rata V
        $this->assertCount(5, $profil->calculateMajorFitScores());

        // Verifikasi dua kali ditolak
        $this->post(route('prodi.approval.verifikasi', $p))->assertSessionHasErrors('pengajuan');

        // Halaman yang menampilkan hasil
        $this->get(route('prodi.dashboard'))->assertOk();
        $this->get(route('prodi.dashboard', ['job_mode' => 'cocok']))->assertOk();
        $this->get(route('prodi.approval.index'))->assertOk()->assertSee('Mahasiswa Uji');
        $this->get(route('prodi.approval.show', $p))->assertOk();
        $this->get(route('prodi.data-mahasiswa.index'))->assertOk()->assertSee($profil->getTopJobProfile()->jobProfile->nama_job_profile);
        foreach (['ringkasan', 'akademik', 'non-akademik'] as $tab) {
            $this->get(route('prodi.data-mahasiswa.show', [$this->mahasiswa, 'tab' => $tab]))->assertOk();
        }
        $this->get(route('prodi.data-mahasiswa.unduh'))->assertOk();
        $this->get(route('prodi.dokumen', $p->khs()))->assertOk();

        $this->actingAs($this->mahasiswa->user);
        $this->get(route('mahasiswa.dashboard'))->assertOk()->assertSee('29%');   // V Software Engineer 0,286
        $this->get(route('mahasiswa.status-verifikasi.index'))->assertOk();
        $this->get(route('mahasiswa.status-verifikasi.show', 1))->assertOk();
        $this->get(route('mahasiswa.dokumen', $p->khs()))->assertOk();

        // Setelah TERVERIFIKASI boleh membuat pengajuan baru (#2)
        $this->assertTrue($this->mahasiswa->canSubmit());
        $this->submit();
        $this->assertSame(2, $this->mahasiswa->pengajuan()->first()->nomor_pengajuan);
    }

    public function test_dokumen_mahasiswa_lain_tidak_bisa_dibuka(): void
    {
        $p = $this->submit();
        $lain = $this->buatMahasiswa('1202228888');

        $this->actingAs($lain->user)->get(route('mahasiswa.dokumen', $p->khs()))->assertNotFound();
    }

    public function test_aturan_status_di_model(): void
    {
        $p = $this->submit();

        $this->assertThrows(fn () => $p->resubmit(), DomainException::class);
        $this->assertThrows(fn () => $p->reject($this->admin(), '  '), DomainException::class);
        $this->assertThrows(fn () => $p->approve($this->mahasiswa->user), DomainException::class);
        $this->assertThrows(fn () => ProfilTalenta::calculate($p), DomainException::class);
    }

    public function test_detail_mahasiswa_menampilkan_popup_saat_ada_pengajuan_menunggu(): void
    {
        $this->submit();

        $this->actingAs($this->admin())->get(route('prodi.data-mahasiswa.show', $this->mahasiswa))
            ->assertOk()->assertSee('Ada pengajuan yang perlu diverifikasi');
    }
}
