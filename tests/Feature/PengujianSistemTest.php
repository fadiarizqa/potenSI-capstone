<?php

namespace Tests\Feature;

use App\Enums\JenisDokumen;
use App\Enums\StatusPengajuan;
use App\Models\Mahasiswa;
use App\Models\PengajuanProfil;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ViewErrorBag;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

class PengujianSistemTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function mahasiswa(string $nim = '1202229999', string $nama = 'Mahasiswa Uji', int $angkatan = 2022): Mahasiswa
    {
        $m = $this->buatMahasiswa($nim, $angkatan);
        $m->update(['nama_lengkap' => $nama]);

        return $m->refresh();
    }

    private function kegiatan(array $ubah = []): array
    {
        return array_replace([
            'kategori' => 'MAGANG', 'skor' => 5, 'nama' => 'Magang Backend', 'penyelenggara' => 'PT Uji',
            'tanggal_mulai' => '2026-01-01', 'tanggal_selesai' => '2026-05-01',
            'hard_utama' => 'HS-PRG', 'hard_pendukung' => ['HS-DB', 'HS-WEB'],
            'soft_utama' => 'SS-EAL', 'soft_pendukung' => ['SS-ANL'],
            'bukti' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
        ], $ubah);
    }

    private function pilihProfil(Mahasiswa $m, string $peminatan = 'EISD', int $job = 1)
    {
        return $this->actingAs($m->user)->post(route('mahasiswa.profil-karier.profil.store'), ['kode_peminatan' => $peminatan, 'id_job_profile' => $job]);
    }

    private function kirimKegiatan(array $kegiatan)
    {
        return $this->post(route('mahasiswa.profil-karier.submit'), ['kegiatan' => $kegiatan]);
    }

    private function ajukan(Mahasiswa $m, string $peminatan = 'EISD', int $job = 1): PengajuanProfil
    {
        $this->pilihProfil($m, $peminatan, $job)->assertSessionHasNoErrors();
        $this->kirimKegiatan(['k1' => $this->kegiatan()])->assertSessionHasNoErrors();

        return $m->pengajuan()->firstOrFail();
    }

    private function tolak(PengajuanProfil $p, string $catatan = 'Nilai PBO tidak sesuai KHS, mohon diperbaiki.')
    {
        return $this->actingAs($this->admin())->post(route('prodi.approval.tolak', $p), ['catatan_prodi' => $catatan]);
    }

    private function verifikasi(PengajuanProfil $p)
    {
        return $this->actingAs($this->admin())->post(route('prodi.approval.verifikasi', $p));
    }

    private function pesanError(string $kunci, string $bag = 'default'): string
    {
        $errors = session('errors');
        if ($errors instanceof ViewErrorBag) {
            return (string) $errors->getBag($bag)->first($kunci);
        }

        return (string) ($errors[$bag]['messages'][$kunci][0] ?? '');
    }

    public function test_auth_01_login_admin_prodi(): void
    {
        $this->post(route('login.store'), ['login' => 'admin.prodi', 'password' => 'password123'])->assertRedirect(route('prodi.dashboard'));
        $this->assertAuthenticatedAs($this->admin());
        $this->get(route('prodi.dashboard'))->assertOk();
    }

    public function test_auth_02_login_mahasiswa_dengan_nim(): void
    {
        $this->post(route('login.store'), ['login' => '1202220000', 'password' => 'password123'])->assertRedirect(route('mahasiswa.dashboard'));
        $this->assertAuthenticatedAs(User::where('username', '1202220000')->firstOrFail());
        $this->get(route('mahasiswa.dashboard'))->assertOk();
    }

    public function test_auth_03_login_password_salah(): void
    {
        $this->from(route('login'))->post(route('login.store'), ['login' => 'admin.prodi', 'password' => 'salah123'])
            ->assertRedirect(route('login'))->assertSessionHasErrors('login');
        $this->assertSame('NIM/Username atau password salah.', $this->pesanError('login'));
        $this->assertGuest();
    }

    public function test_auth_04_login_dikunci_setelah_5_kali_gagal(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->post(route('login.store'), ['login' => 'admin.prodi', 'password' => "salah{$i}"]);
            $this->assertSame('NIM/Username atau password salah.', $this->pesanError('login'), "percobaan ke-{$i}");
        }

        $this->post(route('login.store'), ['login' => 'admin.prodi', 'password' => 'password123'])->assertSessionHasErrors('login');
        $this->assertStringStartsWith('Terlalu banyak percobaan masuk', $this->pesanError('login'));
        $this->assertGuest();
    }

    public function test_auth_05_akses_role_lain_dan_tanpa_login(): void
    {
        foreach (['prodi.dashboard', 'prodi.approval.index', 'prodi.data-mahasiswa.index', 'mahasiswa.dashboard', 'mahasiswa.status-verifikasi.index'] as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }

        $mahasiswa = User::where('username', '1202220000')->firstOrFail();
        $this->actingAs($mahasiswa)->get(route('prodi.dashboard'))->assertRedirect(route('mahasiswa.dashboard'));
        $this->actingAs($mahasiswa)->get(route('prodi.approval.index'))->assertRedirect(route('mahasiswa.dashboard'));
        $this->actingAs($this->admin())->get(route('mahasiswa.dashboard'))->assertRedirect(route('prodi.dashboard'));
        $this->actingAs($this->admin())->get(route('mahasiswa.profil-karier.profil'))->assertRedirect(route('prodi.dashboard'));
    }

    private function akunBaru(array $ubah = []): array
    {
        return array_replace([
            'nim' => '1202241111', 'name' => 'Rina Uji', 'email' => 'rina@student.telkomuniversity.ac.id', 'phone' => '081234567890',
            'angkatan' => 2024, 'kelas' => 'SI-48-01', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ], $ubah);
    }

    public function test_reg_01_registrasi_dua_langkah_valid(): void
    {
        $this->post(route('register.store'), $this->akunBaru())->assertSessionHasNoErrors()->assertRedirect(route('register.akademik'));
        $this->get(route('register.akademik'))->assertOk();

        $this->post(route('register.akademik.store'), [
            'ipk' => '3.75', 'sks_diambil' => 60,
            'nilai' => ['BBK1AAB4' => 85], 'indeks' => ['BBK1AAB4' => 'A'],
            'khs' => UploadedFile::fake()->create('khs.pdf', 200, 'application/pdf'),
        ])->assertSessionHasNoErrors()->assertRedirect(route('mahasiswa.dashboard'))
            ->assertSessionHas('popup', fn (array $p) => $p['judul'] === 'Registrasi berhasil');

        $user = User::where('username', '1202241111')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('Rina Uji', $user->mahasiswa->nama_lengkap);
        $this->get(route('mahasiswa.dashboard'))->assertOk()->assertSee('Registrasi berhasil');
    }

    public function test_reg_02_nim_terdaftar_dan_telepon_salah(): void
    {
        $this->post(route('register.store'), $this->akunBaru(['nim' => '1202220000', 'phone' => '12345']))
            ->assertSessionHasErrors(['nim', 'phone']);

        $this->assertNotSame('', $this->pesanError('nim'));
        $this->assertSame('Nomor telepon harus diawali 08 (contoh: 081234567890).', $this->pesanError('phone'));
        $this->assertSame(1, User::where('username', '1202220000')->count());
        $this->assertDatabaseMissing('mahasiswa', ['email' => 'rina@student.telkomuniversity.ac.id']);
    }

    /** Skenario REG-03 diganti (catatan persiapan UAT no. 1): input nilai angka dihapus, jadi yang diuji indeks tidak valid. */
    public function test_reg_03_indeks_tidak_valid(): void
    {
        $this->post(route('register.store'), $this->akunBaru())->assertSessionHasNoErrors();

        $this->post(route('register.akademik.store'), [
            'ipk' => '3.00', 'sks_diambil' => 100, 'indeks' => ['BBK1AAB4' => 'X'],
            'khs' => UploadedFile::fake()->create('khs.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('indeks.BBK1AAB4');

        $this->assertSame('Indeks tidak valid.', $this->pesanError('indeks.BBK1AAB4'));
        $this->assertDatabaseMissing('users', ['username' => '1202241111']);
    }

    public function test_pk_01_job_profile_tidak_sesuai_peminatan(): void
    {
        $this->pilihProfil($this->mahasiswa(), 'EISD', 4)->assertSessionHasErrors('id_job_profile');
        $this->assertSame('Job profile tidak sesuai dengan peminatan yang dipilih.', $this->pesanError('id_job_profile'));
    }

    public function test_pk_02_submit_pengajuan_lengkap(): void
    {
        $m = $this->mahasiswa();
        $p = $this->ajukan($m);

        $this->assertSame(1, $p->nomor_pengajuan);
        $this->assertSame(StatusPengajuan::Menunggu, $p->status);
        $this->assertSame(1, $p->getDocuments(JenisDokumen::Khs)->count());
        $this->assertSame(1, $p->kegiatan()->count());
        $this->get(route('mahasiswa.status-verifikasi.index'))->assertOk()->assertSeeInOrder(['Pengajuan #1', 'Menunggu Diverifikasi']);
    }

    public function test_pk_03_pengajuan_baru_saat_masih_menunggu(): void
    {
        $m = $this->mahasiswa();
        $this->ajukan($m);

        $this->pilihProfil($m)->assertSessionHasErrors('pengajuan');
        $this->assertStringContainsString('masih menunggu verifikasi', $this->pesanError('pengajuan'));
        $this->assertSame(1, $m->pengajuan()->count());
    }

    public function test_pk_04_pengajuan_baru_saat_ada_yang_ditolak(): void
    {
        $m = $this->mahasiswa();
        $p = $this->ajukan($m);
        $this->tolak($p)->assertSessionHasNoErrors();

        $this->pilihProfil($m)->assertSessionHasErrors('pengajuan');
        $this->assertStringContainsString('Perbaiki lewat tombol Perbaiki pengajuan', $this->pesanError('pengajuan'));
        $this->assertSame(1, $m->pengajuan()->count());
        $this->assertSame(StatusPengajuan::Ditolak, $p->refresh()->status);
    }

    public function test_keg_01_skill_pendukung_melebihi_batas(): void
    {
        $m = $this->mahasiswa();
        $this->pilihProfil($m);
        $this->kirimKegiatan(['k1' => $this->kegiatan(['hard_pendukung' => ['HS-DB', 'HS-WEB', 'HS-ALG']])])
            ->assertSessionHasErrors('kegiatan.k1.hard_pendukung');

        $this->assertSame('Pilih maksimal 2 hard skill pendukung.', $this->pesanError('kegiatan.k1.hard_pendukung'));
        $this->assertSame(0, $m->pengajuan()->count());
    }

    public function test_keg_02_skor_tidak_sesuai_rubrik(): void
    {
        $m = $this->mahasiswa();
        $this->pilihProfil($m);
        $this->kirimKegiatan(['k1' => $this->kegiatan(['kategori' => 'MAGANG', 'skor' => 1])])
            ->assertSessionHasErrors('kegiatan.k1.skor');

        $this->assertSame('Tingkat/capaian tidak sesuai dengan kategori kegiatan.', $this->pesanError('kegiatan.k1.skor'));
        $this->assertSame(0, $m->pengajuan()->count());
    }

    public function test_keg_03_skill_utama_dobel_dan_tanggal_terbalik(): void
    {
        $m = $this->mahasiswa();
        $this->pilihProfil($m);
        $this->kirimKegiatan(['k1' => $this->kegiatan([
            'hard_utama' => 'HS-PRG', 'hard_pendukung' => ['HS-PRG'],
            'tanggal_mulai' => '2026-05-01', 'tanggal_selesai' => '2026-01-01',
        ])])->assertSessionHasErrors(['kegiatan.k1.hard_pendukung', 'kegiatan.k1.tanggal_selesai']);

        $this->assertSame('Skill utama tidak boleh dipilih lagi sebagai skill pendukung.', $this->pesanError('kegiatan.k1.hard_pendukung'));
        $this->assertSame('Tanggal selesai tidak boleh sebelum tanggal mulai.', $this->pesanError('kegiatan.k1.tanggal_selesai'));
        $this->assertSame(0, $m->pengajuan()->count());
    }

    public function test_keg_04_ukuran_dan_format_file_bukti(): void
    {
        $m = $this->mahasiswa();
        $this->pilihProfil($m);

        $this->kirimKegiatan(['k1' => $this->kegiatan(['bukti' => UploadedFile::fake()->create('besar.pdf', 5121, 'application/pdf')])])
            ->assertSessionHasErrors('kegiatan.k1.bukti');
        $this->assertSame('Ukuran bukti maksimal 5 MB.', $this->pesanError('kegiatan.k1.bukti'));

        $this->kirimKegiatan(['k1' => $this->kegiatan(['bukti' => UploadedFile::fake()->create('bukti.docx', 100, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document')])])
            ->assertSessionHasErrors('kegiatan.k1.bukti');
        $this->assertSame('Bukti harus berupa file PDF/JPG/JPEG/PNG.', $this->pesanError('kegiatan.k1.bukti'));
        $this->assertSame(0, $m->pengajuan()->count());

        $this->kirimKegiatan(['k1' => $this->kegiatan(['bukti' => UploadedFile::fake()->create('sertifikat.jpg', 1024, 'image/jpeg')])])
            ->assertSessionHasNoErrors();
        $dokumen = $m->pengajuan()->firstOrFail()->kegiatan()->firstOrFail()->dokumen;
        $this->assertSame('jpg', $dokumen->tipe_file);
        $this->assertTrue($dokumen->validateSize());
    }

    private function tigaPengajuan(): array
    {
        $andi = $this->ajukan($this->mahasiswa('1202240001', 'Andi Pratama', 2024), 'EISD', 1);
        $this->travel(1)->minutes();
        $budi = $this->ajukan($this->mahasiswa('1202230002', 'Budi Santoso', 2023), 'EDM', 4);
        $this->travel(1)->minutes();
        $citra = $this->ajukan($this->mahasiswa('1202220003', 'Citra Lestari', 2022), 'EIM', 11);
        $this->tolak($budi)->assertSessionHasNoErrors();
        $this->verifikasi($citra)->assertSessionHasNoErrors();

        return compact('andi', 'budi', 'citra');
    }

    private function daftarApproval(array $query = []): array
    {
        return $this->actingAs($this->admin())->get(route('prodi.approval.index', $query))->assertOk()
            ->viewData('pengajuan')->map(fn (PengajuanProfil $p) => $p->mahasiswa->nama_lengkap)->values()->all();
    }

    public function test_apr_01_tab_cari_filter_dan_urutan_approval(): void
    {
        $this->tigaPengajuan();

        $semua = $this->actingAs($this->admin())->get(route('prodi.approval.index'))->assertOk();
        $this->assertSame(3, $semua->viewData('totalSemua'));
        $jumlah = $semua->viewData('jumlahPerStatus');
        $this->assertSame(1, (int) $jumlah[StatusPengajuan::Menunggu->value]);
        $this->assertSame(1, (int) $jumlah[StatusPengajuan::Ditolak->value]);
        $this->assertSame(1, (int) $jumlah[StatusPengajuan::Terverifikasi->value]);
        // Tanpa parameter status, tab default adalah Menunggu Verifikasi (sama dengan Approval Akademik).
        $this->assertSame(['Andi Pratama'], $this->daftarApproval());
        $this->assertSame(['Andi Pratama'], $this->daftarApproval(['status' => StatusPengajuan::Menunggu->value]));
        $this->assertSame(['Budi Santoso'], $this->daftarApproval(['status' => StatusPengajuan::Ditolak->value]));
        $this->assertSame(['Citra Lestari'], $this->daftarApproval(['status' => StatusPengajuan::Terverifikasi->value]));

        $this->assertSame(['Budi Santoso'], $this->daftarApproval(['status' => 'semua', 'q' => 'budi']));
        $this->assertSame(['Citra Lestari'], $this->daftarApproval(['status' => 'semua', 'q' => '1202220003']));
        $this->assertSame(1, $this->get(route('prodi.approval.index', ['q' => 'budi']))->viewData('totalSemua'));

        $this->assertSame(['Andi Pratama'], $this->daftarApproval(['status' => 'semua', 'angkatan' => 2024]));
        $this->assertSame(['Citra Lestari'], $this->daftarApproval(['status' => 'semua', 'peminatan' => 'EIM']));
        $this->assertSame([], $this->daftarApproval(['status' => 'semua', 'peminatan' => 'ERP']));

        $this->assertSame(['Citra Lestari', 'Budi Santoso', 'Andi Pratama'], $this->daftarApproval(['status' => 'semua', 'urutan' => 'terbaru']));
        $this->assertSame(['Andi Pratama', 'Budi Santoso', 'Citra Lestari'], $this->daftarApproval(['status' => 'semua', 'urutan' => 'terlama']));
        $this->assertSame(['Andi Pratama', 'Budi Santoso', 'Citra Lestari'], $this->daftarApproval(['status' => 'semua', 'urutan' => 'nama']));
    }

    public function test_apr_02_tolak_tanpa_catatan_atau_terlalu_pendek(): void
    {
        $p = $this->ajukan($this->mahasiswa());

        $this->tolak($p, '')->assertSessionHasErrorsIn('tolak', 'catatan_prodi');
        $this->assertSame('Catatan wajib diisi supaya mahasiswa tahu apa yang perlu diperbaiki.', $this->pesanError('catatan_prodi', 'tolak'));

        $this->tolak($p, 'kurang')->assertSessionHasErrorsIn('tolak', 'catatan_prodi');
        $this->assertSame('Catatan minimal 10 karakter.', $this->pesanError('catatan_prodi', 'tolak'));

        $p->refresh();
        $this->assertSame(StatusPengajuan::Menunggu, $p->status);
        $this->assertNull($p->catatan_prodi);
    }

    public function test_apr_03_tolak_dengan_catatan_valid(): void
    {
        $m = $this->mahasiswa();
        $p = $this->ajukan($m);

        $this->tolak($p, 'Bukti magang belum ditandatangani perusahaan.')->assertSessionHasNoErrors()
            ->assertRedirect(route('prodi.approval.show', $p));
        $p->refresh();
        $this->assertSame(StatusPengajuan::Ditolak, $p->status);
        $this->assertNotNull($p->tanggal_verifikasi);

        $this->actingAs($m->user)->get(route('mahasiswa.status-verifikasi.show', 1))->assertOk()
            ->assertSeeInOrder(['Catatan Prodi', 'Bukti magang belum ditandatangani perusahaan.']);
    }

    public function test_apr_04_verifikasi_dan_hitung_profil_talenta(): void
    {
        $p = $this->ajukan($this->mahasiswa());

        $this->verifikasi($p)->assertSessionHasNoErrors()->assertRedirect(route('prodi.approval.show', $p));
        $p->refresh();
        $this->assertSame(StatusPengajuan::Terverifikasi, $p->status);
        $this->assertNotNull($p->tanggal_verifikasi);
        $this->assertNotNull($p->profilTalenta);
        $this->assertSame(51, $p->profilTalenta->skorKompetensi()->count());
        $this->assertSame(15, $p->profilTalenta->hasilKecocokan()->count());
        $this->assertSame(range(1, 15), $p->profilTalenta->hasilKecocokan()->pluck('peringkat')->all());
    }

    public function test_apr_05_mengubah_keputusan_yang_sudah_dibuat(): void
    {
        ['budi' => $ditolak, 'citra' => $terverifikasi] = $this->tigaPengajuan();

        foreach ([[$terverifikasi, 'Terverifikasi'], [$ditolak, 'Ditolak']] as [$p, $label]) {
            $pesan = "Pengajuan ini sudah {$label}, jadi tidak bisa diubah lagi.";

            $this->verifikasi($p)->assertSessionHasErrors('pengajuan');
            $this->assertSame($pesan, $this->pesanError('pengajuan'));
            $this->tolak($p)->assertSessionHasErrors('pengajuan');
            $this->assertSame($pesan, $this->pesanError('pengajuan'));
        }

        $this->assertSame(StatusPengajuan::Terverifikasi, $terverifikasi->refresh()->status);
        $this->assertSame(StatusPengajuan::Ditolak, $ditolak->refresh()->status);
    }

    public function test_res_01_resubmit_pengajuan_ditolak(): void
    {
        $m = $this->mahasiswa();
        $p = $this->ajukan($m);
        $this->tolak($p);
        $kegiatan = $p->kegiatan()->firstOrFail();

        $this->actingAs($m->user)->get(route('mahasiswa.status-verifikasi.resubmit', 1))->assertOk();
        $this->post(route('mahasiswa.status-verifikasi.resubmit.simpan', 1), [
            // Catatan persiapan UAT no. 3: resubmit hanya mengubah profil & kegiatan; data akademik diambil dari Profil.
            'kode_peminatan' => 'EISD', 'id_job_profile' => 2,
            'sks_diambil' => 125, 'indeks' => ['BBK1JAB3' => 'E'],
            'kegiatan' => ['e'.$kegiatan->id_kegiatan => array_replace($this->kegiatan(), ['id' => $kegiatan->id_kegiatan, 'bukti' => null])],
        ])->assertSessionHasNoErrors()->assertRedirect(route('mahasiswa.status-verifikasi.show', 1));

        $this->assertSame(120, $m->refresh()->jumlah_sks);
        $this->assertSame('A', $p->nilaiMataKuliah()->where('kode_mk', 'BBK1JAB3')->value('indeks'));

        $p->refresh();
        $this->assertSame(1, $p->nomor_pengajuan);
        $this->assertSame(1, $m->pengajuan()->count());
        $this->assertSame(StatusPengajuan::Menunggu, $p->status);
        $this->assertSame(2, $p->id_job_profile);
        $this->assertNull($p->catatan_prodi);
    }

    public function test_res_02_resubmit_pengajuan_yang_tidak_ditolak(): void
    {
        $m = $this->mahasiswa();
        $p = $this->ajukan($m);

        foreach (['menunggu' => fn () => null, 'terverifikasi' => fn () => $this->verifikasi($p)] as $kondisi => $siapkan) {
            $siapkan();
            $statusAwal = $p->refresh()->status;

            $this->actingAs($m->user)->get(route('mahasiswa.status-verifikasi.resubmit', 1))
                ->assertRedirect(route('mahasiswa.status-verifikasi.show', 1))->assertSessionHasErrors('resubmit');
            $this->assertSame('Hanya pengajuan yang ditolak yang bisa diajukan ulang.', $this->pesanError('resubmit'), $kondisi);

            $this->post(route('mahasiswa.status-verifikasi.resubmit.simpan', 1), ['kode_peminatan' => 'EISD', 'id_job_profile' => 1])
                ->assertRedirect(route('mahasiswa.status-verifikasi.show', 1));
            $this->assertSame($statusAwal, $p->refresh()->status, $kondisi);
        }
    }

    public function test_dsh_01_dashboard_mahasiswa_setelah_terverifikasi(): void
    {
        $m = $this->mahasiswa();
        $this->actingAs($m->user)->get(route('mahasiswa.dashboard'))->assertOk()
            ->assertSee('Radar skill muncul setelah pengajuanmu diverifikasi Prodi.');

        $p = $this->ajukan($m);
        $this->verifikasi($p);
        $se = $p->refresh()->kecocokanDipilih();

        $this->actingAs($m->user)->get(route('mahasiswa.dashboard'))->assertOk()
            ->assertSeeInOrder(['Kecocokan kamu dengan job profile', 'Software Engineer', ((int) round($se->nilai_preferensi * 100)).'%'])
            ->assertSee('Hard Skill')->assertSee('Soft Skill (WEF)')->assertSee('aria-label="Radar:', false)
            ->assertSee('Kecocokan job role')->assertSee('Kompetensi terpenuhi · Software Engineer')
            ->assertDontSee('Radar skill muncul setelah pengajuanmu diverifikasi Prodi.');
    }

    public function test_dsh_02_popup_detail_mahasiswa_dengan_pengajuan_menunggu(): void
    {
        $m = $this->mahasiswa();
        $this->actingAs($this->admin())->get(route('prodi.data-mahasiswa.show', $m))->assertOk()
            ->assertDontSee('Ada pengajuan yang perlu diverifikasi');

        $p = $this->ajukan($m);
        $this->actingAs($this->admin())->get(route('prodi.data-mahasiswa.show', $m))->assertOk()
            ->assertSee('Ada pengajuan yang perlu diverifikasi')
            ->assertSee(route('prodi.approval.show', $p), false);

        $this->verifikasi($p);
        $this->get(route('prodi.data-mahasiswa.show', $m))->assertOk()->assertDontSee('Ada pengajuan yang perlu diverifikasi');
    }

    private function bacaXlsx(string $isi): array
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($path, $isi);
        $reader = new Reader;
        $reader->open($path);
        $baris = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $baris[] = array_map(fn ($v) => (string) $v, $row->toArray());
            }
        }
        $reader->close();
        unlink($path);

        return array_slice($baris, 1);
    }

    public function test_dsh_03_filter_dan_unduh_data_mahasiswa(): void
    {
        $this->tigaPengajuan();
        $this->actingAs($this->admin());

        $nama = fn (array $q) => $this->get(route('prodi.data-mahasiswa.index', $q))->assertOk()
            ->viewData('mahasiswa')->pluck('nama_lengkap')->all();
        $this->assertSame(['Citra Lestari'], $nama(['peminatan' => 'EIM']));
        $this->assertSame(['Andi Pratama'], $nama(['angkatan' => 2024]));
        $this->assertSame(['Mahasiswa Contoh'], $nama(['status' => 'belum']));

        $semua = $this->get(route('prodi.data-mahasiswa.unduh'))->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertMatchesRegularExpression('/^attachment; filename="?data-mahasiswa-\d{4}-\d{2}-\d{2}\.xlsx"?$/', (string) $semua->headers->get('content-disposition'));
        $this->assertCount(4, $this->bacaXlsx($semua->streamedContent()));

        $eim = $this->bacaXlsx($this->get(route('prodi.data-mahasiswa.unduh', ['peminatan' => 'EIM']))->streamedContent());
        $this->assertCount(1, $eim);
        $this->assertSame(['1202220003', 'Citra Lestari'], array_slice($eim[0], 0, 2));
        $this->assertSame('EIM', $eim[0][8]);
        $this->assertSame('Terverifikasi', $eim[0][9]);
        $this->assertSame('Cybersecurity Engineer', $eim[0][11]);

        $ditolak = $this->bacaXlsx($this->get(route('prodi.data-mahasiswa.unduh', ['status' => StatusPengajuan::Ditolak->value]))->streamedContent());
        $this->assertSame([['1202230002', 'Budi Santoso']], array_map(fn ($b) => array_slice($b, 0, 2), $ditolak));
    }

    public function test_dsh_04_statistik_dashboard_prodi(): void
    {
        ['citra' => $citra] = $this->tigaPengajuan();
        $r = $this->actingAs($this->admin())->get(route('prodi.dashboard'))->assertOk();

        $this->assertSame(4, $r->viewData('mahasiswaAktif'));

        $status = collect($r->viewData('status')['baris'])->pluck('jumlah', 'label')->all();
        $this->assertSame(['Terverifikasi' => 1, 'Menunggu verifikasi' => 1, 'Ditolak' => 1, 'Belum mengisi' => 1], $status);
        $this->assertSame(4, $r->viewData('status')['total']);

        $sebaran = collect($r->viewData('sebaran')['baris'])->pluck('jumlah', 'kode')->all();
        $this->assertSame(['EISD' => 1, 'EDM' => 1, 'EIM' => 1], array_filter($sebaran));

        $layak = $r->viewData('layak');
        $this->assertSame(1, $layak['dari']);
        $harapanLayak = $citra->refresh()->profilTalenta->hasilKecocokan->contains(fn ($h) => $h->isEligible()) ? 1 : 0;
        $this->assertSame($harapanLayak, $layak['jumlah']);

        $r2023 = $this->get(route('prodi.dashboard', ['status_angkatan' => 2023]))->assertOk();
        $this->assertSame(1, $r2023->viewData('status')['total']);
        $this->assertSame(1, collect($r2023->viewData('status')['baris'])->firstWhere('label', 'Ditolak')['jumlah']);
    }

    public function test_sec_01_dokumen_mahasiswa_lain(): void
    {
        $milikA = $this->ajukan($this->mahasiswa('1202229991', 'Mahasiswa A'));
        $b = $this->mahasiswa('1202229992', 'Mahasiswa B');

        foreach ([$milikA->khs(), $milikA->kegiatan()->firstOrFail()->dokumen] as $dokumen) {
            $this->actingAs($b->user)->get(route('mahasiswa.dokumen', $dokumen))->assertNotFound();
        }
        $this->actingAs($milikA->mahasiswa->user)->get(route('mahasiswa.dokumen', $milikA->khs()))->assertOk();
        $this->actingAs($this->admin())->get(route('prodi.dokumen', $milikA->khs()))->assertOk();
    }
}
