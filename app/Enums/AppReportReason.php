<?php

namespace App\Enums;

/**
 * Why a phone reported a case it received. The same codes travel in the
 * removals (tombstones) phones obey.
 */
enum AppReportReason: string
{
    case Inappropriate = 'inappropriate';
    case Spam = 'spam';
    case Scam = 'scam';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Inappropriate => 'Contenido inapropiado o violento',
            self::Spam => 'No es un caso real (spam)',
            self::Scam => 'Estafa o datos falsos',
            self::Other => 'Otro',
        };
    }
}
