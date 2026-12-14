<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Mengisi ulang pemetaan_kompetensi (131 baris, Master Data v1.3 bagian 7). Aman diulang.
 * database/update_pemetaan_kompetensi.sql adalah versi lama (119 baris) dan tidak dipakai lagi.
 */
class PemetaanKompetensiSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(fn () => MasterDataV13Seeder::isiPemetaan());
    }
}
