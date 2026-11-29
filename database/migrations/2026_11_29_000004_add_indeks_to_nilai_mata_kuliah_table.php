<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Indeks (A, AB, B, ...) diisi manual oleh mahasiswa, lalu dicek Prodi lewat KHS.
        Schema::table('nilai_mata_kuliah', function (Blueprint $table) {
            $table->string('indeks', 2)->after('nilai');
        });
    }

    public function down(): void
    {
        Schema::table('nilai_mata_kuliah', function (Blueprint $table) {
            $table->dropColumn('indeks');
        });
    }
};
