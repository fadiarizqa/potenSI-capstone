<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Master data + akun contoh (ganti password-nya sebelum dipakai sungguhan):
     *   - Admin Prodi : username "admin.prodi" / password "password123"
     *   - Mahasiswa   : NIM "1202220000"       / password "password123"
     */
    public function run(): void
    {
        $this->call(MasterDataSeeder::class);

        User::updateOrCreate(['username' => 'admin.prodi'], [
            'role' => Role::AdminProdi,
            'password_hash' => 'password123',
        ]);

        $mahasiswa = User::updateOrCreate(['username' => '1202220000'], [
            'role' => Role::Mahasiswa,
            'password_hash' => 'password123',
        ]);

        $mahasiswa->mahasiswa()->updateOrCreate(['id_user' => $mahasiswa->id_user], [
            'nim' => '1202220000',
            'nama_lengkap' => 'Mahasiswa Contoh',
            'email' => 'mahasiswa@potensi.test',
            'no_telepon' => '081234567890',
            'angkatan' => 2022,
            'kelas' => 'SI-46-01',
            'ipk' => 3.50,
            'jumlah_sks' => 120,
        ]);
    }
}
