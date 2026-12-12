<?php

namespace App\Services\Feed\Formatters;

use Spatie\Activitylog\Models\Activity;

class AdoptionFormatter extends BaseActivityFormatter
{
    public function format(Activity $activity): array
    {
        $p = $activity->properties->toArray();

        return [
            'type' => 'adoption',
            'pet_id' => null,
            'url' => null,
            'title' => "{$activity->causer?->name} adoptó a {$p['mascota_nombre']}",
            'zone' => '',
            'description' => "La mascota fue adoptada en {$p['ubicacion']}.",
            'photo' => $p['foto'] ?? null,
            'status' => 'Adoptado',
            'timestamp' => $activity->created_at->toISOString(),
            'timestamp_human' => $activity->created_at->diffForHumans(),
        ];
    }
}
