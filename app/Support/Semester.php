<?php

namespace App\Support;

use Carbon\CarbonInterface;

class Semester
{
    public static function berjalan(int $angkatan, ?CarbonInterface $tanggal = null): int
    {
        $tanggal ??= now();
        $bulanMulaiGanjil = (int) config('potensi.bulan_mulai_semester_ganjil');

        $tahunAjaran = $tanggal->month >= $bulanMulaiGanjil ? $tanggal->year : $tanggal->year - 1;
        $semesterGanjil = $tanggal->month >= $bulanMulaiGanjil || $tanggal->month < 2;

        $semester = ($tahunAjaran - $angkatan) * 2 + ($semesterGanjil ? 1 : 2);

        return max(1, $semester);
    }
}
