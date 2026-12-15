<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Catatan persiapan UAT no. 2 & 3: data akademik (indeks, SKS, KHS) diverifikasi Prodi terpisah dari
 * pengajuan profil karier. Mahasiswa baru bisa mengajukan setelah data akademiknya disetujui.
 * Status memakai nilai yang sama dengan pengajuan_profil.status.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mahasiswa', function (Blueprint $table) {
            $table->string('status_akademik', 25)->default('MENUNGGU_VERIFIKASI')->after('jumlah_sks');
            $table->text('catatan_akademik')->nullable()->after('status_akademik');
            $table->dateTime('tanggal_pengajuan_akademik')->nullable()->after('catatan_akademik');
            $table->dateTime('tanggal_verifikasi_akademik')->nullable()->after('tanggal_pengajuan_akademik');
        });

        // Data lama: mahasiswa yang sudah punya pengajuan terverifikasi berarti nilainya sudah pernah dicek Prodi.
        $terverifikasi = DB::table('pengajuan_profil')
            ->where('status', 'TERVERIFIKASI')
            ->groupBy('id_user')
            ->selectRaw('id_user, max(tanggal_verifikasi) as tanggal')
            ->pluck('tanggal', 'id_user');

        foreach ($terverifikasi as $idUser => $tanggal) {
            DB::table('mahasiswa')->where('id_user', $idUser)->update([
                'status_akademik' => 'TERVERIFIKASI',
                'tanggal_pengajuan_akademik' => $tanggal,
                'tanggal_verifikasi_akademik' => $tanggal,
            ]);
        }

        DB::table('mahasiswa')->whereNull('tanggal_pengajuan_akademik')->update(['tanggal_pengajuan_akademik' => now()]);
    }

    public function down(): void
    {
        Schema::table('mahasiswa', function (Blueprint $table) {
            $table->dropColumn(['status_akademik', 'catatan_akademik', 'tanggal_pengajuan_akademik', 'tanggal_verifikasi_akademik']);
        });
    }
};
