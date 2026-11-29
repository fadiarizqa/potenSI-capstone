<?php

namespace Tests\Feature;

use App\Enums\StatusPengajuan;
use App\Models\JobProfile;
use App\Models\Peminatan;
use App\Models\Pengajuan;
use App\Models\Skill;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\ProfilKarierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApprovalTest extends TestCase
{
    use RefreshDatabase;

    private User $prodi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([MasterDataSeeder::class, ProfilKarierSeeder::class]);
        Storage::fake('local');
        $this->prodi = User::factory()->prodi()->create(['name' => 'M. Fadli']);
    }

    private function pengajuan(array $user = [], StatusPengajuan $status = StatusPengajuan::Menunggu, string $job = 'Software Engineer', int $nomor = 1): Pengajuan
    {
        $mahasiswa = User::factory()->create($user);
        $jobProfile = JobProfile::where('nama', $job)->firstOrFail();

        return $mahasiswa->pengajuan()->create([
            'nomor' => $nomor, 'peminatan_id' => $jobProfile->peminatan_id, 'job_profile_id' => $jobProfile->id, 'status' => $status,
        ]);
    }

    public function test_hanya_prodi_yang_bisa_membuka_dan_memutuskan(): void
    {
        $p = $this->pengajuan();
        $mahasiswa = $p->user;

        $this->actingAs($mahasiswa)->get(route('prodi.approval.index'))->assertRedirect(route('mahasiswa.dashboard'));
        $this->actingAs($mahasiswa)->post(route('prodi.approval.verifikasi', $p))->assertRedirect(route('mahasiswa.dashboard'));

        $this->assertSame(StatusPengajuan::Menunggu, $p->fresh()->status);
    }

    public function test_daftar_tab_cari_dan_filter(): void
    {
        $this->pengajuan(['name' => 'Mellafesa Rofida', 'nim' => '1202220000', 'angkatan' => 2023]);
        $this->pengajuan(['name' => 'Raka Pratama', 'nim' => '1202220042', 'angkatan' => 2024], StatusPengajuan::Ditolak, 'Network Engineer');
        $this->pengajuan(['name' => 'Dean Aditya', 'nim' => '1202220035', 'angkatan' => 2023], StatusPengajuan::Terverifikasi, 'IT Auditor');

        $this->actingAs($this->prodi)->get(route('prodi.approval.index'))
            ->assertOk()
            ->assertSee(['Mellafesa Rofida', 'Raka Pratama', 'Dean Aditya', 'Menampilkan 3 dari 3 pengajuan', 'Lihat detail']);

        $this->actingAs($this->prodi)->get(route('prodi.approval.index', ['status' => 'menunggu']))
            ->assertSee('Mellafesa Rofida')->assertDontSee('Raka Pratama');

        $this->actingAs($this->prodi)->get(route('prodi.approval.index', ['q' => '1202220042']))
            ->assertSee('Raka Pratama')->assertDontSee('Mellafesa Rofida');

        $this->actingAs($this->prodi)->get(route('prodi.approval.index', ['angkatan' => 2023, 'urutan' => 'nama']))
            ->assertSeeInOrder(['Dean Aditya', 'Mellafesa Rofida'])->assertDontSee('Raka Pratama');

        $eim = Peminatan::where('kode', 'EIM')->value('id');
        $this->actingAs($this->prodi)->get(route('prodi.approval.index', ['peminatan' => $eim]))
            ->assertSee('Raka Pratama')->assertDontSee('Dean Aditya');
    }

    public function test_detail_menampilkan_data_dan_tombol_aksi_saat_menunggu(): void
    {
        $p = $this->pengajuan(['name' => 'Mellafesa Rofida']);
        $p->kegiatan()->create([
            'urutan' => 1, 'kategori' => 'magang', 'nama' => 'Magang UI/UX Designer', 'penyelenggara' => 'PT Mitra Digital',
            'tanggal_mulai' => '2026-06-01', 'tanggal_selesai' => '2026-08-31',
            'hard_skill_utama_id' => Skill::where('jenis', 'hard')->value('id'), 'soft_skill_utama_id' => Skill::where('jenis', 'soft')->value('id'),
            'bukti_path' => 'bukti/x.pdf', 'bukti_nama_file' => 'x.pdf', 'bukti_ukuran' => 10,
        ]);

        $this->actingAs($this->prodi)->get(route('prodi.approval.show', $p))
            ->assertOk()
            ->assertSee(['Mellafesa Rofida · Pengajuan #1', 'Profil &amp; peminatan', 'Magang UI/UX Designer', '3 bulan', 'Konfirmasi Verifikasi', 'Tolak pengajuan ini?'], false)
            ->assertSee(route('prodi.kegiatan.bukti', $p->kegiatan->first()), false);
    }

    public function test_verifikasi_mengubah_status_dan_mencatat_verifikator(): void
    {
        $p = $this->pengajuan(['name' => 'Mellafesa Rofida']);

        $this->actingAs($this->prodi)->post(route('prodi.approval.verifikasi', $p))
            ->assertRedirect(route('prodi.approval.show', $p))
            ->assertSessionHas('popup.judul', 'Pengajuan berhasil diverifikasi');

        $p->refresh();
        $this->assertSame(StatusPengajuan::Terverifikasi, $p->status);
        $this->assertSame($this->prodi->id, $p->diverifikasi_oleh);
        $this->assertNotNull($p->diverifikasi_at);

        // Mahasiswa melihat statusnya berubah.
        $this->actingAs($p->user)->get(route('mahasiswa.status-verifikasi.index'))->assertSee(['Terverifikasi', 'Profil aktif']);
    }

    public function test_tolak_wajib_catatan_lalu_catatan_tampil_di_mahasiswa(): void
    {
        $p = $this->pengajuan();

        $this->actingAs($this->prodi)->post(route('prodi.approval.tolak', $p), ['catatan_prodi' => ''])
            ->assertSessionHasErrorsIn('tolak', ['catatan_prodi']);
        $this->assertSame(StatusPengajuan::Menunggu, $p->fresh()->status);

        $catatan = 'Nilai Basis Data tidak sesuai dengan KHS. Mohon perbaiki lalu ajukan ulang.';
        $this->actingAs($this->prodi)->post(route('prodi.approval.tolak', $p), ['catatan_prodi' => $catatan])
            ->assertSessionHas('popup.judul', 'Pengajuan ditolak');

        $p->refresh();
        $this->assertSame(StatusPengajuan::Ditolak, $p->status);
        $this->assertSame($catatan, $p->catatan_prodi);

        $this->actingAs($p->user)->get(route('mahasiswa.status-verifikasi.show', $p->nomor))->assertSee(['Catatan Prodi', $catatan]);
    }

    public function test_keputusan_tidak_bisa_diubah_lagi(): void
    {
        $p = $this->pengajuan(status: StatusPengajuan::Terverifikasi);

        $this->actingAs($this->prodi)->post(route('prodi.approval.tolak', $p), ['catatan_prodi' => 'Seharusnya ditolak saja ya.'])
            ->assertSessionHasErrors('pengajuan');
        $this->assertSame(StatusPengajuan::Terverifikasi, $p->fresh()->status);

        $this->actingAs($this->prodi)->get(route('prodi.approval.show', $p))
            ->assertDontSee('Konfirmasi Verifikasi')
            ->assertDontSee('data-buka-modal="modal-tolak"', false);
    }

    public function test_setelah_diputuskan_mahasiswa_bisa_mengajukan_lagi(): void
    {
        $p = $this->pengajuan();
        $this->actingAs($this->prodi)->post(route('prodi.approval.tolak', $p), ['catatan_prodi' => 'Bukti sertifikat belum dilampirkan.']);

        $this->actingAs($p->user)->get(route('mahasiswa.profil-karier.profil'))
            ->assertDontSee('masih menunggu verifikasi Prodi');
    }
}
