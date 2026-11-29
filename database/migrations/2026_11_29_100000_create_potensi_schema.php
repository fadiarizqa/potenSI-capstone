<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Seluruh tabel domain PotenSI, sama persis dengan database/schema_potensi.sql
 * (acuan utama database). Tabel users ada di migration 0001_01_01_000000.
 * Kalau schema_potensi.sql berubah, ubah migration ini juga.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mahasiswa', function (Blueprint $table) {
            $table->integer('id_user')->primary();
            $table->string('nim', 15);
            $table->string('nama_lengkap', 100);
            $table->string('email', 100);
            $table->string('no_telepon', 20)->nullable();
            $table->smallInteger('angkatan')->nullable();
            $table->string('kelas', 20)->nullable();
            $table->decimal('ipk', 3, 2)->nullable();
            $table->smallInteger('jumlah_sks')->nullable();

            $table->unique('nim', 'uq_mahasiswa_nim');
            $table->unique('email', 'uq_mahasiswa_email');
            $table->foreign('id_user', 'fk_mahasiswa_users')->references('id_user')->on('users')->cascadeOnDelete();
        });

        /* ---------- Master data ---------- */

        Schema::create('peminatan', function (Blueprint $table) {
            $table->string('kode_peminatan', 10)->primary();
            $table->string('nama_peminatan', 100);
        });

        Schema::create('job_profile', function (Blueprint $table) {
            $table->integer('id_job_profile', true);
            $table->string('kode_peminatan', 10);
            $table->string('nama_job_profile', 100);
            $table->text('deskripsi')->nullable();

            $table->unique(['kode_peminatan', 'nama_job_profile'], 'uq_job_profile_nama');
            $table->foreign('kode_peminatan', 'fk_job_profile_peminatan')->references('kode_peminatan')->on('peminatan');
        });

        Schema::create('mata_kuliah', function (Blueprint $table) {
            $table->string('kode_mk', 15)->primary();
            $table->string('kode_peminatan', 10);
            $table->string('nama_mk', 100);
            $table->tinyInteger('sks')->nullable();
            $table->tinyInteger('semester')->nullable();

            $table->foreign('kode_peminatan', 'fk_mata_kuliah_peminatan')->references('kode_peminatan')->on('peminatan');
        });

        Schema::create('kompetensi', function (Blueprint $table) {
            $table->string('kode_kompetensi', 10)->primary();
            $table->string('nama_kompetensi', 150);
            $table->enum('jenis', ['HARD_SKILL', 'SOFT_SKILL']);
        });

        Schema::create('pemetaan_kompetensi', function (Blueprint $table) {
            $table->string('kode_mk', 15);
            $table->string('kode_kompetensi', 10);
            $table->decimal('bobot', 5, 4);

            $table->primary(['kode_mk', 'kode_kompetensi']);
            $table->foreign('kode_mk', 'fk_pemetaan_mk')->references('kode_mk')->on('mata_kuliah');
            $table->foreign('kode_kompetensi', 'fk_pemetaan_kompetensi')->references('kode_kompetensi')->on('kompetensi');
        });

        Schema::create('job_role_kompetensi', function (Blueprint $table) {
            $table->integer('id_job_profile');
            $table->string('kode_kompetensi', 10);
            $table->smallInteger('frekuensi');
            $table->decimal('bobot', 5, 4);

            $table->primary(['id_job_profile', 'kode_kompetensi']);
            $table->foreign('id_job_profile', 'fk_jrk_job')->references('id_job_profile')->on('job_profile');
            $table->foreign('kode_kompetensi', 'fk_jrk_kompetensi')->references('kode_kompetensi')->on('kompetensi');
        });

        Schema::create('kategori_kegiatan', function (Blueprint $table) {
            $table->string('kode_kategori', 10)->primary();
            $table->string('nama_kategori', 50);
            $table->string('cakupan', 150)->nullable();
            $table->tinyInteger('urutan');
            $table->tinyInteger('skor_maks');
            $table->tinyInteger('batas_per_kompetensi');

            $table->unique('urutan', 'uq_kategori_urutan');
        });

        Schema::create('kategori_kegiatan_skor', function (Blueprint $table) {
            $table->string('kode_kategori', 10);
            $table->tinyInteger('skor');
            $table->string('kriteria', 100);

            $table->primary(['kode_kategori', 'skor']);
            $table->foreign('kode_kategori', 'fk_rubrik_kategori')->references('kode_kategori')->on('kategori_kegiatan');
        });

        Schema::create('parameter_perhitungan', function (Blueprint $table) {
            $table->integer('id_parameter', true);
            $table->decimal('beta', 3, 2);
            $table->decimal('ambang_kelayakan', 3, 2);
            $table->boolean('is_active')->default(false);
            $table->string('keterangan', 255)->nullable();
        });

        /* ---------- Pengajuan profil ---------- */

        Schema::create('pengajuan_profil', function (Blueprint $table) {
            $table->integer('id_pengajuan', true);
            $table->integer('id_user');
            $table->smallInteger('nomor_pengajuan');
            $table->string('kode_peminatan', 10);
            $table->integer('id_job_profile');
            $table->dateTime('tanggal_pengajuan')->useCurrent();
            $table->enum('status', ['MENUNGGU_VERIFIKASI', 'TERVERIFIKASI', 'DITOLAK'])->default('MENUNGGU_VERIFIKASI');
            $table->text('catatan_prodi')->nullable();
            $table->dateTime('tanggal_verifikasi')->nullable();

            $table->unique(['id_user', 'nomor_pengajuan'], 'uq_pengajuan_nomor');
            $table->foreign('id_user', 'fk_pengajuan_mahasiswa')->references('id_user')->on('mahasiswa');
            $table->foreign('kode_peminatan', 'fk_pengajuan_peminatan')->references('kode_peminatan')->on('peminatan');
            $table->foreign('id_job_profile', 'fk_pengajuan_job')->references('id_job_profile')->on('job_profile');
        });

        Schema::create('nilai_mata_kuliah', function (Blueprint $table) {
            $table->integer('id_pengajuan');
            $table->string('kode_mk', 15);
            $table->tinyInteger('nilai_angka')->nullable();
            $table->string('indeks', 2)->nullable();
            $table->boolean('sudah_diambil')->default(true);

            $table->primary(['id_pengajuan', 'kode_mk']);
            $table->foreign('id_pengajuan', 'fk_nilai_pengajuan')->references('id_pengajuan')->on('pengajuan_profil')->cascadeOnDelete();
            $table->foreign('kode_mk', 'fk_nilai_mk')->references('kode_mk')->on('mata_kuliah');
        });

        Schema::create('kegiatan_non_akademik', function (Blueprint $table) {
            $table->integer('id_kegiatan', true);
            $table->integer('id_pengajuan');
            $table->string('kode_kategori', 10);
            $table->tinyInteger('skor');
            $table->string('nama_kegiatan', 100);
            $table->string('penyelenggara', 100)->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();

            $table->foreign('id_pengajuan', 'fk_kegiatan_pengajuan')->references('id_pengajuan')->on('pengajuan_profil')->cascadeOnDelete();
            $table->foreign('kode_kategori', 'fk_kegiatan_kategori')->references('kode_kategori')->on('kategori_kegiatan');
            $table->foreign(['kode_kategori', 'skor'], 'fk_kegiatan_rubrik')->references(['kode_kategori', 'skor'])->on('kategori_kegiatan_skor');
        });

        Schema::create('kegiatan_kompetensi', function (Blueprint $table) {
            $table->integer('id_kegiatan');
            $table->string('kode_kompetensi', 10);

            $table->primary(['id_kegiatan', 'kode_kompetensi']);
            $table->foreign('id_kegiatan', 'fk_kk_kegiatan')->references('id_kegiatan')->on('kegiatan_non_akademik')->cascadeOnDelete();
            $table->foreign('kode_kompetensi', 'fk_kk_kompetensi')->references('kode_kompetensi')->on('kompetensi');
        });

        Schema::create('dokumen', function (Blueprint $table) {
            $table->integer('id_dokumen', true);
            $table->integer('id_pengajuan');
            $table->integer('id_kegiatan')->nullable();
            $table->enum('jenis_dokumen', ['KHS', 'BUKTI_KEGIATAN']);
            $table->string('nama_file', 255);
            $table->string('path_file', 255);
            $table->decimal('ukuran_file', 6, 2); // satuan KB
            $table->string('tipe_file', 10);
            $table->dateTime('tanggal_unggah')->useCurrent();

            $table->unique('id_kegiatan', 'uq_dokumen_kegiatan');
            $table->foreign('id_pengajuan', 'fk_dokumen_pengajuan')->references('id_pengajuan')->on('pengajuan_profil')->cascadeOnDelete();
            $table->foreign('id_kegiatan', 'fk_dokumen_kegiatan')->references('id_kegiatan')->on('kegiatan_non_akademik')->cascadeOnDelete();
        });

        /* ---------- Hasil perhitungan ---------- */

        Schema::create('profil_talenta', function (Blueprint $table) {
            $table->integer('id_profil', true);
            $table->integer('id_pengajuan');
            $table->integer('id_parameter');
            $table->dateTime('created_at')->useCurrent();

            $table->unique('id_pengajuan', 'uq_profil_pengajuan');
            $table->foreign('id_pengajuan', 'fk_profil_pengajuan')->references('id_pengajuan')->on('pengajuan_profil')->cascadeOnDelete();
            $table->foreign('id_parameter', 'fk_profil_parameter')->references('id_parameter')->on('parameter_perhitungan');
        });

        Schema::create('skor_kompetensi', function (Blueprint $table) {
            $table->integer('id_profil');
            $table->string('kode_kompetensi', 10);
            $table->decimal('skor', 4, 3);

            $table->primary(['id_profil', 'kode_kompetensi']);
            $table->foreign('id_profil', 'fk_skor_profil')->references('id_profil')->on('profil_talenta')->cascadeOnDelete();
            $table->foreign('kode_kompetensi', 'fk_skor_kompetensi')->references('kode_kompetensi')->on('kompetensi');
        });

        Schema::create('hasil_kecocokan', function (Blueprint $table) {
            $table->integer('id_profil');
            $table->integer('id_job_profile');
            $table->decimal('nilai_hard', 4, 3);
            $table->decimal('nilai_soft', 4, 3);
            $table->decimal('nilai_preferensi', 4, 3);
            $table->tinyInteger('peringkat');
            $table->tinyInteger('kompetensi_terpenuhi');
            $table->tinyInteger('total_kompetensi');

            $table->primary(['id_profil', 'id_job_profile']);
            $table->unique(['id_profil', 'peringkat'], 'uq_hasil_peringkat');
            $table->foreign('id_profil', 'fk_hasil_profil')->references('id_profil')->on('profil_talenta')->cascadeOnDelete();
            $table->foreign('id_job_profile', 'fk_hasil_job')->references('id_job_profile')->on('job_profile');
        });

        $this->checkConstraints();
    }

    /** CHECK constraint dari schema_potensi.sql (MySQL 8 / MariaDB 10.2+). */
    private function checkConstraints(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        $checks = [
            'mahasiswa' => ['ck_mahasiswa_ipk' => 'ipk IS NULL OR ipk BETWEEN 0 AND 4'],
            'pemetaan_kompetensi' => ['ck_pemetaan_bobot' => 'bobot > 0 AND bobot <= 1'],
            'job_role_kompetensi' => ['ck_jrk_frekuensi' => 'frekuensi > 0', 'ck_jrk_bobot' => 'bobot > 0 AND bobot <= 1'],
            'parameter_perhitungan' => ['ck_param_beta' => 'beta BETWEEN 0 AND 1', 'ck_param_ambang' => 'ambang_kelayakan BETWEEN 0 AND 1'],
            'nilai_mata_kuliah' => ['ck_nilai_angka' => 'nilai_angka IS NULL OR nilai_angka BETWEEN 0 AND 100'],
            'kegiatan_non_akademik' => ['ck_kegiatan_tanggal' => 'tanggal_selesai IS NULL OR tanggal_mulai IS NULL OR tanggal_selesai >= tanggal_mulai'],
            'skor_kompetensi' => ['ck_skor_range' => 'skor BETWEEN 0 AND 1'],
        ];

        foreach ($checks as $tabel => $daftar) {
            foreach ($daftar as $nama => $kondisi) {
                DB::statement("ALTER TABLE {$tabel} ADD CONSTRAINT {$nama} CHECK ({$kondisi})");
            }
        }
    }

    public function down(): void
    {
        foreach ([
            'hasil_kecocokan', 'skor_kompetensi', 'profil_talenta', 'dokumen', 'kegiatan_kompetensi',
            'kegiatan_non_akademik', 'nilai_mata_kuliah', 'pengajuan_profil', 'parameter_perhitungan',
            'kategori_kegiatan_skor', 'kategori_kegiatan', 'job_role_kompetensi', 'pemetaan_kompetensi',
            'kompetensi', 'mata_kuliah', 'job_profile', 'peminatan', 'mahasiswa',
        ] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
