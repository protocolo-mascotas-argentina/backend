<?php

namespace App\Utils\Enums;

enum Species: string
{
    case DOG = 'D';
    case CAT = 'C';
    case ANY = 'A';

    public function label(): string
    {
        return match ($this) {
            self::DOG => 'Perro',
            self::CAT => 'Gato',
            self::ANY => 'Cualquiera',
        };
    }

    /**
     * Species a single animal can actually be, as opposed to {@see self::ANY}
     * which only makes sense as a filter.
     *
     * @return array<int, self>
     */
    public static function concrete(): array
    {
        return [self::DOG, self::CAT];
    }

    /**
     * Concrete species as `value => label`, leaving out the one a record already
     * has so a correction form only offers real changes.
     *
     * @return array<string, string>
     */
    public static function choicesExcept(?self $current): array
    {
        $choices = [];

        foreach (self::concrete() as $species) {
            if ($species !== $current) {
                $choices[$species->value] = $species->label();
            }
        }

        return $choices;
    }
}
