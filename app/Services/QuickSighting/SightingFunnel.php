<?php

namespace App\Services\QuickSighting;

use App\Enums\QuickSightingFunnelStep;
use App\Models\QuickSightseeing;
use Illuminate\Support\Facades\Auth;
use Spatie\Activitylog\Models\Activity;

/**
 * Counts how far each quick sighting got after it was sent. Every step is
 * written to the activity log once per sighting, so a reload or a second
 * device does not inflate the numbers.
 */
class SightingFunnel
{
    public const string LOG_NAME = 'quick_sighting_funnel';

    public function record(QuickSightseeing $quickSightseeing, QuickSightingFunnelStep $step): void
    {
        $alreadyRecorded = Activity::query()
            ->where('log_name', self::LOG_NAME)
            ->where('event', $step->value)
            ->where('subject_type', $quickSightseeing->getMorphClass())
            ->where('subject_id', $quickSightseeing->getKey())
            ->exists();

        if ($alreadyRecorded) {
            return;
        }

        activity(self::LOG_NAME)
            ->performedOn($quickSightseeing)
            ->causedBy(Auth::user())
            ->event($step->value)
            ->log($step->label());
    }

    /**
     * Sightings that reached each step among those sent in the last days.
     *
     * @return array<string, array{label: string, count: int}>
     */
    public function counts(int $days = 30): array
    {
        $since = now()->subDays($days);

        $counts = Activity::query()
            ->where('log_name', self::LOG_NAME)
            ->where('created_at', '>=', $since)
            ->whereIn('subject_id', QuickSightseeing::query()->select('id')->where('created_at', '>=', $since))
            ->selectRaw('event, count(distinct subject_id) as total')
            ->groupBy('event')
            ->pluck('total', 'event');

        $steps = [];

        foreach (QuickSightingFunnelStep::cases() as $step) {
            $steps[$step->value] = [
                'label' => $step->label(),
                'count' => (int) ($counts[$step->value] ?? 0),
            ];
        }

        return $steps;
    }
}
