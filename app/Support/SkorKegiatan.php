<?php

namespace App\Support;

use App\Models\KategoriKegiatan;
use Illuminate\Support\Collection;

class SkorKegiatan
{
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
