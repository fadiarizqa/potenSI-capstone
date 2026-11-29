<?php

namespace Tests\Feature;

use App\Enums\StatusPengajuan;
use App\Models\JobProfile;
use App\Models\Pengajuan;
use App\Models\Skill;
use App\Models\User;
use App\Support\SkorKegiatan;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\ProfilKarierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardMahasiswaTest extends TestCase
{
    use RefreshDatabase;

    private User $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([MasterDataSeeder::class, ProfilKarierSeeder::class]);
        $this->mahasiswa = User::factory()->create(['nim' => '1202220000']);
    }

    private function pengajuan(StatusPengajuan $status, string $job = 'Software Engineer', int $nomor = 1): Pengajuan
    {
        $jp = JobProfile::where('nama', $job)->firstOrFail();

        return $this->mahasiswa->pengajuan()->create(['nomor' => $nomor, 'peminatan_id' => $jp->peminatan_id, 'job_profile_id' => $jp->id, 'status' => $status]);
    }

    private function kegiatan(Pengajuan $p, string $kategori, string $hard, string $soft = 'Analytical thinking'): void
    {
        $p->kegiatan()->create([
            'urutan' => $p->kegiatan()->count() + 1, 'kategori' => $kategori, 'nama' => "Kegiatan $kategori", 'penyelenggara' => 'Tes',
            'tanggal_mulai' => '2026-01-01', 'hard_skill_utama_id' => Skill::where('nama', $hard)->value('id'),
            'soft_skill_utama_id' => Skill::where('nama', $soft)->value('id'),
            'bukti_path' => 'x.pdf', 'bukti_nama_file' => 'x.pdf', 'bukti_ukuran' => 1,
        ]);
    }

    public function test_belum_punya_pengajuan_menampilkan_ajakan_isi_profil_karier(): void
    {
        $this->actingAs($this->mahasiswa)->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee(['Kamu belum punya profil talenta.', 'Isi Profil Karier', 'Radar skill muncul setelah pengajuanmu diverifikasi Prodi.'])
            ->assertSee('Menunggu rumus kecocokan');
    }

    public function test_menunggu_verifikasi_menampilkan_job_profile_tapi_radar_belum_terisi(): void
    {
        $this->kegiatan($this->pengajuan(StatusPengajuan::Menunggu, 'Data Analyst'), 'magang', 'Analisis Data');

        $this->actingAs($this->mahasiswa)->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee(['sedang diverifikasi Prodi', 'Data Analyst', 'EDM · belum terverifikasi', 'Radar skill muncul setelah pengajuanmu diverifikasi Prodi.'])
            ->assertSee('1202220000 · EDM'); // top bar: NIM · peminatan
    }

    public function test_profil_terverifikasi_mengisi_radar_dan_status_dari_data_asli(): void
    {
        $p = $this->pengajuan(StatusPengajuan::Terverifikasi);
        $this->kegiatan($p, 'magang', 'Pengembangan Web & API');
        $this->kegiatan($p, 'sertifikasi', 'Basis Data & SQL', 'Komunikasi');
        $this->kegiatan($this->pengajuan(StatusPengajuan::Ditolak, 'Data Analyst', 2), 'lomba', 'Analisis Data');

        $res = $this->actingAs($this->mahasiswa)->get(route('mahasiswa.dashboard'))->assertOk();
        $data = $res->original->getData();

        // Profil aktif = pengajuan terverifikasi (#1), bukan pengajuan terakhir yang ditolak (#2).
        $this->assertSame(1, $data['profil']->nomor);
        $this->assertSame(['terverifikasi' => 2, 'menunggu' => 0, 'ditolak' => 1], $data['statusAjuan']);
        $this->assertSame(2, $data['hardSkill']['jumlahTerbukti']);
        $this->assertSame(['Pengembangan Web & API', 'Basis Data & SQL'], array_slice($data['hardSkill']['label'], 0, 2));
        $this->assertSame(2.5, $data['hardSkill']['profil'][0]); // magang = 5, skala min. 10 → 2.5 dari 5
        $this->assertCount(6, $data['hardSkill']['label']);
        $this->assertNull($data['kecocokan']);

        $res->assertSee(['Software Engineer', 'Peminatan Terpilih: EISD', 'Profil kamu', '2 skill terbukti dari kegiatan'])
            ->assertDontSee('Kamu belum punya profil talenta.');
    }

    public function test_skor_skill_dibatasi_batas_per_kompetensi(): void
    {
        $p = $this->pengajuan(StatusPengajuan::Terverifikasi);
        foreach (range(1, 4) as $_) {
            $this->kegiatan($p, 'seminar', 'Analisis Data'); // 4 × 1, batas seminar = 2
        }

        $skor = SkorKegiatan::skorPerSkill($p->kegiatan()->get(), 'hard');

        $this->assertSame([Skill::where('nama', 'Analisis Data')->value('id') => 2], $skor);
    }
}
