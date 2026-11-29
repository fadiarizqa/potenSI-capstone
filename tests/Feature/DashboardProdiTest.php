<?php

namespace Tests\Feature;

use App\Enums\StatusPengajuan;
use App\Models\JobProfile;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\ProfilKarierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardProdiTest extends TestCase
{
    use RefreshDatabase;

    private User $prodi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([MasterDataSeeder::class, ProfilKarierSeeder::class]);
        $this->prodi = User::factory()->prodi()->create();
    }

    private function mahasiswaDengan(int $angkatan, string $kelas, ?string $job = null, StatusPengajuan $status = StatusPengajuan::Menunggu): User
    {
        $user = User::factory()->create(['angkatan' => $angkatan, 'kelas' => $kelas]);
        if ($job) {
            $jp = JobProfile::where('nama', $job)->firstOrFail();
            $user->pengajuan()->create(['nomor' => 1, 'peminatan_id' => $jp->peminatan_id, 'job_profile_id' => $jp->id, 'status' => $status]);
        }

        return $user;
    }

    private function data(array $query = []): array
    {
        return $this->actingAs($this->prodi)->get(route('prodi.dashboard', $query))->assertOk()->original->getData();
    }

    public function test_angka_dashboard_dihitung_dari_data_asli(): void
    {
        $this->mahasiswaDengan(2024, 'SI-48-01', 'Software Engineer', StatusPengajuan::Terverifikasi);
        $this->mahasiswaDengan(2024, 'SI-48-01', 'Software Engineer', StatusPengajuan::Menunggu);
        $this->mahasiswaDengan(2024, 'SI-48-02', 'Data Analyst', StatusPengajuan::Ditolak);
        $this->mahasiswaDengan(2025, 'SI-49-01'); // belum mengisi

        $d = $this->data();

        $this->assertSame(4, $d['mahasiswaAktif']);
        $this->assertSame([1, 1, 1, 1], array_column($d['status']['baris'], 'jumlah')); // terverifikasi, menunggu, ditolak, belum mengisi
        $this->assertSame(3, $d['sebaran']['total']);
        $this->assertSame(2, collect($d['sebaran']['baris'])->firstWhere('kode', 'EISD')['jumlah']);
        $this->assertSame(['Software Engineer', 'Data Analyst'], array_column($d['jobRole']['baris'], 'nama'));
        $this->assertSame(2, $d['jobRole']['baris'][0]['jumlah']);
    }

    public function test_filter_angkatan_dan_kelas(): void
    {
        $this->mahasiswaDengan(2024, 'SI-48-01', 'Software Engineer');
        $this->mahasiswaDengan(2024, 'SI-48-02', 'Data Analyst');
        $this->mahasiswaDengan(2025, 'SI-49-01', 'IT Auditor');

        $d = $this->data(['status_angkatan' => 2025, 'kelas_angkatan' => 2024, 'kelas' => 'SI-48-02', 'job_angkatan' => 2024]);

        $this->assertSame(1, $d['status']['total']);
        $this->assertCount(1, $d['perKelas']['kolom']);
        $this->assertSame(['EISD' => 0, 'ERP' => 0, 'EDM' => 1, 'SAG' => 0, 'EIM' => 0], $d['perKelas']['kolom'][0]['per']);
        $this->assertSame(2, $d['jobRole']['total']);
    }

    public function test_pakai_pengajuan_terakhir_tiap_mahasiswa(): void
    {
        $user = $this->mahasiswaDengan(2024, 'SI-48-01', 'Software Engineer', StatusPengajuan::Ditolak);
        $jp = JobProfile::where('nama', 'Data Engineer')->firstOrFail();
        $user->pengajuan()->create(['nomor' => 2, 'peminatan_id' => $jp->peminatan_id, 'job_profile_id' => $jp->id, 'status' => StatusPengajuan::Menunggu]);

        $d = $this->data();

        $this->assertSame([0, 1, 0, 0], array_column($d['status']['baris'], 'jumlah'));
        $this->assertSame(['Data Engineer'], array_column($d['jobRole']['baris'], 'nama'));
    }

    public function test_halaman_tampil_dan_bagian_rumus_ditandai_menunggu(): void
    {
        $this->mahasiswaDengan(2024, 'SI-48-01', 'Software Engineer');

        $this->actingAs($this->prodi)->get(route('prodi.dashboard'))
            ->assertOk()
            ->assertSee(['Mahasiswa aktif', 'Status pengisian data mahasiswa', 'Sebaran peminatan', 'Peminatan per kelas', 'Kecenderungan job role', 'Menunggu rumus kecocokan', 'Tinjau →']);

        $this->actingAs($this->prodi)->get(route('prodi.dashboard', ['job_mode' => 'cocok']))
            ->assertSee('akan tampil setelah rumus kecocokan selesai dibuat');
    }
}
