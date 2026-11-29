<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Tambahan master data: pemetaan mata kuliah -> kompetensi
 * (database/update_pemetaan_kompetensi.sql, 119 baris untuk 20 MK).
 *
 * Untuk database yang SUDAH berisi data. Hanya mengisi ulang tabel pemetaan_kompetensi;
 * tabel lain dan data transaksi tidak disentuh, dan aman dijalankan lebih dari sekali:
 *   php artisan db:seed --class=PemetaanKompetensiSeeder
 *
 * Profil talenta yang sudah terhitung tidak dihitung ulang. Pemetaan baru berlaku untuk
 * verifikasi berikutnya.
 */
class PemetaanKompetensiSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('update_pemetaan_kompetensi.sql');
        if (! is_file($path)) {
            throw new RuntimeException("File pemetaan kompetensi tidak ditemukan: {$path}");
        }

        // Nama database diatur dari .env, jadi baris "USE potensi;" diabaikan. START TRANSACTION
        // dan COMMIT diganti DB::transaction(): di MySQL, START TRANSACTION diam-diam meng-commit
        // transaksi yang sedang berjalan (misalnya transaksi tes RefreshDatabase).
        $sql = preg_replace('/^\s*(USE\s+\w+|START\s+TRANSACTION|COMMIT)\s*;\s*$/mi', '', file_get_contents($path));

        DB::transaction(fn () => DB::unprepared($sql));
    }
}
