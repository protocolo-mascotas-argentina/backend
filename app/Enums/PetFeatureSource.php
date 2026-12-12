<?php

namespace App\Enums;

/**
 * What a distinctive feature was read from.
 */
enum PetFeatureSource: string
{
    case Photo = 'foto';
    case Text = 'texto';
    case Moderator = 'equipo';

    public function label(): string
    {
        return match ($this) {
            self::Photo => 'Foto',
            self::Text => 'Descripción',
            self::Moderator => 'Equipo',
        };
    }

    /**
     * Rows the extractor writes and may replace on the next run.
     */
    public function isExtracted(): bool
    {
        return $this !== self::Moderator;
    }
}
