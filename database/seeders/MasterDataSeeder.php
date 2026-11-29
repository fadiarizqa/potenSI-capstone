<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Master data dari database/master_data_potensi.sql (sumber satu-satunya):
 * peminatan, job profile, mata kuliah, kompetensi, F & w, kategori kegiatan + rubrik, parameter.
 *
 * File SQL itu mengosongkan tabel master dulu, jadi seeder ini menolak berjalan kalau
 * sudah ada profil talenta (parameter_perhitungan sedang dirujuk). Pakai
 * `php artisan migrate:fresh --seed` untuk mengulang dari awal.
 */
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

        // Nama database diatur dari .env, jadi baris "USE potensi;" diabaikan.
        $sql = preg_replace('/^\s*USE\s+\w+\s*;\s*$/mi', '', file_get_contents($path));

        DB::unprepared($sql);
    }
}
