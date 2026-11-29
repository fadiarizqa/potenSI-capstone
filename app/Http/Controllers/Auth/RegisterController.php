<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Registrasi mahasiswa, langkah 1 (data akun).
 * Data disimpan di session dulu; akun baru dibuat setelah langkah 2 selesai
 * (lihat RegisterAcademicController). Akun Prodi tidak mendaftar sendiri.
 */
class RegisterController extends Controller
{
    public const SESSION_KEY = 'registrasi.akun';

    public function create(Request $request): View
    {
        return view('auth.register', [
            'akun' => $request->session()->get(self::SESSION_KEY, []),
            'angkatanOptions' => self::angkatanOptions(),
            'kelasPerAngkatan' => collect(self::angkatanOptions())
                ->mapWithKeys(fn (int $angkatan) => [$angkatan => self::kelasUntuk($angkatan)])
                ->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(
            [...self::rules($request->integer('angkatan')), 'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()]],
            self::messages(),
            self::attributes(),
        );

        $data['password'] = Hash::make($data['password']);
        $request->session()->put(self::SESSION_KEY, $data);

        return redirect()->route('register.akademik');
    }

    /**
     * Aturan validasi data akun (tanpa password). Dipakai ulang di langkah 2
     * untuk memastikan NIM/email belum dipakai orang lain selama proses daftar.
     *
     * @return array<string, mixed>
     */
    public static function rules(?int $angkatan = null): array
    {
        return [
            // NIM juga dipakai sebagai users.username untuk login.
            'nim' => ['required', 'digits_between:8,15', 'unique:mahasiswa,nim', 'unique:users,username'],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:100', 'unique:mahasiswa,email'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'angkatan' => ['required', 'integer', Rule::in(self::angkatanOptions())],
            'kelas' => ['required', 'string', Rule::in($angkatan ? self::kelasUntuk($angkatan) : [])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'phone.regex' => 'Format no. telepon tidak valid (contoh: 081234567890).',
            'kelas.in' => 'Kelas tidak sesuai dengan angkatan yang dipilih.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return [
            'nim' => 'NIM',
            'name' => 'nama lengkap',
            'phone' => 'no. telepon',
        ];
    }

    /**
     * @return list<int>
     */
    private static function angkatanOptions(): array
    {
        return range(config('potensi.angkatan.sampai'), config('potensi.angkatan.dari'));
    }

    public static function kelasUntuk(int $angkatan): array
    {
        $nomor = config('potensi.kelas.acuan_nomor') + ($angkatan - config('potensi.kelas.acuan_angkatan'));

        return array_map(
            fn (int $urut) => sprintf('SI-%d-%02d', $nomor, $urut),
            range(1, config('potensi.kelas.jumlah_per_angkatan')),
        );
    }
}
