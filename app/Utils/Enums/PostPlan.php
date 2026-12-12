<?php

namespace App\Utils\Enums;

/**
 * What the family agreed to when they published: a waived post, a one-off
 * contribution, or a monthly subscription. Stored as a single char on
 * `lost_pets.plan`, which is why this enum is used for reading, never as a cast.
 */
enum PostPlan: string
{
    case Free = 'F';
    case OneOff = 'S';
    case Subscription = 'M';

    public function label(): string
    {
        return match ($this) {
            self::Free => 'Bonificación Solidaria',
            self::OneOff => 'Compromiso Total',
            self::Subscription => 'Suscripción mensual',
        };
    }

    /**
     * Tailwind classes for the badge shown next to a post's contribution.
     */
    public function colorClass(): string
    {
        return match ($this) {
            self::Free => 'bg-yellow-100 text-yellow-800',
            self::OneOff => 'bg-green-100 text-green-800',
            self::Subscription => 'bg-blue-100 text-blue-800',
        };
    }

    /**
     * DaisyUI badge modifier, for the dashboard boards.
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Free => 'dui-badge-warning',
            self::OneOff => 'dui-badge-success',
            self::Subscription => 'dui-badge-info',
        };
    }
}
