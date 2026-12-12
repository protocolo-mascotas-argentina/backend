<?php

namespace App\Contracts;

use App\Enums\WebSearchIntent;
use App\Models\Location;
use App\Models\Pet;
use App\Models\WebSearchSchedule;
use App\Traits\HasWebSearch;
use Illuminate\Support\Carbon;

/**
 * A pet post (lost or found) that can be searched for on the public web under
 * one or more specialized {@see WebSearchIntent} objectives.
 * Implemented by {@see HasWebSearch}.
 */
interface WebSearchable
{
    /**
     * @return array<int, WebSearchIntent>
     */
    public function webSearchIntents(): array;

    public function scheduleFor(WebSearchIntent $intent): WebSearchSchedule;

    public function isWebSearchEnabled(WebSearchIntent $intent): bool;

    public function isWebSearchDue(WebSearchIntent $intent): bool;

    public function markWebSearched(WebSearchIntent $intent): void;

    public function webSearchPet(): ?Pet;

    public function webSearchLocation(): ?Location;

    public function webSearchDate(): ?Carbon;

    /**
     * Short Spanish label describing the post type, e.g. "perdida".
     */
    public function webSearchKind(): string;

    /**
     * @return mixed The model's primary key (provided by Eloquent\Model).
     */
    public function getKey();
}
