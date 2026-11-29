<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Http\Controllers\Auth\RegisterController;
use App\Models\MataKuliah;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegistrasiAkademikTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // November 2026: angkatan 2024 sedang di semester 5.
        $this->travelTo('2026-11-15');
        $this->seed(MasterDataSeeder::class);
        Storage::fake('local');
    }

    /**
     * @return array<string, mixed>
     */
    private function akunDiSession(array $override = []): array
    {
        $angkatan = $override['angkatan'] ?? 2024;

        return ['registrasi.akun' => [
            'nim' => '102022330095',
            'name' => 'Mahasiswa Baru',
            'email' => 'baru@example.com',
            'phone' => '081234567890',
            'angkatan' => $angkatan,
            'kelas' => RegisterController::kelasUntuk($angkatan)[0],
            'password' => Hash::make('rahasia123'),
            ...$override,
        ]];
    }

    private function mk(string $kode): MataKuliah
    {
        return MataKuliah::where('kode', $kode)->firstOrFail();
    }

    public function test_langkah_2_tidak_bisa_dibuka_tanpa_langkah_1(): void
    {
        $this->get('/registrasi/nilai-akademik')->assertRedirect('/registrasi');
        $this->post('/registrasi/nilai-akademik')->assertRedirect('/registrasi');
    }

    public function test_langkah_2_menampilkan_semua_peminatan_dan_menonaktifkan_mk_semester_depan(): void
    {
        // Angkatan 2025 di November 2026 = semester 3.
        $this->withSession($this->akunDiSession(['angkatan' => 2025]))
            ->get('/registrasi/nilai-akademik')
            ->assertOk()
            ->assertSee(['EISD', 'ERP', 'EDM', 'SAG', 'EIM'])
            ->assertSee('semester 3')
            ->assertSee('name="nilai['.$this->mk('PBO')->id.']"', false)       // semester 3 -> aktif
            ->assertDontSee('name="nilai['.$this->mk('PPL')->id.']"', false)   // semester 5 -> nonaktif
            ->assertSee('Belum diambil');
    }

    public function test_registrasi_lengkap_membuat_akun_data_akademik_dan_nilai(): void
    {
        $pbo = $this->mk('PBO');   // semester 3
        $apsi = $this->mk('APSI'); // semester 4
        $ppl = $this->mk('PPL');   // semester 5 (angkatan 2024 sudah semester 5)

        $this->withSession($this->akunDiSession())
            ->post('/registrasi/nilai-akademik', [
                'ipk' => '3.91',
                'sks_diambil' => 90,
                'nilai' => [$pbo->id => 86, $apsi->id => 78, $ppl->id => ''],
                'indeks' => [$pbo->id => 'A', $apsi->id => 'AB', $ppl->id => ''],
                'khs' => UploadedFile::fake()->create('KHS_Semester_1-4.pdf', 1400, 'application/pdf'),
            ])
            ->assertRedirect(route('mahasiswa.dashboard'))
            ->assertSessionMissing('registrasi.akun')
            ->assertSessionHas('popup.judul', 'Registrasi berhasil');

        $user = User::where('nim', '102022330095')->firstOrFail();
        $this->assertSame(Role::Mahasiswa, $user->role);
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('rahasia123', $user->password));

        $this->assertSame('3.91', $user->dataAkademik->ipk);
        $this->assertSame(90, $user->dataAkademik->sks_diambil);
        $this->assertSame('KHS_Semester_1-4.pdf', $user->dataAkademik->khs_nama_file);
        Storage::disk('local')->assertExists($user->dataAkademik->khs_path);

        // Nilai kosong (PPL) tidak disimpan; indeks disimpan sesuai pilihan mahasiswa.
        $nilai = $user->nilaiMataKuliah()->get()->keyBy('mata_kuliah_id');
        $this->assertCount(2, $nilai);
        $this->assertSame('A', $nilai[$pbo->id]->indeks);
        $this->assertSame('AB', $nilai[$apsi->id]->indeks);
    }

    public function test_nilai_untuk_mk_yang_belum_bisa_diambil_diabaikan(): void
    {
        $ppl = $this->mk('PPL'); // semester 5, angkatan 2025 baru semester 3

        $this->withSession($this->akunDiSession(['angkatan' => 2025]))
            ->post('/registrasi/nilai-akademik', [
                'ipk' => '3.50',
                'sks_diambil' => 40,
                'nilai' => [$ppl->id => 90],
                'indeks' => [$ppl->id => 'A'],
                'khs' => UploadedFile::fake()->create('khs.pdf', 100, 'application/pdf'),
            ])->assertRedirect(route('mahasiswa.dashboard'));

        $this->assertSame(0, User::where('nim', '102022330095')->first()->nilaiMataKuliah()->count());
    }

    public function test_langkah_2_memvalidasi_input(): void
    {
        $pbo = $this->mk('PBO');

        $this->withSession($this->akunDiSession())
            ->post('/registrasi/nilai-akademik', [
                'ipk' => '4.5',
                'sks_diambil' => -1,
                'nilai' => [$pbo->id => 150],
                'indeks' => [$pbo->id => 'Z'],
                'khs' => UploadedFile::fake()->create('khs.docx', 100, 'application/msword'),
            ])
            ->assertSessionHasErrors(['ipk', 'sks_diambil', "nilai.{$pbo->id}", "indeks.{$pbo->id}", 'khs']);

        $this->assertDatabaseMissing('users', ['nim' => '102022330095']);
    }

    public function test_nilai_dan_indeks_harus_diisi_berpasangan(): void
    {
        $pbo = $this->mk('PBO');
        $apsi = $this->mk('APSI');

        $this->withSession($this->akunDiSession())
            ->post('/registrasi/nilai-akademik', [
                'ipk' => '3.5',
                'sks_diambil' => 90,
                'nilai' => [$pbo->id => 86, $apsi->id => ''],
                'indeks' => [$pbo->id => '', $apsi->id => 'AB'],
                'khs' => UploadedFile::fake()->create('khs.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors([
                "indeks.{$pbo->id}" => 'Pilih indeks untuk nilai ini.',
                "nilai.{$apsi->id}" => 'Isi nilai untuk indeks yang dipilih.',
            ]);

        $this->assertDatabaseMissing('users', ['nim' => '102022330095']);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_khs_wajib_dan_maksimal_5_mb(): void
    {
        $this->withSession($this->akunDiSession())
            ->post('/registrasi/nilai-akademik', ['ipk' => '3.5', 'sks_diambil' => 90])
            ->assertSessionHasErrors('khs');

        $this->withSession($this->akunDiSession())
            ->post('/registrasi/nilai-akademik', [
                'ipk' => '3.5',
                'sks_diambil' => 90,
                'khs' => UploadedFile::fake()->create('khs.pdf', 5121, 'application/pdf'),
            ])
            ->assertSessionHasErrors(['khs' => 'Ukuran KHS maksimal 5 MB.']);
    }

    public function test_kalau_nim_keburu_dipakai_dikembalikan_ke_langkah_1(): void
    {
        User::factory()->create(['nim' => '102022330095']);

        $this->withSession($this->akunDiSession())
            ->post('/registrasi/nilai-akademik', [
                'ipk' => '3.5',
                'sks_diambil' => 90,
                'khs' => UploadedFile::fake()->create('khs.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('nim');

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_popup_sukses_tampil_di_dashboard_lalu_hilang_setelah_refresh(): void
    {
        $this->withSession($this->akunDiSession())
            ->post('/registrasi/nilai-akademik', [
                'ipk' => '3.50',
                'sks_diambil' => 90,
                'khs' => UploadedFile::fake()->create('khs.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('mahasiswa.dashboard'));

        $this->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee('data-popup', false)
            ->assertSee('Registrasi berhasil')
            ->assertSee('Mulai jelajahi dashboard');

        // Flash hanya untuk satu kali tampil: setelah refresh popup tidak muncul lagi.
        $this->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertDontSee('data-popup', false);
    }
}
