<?php

namespace App\Enums;

use App\Models\PhotoLookup;

/**
 * Where a {@see PhotoLookup} stands. Only {@see self::Completed} counts toward
 * the monthly allowance: a search that found no animal in the photos, or that
 * the AI provider refused, is not the user's fault and costs them nothing.
 */
enum PhotoLookupStatus: string
{
    case Queued = 'queued';
    case Running = 'running';
    case Completed = 'completed';
    case NoPetVisible = 'no_pet_visible';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'En cola',
            self::Running => 'Buscando',
            self::Completed => 'Completada',
            self::NoPetVisible => 'Sin mascota visible',
            self::Failed => 'Error',
        };
    }

    public function isFinished(): bool
    {
        return ! in_array($this, [self::Queued, self::Running], true);
    }
}
