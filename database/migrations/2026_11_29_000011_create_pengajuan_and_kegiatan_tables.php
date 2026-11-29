<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pengajuan profil karier yang diverifikasi Prodi.
        Schema::create('pengajuan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('nomor'); // Pengajuan #1, #2, ... per mahasiswa
            $table->foreignId('peminatan_id')->constrained('peminatan');
            $table->foreignId('job_profile_id')->constrained('job_profiles');
            $table->string('status', 20)->default('menunggu')->index();
            $table->text('catatan_prodi')->nullable();
            $table->timestamp('diverifikasi_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'nomor']);
        });

        // Data non-akademik (magang, lomba, sertifikasi, ...) dalam satu pengajuan.
        Schema::create('kegiatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_id')->constrained('pengajuan')->cascadeOnDelete();
            $table->unsignedTinyInteger('urutan')->default(0);
            $table->string('kategori', 20);
            // Tingkat/capaian untuk menentukan skor (mis. sertifikasi profesional, juara nasional).
            // Belum diisi dari form; disiapkan untuk rumus skor (lihat App\Support\SkorKegiatan).
            $table->string('tingkat', 30)->nullable();
            $table->string('nama');
            $table->string('penyelenggara');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();
            $table->foreignId('hard_skill_utama_id')->constrained('skills');
            $table->foreignId('soft_skill_utama_id')->constrained('skills');
            $table->json('hard_skill_pendukung')->nullable(); // daftar id skill, maks. 3
            $table->json('soft_skill_pendukung')->nullable();
            $table->string('bukti_path');
            $table->string('bukti_nama_file');
            $table->unsignedInteger('bukti_ukuran');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kegiatan');
        Schema::dropIfExists('pengajuan');
    }
};
