<?php

namespace App\Enums;

use App\Services\Velitas\Velitas;

/**
 * Whether a person can light a velita for a post right now, as decided by
 * {@see Velitas::verdict()}.
 */
enum VelitaVerdict: string
{
    case Allowed = 'allowed';

    /** Staff haven't switched velitas on yet. */
    case Disabled = 'disabled';

    /** Sightings never carry velitas. */
    case WrongKind = 'wrong_kind';

    /** Only the holder and co-managers light them. */
    case NotFamily = 'not_family';

    /** Reunited, deceased, adopted, desisted or unreachable. */
    case Closed = 'closed';

    /** This person already lit one within the cooldown. */
    case CoolingDown = 'cooling_down';

    public function message(): string
    {
        return match ($this) {
            self::Allowed => 'Podés encender una velita.',
            self::Disabled => 'Las velitas todavía no están disponibles.',
            self::WrongKind => 'Las velitas son para avisos de mascotas perdidas o encontradas.',
            self::NotFamily => 'Solo quien gestiona el aviso puede encender velitas.',
            self::Closed => 'Este caso ya está cerrado.',
            self::CoolingDown => 'Ya encendiste una velita hoy. Podés sumar otra mañana.',
        };
    }
}
