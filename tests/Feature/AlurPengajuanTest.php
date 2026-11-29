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
        $this->assertEqualsCanonicalizing(['BBK2AAB3', 'BBK1JAB3', 'BBK2DAB3', 'BBK3EAB3'], $p->nilaiMataKuliah()->pluck('kode_mk')->all());
        $this->assertSame(20, $this->mahasiswa->nilaiRegistrasi()->count());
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
            'hard_pendukung' => ['HS-DB', 'HS-WEB', 'HS-ALG'],
            'skor' => 1,
        ])]])->assertSessionHasErrors(['kegiatan.k1.hard_pendukung', 'kegiatan.k1.skor']);

        $this->post(route('mahasiswa.profil-karier.submit'), ['kegiatan' => ['k1' => $this->kegiatan(['hard_pendukung' => ['HS-PRG']])]])
            ->assertSessionHasErrors('kegiatan.k1.hard_pendukung');

        $this->assertSame(0, $this->mahasiswa->pengajuan()->count());
    }

    public function test_bukti_di_atas_5120_kb_ditolak_dan_gambar_diterima(): void
    {
        $this->actingAs($this->mahasiswa->user)->post(route('mahasiswa.profil-karier.profil.store'), ['kode_peminatan' => 'EISD', 'id_job_profile' => 1]);

        $this->post(route('mahasiswa.profil-karier.submit'), ['kegiatan' => ['k1' => $this->kegiatan([
            'bukti' => UploadedFile::fake()->create('bukti.pdf', 5121, 'application/pdf'),
        ])]])->assertSessionHasErrors('kegiatan.k1.bukti');

        $this->post(route('mahasiswa.profil-karier.submit'), ['kegiatan' => ['k1' => $this->kegiatan([
            'bukti' => UploadedFile::fake()->create('bukti.docx', 100, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ])]])->assertSessionHasErrors('kegiatan.k1.bukti');
        $this->assertSame(0, $this->mahasiswa->pengajuan()->count());

        $this->post(route('mahasiswa.profil-karier.submit'), ['kegiatan' => ['k1' => $this->kegiatan([
            'bukti' => UploadedFile::fake()->image('bukti.png')->size(5120),
        ])]])->assertSessionHasNoErrors();
        $this->assertSame('png', $this->mahasiswa->pengajuan()->firstOrFail()->kegiatan()->firstOrFail()->dokumen->tipe_file);
    }

    public function test_resubmit_memuat_draft_semua_mk_dan_ganti_peminatan_menyalin_mk_baru(): void
    {
        $p = $this->submit();
        $this->actingAs($this->admin())->post(route('prodi.approval.tolak', $p), ['catatan_prodi' => 'Ganti peminatan.']);

        $this->actingAs($this->mahasiswa->user)->get(route('mahasiswa.status-verifikasi.resubmit', 1))
            ->assertOk()->assertViewHas('nilai', fn ($nilai) => $nilai->count() === 20);

        $kegiatanLama = $p->kegiatan()->firstOrFail();
        $mkEdm = ['BBK1AAB4', 'BBK1LAB3', 'BBK2LAB3', 'BBK3BAB3'];
        $this->post(route('mahasiswa.status-verifikasi.resubmit.simpan', 1), [
            'kode_peminatan' => 'EDM', 'id_job_profile' => 4,
            'ipk' => '3.50', 'sks_diambil' => 120,
            'nilai' => array_fill_keys($mkEdm, 75), 'indeks' => array_fill_keys($mkEdm, 'B'),
            'kegiatan' => ['e'.$kegiatanLama->id_kegiatan => array_replace($this->kegiatan(), ['id' => $kegiatanLama->id_kegiatan, 'bukti' => null])],
        ])->assertSessionHasNoErrors();

        $this->assertEqualsCanonicalizing($mkEdm, $p->refresh()->nilaiMataKuliah()->pluck('kode_mk')->all());
        $this->assertSame(4, $p->nilaiMataKuliah()->where('sudah_diambil', true)->count());
    }

    public function test_section_kecocokan_job_role_memakai_yang_terbaik_dari_semua_pengajuan(): void
    {
        $admin = $this->admin();

        $p1 = $this->submit();
        $this->actingAs($admin)->post(route('prodi.approval.verifikasi', $p1));

        $this->actingAs($this->mahasiswa->user)->post(route('mahasiswa.profil-karier.profil.store'), ['kode_peminatan' => 'EIM', 'id_job_profile' => 11]);
        $this->post(route('mahasiswa.profil-karier.submit'), ['kegiatan' => ['k1' => $this->kegiatan([
            'kategori' => 'SEMINAR', 'skor' => 1, 'hard_utama' => 'HS-SEC', 'hard_pendukung' => [], 'soft_utama' => 'SS-ANL', 'soft_pendukung' => [],
        ])]])->assertSessionHasNoErrors();
        $p2 = $this->mahasiswa->pengajuan()->firstOrFail();
        $this->assertSame(2, $p2->nomor_pengajuan);
        $this->actingAs($admin)->post(route('prodi.approval.verifikasi', $p2));

        $v1 = $p1->refresh()->profilTalenta->hasilKecocokan->keyBy('id_job_profile');
        $v2 = $p2->refresh()->profilTalenta->hasilKecocokan->keyBy('id_job_profile');
        $this->assertGreaterThan($v2[1]->nilai_preferensi, $v1[1]->nilai_preferensi);
        $this->assertGreaterThan($v2[11]->nilai_preferensi, $v1[1]->nilai_preferensi);

        $terbaik = collect(range(1, 15))->map(fn ($id) => $v1[$id]->nilai_preferensi >= $v2[$id]->nilai_preferensi
            ? ['id' => $id, 'v' => $v1[$id]->nilai_preferensi, 'nomor' => $v1[$id]->nilai_preferensi > $v2[$id]->nilai_preferensi ? 1 : 2]
            : ['id' => $id, 'v' => $v2[$id]->nilai_preferensi, 'nomor' => 2])
            ->sortBy([['v', 'desc'], ['id', 'asc']])->values();
        $this->assertSame(1, $terbaik[0]['id']);

        $nama = \App\Models\JobProfile::pluck('nama_job_profile', 'id_job_profile');
        $urutan = $terbaik->take(5)->flatMap(fn ($b) => [$nama[$b['id']], "Pengajuan #{$b['nomor']}", ((int) round($b['v'] * 100)).'%'])->all();

        $dashboard = $this->actingAs($this->mahasiswa->user)->get(route('mahasiswa.dashboard'))->assertOk();
        $dashboard->assertSeeInOrder(['Kecocokan kamu dengan job profile', 'Cybersecurity Engineer', ((int) round($v2[11]->nilai_preferensi * 100)).'%']);
        $dashboard->assertSeeInOrder(['Kecocokan job role', 'terbaik dari semua pengajuan terverifikasi', ...$urutan, 'Gap kompetensi']);

        $this->actingAs($admin)->get(route('prodi.data-mahasiswa.show', $this->mahasiswa))->assertOk()
            ->assertSeeInOrder(['Kecocokan job role', ...$urutan, 'Gap kompetensi']);

        $dipilih = [1 => 1, 2 => 11];
        $rekomendasi = $terbaik->take(5)->filter(fn ($b) => $dipilih[$b['nomor']] !== $b['id'])->count();
        $this->assertSame($rekomendasi, substr_count($dashboard->getContent(), '>Rekomendasi</span>'));
        $this->assertGreaterThan(0, $rekomendasi);

        $skor = fn ($p) => $p->profilTalenta->skorKompetensi()->pluck('skor', 'kode_kompetensi')->map(fn ($s) => (float) $s);
        $s1 = $skor($p1);
        $s2 = $skor($p2);
        $this->assertGreaterThan($s2['HS-PRG'], $s1['HS-PRG']);
        $prg = \App\Models\Kompetensi::findOrFail('HS-PRG')->namaRingkas();
        $this->actingAs($this->mahasiswa->user)->get(route('mahasiswa.dashboard', ['radar_hard' => 1]))->assertOk()
            ->assertSee($prg.' '.round(max($s1['HS-PRG'], $s2['HS-PRG']) * 5, 2))
            ->assertSee('skor terbaik dari 2 pengajuan');

        $this->get(route('mahasiswa.dashboard', ['radar_hard' => 13]))->assertOk()
            ->assertSee('Kebutuhan Functional Consultant (bobot relatif)')
            ->assertDontSee('Belum ada skor untuk kompetensi');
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

        $this->assertFalse($this->mahasiswa->canSubmit());
        $this->post(route('mahasiswa.profil-karier.profil.store'), ['kode_peminatan' => 'EISD', 'id_job_profile' => 1])->assertSessionHasErrors('pengajuan');

        $this->get(route('mahasiswa.status-verifikasi.resubmit', 1))->assertRedirect(route('mahasiswa.status-verifikasi.show', 1));

        $this->actingAs($admin)->post(route('prodi.approval.tolak', $p), ['catatan_prodi' => ''])->assertSessionHasErrorsIn('tolak', 'catatan_prodi');
        $this->post(route('prodi.approval.tolak', $p), ['catatan_prodi' => 'Nilai PBO tidak sesuai KHS, mohon diperbaiki.'])->assertRedirect(route('prodi.approval.show', $p));
        $p->refresh();
        $this->assertSame(StatusPengajuan::Ditolak, $p->status);
        $this->assertNotNull($p->tanggal_verifikasi);

        $this->assertFalse($this->mahasiswa->canSubmit());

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

        $this->actingAs($admin)->post(route('prodi.approval.verifikasi', $p))
            ->assertRedirect(route('prodi.approval.show', $p))
            ->assertSessionHas('popup', fn (array $popup) => $popup['tombol'] === 'Tutup' && ! isset($popup['link'])
                && $popup['linkKedua'] === route('prodi.data-mahasiswa.show', $this->mahasiswa));
        $p->refresh();
        $this->assertSame(StatusPengajuan::Terverifikasi, $p->status);

        $profil = $p->profilTalenta;
        $this->assertNotNull($profil);
        $this->assertSame(1, $profil->id_parameter);
        $this->assertSame(51, $profil->skorKompetensi()->count());
        $this->assertSame(15, $profil->hasilKecocokan()->count());
        $this->assertSame(range(1, 15), $profil->hasilKecocokan()->pluck('peringkat')->all());

        $skor = $profil->skorKompetensi()->pluck('skor', 'kode_kompetensi');
        $harapanSkor = [
            'HS-PRG' => 0.425, 'SS-ANL' => 0.425,
            'HS-ALG' => 0.45,
            'HS-SDS' => 0.225, 'HS-TST' => 0.225, 'SS-DAD' => 0.225,
            'HS-DB' => 0.2, 'HS-WEB' => 0.2, 'SS-EAL' => 0.2,
            'HS-SDLC' => 0.0,
            'HS-AI' => 0.0,
        ];
        foreach ($harapanSkor as $kode => $s) {
            $this->assertEqualsWithDelta($s, (float) $skor[$kode], 1e-9, $kode);
        }

        $se = HasilKecocokan::where('id_profil', $profil->id_profil)->where('id_job_profile', 1)->firstOrFail();
        $this->assertEqualsWithDelta(0.213, $se->nilai_hard, 1e-9);
        $this->assertEqualsWithDelta(0.106, $se->nilai_soft, 1e-9);
        $this->assertEqualsWithDelta(0.170, $se->nilai_preferensi, 1e-9);
        $this->assertSame(0, $se->kompetensi_terpenuhi);
        $this->assertSame(17, $se->total_kompetensi);
        $this->assertFalse($se->isEligible());
        $this->assertEqualsWithDelta(0.6 * 0.213 + 0.4 * 0.106, $se->calculatePreference(0.6), 1e-9);
        $this->assertEqualsWithDelta(7.025 / 33, $se->calculateHardScore(), 1e-9);

        $harapan = Perhitungan::kecocokan($skor->map(fn ($s) => (float) $s)->all(), ProfilTalenta::frekuensiJobRole(), 0.6, 0.5, 0.5);
        foreach ($profil->hasilKecocokan as $h) {
            $this->assertEqualsWithDelta(round($harapan[$h->id_job_profile]['nilai_preferensi'], 3), $h->nilai_preferensi, 1e-9);
            $this->assertSame($harapan[$h->id_job_profile]['peringkat'], $h->peringkat);
        }

        $this->assertCount(5, $profil->calculateMajorFitScores());

        $this->post(route('prodi.approval.verifikasi', $p))->assertSessionHasErrors('pengajuan');

        $this->get(route('prodi.dashboard'))->assertOk();
        $this->get(route('prodi.dashboard', ['job_mode' => 'cocok']))->assertOk();
        $this->get(route('prodi.approval.index'))->assertOk()->assertSee('Mahasiswa Uji');
        $this->get(route('prodi.approval.show', $p))->assertOk()
            ->assertSeeInOrder(['Hasil kecocokan', 'Software Engineer', '17%', 'peringkat #'.$se->peringkat, '0 / 17']);

        $this->get(route('prodi.data-mahasiswa.show', $this->mahasiswa))->assertOk()
            ->assertSee('name="radar_hard"', false)->assertSee('name="radar_soft"', false)
            ->assertSee('Kebutuhan Software Engineer (bobot relatif)');
        $this->get(route('prodi.data-mahasiswa.show', [$this->mahasiswa, 'radar_hard' => 4, 'radar_soft' => 11]))->assertOk()
            ->assertSee('Kebutuhan Data Analyst (bobot relatif)')->assertSee('Kebutuhan Cybersecurity Engineer (bobot relatif)')
            ->assertDontSee('Kebutuhan Software Engineer (bobot relatif)');
        $this->get(route('prodi.data-mahasiswa.show', [$this->mahasiswa, 'radar_hard' => 99]))->assertOk()
            ->assertSee('Kebutuhan Software Engineer (bobot relatif)');

        $this->get(route('prodi.data-mahasiswa.index'))->assertOk()->assertSee($profil->getTopJobProfile()->jobProfile->nama_job_profile);
        foreach (['ringkasan', 'akademik', 'non-akademik'] as $tab) {
            $this->get(route('prodi.data-mahasiswa.show', [$this->mahasiswa, 'tab' => $tab]))->assertOk();
        }
        $this->get(route('prodi.data-mahasiswa.unduh'))->assertOk();
        $this->get(route('prodi.dokumen', $p->khs()))->assertOk();

        $this->actingAs($this->mahasiswa->user);
        $this->get(route('mahasiswa.dashboard'))->assertOk()->assertSee('17%');
        $this->get(route('mahasiswa.status-verifikasi.index'))->assertOk()->assertSeeInOrder(['Pengajuan #1', '17%', 'peringkat #'.$se->peringkat]);
        $this->get(route('mahasiswa.status-verifikasi.show', 1))->assertOk()
            ->assertSeeInOrder(['Hasil kecocokan · Pengajuan #1', 'Software Engineer', '17%', '0 / 17']);
        $this->get(route('mahasiswa.dokumen', $p->khs()))->assertOk();

        $this->assertTrue($this->mahasiswa->canSubmit());
        $p2 = $this->submit();
        $this->assertSame(2, $p2->nomor_pengajuan);

        $this->get(route('mahasiswa.status-verifikasi.index'))->assertOk()
            ->assertSeeInOrder(['Pengajuan #2', 'Setelah diverifikasi', 'Pengajuan #1', '17%']);
        $this->get(route('mahasiswa.status-verifikasi.show', 2))->assertOk()->assertDontSee('Hasil kecocokan');
        $this->actingAs($admin)->get(route('prodi.approval.index'))->assertOk()
            ->assertSeeInOrder(['Pengajuan #2', 'Setelah verifikasi', 'Pengajuan #1', '17%']);

        $this->post(route('prodi.approval.verifikasi', $p2));
        $this->assertNotNull($p->refresh()->profilTalenta);
        $this->assertSame(15, $p->profilTalenta->hasilKecocokan()->count());
        $this->actingAs($this->mahasiswa->user)->get(route('mahasiswa.status-verifikasi.show', 1))->assertOk()
            ->assertSee('Hasil kecocokan · Pengajuan #1');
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
