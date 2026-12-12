<?php

namespace App\Enums;

enum CalcoAdhesive: string
{
    case Permanent = 'permanent';
    case Removable = 'removable';

    public function label(): string
    {
        return match ($this) {
            self::Permanent => 'Permanente',
            self::Removable => 'Removible',
        };
    }
}
