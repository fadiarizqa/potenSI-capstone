<?php

namespace App\Enums;

enum JenisKompetensi: string
{
    case HardSkill = 'HARD_SKILL';
    case SoftSkill = 'SOFT_SKILL';

    public function label(): string
    {
        return match ($this) {
            self::HardSkill => 'Hard skill',
            self::SoftSkill => 'Soft skill',
        };
    }
}
