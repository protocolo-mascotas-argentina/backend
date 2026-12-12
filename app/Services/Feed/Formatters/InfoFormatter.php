<?php

namespace App\Services\Feed\Formatters;

use Spatie\Activitylog\Models\Activity;

class InfoFormatter extends BaseActivityFormatter
{
    public function format(Activity $activity): array
    {
        $p = $activity->properties->toArray();

        return [
            'type' => 'info',
            'pet_id' => null,
            'url' => null,
            'title' => "Info {$activity->causer?->name} {$p['mascota_nombre']}",
            'zone' => '',
            'description' => $activity->description,
            'photo' => $p['foto'] ?? null,
            'status' => 'Info',
            'timestamp' => $activity->created_at->toISOString(),
            'timestamp_human' => $activity->created_at->diffForHumans(),
        ];
    }
}
