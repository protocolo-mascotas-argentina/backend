<?php

namespace App\Utils\Enums;

enum MeetupModality: string
{
    case Virtual = 'virtual';
    case InPerson = 'in_person';
    case Hybrid = 'hybrid';

    public function label(): string
    {
        return match ($this) {
            self::Virtual => 'Virtual',
            self::InPerson => 'Presencial',
            self::Hybrid => 'Híbrida',
        };
    }

    public function emoji(): string
    {
        return match ($this) {
            self::Virtual => '💻',
            self::InPerson => '📍',
            self::Hybrid => '🔀',
        };
    }

    public function hasVenue(): bool
    {
        return $this !== self::Virtual;
    }

    public function isOnline(): bool
    {
        return $this !== self::InPerson;
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
