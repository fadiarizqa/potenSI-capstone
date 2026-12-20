<?php

namespace Tests\Feature;

use App\Enums\JenisDokumen;
use App\Enums\StatusPengajuan;
use App\Models\HasilKecocokan;
use App\Models\JobProfile;
use App\Models\Kompetensi;
use App\Models\Mahasiswa;
use App\Models\ParameterPerhitungan;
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
            ->assertRedirect(route('mahasiswa.profil-karier.non-akademik'));
        // Revisi M5: langkah Akademik digabung ke langkah 1; URL lama dialihkan.
        $this->get(route('mahasiswa.profil-karier.akademik'))->assertRedirect(route('mahasiswa.profil-karier.non-akademik'));
        $this->get(route('mahasiswa.profil-karier.non-akademik'))->assertOk()->assertSee('Tingkat/capaian kegiatan');
        // Catatan review no. 4: popup sukses tetap di halaman pengajuan (Profil Karier), bukan dashboard.
        $this->post(route('mahasiswa.profil-karier.submit'), ['kegiatan' => $kegiatan ?? ['k1' => $this->kegiatan()]])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('mahasiswa.profil-karier.profil'))
            ->assertSessionHas('popup', fn (array $popup) => $popup['judul'] === 'Pengajuan berhasil dikirim'
                && $popup['linkKedua'] === route('mahasiswa.status-verifikasi.show', $this->mahasiswa->pengajuan()->value('nomor_pengajuan')));

        return $this->mahasiswa->pengajuan()->firstOrFail();
    }

    public function test_submit_menyimpan_pengajuan_nilai_dokumen_dan_tag(): void
    {
        $p = $this->submit();

        $this->assertSame(1, $p->nomor_pengajuan);
        $this->assertSame(StatusPengajuan::Menunggu, $p->status);
        // Catatan persiapan UAT lanjutan no. 8: semua MK (bukan hanya MK EISD) disalin ke pengajuan,
        // dengan indeks dan status sudah_diambil yang sama persis dengan data akademik yang disetujui.
        $this->assertSame(20, $this->mahasiswa->nilaiRegistrasi()->count());
        $this->assertSame(
            $this->mahasiswa->nilaiRegistrasi()->orderBy('kode_mk')->get(['kode_mk', 'indeks', 'sudah_diambil'])->toArray(),
            $p->nilaiMataKuliah()->orderBy('kode_mk')->get(['kode_mk', 'indeks', 'sudah_diambil'])->toArray(),
        );
        $this->assertEqualsCanonicalizing(['BBK2AAB3', 'BBK1JAB3', 'BBK2DAB3', 'BBK3EAB3'],
            array_intersect(['BBK2AAB3', 'BBK1JAB3', 'BBK2DAB3', 'BBK3EAB3'], $p->nilaiMataKuliah()->pluck('kode_mk')->all()));
        $this->assertSame(1, $p->getDocuments(JenisDokumen::Khs)->count());
        $this->assertSame(1, $p->getDocuments(JenisDokumen::BuktiKegiatan)->count());

        $k = $p->kegiatan()->firstOrFail();
        $this->assertSame(5, $k->skor);
        $this->assertEqualsCanonicalizing(['HS-PRG', 'HS-DB', 'HS-WEB'], $k->getHardSkills()->pluck('kode_kompetensi')->all());
        $this->assertEqualsCanonicalizing(['SS-EAL', 'SS-ANL'], $k->getSoftSkills()->pluck('kode_kompetensi')->all());
        $this->assertNotNull($k->dokumen);
        Storage::disk('local')->assertExists($p->khs()->path_file);
    }

    /** Catatan review no. 2: data non-akademik tidak wajib (misalnya mahasiswa baru). */
    public function test_non_akademik_boleh_kosong(): void
    {
        $this->actingAs($this->mahasiswa->user)->post(route('mahasiswa.profil-karier.profil.store'), ['kode_peminatan' => 'EISD', 'id_job_profile' => 1]);

        $halaman = $this->get(route('mahasiswa.profil-karier.non-akademik'))->assertOk()
            ->assertSee('tidak wajib')->assertSee('(opsional)');
        $this->assertStringNotContainsString('name="kegiatan[k1]', $halaman->getContent());

        $this->post(route('mahasiswa.profil-karier.submit'))
            ->assertSessionHasNoErrors()->assertRedirect(route('mahasiswa.profil-karier.profil'));

        $p = $this->mahasiswa->pengajuan()->firstOrFail();
        $this->assertSame(0, $p->kegiatan()->count());
        $this->get(route('mahasiswa.profil-karier.profil'))->assertOk()->assertSee('Pengajuan berhasil dikirim');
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

    public function test_resubmit_memuat_draft_semua_mk_dan_ganti_peminatan_tetap_menyalin_semua_mk(): void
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

        // Ganti peminatan tidak mengubah MK yang dihitung: semua MK yang sudah diambil tetap disalin.
        $this->assertSame('EDM', $p->refresh()->kode_peminatan);
        $this->assertSame(20, $p->nilaiMataKuliah()->count());
        $this->assertSame(
            $this->mahasiswa->nilaiRegistrasi()->where('sudah_diambil', true)->orderBy('kode_mk')->pluck('indeks', 'kode_mk')->all(),
            $p->nilaiMataKuliah()->where('sudah_diambil', true)->orderBy('kode_mk')->pluck('indeks', 'kode_mk')->all(),
        );
        $this->assertNotEmpty(array_intersect($mkEdm, $p->nilaiMataKuliah()->where('sudah_diambil', true)->pluck('kode_mk')->all()));
    }

    /** Catatan review no. 5 dan 7: dashboard mengacu ke verifikasi terakhir, bukan akumulasi semua pengajuan. */
    public function test_dashboard_mengacu_ke_pengajuan_terverifikasi_terakhir(): void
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

        // Top 5 kecocokan hanya dari Pengajuan #2 (verifikasi terakhir), walaupun #1 punya V lebih tinggi.
        $nama = JobProfile::pluck('nama_job_profile', 'id_job_profile');
        $top2 = $p2->profilTalenta->hasilKecocokan->take(5);
        $urutan = $top2->flatMap(fn ($h) => [$nama[$h->id_job_profile], ((int) round($h->nilai_preferensi * 100)).'%'])->all();

        $dashboard = $this->actingAs($this->mahasiswa->user)->get(route('mahasiswa.dashboard'))->assertOk();
        $dashboard->assertSeeInOrder(['Kecocokan kamu dengan job profile', 'Cybersecurity Engineer', ((int) round($v2[11]->nilai_preferensi * 100)).'%']);
        $dashboard->assertSeeInOrder(['Kecocokan job role', 'dari Pengajuan #2 · verifikasi terakhir', ...$urutan, 'Kompetensi terpenuhi ·']);
        $dashboard->assertSee('Lihat hasil kecocokan setiap pengajuan');
        // Kartu kompetensi hanya berisi kompetensi yang sudah terpenuhi (Terpenuhi/Kuat), tanpa gap.
        $dashboard->assertSee('Kompetensi terpenuhi ·')->assertDontSee('Belum terpenuhi');
        $dashboard->assertViewHas('kecocokan', fn (array $k) => count($k['terpenuhi']) === $k['kompetensi']['status']['KUAT'] + $k['kompetensi']['status']['TERPENUHI']
            && collect($k['terpenuhi'])->every(fn ($t) => $t['persen'] >= 50));
        $this->assertSame($top2->where('id_job_profile', '!=', 11)->count(), substr_count($dashboard->getContent(), '>Rekomendasi</span>'));

        $this->actingAs($admin)->get(route('prodi.data-mahasiswa.show', $this->mahasiswa))->assertOk()
            ->assertSeeInOrder(['Kecocokan job role', ...$urutan, 'Kompetensi terpenuhi ·']);

        // Radar: default skor Pengajuan #2; dropdown pengajuan bisa beralih ke #1 (hard dan soft terpisah).
        $skor = fn ($p) => $p->profilTalenta->skorKompetensi()->pluck('skor', 'kode_kompetensi')->map(fn ($s) => (float) $s);
        $s1 = $skor($p1);
        $s2 = $skor($p2);
        $this->assertGreaterThan($s2['HS-PRG'], $s1['HS-PRG']);
        $prg = Kompetensi::findOrFail('HS-PRG')->namaRingkas();

        $this->actingAs($this->mahasiswa->user)->get(route('mahasiswa.dashboard', ['radar_hard' => 1]))->assertOk()
            ->assertSee($prg.' '.round($s2['HS-PRG'] * 5, 2))
            ->assertSee('Skor dari Pengajuan #2 (verifikasi terakhir)')
            ->assertSee('name="radar_hard_pengajuan"', false)->assertSee('name="radar_soft_pengajuan"', false);

        $this->get(route('mahasiswa.dashboard', ['radar_hard' => 1, 'radar_hard_pengajuan' => 1]))->assertOk()
            ->assertSee($prg.' '.round($s1['HS-PRG'] * 5, 2))
            ->assertSee('Skor dari Pengajuan #1');

        $this->get(route('mahasiswa.dashboard', ['radar_soft_pengajuan' => 1]))->assertOk()
            ->assertSee('Kebutuhan Software Engineer (bobot relatif)');

        $this->get(route('mahasiswa.dashboard', ['radar_hard' => 13]))->assertOk()
            ->assertSee('Kebutuhan Functional Consultant (bobot relatif)')
            ->assertDontSee('Belum ada skor untuk kompetensi');

        // Catatan no. 8: hasil setiap pengajuan tetap bisa dilihat mahasiswa dan Prodi.
        $teratas = fn ($p) => $nama[$p->profilTalenta->hasilKecocokan->first()->id_job_profile];
        $this->get(route('mahasiswa.status-verifikasi.index'))->assertOk()
            ->assertSeeInOrder(['Pengajuan #2', 'Teratas: '.$teratas($p2), 'Pengajuan #1', 'Teratas: '.$teratas($p1)]);
        $this->get(route('mahasiswa.status-verifikasi.show', 1))->assertOk()->assertSee('Lihat semua 15 job role');

        $this->actingAs($admin)->get(route('prodi.data-mahasiswa.show', [$this->mahasiswa, 'tab' => 'riwayat']))->assertOk()
            ->assertSeeInOrder(['Hasil kecocokan setiap pengajuan', 'Pengajuan #2', $teratas($p2), 'Pengajuan #1', $teratas($p1)])
            ->assertSee(route('prodi.approval.show', $p1), false);
    }

    public function test_pengajuan_ditolak_bisa_langsung_diperbaiki_dari_dashboard_dan_status_verifikasi(): void
    {
        // Revisi M4: tombol "Perbaiki pengajuan" langsung ke form resubmit + penjelasan bagian yang bisa diubah.
        $p = $this->submit();
        $this->actingAs($this->admin())->post(route('prodi.approval.tolak', $p), ['catatan_prodi' => 'Bukti magang kurang jelas.']);
        $resubmit = route('mahasiswa.status-verifikasi.resubmit', $p->nomor_pengajuan);

        $this->actingAs($this->mahasiswa->user);
        foreach ([route('mahasiswa.dashboard'), route('mahasiswa.status-verifikasi.index'), route('mahasiswa.profil-karier.profil')] as $url) {
            $this->get($url)->assertOk()->assertSee('Pengajuan #1 ditolak Prodi')->assertSee('Bukti magang kurang jelas.')
                ->assertSee('Perbaiki pengajuan')->assertSee($resubmit);
        }
        $this->get(route('mahasiswa.status-verifikasi.show', $p->nomor_pengajuan))->assertOk()
            ->assertSee($resubmit)->assertDontSee('>Lihat detail</a>', false);

        // Revisi M8: label peminatan menjelaskan asalnya (pengajuan), bukan hasil hitung nilai.
        $this->get(route('mahasiswa.dashboard'))->assertSee('Peminatan pilihanmu: EISD')->assertSee('Pengajuan #1, belum terverifikasi')
            ->assertSee('Ini bukan hasil perhitungan nilai')->assertDontSee('Peminatan Terpilih');

        $this->get($resubmit)->assertOk()->assertSee('Perbaiki Pengajuan #1')
            ->assertDontSee('Bisa diubah di halaman ini')->assertSee('Kirim ulang');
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

        // Revisi M6: Prodi juga bisa mempratinjau KHS dan bukti kegiatan tanpa pindah tab.
        $this->actingAs($admin)->get(route('prodi.approval.show', $p))->assertOk()
            ->assertSee('data-pratinjau-dialog', false)
            ->assertSee('data-pratinjau-url="'.route('prodi.dokumen', $p->dokumen()->first()), false);

        $this->post(route('prodi.approval.tolak', $p), ['catatan_prodi' => ''])->assertSessionHasErrorsIn('tolak', 'catatan_prodi');
        $this->post(route('prodi.approval.tolak', $p), ['catatan_prodi' => 'Nilai PBO tidak sesuai KHS, mohon diperbaiki.'])->assertRedirect(route('prodi.approval.show', $p));
        $p->refresh();
        $this->assertSame(StatusPengajuan::Ditolak, $p->status);
        $this->assertNotNull($p->tanggal_verifikasi);

        $this->assertFalse($this->mahasiswa->canSubmit());

        $kegiatanLama = $p->kegiatan()->firstOrFail();
        $this->actingAs($this->mahasiswa->user)->get(route('mahasiswa.status-verifikasi.resubmit', 1))->assertOk()->assertSee('Nilai PBO tidak sesuai KHS');
        $resubmit = [
            'kode_peminatan' => 'EISD', 'id_job_profile' => 1,
            'kegiatan' => ['e'.$kegiatanLama->id_kegiatan => array_replace($this->kegiatan(['skor' => 4, 'tanggal_selesai' => '2026-02-15']), ['id' => $kegiatanLama->id_kegiatan, 'bukti' => null])],
        ];

        // Catatan persiapan UAT no. 3: nilai diperbaiki lewat Profil, disetujui Prodi, baru resubmit (resubmit hanya mengambil data akademik).
        $this->post(route('mahasiswa.profil.akademik.simpan'), ['ipk' => '3.90', 'sks_diambil' => 130, 'indeks' => ['BBK1JAB3' => 'A']])
            ->assertSessionHasNoErrors()->assertRedirect(route('mahasiswa.profil'));
        $this->assertTrue($this->mahasiswa->refresh()->akademikMenunggu());
        $this->post(route('mahasiswa.status-verifikasi.resubmit.simpan', 1), $resubmit)->assertSessionHasErrors('pengajuan');

        $this->actingAs($admin)->post(route('prodi.verifikasi-akademik.setujui', $this->mahasiswa))->assertSessionHasNoErrors();

        $this->actingAs($this->mahasiswa->user)->post(route('mahasiswa.status-verifikasi.resubmit.simpan', 1), $resubmit)
            ->assertSessionHasNoErrors()->assertRedirect(route('mahasiswa.status-verifikasi.show', 1));

        $p->refresh();
        $this->assertSame(1, $p->nomor_pengajuan);
        $this->assertSame(1, $this->mahasiswa->pengajuan()->count());
        $this->assertSame(StatusPengajuan::Menunggu, $p->status);
        $this->assertNull($p->catatan_prodi);
        // IPK tidak diketik: dihitung dari indeks × SKS (hanya PBO = A → 4,00); kiriman 'ipk' diabaikan.
        $this->assertSame('4.00', $this->mahasiswa->refresh()->ipk);
        $this->assertSame(1, $p->nilaiMataKuliah()->where('sudah_diambil', true)->count());
        // Catatan persiapan UAT no. 1: hanya indeks yang disimpan; nilai angka tidak diminta lagi.
        $this->assertSame('A', $p->nilaiMataKuliah()->where('kode_mk', 'BBK1JAB3')->value('indeks'));
        $this->assertNull($p->nilaiMataKuliah()->where('kode_mk', 'BBK1JAB3')->value('nilai_angka'));
        $this->assertSame(4, $p->kegiatan()->firstOrFail()->skor);
        $this->assertNotNull($p->kegiatan()->firstOrFail()->dokumen);

        $this->actingAs($admin)->post(route('prodi.approval.verifikasi', $p))
            ->assertRedirect(route('prodi.approval.show', $p))
            ->assertSessionHas('popup', fn (array $popup) => $popup['tombol'] === 'Tutup' && ! isset($popup['link'])
                && $popup['linkKedua'] === route('prodi.data-mahasiswa.show', [$this->mahasiswa, 'dari' => 'pengajuan', 'pengajuan' => $p->id_pengajuan]));
        $p->refresh();
        $this->assertSame(StatusPengajuan::Terverifikasi, $p->status);

        $profil = $p->profilTalenta;
        $this->assertNotNull($profil);
        $this->assertSame(ParameterPerhitungan::aktif()->id_parameter, $profil->id_parameter);
        $this->assertSame(51, $profil->skorKompetensi()->count());
        $this->assertSame(15, $profil->hasilKecocokan()->count());
        $this->assertSame(range(1, 15), $profil->hasilKecocokan()->pluck('peringkat')->all());

        // Acuan docs/bobot_potensi.py: PBO = A (3 SKS), magang skor 4 (PRG utama; DB, WEB pendukung; EAL utama; ANL pendukung).
        $skor = $profil->skorKompetensi()->pluck('skor', 'kode_kompetensi');
        $harapanSkor = [
            'HS-PRG' => 0.76, 'SS-ANL' => 0.68,
            'HS-ALG' => 0.6, 'HS-SDS' => 0.6, 'HS-TST' => 0.6, 'SS-DAD' => 0.6,
            'SS-EAL' => 0.4, 'HS-DB' => 0.2, 'HS-WEB' => 0.2,
            'HS-SDLC' => 0.0, 'HS-AI' => 0.0,
        ];
        foreach ($harapanSkor as $kode => $s) {
            $this->assertEqualsWithDelta($s, (float) $skor[$kode], 1e-9, $kode);
        }

        $se = HasilKecocokan::where('id_profil', $profil->id_profil)->where('id_job_profile', 1)->firstOrFail();
        $this->assertSame(1, $se->peringkat);
        $this->assertEqualsWithDelta(0.2522, $se->nilai_hard, 1e-4 + 1e-9);
        $this->assertEqualsWithDelta(0.2300, $se->nilai_soft, 1e-4 + 1e-9);
        $this->assertEqualsWithDelta(0.2433, $se->nilai_preferensi, 1e-4 + 1e-9);
        $this->assertSame(6, $se->kompetensi_terpenuhi);
        $this->assertSame(21, $se->total_kompetensi);
        $this->assertFalse($se->isEligible());
        $this->assertEqualsWithDelta(0.6 * $se->nilai_hard + 0.4 * $se->nilai_soft, $se->calculatePreference(0.6), 1e-9);
        $this->assertEqualsWithDelta($se->nilai_hard, $se->calculateHardScore(), 1e-4);

        $harapan = Perhitungan::kecocokan($skor->map(fn ($s) => (float) $s)->all(), ProfilTalenta::frekuensiJobRole(),
            JobProfile::pluck('kode_job_profile', 'id_job_profile')->all(), 0.6, 0.5, 0.5, 3);
        foreach ($profil->hasilKecocokan as $h) {
            $this->assertEqualsWithDelta($harapan[$h->id_job_profile]['nilai_preferensi'], $h->nilai_preferensi, 1e-4);
        }

        $this->assertCount(5, $profil->calculateMajorFitScores());

        $this->post(route('prodi.approval.verifikasi', $p))->assertSessionHasErrors('pengajuan');

        $this->get(route('prodi.dashboard'))->assertOk();
        $this->get(route('prodi.dashboard', ['job_mode' => 'cocok']))->assertOk();
        $this->get(route('prodi.approval.index', ['status' => 'semua']))->assertOk()->assertSee('Mahasiswa Uji');
        $this->get(route('prodi.approval.show', $p))->assertOk()
            ->assertSeeInOrder(['Hasil kecocokan', 'Software Engineer', '24%', 'peringkat #'.$se->peringkat, '6 / 21']);

        // Revisi C: tombol Kembali mengikuti halaman asal di semua jalur.
        $m = $this->mahasiswa;
        $profilDariPengajuan = route('prodi.data-mahasiswa.show', [$m, 'dari' => 'pengajuan', 'pengajuan' => $p->id_pengajuan]);
        $this->get(route('prodi.approval.show', $p))->assertSee(route('prodi.approval.index'))->assertSee('Kembali ke Approval Kecocokan')
            ->assertSee($profilDariPengajuan);
        $this->get($profilDariPengajuan)->assertOk()->assertSee('Kembali ke Pengajuan #'.$p->nomor_pengajuan)
            ->assertSee(route('prodi.data-mahasiswa.show', [$m, 'tab' => 'akademik', 'dari' => 'pengajuan', 'pengajuan' => $p->id_pengajuan]));
        $this->get(route('prodi.data-mahasiswa.show', [$m, 'tab' => 'riwayat', 'dari' => 'pengajuan', 'pengajuan' => $p->id_pengajuan]))
            ->assertSee('Kembali ke Pengajuan #'.$p->nomor_pengajuan);
        $this->get(route('prodi.data-mahasiswa.show', $m))->assertSee('Kembali ke Data Mahasiswa');
        $this->get(route('prodi.data-mahasiswa.show', [$m, 'tab' => 'riwayat']))->assertSee(route('prodi.approval.show', [$p, 'dari' => 'profil']));
        $this->get(route('prodi.approval.show', [$p, 'dari' => 'profil']))->assertSee('Kembali ke profil talenta');
        $this->get(route('prodi.verifikasi-akademik.show', [$m, 'dari' => 'profil']))->assertSee('Kembali ke profil talenta');
        $this->get(route('prodi.verifikasi-akademik.show', $m))->assertSee('Kembali ke Approval Akademik');
        // Pengajuan milik mahasiswa lain tidak bisa dipakai sebagai tujuan kembali.
        $lain = PengajuanProfil::where('id_user', '!=', $m->id_user)->value('id_pengajuan');
        $this->get(route('prodi.data-mahasiswa.show', [$m, 'dari' => 'pengajuan', 'pengajuan' => $lain ?? 999999]))->assertSee('Kembali ke Data Mahasiswa');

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
        $gapSe = $se->gapPrioritas()->with('kompetensi')->get();
        $this->assertCount(6, $gapSe, '3 hard + 3 soft yang belum terpenuhi');
        // Kartu kompetensi hanya menampilkan yang sudah terpenuhi (Kuat 1 + Terpenuhi 5); gap tidak ditampilkan.
        $namaKompetensi = Kompetensi::pluck('nama_kompetensi', 'kode_kompetensi');
        $namaGap = $gapSe->map(fn ($g) => $namaKompetensi[$g->kode_kompetensi])->all();
        $this->get(route('mahasiswa.dashboard'))->assertOk()->assertSee('24%')
            ->assertSee('Kompetensi terpenuhi · Software Engineer')->assertDontSee('Belum terpenuhi')
            ->assertViewHas('kecocokan', fn (array $k) => count($k['terpenuhi']) === 6
                && ! array_intersect(array_column($k['terpenuhi'], 'skill'), $namaGap)
                && ! array_key_exists('gap', $k))
            ->assertSeeInOrder(['Kuat', '1', 'Terpenuhi', '5', 'Belum', '15']);
        $this->get(route('mahasiswa.status-verifikasi.index'))->assertOk()->assertSeeInOrder(['Pengajuan #1', '24%', 'peringkat #'.$se->peringkat]);
        $this->get(route('mahasiswa.status-verifikasi.show', 1))->assertOk()
            ->assertSeeInOrder(['Hasil kecocokan · Pengajuan #1', 'Software Engineer', '24%', '6 / 21']);
        $this->get(route('mahasiswa.dokumen', $p->khs()))->assertOk();

        $this->assertTrue($this->mahasiswa->canSubmit());
        $p2 = $this->submit();
        $this->assertSame(2, $p2->nomor_pengajuan);

        $this->get(route('mahasiswa.status-verifikasi.index'))->assertOk()
            ->assertSeeInOrder(['Pengajuan #2', 'Setelah diverifikasi', 'Pengajuan #1', '24%']);
        $this->get(route('mahasiswa.status-verifikasi.show', 2))->assertOk()->assertDontSee('Hasil kecocokan');
        $this->actingAs($admin)->get(route('prodi.approval.index', ['status' => 'semua']))->assertOk()
            ->assertSeeInOrder(['Pengajuan #2', 'Setelah verifikasi', 'Pengajuan #1', '24%']);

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
