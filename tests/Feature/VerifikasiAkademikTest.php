<?php

namespace Tests\Feature;

use App\Enums\StatusPengajuan;
use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Catatan persiapan UAT no. 2 & 3: data akademik diverifikasi Prodi dan diperbarui lewat halaman Profil. */
class VerifikasiAkademikTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function registrasi(): Mahasiswa
    {
        $this->post(route('register.store'), [
            'nim' => '1202241234', 'name' => 'Sari Uji', 'email' => 'sari@student.telkomuniversity.ac.id', 'phone' => '081234567890',
            'angkatan' => 2024, 'kelas' => 'SI-48-01', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('register.akademik'));

        $this->post(route('register.akademik.store'), [
            'sks_diambil' => 40, 'indeks' => ['BBK1AAB4' => 'A'],
            'khs' => UploadedFile::fake()->create('khs.pdf', 50, 'application/pdf'),
        ])->assertSessionHasNoErrors()->assertRedirect(route('mahasiswa.dashboard'));

        return User::where('username', '1202241234')->firstOrFail()->mahasiswa;
    }

    public function test_registrasi_menunggu_verifikasi_dan_pengajuan_diblokir(): void
    {
        $m = $this->registrasi();

        $this->assertSame(StatusPengajuan::Menunggu, $m->status_akademik);
        $this->assertNotNull($m->tanggal_pengajuan_akademik);

        $this->get(route('mahasiswa.dashboard'))->assertOk()->assertSee('Data akademikmu sedang diverifikasi Prodi');
        // Revisi M3: Profil Karier menampilkan panel terkunci (bukan form nonaktif) selama data akademik belum disetujui.
        $this->get(route('mahasiswa.profil-karier.profil'))->assertOk()
            ->assertSee('Profil Karier belum bisa diisi')->assertSeeText('Data akademikmu sedang diverifikasi Prodi')
            ->assertDontSee('Diverifikasi Prodi')->assertDontSee('name="kode_peminatan"', false)
            ->assertSee('(terkunci: Terbuka setelah data akademik disetujui Prodi)');
        $this->get(route('mahasiswa.dashboard'))->assertSee('Profil Karier terbuka setelah data akademik disetujui');
        $this->post(route('mahasiswa.profil-karier.profil.store'), ['kode_peminatan' => 'EISD', 'id_job_profile' => 1])
            ->assertSessionHasErrors(['pengajuan' => 'Data akademikmu masih menunggu verifikasi Prodi. Kamu bisa mengajukan profil karier setelah data akademik disetujui.']);
    }

    public function test_prodi_menyetujui_lalu_mahasiswa_bisa_mengajukan(): void
    {
        $m = $this->registrasi();
        auth()->logout();

        $this->actingAs($this->admin())->get(route('prodi.verifikasi-akademik.index'))->assertOk()->assertSee('Sari Uji');
        $this->get(route('prodi.verifikasi-akademik.show', $m))->assertOk()->assertSee('BBK1AAB4')->assertSee('khs.pdf');
        $this->get(route('prodi.verifikasi-akademik.khs', $m))->assertOk();

        $this->post(route('prodi.verifikasi-akademik.setujui', $m))
            ->assertRedirect(route('prodi.verifikasi-akademik.show', $m))
            ->assertSessionHas('popup', fn (array $p) => $p['judul'] === 'Data akademik disetujui');
        $m->refresh();
        $this->assertTrue($m->akademikTerverifikasi());
        $this->assertNotNull($m->tanggal_verifikasi_akademik);

        // Sudah disetujui: tidak bisa disetujui atau ditolak lagi.
        $this->post(route('prodi.verifikasi-akademik.setujui', $m))->assertSessionHasErrors('akademik');
        $this->post(route('prodi.verifikasi-akademik.tolak', $m), ['catatan_akademik' => 'Catatan yang cukup panjang.'])->assertSessionHasErrors('akademik');

        $this->actingAs($m->user)->post(route('mahasiswa.profil-karier.profil.store'), ['kode_peminatan' => 'EISD', 'id_job_profile' => 1])
            ->assertSessionHasNoErrors()->assertRedirect(route('mahasiswa.profil-karier.non-akademik'));
        // Revisi M5: data akademik tampil sebagai ringkasan di langkah 1.
        $this->get(route('mahasiswa.profil-karier.profil'))->assertOk()
            ->assertSee('Data akademik yang ikut dikirim')->assertSee('Perbarui di Profil Saya')->assertSee('BBK1AAB4');
    }

    public function test_ditolak_dengan_catatan_lalu_diperbaiki_di_profil(): void
    {
        $m = $this->registrasi();
        auth()->logout();

        $this->actingAs($this->admin())->post(route('prodi.verifikasi-akademik.tolak', $m), ['catatan_akademik' => 'kurang'])
            ->assertSessionHasErrorsIn('tolak', 'catatan_akademik');
        $this->post(route('prodi.verifikasi-akademik.tolak', $m), ['catatan_akademik' => 'Indeks Alpro tidak sesuai KHS.'])
            ->assertSessionHasNoErrors();
        $m->refresh();
        $this->assertSame(StatusPengajuan::Ditolak, $m->status_akademik);

        $this->actingAs($m->user)->get(route('mahasiswa.dashboard'))->assertOk()
            ->assertSee('Data akademikmu ditolak Prodi')->assertSee('Indeks Alpro tidak sesuai KHS.');
        $this->get(route('mahasiswa.profil-karier.profil'))->assertOk()
            ->assertSee('Profil Karier belum bisa diisi')->assertDontSee('Perlu kamu perbaiki')->assertSee('Catatan Prodi')
            ->assertSee('Indeks Alpro tidak sesuai KHS.')->assertSee(route('mahasiswa.profil.akademik'));
        $this->post(route('mahasiswa.profil-karier.profil.store'), ['kode_peminatan' => 'EISD', 'id_job_profile' => 1])
            ->assertSessionHasErrors('pengajuan');

        $this->get(route('mahasiswa.profil'))->assertOk()->assertSee('Perbaiki data akademik');
        // Catatan persiapan UAT lanjutan no. 3: KHS yang sudah dikirim tetap dipakai kecuali diganti.
        $khsAwal = $m->khsRegistrasi;
        $this->get(route('mahasiswa.profil.akademik'))->assertOk()
            ->assertSee($khsAwal->nama_file)->assertSee('tetap dipakai')->assertSee('Ganti file');
        $this->post(route('mahasiswa.profil.akademik.simpan'), ['sks_diambil' => 40, 'indeks' => ['BBK1AAB4' => 'B']])
            ->assertSessionHasNoErrors()->assertRedirect(route('mahasiswa.profil'))
            ->assertSessionHas('popup', fn (array $p) => $p['judul'] === 'Data akademik dikirim');

        $m->refresh();
        $this->assertTrue($m->akademikMenunggu());
        $this->assertNull($m->catatan_akademik);
        $this->assertSame('B', $m->nilaiRegistrasi()->where('kode_mk', 'BBK1AAB4')->value('indeks'));
        $this->assertSame('3.00', $m->ipk);
        $this->assertSame($khsAwal->path_file, $m->khsRegistrasi->path_file);
        Storage::disk('local')->assertExists($khsAwal->path_file);
    }

    public function test_pengingat_semester_baru_muncul_setelah_ganti_semester(): void
    {
        $m = $this->buatMahasiswa();
        $this->actingAs($m->user)->get(route('mahasiswa.dashboard'))->assertOk()->assertDontSee('Sudah semester baru');

        $m->update(['tanggal_verifikasi_akademik' => now()->subMonths(7)]);
        $this->actingAs($m->user->fresh())->get(route('mahasiswa.dashboard'))->assertOk()->assertSee('Sudah semester baru');
    }

    public function test_menu_profil_dan_halaman_akademik_prodi_terlindungi(): void
    {
        $m = $this->buatMahasiswa();

        $this->actingAs($m->user)->get(route('mahasiswa.dashboard'))->assertOk()->assertSee(route('mahasiswa.profil'));
        $this->get(route('prodi.verifikasi-akademik.index'))->assertRedirect(route('mahasiswa.dashboard'));

        $this->actingAs($this->admin())->get(route('prodi.dashboard'))->assertOk()->assertSee(route('prodi.verifikasi-akademik.index'));
    }

    /** Catatan persiapan UAT lanjutan no. 5: grafik status akademik di dashboard dan data belum disetujui tidak tampil. */
    public function test_dashboard_menghitung_status_akademik_dan_data_mahasiswa_menyembunyikan_yang_menunggu(): void
    {
        $m = $this->registrasi();
        $this->buatMahasiswa();
        auth()->logout();

        $this->actingAs($this->admin())->get(route('prodi.dashboard'))->assertOk()
            ->assertSee('Data akademik')->assertSee('Pengajuan kecocokan job profile')
            ->assertViewHas('status', function (array $status) {
                $jumlah = collect($status['barisAkademik'])->pluck('jumlah', 'status');

                return $jumlah[StatusPengajuan::Menunggu->value] === Mahasiswa::where('status_akademik', StatusPengajuan::Menunggu)->count()
                    && $jumlah[StatusPengajuan::Terverifikasi->value] === Mahasiswa::where('status_akademik', StatusPengajuan::Terverifikasi)->count()
                    && $jumlah[StatusPengajuan::Menunggu->value] >= 1 && $jumlah[StatusPengajuan::Terverifikasi->value] >= 1;
            });

        $this->get(route('prodi.data-mahasiswa.show', $m))->assertOk()
            ->assertSee('Data akademik terbaru menunggu verifikasi.')
            ->assertSee(route('prodi.verifikasi-akademik.show', $m));

        $this->post(route('prodi.verifikasi-akademik.setujui', $m))->assertSessionHasNoErrors();
        $this->get(route('prodi.data-mahasiswa.show', $m))->assertOk()
            ->assertDontSee('Data akademik terbaru menunggu verifikasi.');
    }

    public function test_filter_angkatan_dan_urutan_di_approval_akademik(): void
    {
        $m = $this->registrasi();
        auth()->logout();
        $this->actingAs($this->admin());

        $nama = fn (array $query) => $this->get(route('prodi.verifikasi-akademik.index', $query))->assertOk()
            ->viewData('mahasiswa')->pluck('nama_lengkap')->all();

        $this->assertContains('Sari Uji', $nama(['angkatan' => 2024]));
        $this->assertNotContains('Sari Uji', $nama(['angkatan' => 2023]));
        $this->assertNotContains('Sari Uji', $nama(['status' => 'semua', 'angkatan' => 2023]));

        $this->get(route('prodi.verifikasi-akademik.index', ['angkatan' => 2024, 'urutan' => 'nama']))->assertOk()
            ->assertViewHas('filter', ['angkatan' => 2024, 'urutan' => 'nama'])
            ->assertSee('status=TERVERIFIKASI&amp;angkatan=2024&amp;urutan=nama', false);

        $this->assertSame(['angkatan' => null, 'urutan' => 'terbaru'],
            $this->get(route('prodi.verifikasi-akademik.index', ['urutan' => 'asal']))->viewData('filter'));
    }
}
