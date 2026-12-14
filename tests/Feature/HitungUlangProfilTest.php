<?php

namespace Tests\Feature;

use App\Enums\StatusPengajuan;
use App\Models\ParameterPerhitungan;
use App\Models\PengajuanProfil;
use App\Models\ProfilTalenta;
use Database\Seeders\MasterDataV13Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HitungUlangProfilTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function pengajuanTerverifikasi(): PengajuanProfil
    {
        Storage::fake('local');
        $mahasiswa = $this->buatMahasiswa();
        $this->actingAs($mahasiswa->user)
            ->post(route('mahasiswa.profil-karier.profil.store'), ['kode_peminatan' => 'EISD', 'id_job_profile' => 1]);
        $this->post(route('mahasiswa.profil-karier.submit'), ['kegiatan' => ['k1' => [
            'kategori' => 'MAGANG', 'skor' => 5, 'nama' => 'Magang', 'penyelenggara' => 'PT Uji',
            'tanggal_mulai' => '2026-01-01', 'tanggal_selesai' => '2026-05-01',
            'hard_utama' => 'HS-PRG', 'hard_pendukung' => ['HS-DB'], 'soft_utama' => 'SS-EAL', 'soft_pendukung' => [],
            'bukti' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
        ]]])->assertSessionHasNoErrors();

        $pengajuan = $mahasiswa->pengajuan()->firstOrFail();
        $this->actingAs($this->admin())->post(route('prodi.approval.verifikasi', $pengajuan))->assertSessionHasNoErrors();

        return $pengajuan->refresh();
    }

    public function test_hitung_ulang_memakai_parameter_aktif_dan_parameter_lama_tetap_tercatat(): void
    {
        $pengajuan = $this->pengajuanTerverifikasi();
        $v13 = ParameterPerhitungan::aktif();

        // Simulasikan profil lama yang dihitung dengan parameter sebelum v1.3.
        $lama = ParameterPerhitungan::where('id_parameter', '!=', $v13->id_parameter)->firstOrFail();
        $lama->aktifkan();
        $profilLama = ProfilTalenta::calculate($pengajuan);
        $vLama = $profilLama->hasilKecocokan->firstWhere('id_job_profile', 1)->nilai_preferensi;
        $v13->aktifkan();

        $this->artisan('potensi:hitung-ulang', ['--force' => true])
            ->expectsOutputToContain('1 profil talenta dihitung ulang dengan parameter #'.$v13->id_parameter)
            ->assertSuccessful();

        $baru = $pengajuan->refresh()->profilTalenta;
        $this->assertSame($v13->id_parameter, $baru->id_parameter);
        $this->assertNotEquals($vLama, $baru->hasilKecocokan->firstWhere('id_job_profile', 1)->nilai_preferensi);
        $this->assertSame(5, $baru->skorPeminatan()->count());
        $this->assertTrue(ParameterPerhitungan::whereKey($lama->id_parameter)->exists());
        $this->assertSame(StatusPengajuan::Terverifikasi, $pengajuan->status);
    }

    public function test_seeder_v13_tidak_mengubah_pengajuan_yang_sudah_ada(): void
    {
        $pengajuan = $this->pengajuanTerverifikasi();
        $sebelum = $pengajuan->profilTalenta->hasilKecocokan->pluck('nilai_preferensi', 'id_job_profile')->all();

        $this->seed(MasterDataV13Seeder::class);

        $this->assertSame($sebelum, $pengajuan->refresh()->profilTalenta->hasilKecocokan->pluck('nilai_preferensi', 'id_job_profile')->all());
        $this->assertSame(1, $pengajuan->kegiatan()->count());
    }

    public function test_tanpa_pengajuan_terverifikasi_tidak_melakukan_apa_apa(): void
    {
        $this->artisan('potensi:hitung-ulang', ['--force' => true])
            ->expectsOutput('Tidak ada pengajuan terverifikasi yang perlu dihitung.')
            ->assertSuccessful();
    }
}
