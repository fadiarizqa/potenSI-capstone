<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\NomorTelepon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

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
        $request->merge(['phone' => NomorTelepon::normalisasi($request->input('phone'))]);

        $data = $request->validate(
            [...self::rules($request->integer('angkatan')), 'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()]],
            self::messages(),
            self::attributes(),
        );

        $data['password'] = Hash::make($data['password']);
        $request->session()->put(self::SESSION_KEY, $data);

        return redirect()->route('register.akademik');
    }

    public static function rules(?int $angkatan = null): array
    {
        return [
            'nim' => ['required', 'digits_between:8,15', 'unique:mahasiswa,nim', 'unique:users,username'],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:100', 'ends_with:@'.config('potensi.domain_email_sso'), 'unique:mahasiswa,email'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^08[0-9]{7,12}$/'],
            'angkatan' => ['required', 'integer', Rule::in(self::angkatanOptions())],
            'kelas' => ['required', 'string', Rule::in($angkatan ? self::kelasUntuk($angkatan) : [])],
        ];
    }

    public static function messages(): array
    {
        return [
            'phone.regex' => 'Nomor telepon harus diawali 08 (contoh: 081234567890).',
            'kelas.in' => 'Kelas tidak sesuai dengan angkatan yang dipilih.',
            'email.ends_with' => 'Gunakan email SSO Telkom University (@'.config('potensi.domain_email_sso').').',
        ];
    }

    public static function attributes(): array
    {
        return [
            'nim' => 'NIM',
            'name' => 'nama lengkap',
            'phone' => 'no. telepon',
        ];
    }

    private static function angkatanOptions(): array
    {
        return range(config('potensi.angkatan.sampai'), config('potensi.angkatan.dari'));
    }

    public static function kelasUntuk(int $angkatan): array
    {
        $nomor = config('potensi.kelas.acuan_nomor') + ($angkatan - config('potensi.kelas.acuan_angkatan'));

        // Kelas reguler SI-NN-01 s.d. SI-NN-10, ditambah satu kelas internasional SI-NN-INT per angkatan.
        return [
            ...array_map(fn (int $urut) => sprintf('SI-%d-%02d', $nomor, $urut), range(1, config('potensi.kelas.jumlah_per_angkatan'))),
            sprintf('SI-%d-%s', $nomor, config('potensi.kelas.kode_internasional')),
        ];
    }
}
