<?php

namespace App\Enums;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;

/**
 * The three kinds of pet post the platform publishes. Each lives in its own
 * table with its own date column, which is the single fact callers used to
 * re-derive by hand every time they had to sort, filter or label a mixed list.
 *
 * - {@see self::Lost}: a family is looking for their pet.
 * - {@see self::Found}: someone is holding a pet and looking for its family.
 * - {@see self::Seen}: a pet was sighted but not retained.
 */
enum PetPostKind: string
{
    case Lost = 'lost';
    case Found = 'found';
    case Seen = 'seen';

    /**
     * The column carrying the date the event happened: when the pet went
     * missing, was picked up, or was spotted.
     */
    public function dateColumn(): string
    {
        return match ($this) {
            self::Lost => 'lost_at',
            self::Found => 'found_at',
            self::Seen => 'seen_at',
        };
    }

    /**
     * @return class-string<LostPet|FoundPet|SeenPet>
     */
    public function modelClass(): string
    {
        return match ($this) {
            self::Lost => LostPet::class,
            self::Found => FoundPet::class,
            self::Seen => SeenPet::class,
        };
    }

    /**
     * The kinds a case of this kind is searched against: a lost pet among
     * what was found or seen, anything found or seen among what was lost.
     *
     * @return list<self>
     */
    public function counterparts(): array
    {
        return $this === self::Lost ? [self::Found, self::Seen] : [self::Lost];
    }

    public function label(): string
    {
        return match ($this) {
            self::Lost => 'Perdidos',
            self::Found => 'Encontrados',
            self::Seen => 'Avistados',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
