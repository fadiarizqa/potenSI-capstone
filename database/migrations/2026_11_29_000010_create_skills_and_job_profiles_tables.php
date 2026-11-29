<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Daftar hard skill & soft skill yang dipilih per kegiatan non-akademik.
        Schema::create('skills', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 10)->index(); // hard | soft
            $table->string('nama');
            $table->unsignedTinyInteger('urutan')->default(0);
            $table->timestamps();

            $table->unique(['jenis', 'nama']);
        });

        // "Gambaran Job Profile yang Dituju", tergantung peminatan.
        Schema::create('job_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('peminatan_id')->constrained('peminatan')->cascadeOnDelete();
            $table->string('nama');
            $table->unsignedTinyInteger('urutan')->default(0);
            $table->timestamps();

            $table->unique(['peminatan_id', 'nama']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_profiles');
        Schema::dropIfExists('skills');
    }
};
