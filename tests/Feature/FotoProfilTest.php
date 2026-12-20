<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Catatan persiapan UAT no. 8: mahasiswa bisa mengganti dan menghapus foto profilnya. */
class FotoProfilTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    /** PNG polos yang valid tanpa ekstensi GD (PHP lokal tidak selalu punya GD). */
    private function png(string $nama, int $sisi): \Illuminate\Http\Testing\File
    {
        $chunk = fn (string $tipe, string $data) => pack('N', strlen($data)).$tipe.$data.pack('N', crc32($tipe.$data));
        $baris = str_repeat("\x00".str_repeat("\x30\x60\xff", $sisi), $sisi);
        $isi = "\x89PNG\r\n\x1a\n"
            .$chunk('IHDR', pack('NNCCCCC', $sisi, $sisi, 8, 2, 0, 0, 0))
            .$chunk('IDAT', gzcompress($baris))
            .$chunk('IEND', '');

        return UploadedFile::fake()->createWithContent($nama, $isi);
    }

    public function test_unggah_ganti_lihat_dan_hapus_foto(): void
    {
        $m = $this->buatMahasiswa();

        $this->actingAs($m->user)->post(route('mahasiswa.profil.foto.simpan'), ['foto' => $this->png('a.png', 200)])
            ->assertRedirect(route('mahasiswa.profil'))->assertSessionHasNoErrors();
        $pertama = $m->refresh()->foto_profil;
        Storage::disk('local')->assertExists($pertama);

        $this->get(route('foto-profil', $m))->assertOk();
        $this->get(route('mahasiswa.profil'))->assertOk()->assertSee($m->fotoUrl(), false)->assertDontSee('Ganti foto');

        $this->post(route('mahasiswa.profil.foto.simpan'), ['foto' => $this->png('b.png', 300)])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($pertama);
        Storage::disk('local')->assertExists($m->refresh()->foto_profil);

        $this->actingAs($this->admin())->get(route('foto-profil', $m))->assertOk();

        $this->actingAs($m->user)->delete(route('mahasiswa.profil.foto.hapus'))->assertRedirect(route('mahasiswa.profil'));
        $this->assertNull($m->refresh()->foto_profil);
        $this->get(route('foto-profil', $m))->assertNotFound();
    }

    public function test_validasi_foto_dan_mahasiswa_lain_tidak_bisa_melihat(): void
    {
        $m = $this->buatMahasiswa();
        $lain = $this->buatMahasiswa('1202228888');

        $this->actingAs($m->user)->post(route('mahasiswa.profil.foto.simpan'), ['foto' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('foto');
        $this->post(route('mahasiswa.profil.foto.simpan'), ['foto' => $this->png('besar.png', 200)->size(3000)])
            ->assertSessionHasErrors(['foto' => 'Ukuran foto maksimal 2 MB.']);
        $this->assertNull($m->refresh()->foto_profil);

        $this->post(route('mahasiswa.profil.foto.simpan'), ['foto' => $this->png('a.png', 200)]);
        $this->actingAs($lain->user->fresh())->get(route('foto-profil', $m))->assertForbidden();
    }
}
