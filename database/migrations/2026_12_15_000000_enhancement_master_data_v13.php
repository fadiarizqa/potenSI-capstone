<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tambahan schema untuk Master Data v1.3 / ERD v4 (docs/diagrams/PotenSI_ERD_ClassDiagram.md bagian 1).
 * Bersifat tambahan: tabel dan kolom lama tetap, data yang ada tidak dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parameter_perhitungan', function (Blueprint $table) {
            // Default = perilaku rumus lama (porsi akademik 0,5, tag pendukung dihitung penuh),
            // supaya baris parameter lama tetap menggambarkan perhitungan yang pernah dipakai.
            $table->decimal('alpha', 3, 2)->default(0.50)->after('id_parameter');
            $table->decimal('ambang_kuat', 3, 2)->default(0.75)->after('ambang_kelayakan');
            $table->decimal('ambang_terpenuhi', 3, 2)->default(0.50)->after('ambang_kuat');
            $table->tinyInteger('pembagi_t')->default(10)->after('ambang_terpenuhi');
            $table->decimal('f_tag_pendukung', 3, 2)->default(1.00)->after('pembagi_t');
            $table->dateTime('created_at')->nullable()->useCurrent();
        });

        Schema::table('job_profile', function (Blueprint $table) {
            $table->string('kode_job_profile', 20)->nullable()->after('id_job_profile');
            $table->unique('kode_job_profile', 'uq_job_profile_kode');
        });

        Schema::table('mata_kuliah', function (Blueprint $table) {
            $table->string('kode_singkat', 20)->nullable()->after('kode_mk');
            $table->unique('kode_singkat', 'uq_mata_kuliah_kode_singkat');
        });

        Schema::table('pemetaan_kompetensi', function (Blueprint $table) {
            $table->enum('kategori', ['UTAMA', 'PENDUKUNG', 'SOFT'])->nullable()->after('kode_kompetensi');
        });

        Schema::table('kegiatan_non_akademik', function (Blueprint $table) {
            $table->enum('status_verifikasi', ['MENUNGGU', 'DIVERIFIKASI', 'DITOLAK'])->default('MENUNGGU');
            $table->boolean('relevan')->nullable();
        });

        Schema::table('kegiatan_kompetensi', function (Blueprint $table) {
            $table->enum('peran', ['UTAMA', 'PENDUKUNG'])->default('UTAMA');
            $table->boolean('disetujui')->default(true);
        });

        Schema::table('skor_kompetensi', function (Blueprint $table) {
            $table->decimal('skor', 5, 4)->change();
            $table->decimal('skor_akademik', 5, 4)->nullable();
            $table->decimal('skor_kegiatan', 5, 4)->default(0);
            $table->enum('status', ['KUAT', 'TERPENUHI', 'BELUM'])->nullable();
        });

        Schema::table('hasil_kecocokan', function (Blueprint $table) {
            $table->decimal('nilai_hard', 5, 4)->change();
            $table->decimal('nilai_soft', 5, 4)->change();
            $table->decimal('nilai_preferensi', 5, 4)->change();
            $table->boolean('layak')->default(false);
        });

        Schema::create('gap_prioritas', function (Blueprint $table) {
            $table->integer('id_profil');
            $table->integer('id_job_profile');
            $table->string('kode_kompetensi', 10);
            $table->decimal('gap', 5, 4);
            $table->tinyInteger('urutan');

            $table->primary(['id_profil', 'id_job_profile', 'kode_kompetensi']);
            $table->foreign(['id_profil', 'id_job_profile'], 'fk_gap_prioritas_hasil')
                ->references(['id_profil', 'id_job_profile'])->on('hasil_kecocokan')->cascadeOnDelete();
            $table->foreign('kode_kompetensi', 'fk_gap_prioritas_kompetensi')->references('kode_kompetensi')->on('kompetensi');
        });

        Schema::create('skor_peminatan', function (Blueprint $table) {
            $table->integer('id_profil');
            $table->string('kode_peminatan', 10);
            $table->decimal('skor', 5, 4);
            $table->decimal('rata_rata_v', 5, 4);
            $table->tinyInteger('peringkat');

            $table->primary(['id_profil', 'kode_peminatan']);
            $table->foreign('id_profil', 'fk_skor_peminatan_profil')->references('id_profil')->on('profil_talenta')->cascadeOnDelete();
            $table->foreign('kode_peminatan', 'fk_skor_peminatan_peminatan')->references('kode_peminatan')->on('peminatan');
        });

        Schema::create('lowongan_referensi', function (Blueprint $table) {
            $table->integer('id_lowongan', true);
            $table->integer('id_job_profile');
            $table->string('posisi', 200);
            $table->date('tanggal_diambil')->nullable();
            $table->string('link_sumber', 500)->nullable();
            $table->enum('jenis_sumber', ['RESMI', 'PLATFORM', 'AGREGATOR']);

            $table->foreign('id_job_profile', 'fk_lowongan_referensi_job')->references('id_job_profile')->on('job_profile');
        });

        Schema::create('lowongan_kompetensi', function (Blueprint $table) {
            $table->integer('id_lowongan');
            $table->string('kode_kompetensi', 10);
            $table->tinyInteger('nilai_sifat');

            $table->primary(['id_lowongan', 'kode_kompetensi']);
            $table->foreign('id_lowongan', 'fk_lowongan_kompetensi_lowongan')->references('id_lowongan')->on('lowongan_referensi')->cascadeOnDelete();
            $table->foreign('kode_kompetensi', 'fk_lowongan_kompetensi_kompetensi')->references('kode_kompetensi')->on('kompetensi');
        });

        // Data lama: kegiatan di pengajuan yang sudah terverifikasi dianggap disetujui seluruhnya.
        DB::table('kegiatan_non_akademik')
            ->whereIn('id_pengajuan', DB::table('pengajuan_profil')->where('status', 'TERVERIFIKASI')->select('id_pengajuan'))
            ->update(['status_verifikasi' => 'DIVERIFIKASI', 'relevan' => true]);

        // Data lama tidak menyimpan peran tag. Form resubmit selama ini menampilkan tag pertama
        // (urut kode) sebagai skill utama, jadi aturan yang sama dipakai di sini.
        $tag = DB::table('kegiatan_kompetensi')
            ->join('kompetensi', 'kompetensi.kode_kompetensi', '=', 'kegiatan_kompetensi.kode_kompetensi')
            ->orderBy('kegiatan_kompetensi.id_kegiatan')->orderBy('kegiatan_kompetensi.kode_kompetensi')
            ->get(['kegiatan_kompetensi.id_kegiatan', 'kegiatan_kompetensi.kode_kompetensi', 'kompetensi.jenis']);
        $sudah = [];
        foreach ($tag as $t) {
            $kunci = "{$t->id_kegiatan}|{$t->jenis}";
            DB::table('kegiatan_kompetensi')->where('id_kegiatan', $t->id_kegiatan)->where('kode_kompetensi', $t->kode_kompetensi)
                ->update(['peran' => isset($sudah[$kunci]) ? 'PENDUKUNG' : 'UTAMA']);
            $sudah[$kunci] = true;
        }

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            foreach ([
                'parameter_perhitungan' => [
                    'ck_param_alpha' => 'alpha BETWEEN 0 AND 1',
                    'ck_param_ambang_status' => 'ambang_terpenuhi BETWEEN 0 AND 1 AND ambang_kuat BETWEEN ambang_terpenuhi AND 1',
                    'ck_param_pembagi' => 'pembagi_t > 0',
                    'ck_param_f_tag' => 'f_tag_pendukung > 0 AND f_tag_pendukung <= 1',
                ],
                'lowongan_kompetensi' => ['ck_lowongan_sifat' => 'nilai_sifat IN (1, 2)'],
            ] as $tabel => $daftar) {
                foreach ($daftar as $nama => $kondisi) {
                    DB::statement("ALTER TABLE {$tabel} ADD CONSTRAINT {$nama} CHECK ({$kondisi})");
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lowongan_kompetensi');
        Schema::dropIfExists('lowongan_referensi');
        Schema::dropIfExists('skor_peminatan');
        Schema::dropIfExists('gap_prioritas');

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            foreach (['ck_param_alpha', 'ck_param_ambang_status', 'ck_param_pembagi', 'ck_param_f_tag'] as $nama) {
                DB::statement("ALTER TABLE parameter_perhitungan DROP CONSTRAINT {$nama}");
            }
        }

        Schema::table('hasil_kecocokan', fn (Blueprint $t) => $t->dropColumn('layak'));
        Schema::table('skor_kompetensi', fn (Blueprint $t) => $t->dropColumn(['skor_akademik', 'skor_kegiatan', 'status']));
        Schema::table('kegiatan_kompetensi', fn (Blueprint $t) => $t->dropColumn(['peran', 'disetujui']));
        Schema::table('kegiatan_non_akademik', fn (Blueprint $t) => $t->dropColumn(['status_verifikasi', 'relevan']));
        Schema::table('pemetaan_kompetensi', fn (Blueprint $t) => $t->dropColumn('kategori'));
        Schema::table('mata_kuliah', function (Blueprint $t) {
            $t->dropUnique('uq_mata_kuliah_kode_singkat');
            $t->dropColumn('kode_singkat');
        });
        Schema::table('job_profile', function (Blueprint $t) {
            $t->dropUnique('uq_job_profile_kode');
            $t->dropColumn('kode_job_profile');
        });
        Schema::table('parameter_perhitungan', fn (Blueprint $t) => $t->dropColumn(['alpha', 'ambang_kuat', 'ambang_terpenuhi', 'pembagi_t', 'f_tag_pendukung', 'created_at']));
    }
};
