<?php

namespace App\Traits;

use App\Contracts\WebSearchable;
use App\Enums\WebSearchIntent;
use App\Models\Location;
use App\Models\Pet;
use App\Models\WebSearchRun;
use App\Models\WebSearchSchedule;
use App\Services\WebSearch\FindPetOnWebService;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * Adds per-intent web-search control to a pet post (lost or found). Each
 * applicable {@see WebSearchIntent} is configured and throttled independently
 * through a {@see WebSearchSchedule}, and the trait exposes the pet/location/date
 * context the {@see FindPetOnWebService} needs.
 *
 * @see WebSearchable
 */
trait HasWebSearch
{
    public function initializeHasWebSearch(): void
    {
        $this->mergeFillable(['web_search_enabled', 'web_search_frequency', 'web_searched_at']);
        $this->mergeCasts([
            'web_search_enabled' => 'boolean',
            'web_searched_at' => 'datetime',
        ]);
    }

    /**
     * @return MorphMany<WebSearchSchedule>
     */
    public function webSearchSchedules(): MorphMany
    {
        return $this->morphMany(WebSearchSchedule::class, 'post');
    }

    /**
     * @return MorphMany<WebSearchRun>
     */
    public function webSearchRuns(): MorphMany
    {
        return $this->morphMany(WebSearchRun::class, 'post');
    }

    /**
     * The web-search objectives that apply to this post type.
     *
     * @return array<int, WebSearchIntent>
     */
    public function webSearchIntents(): array
    {
        return WebSearchIntent::forPostType(static::class);
    }

    /**
     * Resolve (creating a disabled default if needed) the schedule for an intent.
     */
    public function scheduleFor(WebSearchIntent $intent): WebSearchSchedule
    {
        return $this->webSearchSchedules()->firstOrCreate(
            ['intent' => $intent->value],
            [
                'pet_id' => $this->webSearchPet()?->id,
                'enabled' => false,
                'frequency' => $intent->defaultFrequency()->value,
            ],
        );
    }

    public function isWebSearchEnabled(WebSearchIntent $intent): bool
    {
        return $this->scheduleFor($intent)->enabled;
    }

    public function isWebSearchDue(WebSearchIntent $intent): bool
    {
        return $this->scheduleFor($intent)->isDue();
    }

    public function markWebSearched(WebSearchIntent $intent): void
    {
        $this->scheduleFor($intent)->markRun();
    }

    public function webSearchPet(): ?Pet
    {
        return $this->petable instanceof Pet ? $this->petable : null;
    }

    public function webSearchLocation(): ?Location
    {
        return $this->location;
    }

    public function webSearchDate(): ?Carbon
    {
        return $this->created_at;
    }

    public function webSearchKind(): string
    {
        return match (class_basename($this)) {
            'LostPet' => 'perdida',
            'FoundPet' => 'encontrada',
            'SeenPet' => 'avistada',
            default => 'reportada',
        };
    }
}
