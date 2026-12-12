<?php

namespace App\Enums;

use App\Models\User;

/**
 * Who may see a piece of pet media. The three levels intentionally mirror the
 * post privacy levels (see LostPet::shouldDisplayContactInfo) so operators only
 * ever learn one audience vocabulary:
 *
 * - {@see self::Everyone}: anyone, including search engines and social previews.
 * - {@see self::Community}: signed-in users who have themselves published a post.
 * - {@see self::Staff}: only users holding the media management permission.
 *
 * The family that owns the post always sees its own media regardless of level.
 */
enum MediaVisibility: int
{
    case Everyone = 1;
    case Community = 2;
    case Staff = 3;

    public static function default(): self
    {
        return self::Everyone;
    }

    /**
     * Whether media at this level may be served from the public disk and
     * embedded in pages, social previews and printed material.
     */
    public function isPublic(): bool
    {
        return $this === self::Everyone;
    }

    /**
     * Whether a viewer qualifies on audience grounds alone. Ownership and the
     * staff permission are handled by the gate, not here.
     */
    public function admits(?User $viewer): bool
    {
        return match ($this) {
            self::Everyone => true,
            self::Community => $viewer?->hasPosted() === true,
            self::Staff => false,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Everyone => 'Pública',
            self::Community => 'Reservada',
            self::Staff => 'Interna',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Everyone => 'La ve cualquiera, incluso sin cuenta.',
            self::Community => 'Sólo quienes ya publicaron una mascota.',
            self::Staff => 'Sólo el equipo. Ni siquiera aparece en el listado público.',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Everyone => 'dui-badge-success',
            self::Community => 'dui-badge-warning',
            self::Staff => 'dui-badge-error',
        };
    }

    /**
     * @return array<int, self>
     */
    public static function ordered(): array
    {
        return [self::Everyone, self::Community, self::Staff];
    }
}
