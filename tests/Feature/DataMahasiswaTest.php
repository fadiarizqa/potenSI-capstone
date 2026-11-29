<?php

namespace Tests\Feature;

use App\Enums\StatusPengajuan;
use App\Models\JobProfile;
use App\Models\Skill;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\ProfilKarierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataMahasiswaTest extends TestCase
{
    use RefreshDatabase;

    private User $prodi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([MasterDataSeeder::class, ProfilKarierSeeder::class]);
        $this->prodi = User::factory()->prodi()->create(['name' => 'M. Fadli']);
    }

    private function mahasiswa(string $nama, ?StatusPengajuan $status = null, string $job = 'Software Engineer', array $attr = []): User
    {
        $u = User::factory()->create(['name' => $nama, ...$attr]);
        if ($status) {
            $jp = JobProfile::where('nama', $job)->firstOrFail();
            $p = $u->pengajuan()->create(['nomor' => 1, 'peminatan_id' => $jp->peminatan_id, 'job_profile_id' => $jp->id, 'status' => $status, 'catatan_prodi' => $status === StatusPengajuan::Ditolak ? 'Bukti belum lengkap.' : null]);
            $p->kegiatan()->create([
                'urutan' => 1, 'kategori' => 'magang', 'nama' => 'Magang Fullstack Developer', 'penyelenggara' => 'PT Mitra Digital',
                'tanggal_mulai' => '2026-06-01', 'tanggal_selesai' => '2026-08-31',
                'hard_skill_utama_id' => Skill::where('nama', 'Pengembangan Web & API')->value('id'), 'soft_skill_utama_id' => Skill::where('jenis', 'soft')->value('id'),
                'bukti_path' => 'x.pdf', 'bukti_nama_file' => 'x.pdf', 'bukti_ukuran' => 1,
            ]);
        }

        return $u;
    }

    public function test_hanya_prodi_yang_bisa_membuka(): void
    {
        $m = $this->mahasiswa('Mellafesa Rofida');
        $this->actingAs($m)->get(route('prodi.data-mahasiswa.index'))->assertRedirect(route('mahasiswa.dashboard'));
    }

    public function test_daftar_status_dan_filter(): void
    {
        $this->mahasiswa('Mellafesa Rofida', StatusPengajuan::Terverifikasi, attr: ['angkatan' => 2023]);
        $this->mahasiswa('Raka Pratama', StatusPengajuan::Ditolak, 'Network Engineer', ['angkatan' => 2024]);
        $this->mahasiswa('Salsabila Putri', attr: ['angkatan' => 2025]);

        $this->actingAs($this->prodi)->get(route('prodi.data-mahasiswa.index'))
            ->assertOk()
            ->assertSeeInOrder(['Mellafesa Rofida', 'Raka Pratama', 'Salsabila Putri'])
            ->assertSee(['Terverifikasi', 'Ditolak', 'Belum Mengajukan', 'EISD', 'EIM', 'Belum terbentuk', 'Menampilkan 3 dari 3 mahasiswa']);

        $this->actingAs($this->prodi)->get(route('prodi.data-mahasiswa.index', ['status' => 'belum']))
            ->assertSee('Salsabila Putri')->assertDontSee('Raka Pratama');
        $this->actingAs($this->prodi)->get(route('prodi.data-mahasiswa.index', ['angkatan' => 2024]))
            ->assertSee('Raka Pratama')->assertDontSee('Mellafesa Rofida');
        $this->actingAs($this->prodi)->get(route('prodi.data-mahasiswa.index', ['job' => JobProfile::where('nama', 'Software Engineer')->value('id')]))
            ->assertSee('Mellafesa Rofida')->assertDontSee('Raka Pratama');
        $this->actingAs($this->prodi)->get(route('prodi.data-mahasiswa.index', ['q' => 'raka']))
            ->assertSee('Raka Pratama')->assertDontSee('Salsabila Putri');
    }

    public function test_detail_keempat_tab(): void
    {
        $m = $this->mahasiswa('Mellafesa Rofida', StatusPengajuan::Terverifikasi);

        $this->actingAs($this->prodi)->get(route('prodi.data-mahasiswa.show', $m))
            ->assertOk()->assertSee(['Mellafesa Rofida', 'Job profile dituju', 'Software Engineer', 'Kesesuaian pilihan', 'Profil mahasiswa', 'Hard Skill']);

        $this->actingAs($this->prodi)->get(route('prodi.data-mahasiswa.show', [$m, 'tab' => 'akademik']))
            ->assertOk()->assertSee('Nilai mata kuliah wajib');

        $this->actingAs($this->prodi)->get(route('prodi.data-mahasiswa.show', [$m, 'tab' => 'non-akademik']))
            ->assertOk()->assertSee(['Magang Fullstack Developer', 'Skill yang diklaim', '3 bulan']);

        // Tab "Riwayat pengajuan" sudah dihapus dari desain → kembali ke Ringkasan.
        $this->actingAs($this->prodi)->get(route('prodi.data-mahasiswa.show', [$m, 'tab' => 'riwayat']))
            ->assertOk()->assertDontSee('Riwayat pengajuan')->assertSee('Kesesuaian pilihan');
    }

    public function test_belum_mengajukan_menampilkan_pesan_kosong_tanpa_tab(): void
    {
        $m = $this->mahasiswa('Salsabila Putri');

        $this->actingAs($this->prodi)->get(route('prodi.data-mahasiswa.show', $m))
            ->assertOk()
            ->assertSee(['Profil talenta belum tersedia', 'Belum Mengajukan', 'belum pernah mengajukan'])
            ->assertDontSee(['Data non-akademik', 'Kirim pengingat', 'Salin email']);
    }

    public function test_unduh_xlsx(): void
    {
        $this->mahasiswa('Mellafesa Rofida', StatusPengajuan::Terverifikasi);

        $res = $this->actingAs($this->prodi)->get(route('prodi.data-mahasiswa.unduh'));
        $res->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('data-mahasiswa-', $res->headers->get('content-disposition'));
        $this->assertStringStartsWith('PK', $res->streamedContent()); // file .xlsx = arsip zip
    }
}
