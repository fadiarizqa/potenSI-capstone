<?php

namespace Tests\Feature;

use App\Enums\StatusPengajuan;
use App\Models\JobProfile;
use App\Models\Peminatan;
use App\Models\Skill;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\ProfilKarierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilKarierTest extends TestCase
{
    use RefreshDatabase;

    private User $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([MasterDataSeeder::class, ProfilKarierSeeder::class]);
        Storage::fake('local');
        $this->mahasiswa = User::factory()->create();
    }

    private function peminatan(string $kode): Peminatan
    {
        return Peminatan::where('kode', $kode)->firstOrFail();
    }

    private function job(string $nama): JobProfile
    {
        return JobProfile::where('nama', $nama)->firstOrFail();
    }

    private function skill(string $nama): Skill
    {
        return Skill::where('nama', $nama)->firstOrFail();
    }

    /** Simulasi langkah 1 sudah diisi (EISD · Software Engineer). */
    private function denganDraft(): static
    {
        return $this->actingAs($this->mahasiswa)->withSession(['profil_karier.draft' => [
            'peminatan_id' => $this->peminatan('EISD')->id,
            'job_profile_id' => $this->job('Software Engineer')->id,
        ]]);
    }

    /**
     * @return array<string, mixed>
     */
    private function kegiatanValid(array $override = []): array
    {
        return [
            'kategori' => 'magang',
            'nama' => 'Magang Fullstack Developer',
            'penyelenggara' => 'Google Indonesia',
            'tanggal_mulai' => '2026-11-23',
            'tanggal_selesai' => '2027-03-23',
            'hard_utama' => $this->skill('Pengembangan Web & API')->id,
            'soft_utama' => $this->skill('Analytical thinking')->id,
            'hard_pendukung' => [$this->skill('Pemrograman & Scripting')->id, $this->skill('Basis Data & SQL')->id],
            'soft_pendukung' => [$this->skill('Systems thinking (WEF)')->id],
            'bukti' => UploadedFile::fake()->create('bukti-magang.pdf', 1400, 'application/pdf'),
            ...$override,
        ];
    }

    public function test_menu_dan_langkah_1_tampil_dengan_data_mahasiswa(): void
    {
        $this->actingAs($this->mahasiswa)
            ->get(route('mahasiswa.profil-karier.profil'))
            ->assertOk()
            ->assertSee(['Input data profil dan peminatan', $this->mahasiswa->nim, 'EISD', 'Software Engineer']);
    }

    public function test_langkah_1_menyimpan_peminatan_dan_job_profile_ke_session(): void
    {
        $this->actingAs($this->mahasiswa)
            ->post(route('mahasiswa.profil-karier.profil.store'), [
                'peminatan_id' => $this->peminatan('EDM')->id,
                'job_profile_id' => $this->job('Data Engineer')->id,
            ])
            ->assertRedirect(route('mahasiswa.profil-karier.akademik'))
            ->assertSessionHas('profil_karier.draft.job_profile_id', $this->job('Data Engineer')->id);
    }

    public function test_job_profile_harus_sesuai_peminatan(): void
    {
        $this->actingAs($this->mahasiswa)
            ->post(route('mahasiswa.profil-karier.profil.store'), [
                'peminatan_id' => $this->peminatan('EISD')->id,
                'job_profile_id' => $this->job('Data Engineer')->id, // milik EDM
            ])
            ->assertSessionHasErrors(['job_profile_id' => 'Job profile tidak sesuai dengan peminatan yang dipilih.']);
    }

    public function test_langkah_2_dan_3_butuh_langkah_1(): void
    {
        $this->actingAs($this->mahasiswa)->get(route('mahasiswa.profil-karier.akademik'))->assertRedirect(route('mahasiswa.profil-karier.profil'));
        $this->actingAs($this->mahasiswa)->get(route('mahasiswa.profil-karier.non-akademik'))->assertRedirect(route('mahasiswa.profil-karier.profil'));
    }

    public function test_langkah_2_dan_3_tampil(): void
    {
        $this->denganDraft()->get(route('mahasiswa.profil-karier.akademik'))
            ->assertOk()->assertSee(['Data akademik', 'Nilai mata kuliah wajib', 'KHS terbaru']);

        $this->denganDraft()->get(route('mahasiswa.profil-karier.non-akademik'))
            ->assertOk()->assertSee(['Perhitungan Bobot Skor yang Didapatkan', '0/10', '0/8', '0/6', '0/4', '0/2', 'Pengembangan Web &amp; API', 'Komunikasi'], false);
    }

    public function test_submit_membuat_pengajuan_dan_kegiatan(): void
    {
        $this->denganDraft()
            ->post(route('mahasiswa.profil-karier.submit'), ['kegiatan' => ['k1' => $this->kegiatanValid()]])
            ->assertRedirect(route('mahasiswa.dashboard'))
            ->assertSessionHas('popup.judul', 'Pengajuan berhasil dikirim')
            ->assertSessionMissing('profil_karier.draft');

        $pengajuan = $this->mahasiswa->pengajuan()->with('kegiatan')->firstOrFail();
        $this->assertSame(1, $pengajuan->nomor);
        $this->assertSame(StatusPengajuan::Menunggu, $pengajuan->status);
        $this->assertSame($this->job('Software Engineer')->id, $pengajuan->job_profile_id);

        $kegiatan = $pengajuan->kegiatan->first();
        $this->assertSame('Magang Fullstack Developer', $kegiatan->nama);
        $this->assertSame('bukti-magang.pdf', $kegiatan->bukti_nama_file);
        $this->assertCount(2, $kegiatan->hard_skill_pendukung);
        Storage::disk('local')->assertExists($kegiatan->bukti_path);
    }

    public function test_submit_tanpa_kegiatan_tetap_boleh(): void
    {
        $this->denganDraft()->post(route('mahasiswa.profil-karier.submit'))->assertRedirect(route('mahasiswa.dashboard'));
        $this->assertSame(1, $this->mahasiswa->pengajuan()->count());
    }

    public function test_skill_utama_tidak_boleh_jadi_pendukung_dan_ada_batas_jumlah(): void
    {
        $utama = $this->skill('Pengembangan Web & API')->id;

        $this->denganDraft()
            ->post(route('mahasiswa.profil-karier.submit'), ['kegiatan' => ['k1' => $this->kegiatanValid([
                'hard_pendukung' => [$utama],
                'soft_pendukung' => Skill::where('jenis', 'soft')->limit(4)->pluck('id')->all(),
            ])]])
            ->assertSessionHasErrors([
                'kegiatan.k1.hard_pendukung' => 'Skill utama tidak boleh dipilih lagi sebagai skill pendukung.',
                'kegiatan.k1.soft_pendukung' => 'Pilih maksimal 2 soft skill pendukung.',
            ]);

        // Hard skill pendukung maksimal 2.
        $this->denganDraft()
            ->post(route('mahasiswa.profil-karier.submit'), ['kegiatan' => ['k1' => $this->kegiatanValid([
                'hard_pendukung' => Skill::where('jenis', 'hard')->where('id', '!=', $utama)->limit(3)->pluck('id')->all(),
            ])]])
            ->assertSessionHasErrors(['kegiatan.k1.hard_pendukung' => 'Pilih maksimal 2 hard skill pendukung.']);

        $this->assertSame(0, $this->mahasiswa->pengajuan()->count());
    }

    public function test_skill_yang_sama_boleh_dipakai_di_kegiatan_berbeda(): void
    {
        $sama = [$this->skill('Pemrograman & Scripting')->id, $this->skill('Basis Data & SQL')->id];

        $this->denganDraft()
            ->post(route('mahasiswa.profil-karier.submit'), ['kegiatan' => [
                'k1' => $this->kegiatanValid(['hard_pendukung' => $sama]),
                'k2' => $this->kegiatanValid(['nama' => 'Sertifikasi Web Developer', 'kategori' => 'sertifikasi', 'hard_pendukung' => $sama]),
            ]])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('mahasiswa.dashboard'));

        $this->assertSame(2, $this->mahasiswa->pengajuan()->first()->kegiatan()->count());
    }

    public function test_skill_pendukung_dobel_dalam_satu_kegiatan_ditolak(): void
    {
        $id = $this->skill('Basis Data & SQL')->id;

        $this->denganDraft()
            ->post(route('mahasiswa.profil-karier.submit'), ['kegiatan' => ['k1' => $this->kegiatanValid(['hard_pendukung' => [$id, $id]])]])
            ->assertSessionHasErrors(['kegiatan.k1.hard_pendukung' => 'Skill pendukung yang sama dipilih lebih dari sekali.']);
    }

    public function test_validasi_wajib_dan_bukti_pdf_maks_5_mb(): void
    {
        $this->denganDraft()
            ->post(route('mahasiswa.profil-karier.submit'), ['kegiatan' => ['k1' => [
                'kategori' => 'bukan-kategori',
                'tanggal_mulai' => '2026-05-10',
                'tanggal_selesai' => '2026-05-01',
                'bukti' => UploadedFile::fake()->create('bukti.pdf', 5121, 'application/pdf'),
            ]]])
            ->assertSessionHasErrors([
                'kegiatan.k1.kategori', 'kegiatan.k1.nama', 'kegiatan.k1.penyelenggara', 'kegiatan.k1.hard_utama', 'kegiatan.k1.soft_utama',
                'kegiatan.k1.tanggal_selesai' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
                'kegiatan.k1.bukti' => 'Ukuran bukti maksimal 5 MB.',
            ]);
    }

    public function test_tidak_bisa_mengajukan_lagi_selama_masih_menunggu(): void
    {
        $this->denganDraft()->post(route('mahasiswa.profil-karier.submit'))->assertRedirect(route('mahasiswa.dashboard'));

        $this->denganDraft()
            ->post(route('mahasiswa.profil-karier.submit'))
            ->assertSessionHasErrors('pengajuan');

        $this->actingAs($this->mahasiswa)->get(route('mahasiswa.profil-karier.profil'))
            ->assertSee('Pengajuan #1 masih menunggu verifikasi Prodi');

        $this->assertSame(1, $this->mahasiswa->pengajuan()->count());
    }

    public function test_nomor_pengajuan_bertambah_setelah_yang_lama_diverifikasi(): void
    {
        $this->denganDraft()->post(route('mahasiswa.profil-karier.submit'));
        $this->mahasiswa->pengajuan()->update(['status' => StatusPengajuan::Ditolak]);

        $this->denganDraft()->post(route('mahasiswa.profil-karier.submit'))->assertRedirect(route('mahasiswa.dashboard'));

        $this->assertSame([2, 1], $this->mahasiswa->pengajuan()->pluck('nomor')->all());
    }

    public function test_khs_hanya_bisa_dilihat_pemiliknya(): void
    {
        Storage::disk('local')->put('khs/milik-a.pdf', '%PDF-1.4');
        $this->mahasiswa->dataAkademik()->create([
            'ipk' => 3.5, 'sks_diambil' => 90, 'khs_path' => 'khs/milik-a.pdf', 'khs_nama_file' => 'KHS.pdf', 'khs_ukuran' => 8,
        ]);

        $this->actingAs($this->mahasiswa)->get(route('mahasiswa.khs'))->assertOk();
        $this->actingAs(User::factory()->create())->get(route('mahasiswa.khs'))->assertNotFound();
    }
}
