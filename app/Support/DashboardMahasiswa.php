<?php

namespace App\Support;

use App\Enums\StatusPengajuan;
use App\Models\Kegiatan;
use App\Models\Pengajuan;
use App\Models\Skill;
use App\Models\User;

/**
 * Data Dashboard Mahasiswa dari data asli.
 *
 * - Profil talenta = pengajuan TERVERIFIKASI terbaru ("profil aktif").
 * - Skor skill dihitung dari kegiatan di profil aktif lewat App\Support\SkorKegiatan.
 * - Status data ajuan = jumlah kegiatan di semua pengajuan, dikelompokkan per status pengajuannya.
 *
 * Belum dihitung (null) karena butuh target skill per job profile + rumus kecocokan:
 * persentase kecocokan, kompetensi terpenuhi, peringkat job role, gap kompetensi.
 * Lihat kecocokan() di bawah — isi di sana kalau rumusnya sudah ditetapkan.
 */
class DashboardMahasiswa
{
    /** Jumlah sumbu radar. */
    private const SUMBU_RADAR = 6;

    /**
     * @return array<string, mixed>
     */
    public static function untuk(User $user): array
    {
        $profil = $user->pengajuan()
            ->where('status', StatusPengajuan::Terverifikasi)
            ->with(['peminatan', 'jobProfile', 'kegiatan'])
            ->first();

        $terakhir = $user->pengajuan()->with(['peminatan', 'jobProfile'])->first();

        return [
            'profil' => $profil,
            'pengajuanTerakhir' => $terakhir,
            'statusAjuan' => self::statusAjuan($user),
            'hardSkill' => self::radar($profil, Skill::HARD),
            'softSkill' => self::radar($profil, Skill::SOFT),
            'kecocokan' => self::kecocokan($profil),
        ];
    }

    /**
     * @return array{terverifikasi: int, menunggu: int, ditolak: int}
     */
    private static function statusAjuan(User $user): array
    {
        $jumlah = Kegiatan::query()
            ->join('pengajuan', 'pengajuan.id', '=', 'kegiatan.pengajuan_id')
            ->where('pengajuan.user_id', $user->id)
            ->selectRaw('pengajuan.status, count(*) as total')
            ->groupBy('pengajuan.status')
            ->pluck('total', 'status');

        return [
            'terverifikasi' => (int) ($jumlah['terverifikasi'] ?? 0),
            'menunggu' => (int) ($jumlah['menunggu'] ?? 0),
            'ditolak' => (int) ($jumlah['ditolak'] ?? 0),
        ];
    }

    /**
     * Sumbu radar = skill dengan skor tertinggi; kalau kurang dari 6, dilengkapi skill lain (skor 0)
     * supaya bentuk radar tetap terbaca. Nilai diskalakan ke 0–5 relatif terhadap skor tertinggi (min. 10).
     *
     * @return array{label: list<string>, profil: list<float>, jumlahTerbukti: int}
     */
    private static function radar(?Pengajuan $profil, string $jenis): array
    {
        $skor = $profil ? SkorKegiatan::skorPerSkill($profil->kegiatan, $jenis) : [];
        $semua = Skill::jenis($jenis)->get(['id', 'nama'])->keyBy('id');

        $ids = array_keys($skor);
        foreach ($semua->keys() as $id) {
            if (count($ids) >= self::SUMBU_RADAR) {
                break;
            }
            if (! in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }
        $ids = array_slice($ids, 0, self::SUMBU_RADAR);
        // Skala radar: skor tertinggi mahasiswa (minimal 10 = batas magang) dijadikan nilai 5,
        // supaya bentuknya terbaca. Batas teoretis (skorMaksPerSkill = 30) membuat radar terlalu kecil.
        $maks = max(10, max($skor ?: [0]));

        return [
            'label' => array_map(fn ($id) => self::ringkasNama($semua[$id]->nama), $ids),
            'profil' => array_map(fn ($id) => round(($skor[$id] ?? 0) / $maks * 5, 2), $ids),
            'jumlahTerbukti' => count($skor),
        ];
    }

    /**
     * TODO (rumus kecocokan): bandingkan skor skill mahasiswa dengan target skill tiap job profile.
     * Kembalikan null selama targetnya belum ada, supaya dashboard menampilkan "menunggu rumus".
     *
     * Bentuk yang diharapkan view kalau sudah dihitung:
     * [
     *   'persen' => 82,                                   // kecocokan dengan job profile tujuan
     *   'kompetensi' => ['terpenuhi' => 9, 'total' => 14],
     *   'peringkat' => ['Software Engineer' => 82, ...],  // terurut tertinggi
     *   'gap' => [['skill' => '...', 'kamu' => 2, 'target' => 4], ...],
     * ]
     *
     * @return array<string, mixed>|null
     */
    private static function kecocokan(?Pengajuan $profil): ?array
    {
        return null;
    }

    /** "Keamanan siber & kontrol keamanan (arsitektur …)" → "Keamanan siber & kontrol keamanan" (label radar lebih ringkas). */
    private static function ringkasNama(string $nama): string
    {
        return trim(preg_replace('/\s*\(.*\)$/', '', $nama));
    }
}
