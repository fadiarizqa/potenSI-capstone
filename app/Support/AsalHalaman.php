<?php

namespace App\Support;

use App\Models\Mahasiswa;
use App\Models\PengajuanProfil;
use Illuminate\Http\Request;

/**
 * Revisi C: tombol "Kembali" di halaman Prodi kembali ke halaman asal, bukan selalu ke daftar menu.
 * Asal dibawa lewat query string (?dari=...) karena halaman ini juga berpindah tab lewat link biasa.
 */
class AsalHalaman
{
    /** Parameter untuk membuka profil talenta dari detail pengajuan. */
    public static function dariPengajuan(PengajuanProfil $pengajuan): array
    {
        return ['dari' => 'pengajuan', 'pengajuan' => $pengajuan->id_pengajuan];
    }

    /** Parameter untuk membuka detail pengajuan / data akademik dari profil talenta. */
    public const DARI_PROFIL = ['dari' => 'profil'];

    /**
     * Kembali dari profil talenta: ke detail pengajuan bila dibuka dari sana, selain itu ke Data Mahasiswa.
     *
     * @return array{url: string, label: string, query: array<string, mixed>}
     */
    public static function untukProfil(Request $request, Mahasiswa $mahasiswa): array
    {
        $pengajuan = $request->query('dari') === 'pengajuan'
            ? $mahasiswa->pengajuan()->whereKey($request->integer('pengajuan'))->first()
            : null;

        return $pengajuan
            ? ['url' => route('prodi.approval.show', $pengajuan), 'label' => "Kembali ke Pengajuan #{$pengajuan->nomor_pengajuan}", 'query' => self::dariPengajuan($pengajuan)]
            : ['url' => route('prodi.data-mahasiswa.index'), 'label' => 'Kembali ke Data Mahasiswa', 'query' => []];
    }

    /**
     * Kembali dari detail pengajuan / data akademik: ke profil talenta bila dibuka dari sana, selain itu ke daftar menu.
     *
     * @return array{url: string, label: string, query: array<string, mixed>}
     */
    public static function untukDetail(Request $request, Mahasiswa $mahasiswa, string $routeDaftar, string $namaDaftar): array
    {
        return $request->input('dari') === 'profil'
            ? ['url' => route('prodi.data-mahasiswa.show', $mahasiswa), 'label' => 'Kembali ke profil talenta', 'query' => self::DARI_PROFIL]
            : ['url' => route($routeDaftar), 'label' => "Kembali ke {$namaDaftar}", 'query' => []];
    }
}
