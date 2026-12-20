<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PemetaanKompetensiSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(fn () => MasterDataV13Seeder::isiPemetaan());
    }
}
