<?php

namespace App\Support;

use App\Models\KategoriKegiatan;
use Illuminate\Support\Collection;

/**
 * Ringkasan skor kegiatan per kategori untuk tabel "Perhitungan Bobot Skor yang Didapatkan"
 * di form Profil Karier: Σ skor rubrik kegiatan kategori itu, dibatasi batas_per_kompetensi.
 *
 * Ini hanya pratinjau di form. Skor kompetensi yang sebenarnya (N_k, per kompetensi)
 * dihitung back end di App\Support\Perhitungan::skorKegiatan() saat pengajuan diverifikasi.
 * Hitungan live di resources/js/app.js memakai data-* dari tabel yang sama (tanpa angka hardcode).
 */
class SkorKegiatan
{
    /**
     * @param  Collection<int, KategoriKegiatan>  $kategori
     * @param  iterable<array{kategori?: string, skor?: int|string}>  $daftarKegiatan
     * @return array<string, array{label: string, skor: int, maks: int}>
     */
    public static function ringkasanPerKategori(Collection $kategori, iterable $daftarKegiatan): array
    {
        $hasil = [];
        foreach ($kategori as $k) {
            $hasil[$k->kode_kategori] = ['label' => $k->nama_kategori, 'skor' => 0, 'maks' => $k->batas_per_kompetensi];
        }

        foreach ($daftarKegiatan as $kegiatan) {
            $kode = $kegiatan['kategori'] ?? null;
            if (isset($hasil[$kode]) && is_numeric($kegiatan['skor'] ?? null)) {
                $hasil[$kode]['skor'] += (int) $kegiatan['skor'];
            }
        }

        foreach ($hasil as &$baris) {
            $baris['skor'] = min($baris['skor'], $baris['maks']);
        }

        return $hasil;
    }
}
