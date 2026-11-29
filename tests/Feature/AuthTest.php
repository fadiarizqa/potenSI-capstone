<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\RegisterController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_login_dan_registrasi_bisa_dibuka(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Masuk ke');
        $this->get('/registrasi')->assertOk()->assertSee('Daftar akun PotenSI');
    }

    public function test_mahasiswa_login_dengan_nim_diarahkan_ke_dashboard_mahasiswa(): void
    {
        $user = User::factory()->create(['nim' => '1202220000', 'password' => 'rahasia123']);

        $this->post('/login', ['login' => '1202220000', 'password' => 'rahasia123'])
            ->assertRedirect(route('mahasiswa.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_prodi_login_dengan_username_diarahkan_ke_dashboard_prodi(): void
    {
        $user = User::factory()->prodi()->create(['username' => 'admin.prodi', 'password' => 'rahasia123']);

        $this->post('/login', ['login' => 'admin.prodi', 'password' => 'rahasia123'])
            ->assertRedirect(route('prodi.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_password_salah_ditolak(): void
    {
        User::factory()->create(['nim' => '1202220000', 'password' => 'rahasia123']);

        $this->from('/login')->post('/login', ['login' => '1202220000', 'password' => 'salah'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_login_dibatasi_setelah_5_kali_gagal(): void
    {
        User::factory()->create(['nim' => '1202220000', 'password' => 'rahasia123']);

        foreach (range(1, 5) as $_) {
            $this->post('/login', ['login' => '1202220000', 'password' => 'salah']);
        }

        $this->post('/login', ['login' => '1202220000', 'password' => 'rahasia123'])
            ->assertSessionHasErrors('login');

        $this->assertStringStartsWith('Terlalu banyak percobaan masuk.', session('errors')->first('login'));
        $this->assertGuest();
    }

    public function test_registrasi_langkah_1_menyimpan_data_ke_session_tanpa_membuat_akun(): void
    {
        $this->post('/registrasi', [
            'nim' => '102022330095',
            'name' => 'Mahasiswa Baru',
            'email' => 'baru@example.com',
            'phone' => '081234567890',
            'angkatan' => now()->year - 2,
            'kelas' => RegisterController::kelasUntuk(now()->year - 2)[0],
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('register.akademik'))
            ->assertSessionHas('registrasi.akun.nim', '102022330095');

        $this->assertDatabaseMissing('users', ['nim' => '102022330095']);
        $this->assertGuest();
    }

    public function test_registrasi_menolak_data_tidak_valid(): void
    {
        User::factory()->create(['nim' => '1202220000']);

        $this->post('/registrasi', [
            'nim' => '1202220000',
            'name' => '',
            'email' => 'bukan-email',
            'phone' => '123',
            'angkatan' => 1990,
            'kelas' => 'X',
            'password' => 'pendek',
            'password_confirmation' => 'beda',
        ])->assertSessionHasErrors(['nim', 'name', 'email', 'phone', 'angkatan', 'kelas', 'password'])
            ->assertSessionMissing('registrasi.akun');
    }

    public function test_tamu_tidak_bisa_buka_dashboard(): void
    {
        $this->get(route('mahasiswa.dashboard'))->assertRedirect('/login');
        $this->get(route('prodi.dashboard'))->assertRedirect('/login');
    }

    public function test_setiap_role_hanya_bisa_buka_halamannya_sendiri(): void
    {
        $mahasiswa = User::factory()->create();
        $prodi = User::factory()->prodi()->create();

        $this->actingAs($mahasiswa)->get(route('mahasiswa.dashboard'))->assertOk()->assertSee('Dashboard Mahasiswa');
        $this->actingAs($mahasiswa)->get(route('prodi.dashboard'))->assertRedirect(route('mahasiswa.dashboard'));

        $this->actingAs($prodi)->get(route('prodi.dashboard'))->assertOk()->assertSee('Dashboard Prodi');
        $this->actingAs($prodi)->get(route('mahasiswa.dashboard'))->assertRedirect(route('prodi.dashboard'));
    }

    public function test_user_yang_sudah_login_diarahkan_dari_halaman_login(): void
    {
        $this->actingAs(User::factory()->prodi()->create())
            ->get('/login')
            ->assertRedirect(route('prodi.dashboard'));
    }

    public function test_logout(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_kelas_harus_sesuai_angkatan(): void
    {
        $this->post('/registrasi', [
            'nim' => '102022330095',
            'name' => 'Mahasiswa Baru',
            'email' => 'baru@example.com',
            'phone' => '081234567890',
            'angkatan' => 2022,
            'kelas' => 'SI-48-01', // kelas angkatan 2024
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors(['kelas' => 'Kelas tidak sesuai dengan angkatan yang dipilih.']);
    }
}
