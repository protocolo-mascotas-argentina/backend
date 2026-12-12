<?php

namespace App\Utils\Enums;

/**
 * The aspect of a pet a tag describes.
 *
 * Facets exist so the comparison engine can tell evidence apart: a shared
 * distinctive mark says far more about two posts being the same animal than a
 * shared behaviour does, because behaviour changes between being lost and being
 * found.
 */
enum TagFacet: string
{
    case Marca = 'marca';
    case Accesorio = 'accesorio';
    case Salud = 'salud';
    case Conducta = 'conducta';

    /**
     * The most a match in this facet can be worth on its own, as a fraction of
     * the whole tag criterion. A shared distinctive mark can carry the criterion
     * by itself; a shared behaviour barely moves it, because a frightened lost
     * dog behaves nothing like the same dog once it is safe.
     */
    public function weight(): float
    {
        return match ($this) {
            self::Marca => 1.0,
            self::Accesorio => 0.36,
            self::Salud => 0.27,
            self::Conducta => 0.18,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Marca => 'Marca distintiva',
            self::Accesorio => 'Accesorio',
            self::Salud => 'Salud o estado',
            self::Conducta => 'Conducta',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::Marca => 'Rasgos del cuerpo que no cambian: manchas, cicatrices, orejas, cola',
            self::Accesorio => 'Lo que llevaba puesto: collar, pañuelo, arnés',
            self::Salud => 'Estado en el que estaba: lastimada, flaca, preñada',
            self::Conducta => 'Cómo se comporta: mansa, miedosa, ladradora',
        };
    }

    /**
     * The facet a stored tag belongs to. Tags created before facets existed
     * carry no type, and are read as distinctive marks.
     */
    public static function fromType(?string $type): self
    {
        return self::tryFrom((string) $type) ?? self::Marca;
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $facet) {
            $options[$facet->value] = $facet->label();
        }

        return $options;
    }

    /**
     * Facet choices for a form control, each labelled with what belongs in it.
     *
     * @return array<string, string>
     */
    public static function selectOptions(): array
    {
        $options = [];

        foreach (self::cases() as $facet) {
            $options[$facet->value] = $facet->label().' — '.$facet->hint();
        }

        return $options;
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
