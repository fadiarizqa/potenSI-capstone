<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Http\Controllers\Auth\RegisterController;
use App\Models\MataKuliah;
use App\Models\User;
use App\Support\DataAkademik;
use App\Support\NomorTelepon;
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

    public function test_setiap_angkatan_punya_sepuluh_kelas_reguler_dan_satu_kelas_internasional(): void
    {
        $kelas = RegisterController::kelasUntuk(2023);
        $this->assertSame(['SI-47-01', 'SI-47-02', 'SI-47-03', 'SI-47-04', 'SI-47-05', 'SI-47-06', 'SI-47-07',
            'SI-47-08', 'SI-47-09', 'SI-47-10', 'SI-47-INT'], $kelas);

        $data = ['nim' => '1202221112', 'name' => 'Inter Uji', 'email' => 'inter@student.telkomuniversity.ac.id', 'phone' => '081234567891',
            'angkatan' => 2023, 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'];
        $this->post(route('register.store'), [...$data, 'kelas' => 'SI-47-11'])->assertSessionHasErrors('kelas');
        $this->post(route('register.store'), [...$data, 'kelas' => 'SI-48-INT'])->assertSessionHasErrors('kelas');
        $this->post(route('register.store'), [...$data, 'kelas' => 'SI-47-INT'])->assertRedirect(route('register.akademik'));
    }

    public function test_registrasi_dua_langkah_menyimpan_users_mahasiswa_dan_draft_akademik(): void
    {
        Storage::fake('local');

        $this->post(route('register.store'), [
            'nim' => '1202221111', 'name' => 'Rina Uji', 'email' => 'rina@student.telkomuniversity.ac.id', 'phone' => '081234567890',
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
        // IPK dihitung dari indeks × SKS, kiriman 'ipk' diabaikan: ALPRO A (4 SKS) + BASDAT B (3 SKS) = 25/7 = 3,57.
        $this->assertSame('3.57', $m->ipk);
        // Catatan persiapan UAT lanjutan no. 2: SKS juga dihitung, kiriman 'sks_diambil' diabaikan: 4 + 3 = 7.
        $this->assertSame(7, $m->jumlah_sks);
        $this->assertSame(20, $m->nilaiRegistrasi()->count());
        $this->assertSame(2, $m->nilaiRegistrasi()->where('sudah_diambil', true)->count());
        $this->assertSame('A', $m->nilaiRegistrasi()->where('kode_mk', 'BBK1AAB4')->value('indeks'));
        $this->assertNull($m->nilaiRegistrasi()->where('kode_mk', 'BBK1AAB4')->value('nilai_angka'));
        $this->assertNotNull($m->khsRegistrasi);
        Storage::disk('local')->assertExists($m->khsRegistrasi->path_file);

        auth()->logout();
        $this->post(route('login.store'), ['login' => '1202221111', 'password' => 'rahasia123'])->assertRedirect(route('mahasiswa.dashboard'));
    }

    /** Revisi registrasi: email wajib SSO Telkom University. */
    public function test_email_registrasi_wajib_sso_telkom_university(): void
    {
        $data = ['nim' => '1202221113', 'name' => 'Sso Uji', 'phone' => '081234567891',
            'angkatan' => 2023, 'kelas' => 'SI-47-01', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'];

        $this->post(route('register.store'), [...$data, 'email' => 'sso@gmail.com'])
            ->assertSessionHasErrors(['email' => 'Gunakan email SSO Telkom University (@student.telkomuniversity.ac.id).']);
        $this->post(route('register.store'), [...$data, 'email' => 'sso@student.telkomuniversity.ac.id.evil.com'])->assertSessionHasErrors('email');
        $this->post(route('register.store'), [...$data, 'email' => 'sso@student.telkomuniversity.ac.id'])->assertRedirect(route('register.akademik'));
        $this->get(route('register'))->assertOk()->assertSee('Email SSO')->assertSee('Langkah 1/3');
    }

    /** Revisi M9: nomor telepon dinormalisasi ke format 08xxxxxxxxxx. */
    public function test_nomor_telepon_dinormalisasi_dan_diberi_petunjuk(): void
    {
        $data = ['nim' => '1202221114', 'name' => 'Telp Uji', 'email' => 'telp@student.telkomuniversity.ac.id',
            'angkatan' => 2023, 'kelas' => 'SI-47-01', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'];

        $this->get(route('register'))->assertOk()->assertSee('Contoh: 081234567890')->assertSee('format 08')->assertSee('data-nomor-telepon', false);

        foreach (['+62 812-3456-7890', '62 812 3456 7890', '0812.3456.7890', '(0812) 3456 7890', '812 3456 7890'] as $tulisan) {
            $this->post(route('register.store'), [...$data, 'phone' => $tulisan])->assertSessionHasNoErrors()->assertRedirect(route('register.akademik'));
            $this->assertSame('081234567890', session(RegisterController::SESSION_KEY)['phone'], $tulisan);
        }

        foreach (['021 1234 5678', '0812', '0812abc34567'] as $salah) {
            $this->post(route('register.store'), [...$data, 'phone' => $salah])->assertSessionHasErrors('phone');
        }
        $this->assertSame('08123', NomorTelepon::normalisasi('+62 8123'));
    }

    /** Revisi M1 & M2: nilai diisi per peminatan dengan penanda, KHS di langkah terakhir dan hanya sebagai bukti. */
    public function test_halaman_nilai_registrasi_bertahap_dan_khs_di_akhir(): void
    {
        $this->sesiRegistrasi();

        $this->get(route('register.akademik'))->assertOk()
            ->assertSee('Langkah 2/3')->assertSee('Langkah 3/3')
            ->assertSee('Isi indeks di')->assertSee('bukan hanya peminatan yang kamu minati')
            ->assertSee('data-peminatan="EISD"', false)->assertSee('data-langkah-awal="nilai"', false)
            ->assertSeeInOrder(['data-langkah="nilai"', 'data-wizard-lanjut', 'data-langkah="khs"', 'name="khs"'], false)
            ->assertSee('tidak</span> terisi otomatis dari KHS', false);

        // Kalau hanya KHS yang bermasalah, halaman langsung dibuka di langkah KHS.
        $this->from(route('register.akademik'))->followingRedirects()
            ->post(route('register.akademik.store'), ['indeks' => ['BBK1AAB4' => 'A']])
            ->assertOk()->assertSee('data-langkah-awal="khs"', false)->assertSee('sebagai bukti indeks mata kuliah');
    }

    private function sesiRegistrasi(int $angkatan = 2022): void
    {
        $this->withSession(['registrasi.akun' => [
            'nim' => '1202223333', 'name' => 'Sari Baru', 'email' => 'sari@student.telkomuniversity.ac.id', 'phone' => '081234567890',
            'angkatan' => $angkatan, 'kelas' => sprintf('SI-%d-01', 46 + $angkatan - 2022), 'password' => bcrypt('rahasia123'),
        ]]);
    }

    /** Catatan review no. 2: mahasiswa baru belum punya nilai dan KHS, jadi boleh mendaftar tanpa keduanya. */
    public function test_mahasiswa_baru_boleh_daftar_tanpa_nilai_dan_khs(): void
    {
        Storage::fake('local');
        $this->sesiRegistrasi(2026);

        $this->post(route('register.akademik.store'), ['sks_diambil' => 0])
            ->assertSessionHasNoErrors()->assertRedirect(route('mahasiswa.dashboard'));

        $m = User::where('username', '1202223333')->firstOrFail()->mahasiswa;
        $this->assertNull($m->ipk);
        $this->assertNull($m->khsRegistrasi);
        $this->assertSame(0, $m->nilaiRegistrasi()->where('sudah_diambil', true)->count());
    }

    public function test_khs_wajib_kalau_ada_nilai_yang_diisi(): void
    {
        Storage::fake('local');
        $this->sesiRegistrasi();

        $this->post(route('register.akademik.store'), [
            'sks_diambil' => 100, 'nilai' => ['BBK1AAB4' => 85], 'indeks' => ['BBK1AAB4' => 'A'],
        ])->assertSessionHasErrors('khs');

        $this->assertDatabaseMissing('users', ['username' => '1202223333']);
    }

    /**
     * Catatan persiapan UAT lanjutan no. 2 (menggantikan catatan review no. 6): jumlah SKS tidak diisi
     * manual lagi, tetapi dihitung dari SKS mata kuliah yang diisi indeksnya, jadi selalu sesuai.
     */
    public function test_jumlah_sks_dihitung_dari_mata_kuliah_yang_diisi(): void
    {
        Storage::fake('local');
        $this->sesiRegistrasi();

        $this->post(route('register.akademik.store'), [
            'sks_diambil' => 6,
            'indeks' => ['BBK1AAB4' => 'A', 'BBK1LAB3' => 'B'],
            'khs' => UploadedFile::fake()->create('khs.pdf', 10, 'application/pdf'),
        ])->assertSessionHasNoErrors()->assertRedirect(route('mahasiswa.dashboard'));

        $m = User::where('username', '1202223333')->firstOrFail()->mahasiswa;
        $sks = MataKuliah::whereIn('kode_mk', ['BBK1AAB4', 'BBK1LAB3'])->sum('sks');
        $this->assertSame(7, (int) $sks);
        $this->assertSame(7, $m->jumlah_sks);
    }

    public function test_ipk_dihitung_dari_indeks_dan_sks(): void
    {
        $mk = MataKuliah::all()->keyBy('kode_mk');
        $nilai = collect([
            'BBK1AAB4' => ['indeks' => 'AB'],  // 4 SKS × 3,5 = 14
            'BBK1LAB3' => ['indeks' => 'BC'],  // 3 SKS × 2,5 = 7,5
            'BBK1JAB3' => ['indeks' => 'E'],   // 3 SKS × 0 = 0
        ]);

        $this->assertSame(round(21.5 / 10, 2), DataAkademik::hitungIpk($nilai, $mk));
        $this->assertNull(DataAkademik::hitungIpk(collect(), $mk));
        $this->assertSame(['A' => 4.0, 'AB' => 3.5, 'B' => 3.0, 'BC' => 2.5, 'C' => 2.0, 'D' => 1.0, 'E' => 0.0], DataAkademik::skalaIndeks());
    }

    /** Catatan review no. 3: kolom wajib diberi tanda bintang. */
    public function test_kolom_wajib_bertanda_bintang(): void
    {
        $this->get(route('login'))->assertOk()->assertSeeInOrder(['NIM/Username', '(wajib diisi)', 'Password', '(wajib diisi)']);
        $this->get(route('register'))->assertOk()->assertSeeInOrder(['NIM', '(wajib diisi)', 'Angkatan', '(wajib diisi)', 'Kelas', '(wajib diisi)']);
    }

    /** Catatan persiapan UAT no. 1: nilai angka tidak diminta lagi, jadi yang dicek adalah indeks yang tidak valid. */
    public function test_indeks_tidak_valid_ditolak(): void
    {
        Storage::fake('local');
        $this->withSession(['registrasi.akun' => [
            'nim' => '1202222222', 'name' => 'Budi', 'email' => 'budi@student.telkomuniversity.ac.id', 'phone' => '081234567890',
            'angkatan' => 2022, 'kelas' => 'SI-46-01', 'password' => bcrypt('rahasia123'),
        ]]);

        $this->post(route('register.akademik.store'), [
            'ipk' => '3.00', 'sks_diambil' => 100, 'indeks' => ['BBK1AAB4' => 'X'],
            'khs' => UploadedFile::fake()->create('khs.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors(['indeks.BBK1AAB4' => 'Indeks tidak valid.']);

        $this->assertDatabaseMissing('users', ['username' => '1202222222']);
    }
}
