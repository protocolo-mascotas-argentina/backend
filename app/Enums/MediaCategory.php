<?php

namespace App\Enums;

/**
 * What a pet image actually depicts. The category is what an operator judges;
 * the visibility level is derived from it, so classifying correctly is enough to
 * protect the pet and the family without a second decision.
 *
 * - {@see self::PetPhoto}: the animal on its own. The reason the post exists.
 * - {@see self::Poster}: a flyer or graphic, usually with a phone number, an
 *   address or a reward amount burned into the pixels.
 * - {@see self::Family}: a person is in frame. Children, homes and plates end up
 *   here, so it never goes out to the open web by default.
 * - {@see self::Other}: screenshots, maps, vet papers and anything that is not
 *   evidence of what the pet looks like.
 */
enum MediaCategory: string
{
    case PetPhoto = 'foto_mascota';
    case Poster = 'afiche';
    case Family = 'familia';
    case Other = 'otra';

    public static function default(): self
    {
        return self::PetPhoto;
    }

    /**
     * The visibility a freshly classified image gets. Only a clean shot of the
     * animal is public by default; everything else starts closed and an operator
     * has to open it deliberately.
     */
    public function defaultVisibility(): MediaVisibility
    {
        return match ($this) {
            self::PetPhoto => MediaVisibility::Everyone,
            self::Poster, self::Family, self::Other => MediaVisibility::Community,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::PetPhoto => 'Foto de la mascota',
            self::Poster => 'Afiche',
            self::Family => 'Familia (aparecen personas)',
            self::Other => 'Otra',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::PetPhoto => 'Mascota',
            self::Poster => 'Afiche',
            self::Family => 'Familia',
            self::Other => 'Otra',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::PetPhoto => 'Sólo el animal, sirve para identificarla y comparar.',
            self::Poster => 'Lleva teléfono, dirección o recompensa a la vista.',
            self::Family => 'Hay personas en la imagen.',
            self::Other => 'Capturas, mapas, papeles del veterinario.',
        };
    }

    /**
     * @return array<int, self>
     */
    public static function ordered(): array
    {
        return [self::PetPhoto, self::Poster, self::Family, self::Other];
    }
}
