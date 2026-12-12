<?php

namespace App\Contracts;

use App\Models\JourneyProgress;
use App\Models\JourneyStep;

/**
 * Turns a journey step — a row in `journey_steps`, written by the team — into
 * something the platform can act on: where the family should be sent, and
 * whether the work is already done.
 *
 * The database decides *which* steps a case walks and when; implementations of
 * this contract decide *what a step means in code*. Handlers are mapped by
 * `action_key` in `config('journey.handlers')`, never by a class name stored in
 * the database. A step without a handler is informational and ticked by hand.
 *
 * The step itself is passed in so a handler can read its own `action_config`,
 * which is how one handler serves many steps — different videos, same code.
 *
 * Both methods run on every checklist render and before every mail, so they
 * must be cheap and free of side effects.
 */
interface JourneyStepHandler
{
    /**
     * Where the step's call to action points, or null to fall back to the case.
     */
    public function ctaUrl(JourneyProgress $progress, JourneyStep $step): ?string;

    /**
     * True when the platform can see the family already did this.
     */
    public function isSatisfied(JourneyProgress $progress, JourneyStep $step): bool;
}
