<?php

namespace App\Services\MobileApp;

use App\Enums\SightingReview;
use App\Models\QuickSightseeing;
use App\Settings\MobileAppSettings;
use Illuminate\Support\Facades\File;

/**
 * What a linked staff phone shows in its Revisión screen: the app sightings
 * waiting in the review window, oldest first (the next to be approved by
 * themselves), as the app reads a case: its own field names and codes, the
 * photos' URLs and when the window ends. Nothing about who sent them.
 */
class AppStaffQueue
{
    public const int PER_PAGE = 20;

    /**
     * @return array{items: list<array<string, mixed>>, page: int, more: bool, total: int}
     */
    public function page(int $page): array
    {
        $page = max(1, $page);
        $query = QuickSightseeing::query()
            ->where('review_status', SightingReview::Pending->value)
            ->with('formSubmission')
            ->orderBy('created_at')
            ->orderBy('id');

        $total = (clone $query)->count();
        $rows = $query->forPage($page, self::PER_PAGE + 1)->get();

        return [
            'items' => $rows->take(self::PER_PAGE)->map(fn (QuickSightseeing $s) => $this->item($s))->values()->all(),
            'page' => $page,
            'more' => $rows->count() > self::PER_PAGE,
            'total' => $total,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function item(QuickSightseeing $sighting): array
    {
        $payload = json_decode((string) $sighting->formSubmission->payload, true) ?: [];
        $hours = app(MobileAppSettings::class)->sightingReviewHours;

        return [
            'id' => $sighting->id,
            'received_at' => $sighting->created_at?->toIso8601String(),
            'auto_at' => $hours > 0 ? $sighting->created_at?->copy()->addHours($hours)->toIso8601String() : null,
            'case' => array_filter([
                'sp' => ($payload['pet_species'] ?? $sighting->species) === 'CAT' ? 'C' : 'D',
                'sex' => $payload['pet_gender'] ?? $sighting->gender,
                'size' => $payload['pet_size'] ?? null,
                'coat' => $payload['pet_coat_length'] ?? null,
                'pat' => $payload['pet_coat_pattern'] ?? null,
                'colors' => $payload['pet_coat_colors'] ?? null,
                'breed' => $payload['pet_breed'] ?? null,
                'collar' => $payload['collar'] ?? null,
                'desc' => $sighting->description,
                'date' => $payload['seen_at'] ?? $sighting->seen_at?->format('Y-m-d'),
                'state' => $payload['location_state'] ?? null,
                'city' => $payload['location_city'] ?? null,
                'zone' => $payload['location_zone'] ?? null,
                'lat' => $sighting->gps_latitude !== null ? (float) $sighting->gps_latitude : null,
                'lng' => $sighting->gps_longitude !== null ? (float) $sighting->gps_longitude : null,
            ], fn ($v) => $v !== null && $v !== '' && $v !== []),
            'photos' => $this->photos((string) $sighting->formSubmission->event_id),
            'admin_url' => route('admin.quick-sightings.show', $sighting->formSubmission),
        ];
    }

    /**
     * The JPEGs AppSightings staged, where the admin page reads them too.
     *
     * @return list<string>
     */
    private function photos(string $eventId): array
    {
        $folder = 'storage/uploads/'.$eventId;

        if ($eventId === '' || ! File::isDirectory(public_path($folder))) {
            return [];
        }

        return collect(File::files(public_path($folder)))
            ->filter(fn ($file) => preg_match('/\.(jpe?g|png|webp)$/i', $file->getFilename()) === 1)
            ->sortBy(fn ($file) => $file->getFilename())
            ->map(fn ($file) => asset($folder.'/'.$file->getFilename()))
            ->values()
            ->all();
    }
}
