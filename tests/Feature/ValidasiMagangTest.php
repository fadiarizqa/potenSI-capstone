<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Catatan persiapan UAT no. 4: tingkat magang (>= 3 bulan / < 3 bulan) harus cocok dengan tanggal mulai-selesai. */
class ValidasiMagangTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private Mahasiswa $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->mahasiswa = $this->buatMahasiswa();
        $this->actingAs($this->mahasiswa->user)
            ->post(route('mahasiswa.profil-karier.profil.store'), ['kode_peminatan' => 'EISD', 'id_job_profile' => 1]);
    }

    private function kirim(array $ubah)
    {
        return $this->post(route('mahasiswa.profil-karier.submit'), ['kegiatan' => ['k1' => array_replace([
            'kategori' => 'MAGANG', 'skor' => 5, 'nama' => 'Magang Backend', 'penyelenggara' => 'PT Uji',
            'tanggal_mulai' => '2026-01-01', 'tanggal_selesai' => '2026-04-01',
            'hard_utama' => 'HS-PRG', 'soft_utama' => 'SS-EAL',
            'bukti' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
        ], $ubah)]]);
    }

    public function test_tepat_tiga_bulan_boleh_memilih_lebih_dari_tiga_bulan(): void
    {
        $this->kirim(['tanggal_selesai' => '2026-04-01'])->assertSessionHasNoErrors();
        $this->assertSame(1, $this->mahasiswa->pengajuan()->count());
    }

    public function test_kurang_dari_tiga_bulan_ditolak_kalau_memilih_lebih_dari_tiga_bulan(): void
    {
        $this->kirim(['tanggal_selesai' => '2026-03-31'])
            ->assertSessionHasErrors(['kegiatan.k1.skor' => 'Durasi magang 2 bulan 30 hari, kurang dari 3 bulan. Pilih tingkat "< 3 bulan" atau periksa tanggalnya.']);
        $this->assertSame(0, $this->mahasiswa->pengajuan()->count());
    }

    public function test_tiga_bulan_atau_lebih_ditolak_kalau_memilih_kurang_dari_tiga_bulan(): void
    {
        $this->kirim(['skor' => 4, 'tanggal_selesai' => '2026-06-15'])->assertSessionHasErrors('kegiatan.k1.skor');
        $this->kirim(['skor' => 4, 'tanggal_selesai' => '2026-02-15'])->assertSessionHasNoErrors();
    }

    public function test_magang_wajib_tanggal_selesai_kecuali_tidak_relevan(): void
    {
        $this->kirim(['tanggal_selesai' => null])->assertSessionHasErrors('kegiatan.k1.tanggal_selesai');
        $this->kirim(['skor' => 2, 'tanggal_selesai' => null])->assertSessionHasNoErrors();
    }

    public function test_kategori_lain_tidak_dicek_durasinya_tapi_tanggal_mulai_tidak_boleh_di_masa_depan(): void
    {
        $this->kirim(['kategori' => 'SERTIFIKAT', 'skor' => 4, 'tanggal_mulai' => now()->addDay()->toDateString(), 'tanggal_selesai' => null])
            ->assertSessionHasErrors('kegiatan.k1.tanggal_mulai');

        $this->kirim(['kategori' => 'SERTIFIKAT', 'skor' => 4, 'tanggal_selesai' => null])->assertSessionHasNoErrors();
    }
}
