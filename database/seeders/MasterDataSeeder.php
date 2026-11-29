<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('profil_talenta')->exists() || DB::table('pengajuan_profil')->exists()) {
            $this->command?->warn('Master data dilewati: sudah ada pengajuan/profil talenta. Jalankan migrate:fresh --seed untuk mengulang.');

            return;
        }

        $path = database_path('master_data_potensi.sql');
        if (! is_file($path)) {
            throw new RuntimeException("File master data tidak ditemukan: {$path}");
        }

        $sql = preg_replace('/^\s*USE\s+\w+\s*;\s*$/mi', '', file_get_contents($path));

        DB::unprepared($sql);
    }
}
