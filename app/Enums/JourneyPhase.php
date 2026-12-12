<?php

namespace App\Enums;

/**
 * The arc a case walks through. Phases exist to give the family a sense of
 * where they are, not just what is left: the first days are a blitz, the weeks
 * after are about widening the net, and past a month the point is to keep the
 * case alive without burning the person out.
 */
enum JourneyPhase: string
{
    case Blitz = 'blitz';
    case Neighborhood = 'neighborhood';
    case Widen = 'widen';
    case Persistence = 'persistence';

    public function label(): string
    {
        return match ($this) {
            self::Blitz => 'Primeras 48 horas',
            self::Neighborhood => 'Tu barrio',
            self::Widen => 'Ampliar la búsqueda',
            self::Persistence => 'Seguir presente',
        };
    }

    public function tagline(): string
    {
        return match ($this) {
            self::Blitz => 'Lo que más sirve ahora es velocidad: la mayoría aparece cerca de casa.',
            self::Neighborhood => 'Que todo el barrio sepa que la estás buscando.',
            self::Widen => 'Salir de tu zona y sumar a quienes ven mascotas todos los días.',
            self::Persistence => 'Los casos que se resuelven tarde son los que no se apagaron.',
        };
    }

    /**
     * daisyUI accent used for the phase badge, matching the dashboard personas.
     */
    public function accent(): string
    {
        return match ($this) {
            self::Blitz => 'dui-badge-error',
            self::Neighborhood => 'dui-badge-primary',
            self::Widen => 'dui-badge-info',
            self::Persistence => 'dui-badge-accent',
        };
    }
}
