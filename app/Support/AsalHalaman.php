<?php

namespace App\Support;

use App\Models\Mahasiswa;
use App\Models\PengajuanProfil;
use Illuminate\Http\Request;

class AsalHalaman
{
    public static function dariPengajuan(PengajuanProfil $pengajuan): array
    {
        return ['dari' => 'pengajuan', 'pengajuan' => $pengajuan->id_pengajuan];
    }

    public const DARI_PROFIL = ['dari' => 'profil'];

    public static function untukProfil(Request $request, Mahasiswa $mahasiswa): array
    {
        $pengajuan = $request->query('dari') === 'pengajuan'
            ? $mahasiswa->pengajuan()->whereKey($request->integer('pengajuan'))->first()
            : null;

        return $pengajuan
            ? ['url' => route('prodi.approval.show', $pengajuan), 'label' => "Kembali ke Pengajuan #{$pengajuan->nomor_pengajuan}", 'query' => self::dariPengajuan($pengajuan)]
            : ['url' => route('prodi.data-mahasiswa.index'), 'label' => 'Kembali ke Data Mahasiswa', 'query' => []];
    }

    public static function untukDetail(Request $request, Mahasiswa $mahasiswa, string $routeDaftar, string $namaDaftar): array
    {
        return $request->input('dari') === 'profil'
            ? ['url' => route('prodi.data-mahasiswa.show', $mahasiswa), 'label' => 'Kembali ke profil talenta', 'query' => self::DARI_PROFIL]
            : ['url' => route($routeDaftar), 'label' => "Kembali ke {$namaDaftar}", 'query' => []];
    }
}
