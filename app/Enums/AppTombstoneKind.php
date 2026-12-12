<?php

namespace App\Enums;

/**
 * What a removal targets on every phone: one case, every case showing a
 * photo (by the first 16 bytes of its SHA-256, hex) or everything a key signed.
 */
enum AppTombstoneKind: string
{
    case CaseId = 'c';
    case Photo = 'p';
    case Author = 'a';

    public function label(): string
    {
        return match ($this) {
            self::CaseId => 'Este caso',
            self::Photo => 'Esta foto, en todas sus copias',
            self::Author => 'Todo lo de esta clave',
        };
    }
}
