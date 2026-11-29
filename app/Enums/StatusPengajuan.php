<?php

namespace App\Enums;

enum StatusPengajuan: string
{
    case Menunggu = 'MENUNGGU_VERIFIKASI';
    case Terverifikasi = 'TERVERIFIKASI';
    case Ditolak = 'DITOLAK';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu Diverifikasi',
            self::Terverifikasi => 'Terverifikasi',
            self::Ditolak => 'Ditolak',
        };
    }
}
