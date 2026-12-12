<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

class QuickSightseeingsMap extends Component
{
    public Collection $sightings;

    public array $markers;

    public ?array $center;

    public string $apiKey;

    /**
     * Create a new component instance.
     */
    public function __construct(Collection $sightings)
    {
        $this->sightings = $sightings;
        $this->apiKey = config('services.google.apikey-js') ?: config('services.google.apikey');
        $this->markers = $this->prepareMarkers();
        $this->center = $this->calculateCenter();
    }

    /**
     * Prepare markers data for the map
     */
    protected function prepareMarkers(): array
    {
        return $this->sightings
            ->filter(fn ($sighting) => $sighting->gps_latitude && $sighting->gps_longitude)
            ->map(function ($sighting) {
                return [
                    'lat' => (float) $sighting->gps_latitude,
                    'lng' => (float) $sighting->gps_longitude,
                    'title' => $sighting->seen_at?->format('d/m/Y H:i') ?? 'Avistamiento',
                    'description' => $sighting->description ?? '',
                    'location' => $sighting->manual_location ?? $sighting->getLocationString(),
                    'accuracy' => $sighting->gps_accuracy,
                ];
            })
            ->values()
            ->toArray();
    }

    /**
     * Calculate the center point for the map
     */
    protected function calculateCenter(): ?array
    {
        if (empty($this->markers)) {
            return null;
        }

        if (count($this->markers) === 1) {
            return [
                'lat' => $this->markers[0]['lat'],
                'lng' => $this->markers[0]['lng'],
            ];
        }

        // Calculate average position
        $totalLat = array_sum(array_column($this->markers, 'lat'));
        $totalLng = array_sum(array_column($this->markers, 'lng'));
        $count = count($this->markers);

        return [
            'lat' => $totalLat / $count,
            'lng' => $totalLng / $count,
        ];
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View
    {
        return view('components.quick-sightseeings-map');
    }
}
