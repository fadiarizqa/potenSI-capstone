<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PemetaanKompetensiSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('update_pemetaan_kompetensi.sql');
        if (! is_file($path)) {
            throw new RuntimeException("File pemetaan kompetensi tidak ditemukan: {$path}");
        }

        $sql = preg_replace('/^\s*(USE\s+\w+|START\s+TRANSACTION|COMMIT)\s*;\s*$/mi', '', file_get_contents($path));

        DB::transaction(fn () => DB::unprepared($sql));
    }
}
