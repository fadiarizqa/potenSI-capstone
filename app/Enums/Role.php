<?php

namespace App\Enums;

enum Role: string
{
    case Mahasiswa = 'mahasiswa';
    case Prodi = 'prodi';

    public function label(): string
    {
        return match ($this) {
            self::Mahasiswa => 'Mahasiswa',
            self::Prodi => 'Admin Prodi',
        };
    }

    /**
     * Route name of the home page for this role.
     */
    public function homeRoute(): string
    {
        return match ($this) {
            self::Mahasiswa => 'mahasiswa.dashboard',
            self::Prodi => 'prodi.dashboard',
        };
    }
}
