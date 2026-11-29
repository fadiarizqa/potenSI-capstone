<?php

namespace App\Support;

use Carbon\CarbonInterface;

class Semester
{
    /**
     * Semester berjalan mahasiswa berdasarkan angkatan.
     * Semester ganjil dimulai bulan Agustus, genap bulan Februari.
     *
     * Contoh: angkatan 2024 pada November 2026 -> semester 5.
     */
    public static function berjalan(int $angkatan, ?CarbonInterface $tanggal = null): int
    {
        $tanggal ??= now();
        $bulanMulaiGanjil = (int) config('potensi.bulan_mulai_semester_ganjil');

        // Tahun ajaran dimulai di bulan Agustus, jadi Jan–Jul masih ikut tahun ajaran sebelumnya.
        $tahunAjaran = $tanggal->month >= $bulanMulaiGanjil ? $tanggal->year : $tanggal->year - 1;
        $semesterGanjil = $tanggal->month >= $bulanMulaiGanjil || $tanggal->month < 2;

        $semester = ($tahunAjaran - $angkatan) * 2 + ($semesterGanjil ? 1 : 2);

        return max(1, $semester);
    }
}
