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

    public function homeRoute(): string
    {
        return match ($this) {
            self::Mahasiswa => 'mahasiswa.dashboard',
            self::AdminProdi => 'prodi.dashboard',
        };
    }
}
