<?php

namespace App\Enums;

/**
 * Kategori kegiatan non-akademik + tabel pembobotannya.
 *
 * | Kategori            | Skor maks. per kegiatan | Batas per kompetensi |
 * |---------------------|-------------------------|----------------------|
 * | Magang              | 5                       | 10                   |
 * | Sertifikasi         | 4                       | 8                    |
 * | Lomba               | 3                       | 6                    |
 * | Pelatihan/Bootcamp  | 2                       | 4                    |
 * | Seminar/Webinar     | 1                       | 2                    |
 *
 * Rincian skor per tingkat (mis. magang ≥ 3 bulan & relevan = 5) dihitung di
 * App\Support\SkorKegiatan.
 */
enum KategoriKegiatan: string
{
    case Magang = 'magang';
    case Sertifikasi = 'sertifikasi';
    case Lomba = 'lomba';
    case Pelatihan = 'pelatihan';
    case Seminar = 'seminar';

    public function label(): string
    {
        return match ($this) {
            self::Magang => 'Magang',
            self::Sertifikasi => 'Sertifikasi',
            self::Lomba => 'Lomba',
            self::Pelatihan => 'Pelatihan/Bootcamp',
            self::Seminar => 'Seminar/Webinar',
        };
    }

    /** Skor maksimal yang bisa didapat satu kegiatan. */
    public function skorMaksPerKegiatan(): int
    {
        return match ($this) {
            self::Magang => 5,
            self::Sertifikasi => 4,
            self::Lomba => 3,
            self::Pelatihan => 2,
            self::Seminar => 1,
        };
    }

    /** Total skor maksimal kategori ini untuk satu kompetensi (skill). */
    public function batasPerKompetensi(): int
    {
        return match ($this) {
            self::Magang => 10,
            self::Sertifikasi => 8,
            self::Lomba => 6,
            self::Pelatihan => 4,
            self::Seminar => 2,
        };
    }
}
