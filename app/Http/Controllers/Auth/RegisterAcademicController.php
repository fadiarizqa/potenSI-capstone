<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Dokumen;
use App\Models\Peminatan;
use App\Models\User;
use App\Support\DataAkademik;
use App\Support\Semester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

/**
 * Registrasi mahasiswa, langkah 2 (data akademik: IPK, SKS, nilai MK, KHS).
 * Setelah valid: users + mahasiswa + draft data akademik disimpan sekaligus.
 */
class RegisterAcademicController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        $akun = $request->session()->get(RegisterController::SESSION_KEY);

        if (! $akun) {
            return redirect()->route('register');
        }

        return view('auth.register-akademik', [
            'peminatan' => Peminatan::terurut(['mataKuliah']),
            'semester' => Semester::berjalan((int) $akun['angkatan']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $akun = $request->session()->get(RegisterController::SESSION_KEY);

        if (! $akun) {
            return redirect()->route('register');
        }

        $this->pastikanAkunMasihValid($akun);

        $data = DataAkademik::validasi($request, Semester::berjalan((int) $akun['angkatan']), khsWajib: true);
        $khs = Dokumen::upload($data['khs'], 'khs-registrasi');

        try {
            $user = DB::transaction(function () use ($akun, $data, $khs) {
                $user = User::create([
                    'username' => $akun['nim'],
                    'password_hash' => $akun['password'],
                    'role' => Role::Mahasiswa,
                ]);

                $mahasiswa = $user->mahasiswa()->create([
                    'nim' => $akun['nim'],
                    'nama_lengkap' => $akun['name'],
                    'email' => $akun['email'],
                    'no_telepon' => $akun['phone'],
                    'angkatan' => $akun['angkatan'],
                    'kelas' => $akun['kelas'],
                ]);

                DataAkademik::simpanDraft($mahasiswa, $data['ipk'], $data['sks_diambil'], $data['nilai'], $khs);

                return $user;
            });
        } catch (Throwable $e) {
            // Jangan tinggalkan file KHS yatim kalau penyimpanan ke database gagal.
            Storage::disk('local')->delete($khs['path_file']);

            throw $e;
        }

        $request->session()->forget(RegisterController::SESSION_KEY);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('mahasiswa.dashboard')
            ->with('popup', [
                'judul' => 'Registrasi berhasil',
                'pesan' => 'Akun PotenSI kamu sudah dibuat. Isi Profil Karier supaya data akademik dan kegiatanmu bisa diverifikasi Prodi.',
                'tombol' => 'Mulai jelajahi dashboard',
            ]);
    }

    /**
     * NIM/email bisa saja keburu dipakai orang lain sejak langkah 1.
     * Kalau begitu, kembalikan ke langkah 1 dengan pesan error.
     *
     * @param  array<string, mixed>  $akun
     */
    private function pastikanAkunMasihValid(array $akun): void
    {
        $validator = Validator::make(
            $akun,
            RegisterController::rules((int) $akun['angkatan']),
            RegisterController::messages(),
            RegisterController::attributes(),
        );

        if ($validator->fails()) {
            throw ValidationException::withMessages($validator->errors()->toArray())
                ->redirectTo(route('register'));
        }
    }
}
