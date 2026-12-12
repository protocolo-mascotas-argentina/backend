<?php

namespace App\Services\Calcos;

use App\Enums\CalcoAccessState;
use App\Models\CalcoModel;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Collection;

/**
 * A visitor's standing on the calco print files, worked out once per page so
 * the button and its notes read from the same answer.
 */
final readonly class CalcoAccessStatus
{
    /**
     * @param  Collection<int, CalcoModel>  $approvedModels
     */
    public function __construct(
        public CalcoAccessState $state,
        public Collection $approvedModels = new Collection,
        public ?Carbon $approvedUntil = null,
        public ?Carbon $pendingSince = null,
        public bool $canRequest = false,
    ) {}
}
