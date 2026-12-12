<?php

namespace App\Services\Journey\Handlers;

use App\Contracts\JourneyStepHandler;
use App\Models\JourneyProgress;
use App\Models\JourneyStep;
use App\Utils\YouTube\YouTubeVideo;

/**
 * "Mirá este video". One handler serves every video step: which video is part
 * of the step's own configuration, so the team can add a new explainer without
 * touching code.
 *
 * Watching cannot be observed from here — YouTube tells us nothing about who
 * pressed play — so the step is always ticked by hand.
 */
class WatchVideoStep implements JourneyStepHandler
{
    /**
     * Key under `journey_steps.action_config` holding the video reference.
     */
    public const CONFIG_KEY = 'video';

    public function ctaUrl(JourneyProgress $progress, JourneyStep $step): ?string
    {
        return $this->video($step)?->watchUrl();
    }

    public function isSatisfied(JourneyProgress $progress, JourneyStep $step): bool
    {
        return false;
    }

    /**
     * The step's video, or null when it was configured with something we cannot
     * play. Callers render the step as plain text in that case rather than
     * showing a broken player.
     */
    public function video(JourneyStep $step): ?YouTubeVideo
    {
        return YouTubeVideo::tryFrom((string) $step->actionConfig(self::CONFIG_KEY));
    }
}
