<?php

namespace App\Support;

/**
 * Revisi M9: nomor telepon disimpan seragam dalam format 08xxxxxxxxxx.
 * Spasi, tanda hubung, titik, dan kurung diabaikan; awalan +62 / 62 diubah menjadi 0.
 */
class NomorTelepon
{
    public static function normalisasi(?string $nomor): ?string
    {
        if ($nomor === null || trim($nomor) === '') {
            return $nomor;
        }

        $angka = preg_replace('/[\s\-.()]/', '', trim($nomor));

        return match (true) {
            str_starts_with($angka, '+62') => '0'.substr($angka, 3),
            str_starts_with($angka, '62') => '0'.substr($angka, 2),
            str_starts_with($angka, '8') => '0'.$angka,
            default => $angka,
        };
    }
}
