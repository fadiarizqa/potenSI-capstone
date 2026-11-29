<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuthRegistrasiTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_admin_login_dengan_username(): void
    {
        $this->post(route('login.store'), ['login' => 'admin.prodi', 'password' => 'password123'])
            ->assertRedirect(route('prodi.dashboard'));
        $this->assertAuthenticatedAs($this->admin());
    }

    public function test_logo_potensi_tampil_sebagai_favicon_dan_di_halaman_login(): void
    {
        $this->assertFileExists(public_path('favicon.svg'));

        $this->get(route('login'))->assertOk()
            ->assertSee('<link rel="icon" type="image/svg+xml" href="'.asset('favicon.svg').'">', false)
            ->assertSee('logogram.svg', false);

        $this->actingAs($this->admin())->get(route('prodi.dashboard'))->assertOk()
            ->assertSee('<link rel="icon" type="image/svg+xml" href="'.asset('favicon.svg').'">', false);
    }

    public function test_mahasiswa_login_dengan_nim(): void
    {
        $this->post(route('login.store'), ['login' => '1202220000', 'password' => 'password123'])
            ->assertRedirect(route('mahasiswa.dashboard'));
    }

    public function test_password_salah_ditolak(): void
    {
        $this->post(route('login.store'), ['login' => 'admin.prodi', 'password' => 'salah'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_role_lain_diarahkan_ke_dashboard_sendiri(): void
    {
        $mahasiswa = User::where('username', '1202220000')->first();

        $this->actingAs($mahasiswa)->get(route('prodi.dashboard'))->assertRedirect(route('mahasiswa.dashboard'));
        $this->actingAs($this->admin())->get(route('mahasiswa.dashboard'))->assertRedirect(route('prodi.dashboard'));
    }

    public function test_registrasi_dua_langkah_menyimpan_users_mahasiswa_dan_draft_akademik(): void
    {
        Storage::fake('local');

        $this->post(route('register.store'), [
            'nim' => '1202221111', 'name' => 'Rina Uji', 'email' => 'rina@potensi.test', 'phone' => '081234567890',
            'angkatan' => 2024, 'kelas' => 'SI-48-01', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('register.akademik'));

        $this->get(route('register.akademik'))->assertOk()->assertSee('BBK1AAB4');

        $this->post(route('register.akademik.store'), [
            'ipk' => '3.75', 'sks_diambil' => 60,
            'nilai' => ['BBK1AAB4' => 85, 'BBK1LAB3' => 70],
            'indeks' => ['BBK1AAB4' => 'A', 'BBK1LAB3' => 'B'],
            'khs' => UploadedFile::fake()->create('khs.pdf', 200, 'application/pdf'),
        ])->assertRedirect(route('mahasiswa.dashboard'));

        $user = User::where('username', '1202221111')->firstOrFail();
        $this->assertSame(Role::Mahasiswa, $user->role);
        $this->assertAuthenticatedAs($user);

        $m = $user->mahasiswa;
        $this->assertSame('Rina Uji', $m->nama_lengkap);
        $this->assertSame('3.75', $m->ipk);
        $this->assertSame(60, $m->jumlah_sks);
        $this->assertSame(20, $m->nilaiRegistrasi()->count());
        $this->assertSame(2, $m->nilaiRegistrasi()->where('sudah_diambil', true)->count());
        $this->assertSame(85, $m->nilaiRegistrasi()->where('kode_mk', 'BBK1AAB4')->value('nilai_angka'));
        $this->assertNotNull($m->khsRegistrasi);
        Storage::disk('local')->assertExists($m->khsRegistrasi->path_file);

        auth()->logout();
        $this->post(route('login.store'), ['login' => '1202221111', 'password' => 'rahasia123'])->assertRedirect(route('mahasiswa.dashboard'));
    }

    public function test_nilai_tanpa_indeks_ditolak(): void
    {
        Storage::fake('local');
        $this->withSession(['registrasi.akun' => [
            'nim' => '1202222222', 'name' => 'Budi', 'email' => 'budi@potensi.test', 'phone' => '081234567890',
            'angkatan' => 2022, 'kelas' => 'SI-46-01', 'password' => bcrypt('rahasia123'),
        ]]);

        $this->post(route('register.akademik.store'), [
            'ipk' => '3.00', 'sks_diambil' => 100, 'nilai' => ['BBK1AAB4' => 85],
            'khs' => UploadedFile::fake()->create('khs.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('indeks.BBK1AAB4');

        $this->assertDatabaseMissing('users', ['username' => '1202222222']);
    }
}
