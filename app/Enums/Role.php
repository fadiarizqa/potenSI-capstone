<?php

namespace App\Enums;

enum Role: string
{
    case Mahasiswa = 'MAHASISWA';
    case AdminProdi = 'ADMIN_PRODI';

    public function label(): string
    {
        return match ($this) {
            self::Mahasiswa => 'Mahasiswa',
            self::AdminProdi => 'Admin Prodi',
        };
    }

    /** Nama route halaman utama untuk role ini. */
    public function homeRoute(): string
    {
        return match ($this) {
            self::Mahasiswa => 'mahasiswa.dashboard',
            self::AdminProdi => 'prodi.dashboard',
        };
    }
}
