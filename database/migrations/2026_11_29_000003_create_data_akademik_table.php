<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ringkasan akademik mahasiswa yang diisi saat registrasi langkah 2.
        Schema::create('data_akademik', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('ipk', 3, 2);
            $table->unsignedSmallInteger('sks_diambil');
            $table->string('khs_path');
            $table->string('khs_nama_file');
            $table->unsignedInteger('khs_ukuran');
            $table->timestamps();
        });

        Schema::create('nilai_mata_kuliah', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('mata_kuliah_id')->constrained('mata_kuliah')->cascadeOnDelete();
            $table->unsignedTinyInteger('nilai');
            $table->timestamps();

            $table->unique(['user_id', 'mata_kuliah_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nilai_mata_kuliah');
        Schema::dropIfExists('data_akademik');
    }
};
