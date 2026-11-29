<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Siapa admin Prodi yang memverifikasi / menolak (jejak audit).
        Schema::table('pengajuan', function (Blueprint $table) {
            $table->foreignId('diverifikasi_oleh')->nullable()->after('diverifikasi_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pengajuan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('diverifikasi_oleh');
        });
    }
};
