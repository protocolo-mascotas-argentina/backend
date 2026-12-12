<?php

namespace App\Services\Pruning;

/**
 * What the pruner decided about one candidate post.
 */
enum PruneVerdict: string
{
    case Prunable = 'prunable';
    case OpenPair = 'open_pair';
    case RecentActivity = 'recent_activity';
    case SharedPet = 'shared_pet';

    public function label(): string
    {
        return match ($this) {
            self::Prunable => 'se puede archivar',
            self::OpenPair => 'tiene una coincidencia abierta',
            self::RecentActivity => 'tuvo actividad reciente',
            self::SharedPet => 'su mascota tiene otra publicación',
        };
    }
}
