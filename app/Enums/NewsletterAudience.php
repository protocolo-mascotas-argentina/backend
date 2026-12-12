<?php

namespace App\Enums;

use App\Models\User;
use App\Settings\NewsletterSettings;

/**
 * Segmented newsletters offered to the community. Each case maps to exactly one
 * MailerLite group, whose id is resolved at runtime from NewsletterSettings so
 * admins can re-point a segment without a deploy.
 */
enum NewsletterAudience: string
{
    case Family = 'family';
    case Transit = 'transit';
    case Moderator = 'moderator';

    public function label(): string
    {
        return match ($this) {
            self::Family => 'Familias que buscan',
            self::Transit => 'Tránsito de mascotas encontradas',
            self::Moderator => 'Equipo de moderación',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Family => 'Consejos de búsqueda, novedades de coincidencias y recursos para quienes perdieron a su mascota.',
            self::Transit => 'Guías de cuidado temporal, gestión de la entrega y novedades para quienes encontraron una mascota.',
            self::Moderator => 'Coordinación interna, cambios de criterios y avisos operativos del equipo.',
        };
    }

    /**
     * Property on {@see NewsletterSettings} holding this audience's group id.
     */
    public function settingProperty(): string
    {
        return match ($this) {
            self::Family => 'familyGroupId',
            self::Transit => 'transitGroupId',
            self::Moderator => 'moderatorGroupId',
        };
    }

    /**
     * The moderation newsletter is operational and must never be offered to the
     * general public, even if a crafted request asks for it.
     */
    public function isAvailableFor(User $user): bool
    {
        if ($this !== self::Moderator) {
            return true;
        }

        return $user->hasRole(['root', 'admin', 'moderator', 'support']);
    }

    /**
     * @return array<int, self>
     */
    public static function availableFor(User $user): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $audience): bool => $audience->isAvailableFor($user)
        ));
    }
}
