<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\MataKuliah;
use App\Models\Peminatan;
use App\Models\User;
use App\Support\Semester;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

/**
 * Registrasi mahasiswa, langkah 2 (nilai akademik).
 * Setelah valid, akun + data akademik + nilai disimpan sekaligus.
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
            'peminatan' => Peminatan::with('mataKuliah')->orderBy('urutan')->get(),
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

        $data = $request->validate([
            'ipk' => ['required', 'numeric', 'between:0,4', 'decimal:0,2'],
            'sks_diambil' => ['required', 'integer', 'between:0,200'],
            'nilai' => ['nullable', 'array'],
            // Nilai hanya diterima untuk mata kuliah yang sudah bisa diambil; kosong = belum diambil.
            'nilai.*' => ['nullable', 'integer', 'between:0,100'],
            'indeks' => ['nullable', 'array'],
            'indeks.*' => ['nullable', Rule::in(config('potensi.daftar_indeks'))],
            'khs' => ['required', 'file', 'mimes:pdf', 'max:'.config('potensi.khs_maks_kb')],
        ], [
            'khs.max' => 'Ukuran KHS maksimal 5 MB.',
            'khs.mimes' => 'KHS harus berupa file PDF.',
            'khs.uploaded' => 'File KHS gagal diunggah ke server (kemungkinan melebihi batas ukuran). Coba file yang lebih kecil.',
            'nilai.*.between' => 'Nilai harus di antara 0–100.',
            'nilai.*.integer' => 'Nilai harus berupa angka bulat.',
            'indeks.*.in' => 'Indeks tidak valid.',
        ], [
            'ipk' => 'IPK',
            'sks_diambil' => 'jumlah SKS',
            'khs' => 'KHS',
        ]);

        // Nilai hanya diterima untuk mata kuliah yang sudah bisa diambil sesuai semester mahasiswa.
        $semester = Semester::berjalan((int) $akun['angkatan']);
        $bisaDiambil = MataKuliah::where('semester', '<=', $semester)->pluck('id')->all();
        $nilai = $this->pasanganNilaiIndeks($data, $bisaDiambil);

        $file = $request->file('khs');
        $khsPath = $file->store('khs', 'local');

        try {
            $user = DB::transaction(function () use ($akun, $data, $nilai, $file, $khsPath) {
                $user = User::create([...$akun, 'role' => Role::Mahasiswa]);

                $user->dataAkademik()->create([
                    'ipk' => $data['ipk'],
                    'sks_diambil' => $data['sks_diambil'],
                    'khs_path' => $khsPath,
                    'khs_nama_file' => $file->getClientOriginalName(),
                    'khs_ukuran' => $file->getSize(),
                ]);

                $user->nilaiMataKuliah()->createMany(
                    $nilai->map(fn (array $row, $mataKuliahId) => [
                        'mata_kuliah_id' => $mataKuliahId,
                        ...$row,
                    ])->values()->all(),
                );

                return $user;
            });
        } catch (Throwable $e) {
            // Jangan tinggalkan file KHS yatim kalau penyimpanan ke database gagal.
            Storage::disk('local')->delete($khsPath);

            throw $e;
        }

        $request->session()->forget(RegisterController::SESSION_KEY);

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('mahasiswa.dashboard')
            ->with('popup', [
                'judul' => 'Registrasi berhasil',
                'pesan' => 'Akun PotenSI kamu sudah dibuat. Data akademikmu sedang diverifikasi Prodi sebelum dihitung ke profil talenta.',
                'tombol' => 'Mulai jelajahi dashboard',
            ]);
    }

    /**
     * Gabungkan nilai dan indeks per mata kuliah. Keduanya harus diisi bersamaan;
     * kalau dua-duanya kosong, mata kuliah dianggap belum diambil.
     * Mata kuliah yang belum bisa diambil (semester depan) diabaikan.
     *
     * @param  array<string, mixed>  $data
     * @param  list<int>  $bisaDiambil
     * @return Collection<int, array{nilai: int, indeks: string}>
     */
    private function pasanganNilaiIndeks(array $data, array $bisaDiambil): Collection
    {
        $kosong = fn ($value) => $value === null || $value === '';
        $errors = [];
        $hasil = collect();

        foreach ($bisaDiambil as $id) {
            $nilai = $data['nilai'][$id] ?? null;
            $indeks = $data['indeks'][$id] ?? null;

            if ($kosong($nilai) && $kosong($indeks)) {
                continue;
            }

            if ($kosong($nilai)) {
                $errors["nilai.{$id}"] = 'Isi nilai untuk indeks yang dipilih.';
            } elseif ($kosong($indeks)) {
                $errors["indeks.{$id}"] = 'Pilih indeks untuk nilai ini.';
            } else {
                $hasil[$id] = ['nilai' => (int) $nilai, 'indeks' => $indeks];
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $hasil;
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
