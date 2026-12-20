<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/** Hasil UAT: fitur foto profil tidak dipakai, jadi kolom dan file fotonya dihapus. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('mahasiswa', 'foto_profil')) {
            Schema::table('mahasiswa', function (Blueprint $table) {
                $table->dropColumn('foto_profil');
            });
        }

        Storage::disk('local')->deleteDirectory('foto-profil');
    }

    public function down(): void
    {
        Schema::table('mahasiswa', function (Blueprint $table) {
            $table->string('foto_profil', 255)->nullable()->after('kelas');
        });
    }
};
