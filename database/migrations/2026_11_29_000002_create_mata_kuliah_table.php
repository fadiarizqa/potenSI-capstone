<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mata_kuliah', function (Blueprint $table) {
            $table->id();
            $table->foreignId('peminatan_id')->constrained('peminatan')->cascadeOnDelete();
            $table->string('kode', 20);
            $table->string('nama');
            $table->unsignedTinyInteger('sks')->default(3);
            $table->unsignedTinyInteger('semester');
            $table->unsignedTinyInteger('urutan')->default(0);
            $table->timestamps();

            $table->unique(['peminatan_id', 'kode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mata_kuliah');
    }
};
