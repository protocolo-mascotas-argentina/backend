<?php

namespace App\Enums;

/**
 * Which version of the lost or found form a family went through, so the
 * funnel can compare the step-by-step wizard with the quick form.
 */
enum FormFunnelVariant: string
{
    case Wizard = 'wizard';
    case Quick = 'quick';

    public function label(): string
    {
        return match ($this) {
            self::Wizard => 'Formulario completo',
            self::Quick => 'Publicación rápida',
        };
    }
}
