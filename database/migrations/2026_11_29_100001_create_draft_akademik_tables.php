<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel tambahan DI LUAR ERD (keputusan 29 Nov 2026, lihat CLAUDE.md bagian 8).
 *
 * Nilai MK + KHS diisi saat registrasi, sebelum pengajuan ada, padahal di ERD
 * nilai_mata_kuliah dan dokumen wajib punya id_pengajuan. Dua tabel ini hanya
 * menyimpan "data akademik terakhir" mahasiswa. Saat pengajuan dibuat, isinya
 * DISALIN ke nilai_mata_kuliah + dokumen (KHS) pengajuan itu, jadi tabel ERD tetap utuh
 * dan setiap pengajuan punya snapshot sendiri. Perhitungan tidak membaca tabel ini.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nilai_registrasi', function (Blueprint $table) {
            $table->integer('id_user');
            $table->string('kode_mk', 15);
            $table->tinyInteger('nilai_angka')->nullable();
            $table->string('indeks', 2)->nullable();
            $table->boolean('sudah_diambil')->default(true);

            $table->primary(['id_user', 'kode_mk']);
            $table->foreign('id_user', 'fk_nilai_registrasi_mahasiswa')->references('id_user')->on('mahasiswa')->cascadeOnDelete();
            $table->foreign('kode_mk', 'fk_nilai_registrasi_mk')->references('kode_mk')->on('mata_kuliah');
        });

        Schema::create('dokumen_registrasi', function (Blueprint $table) {
            $table->integer('id_user')->primary();
            $table->string('nama_file', 255);
            $table->string('path_file', 255);
            $table->decimal('ukuran_file', 6, 2); // satuan KB, sama dengan dokumen.ukuran_file
            $table->string('tipe_file', 10);
            $table->dateTime('tanggal_unggah')->useCurrent();

            $table->foreign('id_user', 'fk_dokumen_registrasi_mahasiswa')->references('id_user')->on('mahasiswa')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumen_registrasi');
        Schema::dropIfExists('nilai_registrasi');
    }
};
