<?php

namespace Tests;

use App\Enums\Role;
use App\Enums\StatusPengajuan;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\User;
use App\Support\DataAkademik;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected function admin(): User
    {
        return User::where('username', 'admin.prodi')->firstOrFail();
    }

    protected function buatMahasiswa(string $nim = '1202229999', int $angkatan = 2022): Mahasiswa
    {
        $user = User::create(['username' => $nim, 'password_hash' => 'password123', 'role' => Role::Mahasiswa]);
        $mahasiswa = $user->mahasiswa()->create([
            'nim' => $nim,
            'nama_lengkap' => 'Mahasiswa Uji',
            'email' => "{$nim}@potensi.test",
            'no_telepon' => '081234567890',
            'angkatan' => $angkatan,
            'kelas' => 'SI-46-01',
        ]);

        Storage::disk('local')->put("khs-registrasi/{$nim}.pdf", '%PDF-1.4 uji');
        DataAkademik::simpanDraft(
            $mahasiswa, 3.5, 120,
            MataKuliah::pluck('kode_mk')->mapWithKeys(fn ($kode) => [$kode => ['nilai_angka' => 80, 'indeks' => 'A']]),
            ['nama_file' => 'khs.pdf', 'path_file' => "khs-registrasi/{$nim}.pdf", 'ukuran_file' => 1.5, 'tipe_file' => 'pdf', 'tanggal_unggah' => now()],
        );

        // Alur lama mengandaikan data akademik sudah disetujui Prodi (catatan persiapan UAT no. 2).
        $mahasiswa->update([
            'status_akademik' => StatusPengajuan::Terverifikasi,
            'tanggal_pengajuan_akademik' => now(),
            'tanggal_verifikasi_akademik' => now(),
        ]);

        return $mahasiswa->refresh();
    }
}
