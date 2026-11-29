<?php

namespace Tests\Feature;

use App\Enums\StatusPengajuan;
use App\Models\JobProfile;
use App\Models\Pengajuan;
use App\Models\Skill;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\ProfilKarierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StatusVerifikasiTest extends TestCase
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

    private function buatPengajuan(User $user, int $nomor, StatusPengajuan $status, string $job, ?string $catatan = null): Pengajuan
    {
        $jobProfile = JobProfile::where('nama', $job)->firstOrFail();

        return $user->pengajuan()->create([
            'nomor' => $nomor,
            'peminatan_id' => $jobProfile->peminatan_id,
            'job_profile_id' => $jobProfile->id,
            'status' => $status,
            'catatan_prodi' => $catatan,
        ]);
    }

    private function tambahKegiatan(Pengajuan $pengajuan): void
    {
        Storage::disk('local')->put("bukti-kegiatan/{$pengajuan->id}/bukti.pdf", '%PDF-1.4');
        $pengajuan->kegiatan()->create([
            'urutan' => 1, 'kategori' => 'magang', 'nama' => 'Magang ERP Functional Analyst', 'penyelenggara' => 'PT Integra',
            'tanggal_mulai' => '2025-07-01', 'tanggal_selesai' => '2025-09-30',
            'hard_skill_utama_id' => Skill::where('jenis', 'hard')->value('id'),
            'soft_skill_utama_id' => Skill::where('jenis', 'soft')->value('id'),
            'bukti_path' => "bukti-kegiatan/{$pengajuan->id}/bukti.pdf", 'bukti_nama_file' => 'bukti.pdf', 'bukti_ukuran' => 8,
        ]);
    }

    public function test_daftar_menampilkan_pengajuan_dengan_status_dan_profil_aktif(): void
    {
        $this->buatPengajuan($this->mahasiswa, 1, StatusPengajuan::Terverifikasi, 'Software Engineer');
        $this->tambahKegiatan($this->buatPengajuan($this->mahasiswa, 2, StatusPengajuan::Ditolak, 'Functional Consultant'));
        $this->buatPengajuan($this->mahasiswa, 3, StatusPengajuan::Menunggu, 'Product Designer');

        $this->actingAs($this->mahasiswa)
            ->get(route('mahasiswa.status-verifikasi.index'))
            ->assertOk()
            ->assertSeeInOrder(['Pengajuan #3', 'Pengajuan #2', 'Pengajuan #1', 'Profil aktif'])
            ->assertSee(['EISD · Product Designer', 'ERP · Functional Consultant', '1 kegiatan', 'Menunggu Diverifikasi', 'Ditolak', 'Terverifikasi'])
            ->assertSee('Menampilkan 3 dari 3 pengajuan');
    }

    public function test_filter_status_dan_pencarian(): void
    {
        $this->buatPengajuan($this->mahasiswa, 1, StatusPengajuan::Terverifikasi, 'Software Engineer');
        $this->buatPengajuan($this->mahasiswa, 2, StatusPengajuan::Ditolak, 'Functional Consultant');

        $this->actingAs($this->mahasiswa)
            ->get(route('mahasiswa.status-verifikasi.index', ['status' => 'ditolak']))
            ->assertSee('Pengajuan #2')->assertDontSee('Pengajuan #1')
            ->assertSee('Menampilkan 1 dari 2 pengajuan');

        $this->actingAs($this->mahasiswa)
            ->get(route('mahasiswa.status-verifikasi.index', ['q' => 'software']))
            ->assertSee('Pengajuan #1')->assertDontSee('Pengajuan #2');
    }

    public function test_daftar_kosong_mengarahkan_ke_profil_karier(): void
    {
        $this->actingAs($this->mahasiswa)
            ->get(route('mahasiswa.status-verifikasi.index'))
            ->assertSee('Belum ada pengajuan.')
            ->assertSee(route('mahasiswa.profil-karier.profil'), false);
    }

    public function test_detail_ditolak_menampilkan_catatan_prodi_dan_kegiatan(): void
    {
        $pengajuan = $this->buatPengajuan($this->mahasiswa, 2, StatusPengajuan::Ditolak, 'Functional Consultant', 'Bukti sertifikat SAP belum dilampirkan.');
        $this->tambahKegiatan($pengajuan);

        $this->actingAs($this->mahasiswa)
            ->get(route('mahasiswa.status-verifikasi.show', 2))
            ->assertOk()
            ->assertSee(['Pengajuan #2', 'Catatan Prodi', 'Bukti sertifikat SAP belum dilampirkan.', 'ERP · Enterprise Resource Planning'])
            ->assertSee(['Magang ERP Functional Analyst', 'Magang · PT Integra · Jul–Sep 2025'])
            ->assertSee('Resubmit pengajuan');
    }

    public function test_modal_detail_kegiatan_menampilkan_semua_data_yang_diinput(): void
    {
        $pengajuan = $this->buatPengajuan($this->mahasiswa, 1, StatusPengajuan::Terverifikasi, 'Software Engineer');
        $this->tambahKegiatan($pengajuan);
        $kegiatan = $pengajuan->kegiatan()->first();
        $kegiatan->update(['hard_skill_pendukung' => [Skill::where('nama', 'Basis Data & SQL')->value('id')]]);

        $this->actingAs($this->mahasiswa)
            ->get(route('mahasiswa.status-verifikasi.show', 1))
            ->assertOk()
            ->assertSee('data-buka-modal="modal-kegiatan-'.$kegiatan->id.'"', false)
            ->assertSee(['Kegiatan 1 dari 1', 'Skill yang diklaim', 'Hard skill utama', 'Soft skill pendukung'])
            ->assertSee(['PT Integra', '01-07-2025', '30-09-2025', '3 bulan', 'bukti.pdf'])
            ->assertSee([Skill::find($kegiatan->hard_skill_utama_id)->nama, 'Basis Data & SQL'])
            ->assertSee(route('mahasiswa.kegiatan.bukti', $kegiatan), false);
    }

    public function test_detail_menunggu_tanpa_catatan_dan_tanpa_tombol_resubmit(): void
    {
        $this->buatPengajuan($this->mahasiswa, 1, StatusPengajuan::Menunggu, 'Software Engineer');

        $this->actingAs($this->mahasiswa)
            ->get(route('mahasiswa.status-verifikasi.show', 1))
            ->assertOk()
            ->assertSee('Menunggu Diverifikasi')
            ->assertDontSee('Catatan Prodi')
            ->assertDontSee('Resubmit pengajuan');
    }

    public function test_tidak_bisa_melihat_pengajuan_atau_bukti_milik_orang_lain(): void
    {
        $orangLain = User::factory()->create();
        $punyaOrang = $this->buatPengajuan($orangLain, 1, StatusPengajuan::Menunggu, 'Data Analyst');
        $this->tambahKegiatan($punyaOrang);

        // Nomor #1 milik orang lain tidak bisa dibuka (mahasiswa ini belum punya pengajuan #1).
        $this->actingAs($this->mahasiswa)->get(route('mahasiswa.status-verifikasi.show', 1))->assertNotFound();
        $this->actingAs($this->mahasiswa)->get(route('mahasiswa.kegiatan.bukti', $punyaOrang->kegiatan->first()))->assertNotFound();

        $this->actingAs($orangLain)->get(route('mahasiswa.kegiatan.bukti', $punyaOrang->kegiatan->first()))->assertOk();
    }
}
