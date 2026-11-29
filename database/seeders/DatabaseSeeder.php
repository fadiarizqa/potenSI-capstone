<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     * Akun default (ganti password-nya sebelum dipakai sungguhan):
     *   - Admin Prodi : username "admin.prodi" / password "password123"
     *   - Mahasiswa   : NIM "1202220000"       / password "password123"
     */
    public function run(): void
    {
        $this->call([MasterDataSeeder::class, ProfilKarierSeeder::class]);

        User::updateOrCreate(['username' => 'admin.prodi'], [
            'name' => 'M. Fadli',
            'role' => Role::Prodi,
            'email' => 'admin.prodi@potensi.test',
            'password' => 'password123',
        ]);

        User::updateOrCreate(['nim' => '1202220000'], [
            'name' => 'Mahasiswa Contoh',
            'role' => Role::Mahasiswa,
            'email' => 'mahasiswa@potensi.test',
            'phone' => '081234567890',
            'angkatan' => 2022,
            'kelas' => 'SI-46-01',
            'password' => 'password123',
        ]);
    }
}
